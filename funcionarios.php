<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login(['administrador']);
$pdo = db();
$self = 'funcionarios.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('acao') === 'status') {
    csrf_check();
    $fid = (int)post('id');
    if ($fid === $u['id']) {
        flash_set('erro', 'Você não pode inativar a sua própria conta.');
    } else {
        $pdo->prepare("UPDATE funcionario SET status = IF(status='Ativo','Inativo','Ativo') WHERE id = ?")->execute([$fid]);
        flash_set('ok', 'Status do funcionário alterado.');
    }
    redirect($self . '?q=' . urlencode(post('q')));
}

/**
 * Valida e salva a foto de perfil. Retorna o caminho relativo ou null se nada foi enviado.
 */
function salvarFoto(array $arq): ?string
{
    if (($arq['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($arq['error'] !== UPLOAD_ERR_OK || $arq['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Foto inválida ou maior que 2 MB.');
    }
    // valida pelo conteúdo real do arquivo, não pela extensão enviada
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arq['tmp_name']);
    $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($exts[$mime]) || !@getimagesize($arq['tmp_name'])) {
        throw new RuntimeException('Envie uma foto em JPG, PNG ou WEBP.');
    }
    $pasta = __DIR__ . '/uploads/perfis/';
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
        throw new RuntimeException('Não foi possível criar a pasta de fotos.');
    }
    $nome = bin2hex(random_bytes(16)) . '.' . $exts[$mime];
    if (!move_uploaded_file($arq['tmp_name'], $pasta . $nome)) {
        throw new RuntimeException('Não foi possível salvar a foto.');
    }
    return 'uploads/perfis/' . $nome;
}

function apagarFoto(?string $caminho): void
{
    if ($caminho && str_starts_with($caminho, 'uploads/perfis/')) {
        $f = __DIR__ . '/' . $caminho;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

$id     = (int)($_GET['id'] ?? 0);
$q      = trim((string)($_GET['q'] ?? ''));
$erros  = [];
$cargos = pares('SELECT id, nome FROM cargo ORDER BY nome');
$campos = ['nome', 'sobrenome', 'data_nascimento', 'genero', 'cpf', 'cargo_id', 'numero_conselho',
           'cns', 'celular', 'email', 'status', 'data_cadastro'];
$v = array_fill_keys($campos, '');
$v['status'] = 'Ativo';
$v['data_cadastro'] = date('Y-m-d');
$fotoAtual = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM funcionario WHERE id = ?');
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        flash_set('erro', 'Funcionário não encontrado.');
        redirect($self);
    }
    foreach ($campos as $c) {
        $v[$c] = (string)$reg[$c];
    }
    $fotoAtual = (string)($reg['foto'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('acao') === 'salvar') {
    csrf_check();
    $id = (int)post('id');
    $removerFoto = post('remover_foto') === '1';
    if ($id) {
        $sf = $pdo->prepare('SELECT foto FROM funcionario WHERE id = ?');
        $sf->execute([$id]);
        $fotoAtual = (string)($sf->fetchColumn() ?: '');
    }
    foreach ($campos as $c) {
        $v[$c] = post($c);
    }
    $v['cpf'] = so_digitos($v['cpf']);
    $v['cns'] = so_digitos($v['cns']);
    $senha = (string)($_POST['senha'] ?? '');

    foreach (['nome' => 'Nome', 'sobrenome' => 'Sobrenome', 'data_nascimento' => 'Data de Nascimento',
              'genero' => 'Gênero', 'cpf' => 'CPF', 'cargo_id' => 'Cargo', 'numero_conselho' => 'Número do Conselho',
              'cns' => 'Cartão Nacional de Saúde (CNS)', 'celular' => 'Celular', 'email' => 'E-mail',
              'status' => 'Status', 'data_cadastro' => 'Data de Cadastro'] as $k => $r) {
        if ($v[$k] === '') {
            $erros[] = "Informe: $r.";
        }
    }
    if (!$id && $senha === '') {
        $erros[] = 'Informe: Senha.';
    }
    if (!$erros) {
        if (!validar_data($v['data_nascimento'])) $erros[] = 'Data de nascimento inválida.';
        if (!validar_cpf($v['cpf']))              $erros[] = 'CPF inválido.';
        if (strlen($v['cns']) !== 15)             $erros[] = 'O CNS deve ter 15 dígitos.';
        if (!validar_email($v['email']))          $erros[] = 'E-mail inválido.';
        if (!isset($cargos[$v['cargo_id']]))      $erros[] = 'Cargo inválido.';
        if (!isset(generos()[$v['genero']]))      $erros[] = 'Gênero inválido.';
        if (!in_array($v['status'], ['Ativo', 'Inativo'], true)) $erros[] = 'Status inválido.';
        if ($senha !== '' && (strlen($senha) < 6 || strlen($senha) > 32)) {
            $erros[] = 'A senha deve ter de 6 a 32 caracteres.';
        }
        if ($id === $u['id'] && $v['status'] === 'Inativo') {
            $erros[] = 'Você não pode inativar a sua própria conta.';
        }
    }
    $fotoNova = null;
    if (!$erros) {
        try {
            $fotoNova = salvarFoto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (RuntimeException $ex) {
            $erros[] = $ex->getMessage();
        }
    }
    if (!$erros) {
        try {
            $dados = [
                'nome' => $v['nome'], 'sobrenome' => $v['sobrenome'], 'dn' => $v['data_nascimento'],
                'genero' => $v['genero'], 'cpf' => $v['cpf'], 'cargo' => $v['cargo_id'],
                'conselho' => $v['numero_conselho'], 'cns' => $v['cns'], 'cel' => $v['celular'],
                'email' => $v['email'], 'status' => $v['status'], 'dc' => $v['data_cadastro'],
            ];
            if ($id) {
                $sql = 'UPDATE funcionario SET nome=:nome, sobrenome=:sobrenome, data_nascimento=:dn, genero=:genero,
                        cpf=:cpf, cargo_id=:cargo, numero_conselho=:conselho, cns=:cns, celular=:cel, email=:email,
                        status=:status, data_cadastro=:dc' . ($senha !== '' ? ', senha=:senha' : '')
                        . ($fotoNova !== null || $removerFoto ? ', foto=:foto' : '') . ' WHERE id=:id';
                $dados['id'] = $id;
                if ($fotoNova !== null || $removerFoto) {
                    $dados['foto'] = $fotoNova;   // null remove a foto
                }
            } else {
                $sql = 'INSERT INTO funcionario (nome,sobrenome,data_nascimento,genero,cpf,cargo_id,numero_conselho,cns,
                        celular,email,status,data_cadastro,senha,foto) VALUES (:nome,:sobrenome,:dn,:genero,:cpf,:cargo,
                        :conselho,:cns,:cel,:email,:status,:dc,:senha,:foto)';
                $dados['foto'] = $fotoNova;
            }
            if ($senha !== '') {
                $dados['senha'] = password_hash($senha, PASSWORD_BCRYPT);   // NF005
            }
            $pdo->prepare($sql)->execute($dados);
            if ($id && ($fotoNova !== null || $removerFoto)) {
                apagarFoto($fotoAtual);   // remove o arquivo da foto antiga
            }
            flash_set('ok', $id ? 'Funcionário alterado com sucesso.' : 'Funcionário cadastrado com sucesso.');
            redirect($self);
        } catch (PDOException $e) {
            apagarFoto($fotoNova);
            $erros[] = $e->getCode() === '23000'
                ? 'CPF, CNS ou e-mail já cadastrado para outro funcionário.'
                : 'Erro ao gravar no banco de dados.';
        }
    }
}

$sql = 'SELECT f.*, c.nome AS cargo FROM funcionario f JOIN cargo c ON c.id = f.cargo_id';
$par = [];
if ($q !== '') {
    $sql .= ' WHERE CONCAT(f.nome," ",f.sobrenome) LIKE :q OR f.cpf LIKE :qd OR f.email LIKE :q OR c.nome LIKE :q';
    $par = ['q' => "%$q%", 'qd' => '%' . so_digitos($q) . '%'];
    if (so_digitos($q) === '') {
        $par['qd'] = '%__nada__%';
    }
}
$sql .= ' ORDER BY f.nome, f.sobrenome';
$st = $pdo->prepare($sql);
$st->execute($par);
$lista = $st->fetchAll();

page_header('Funcionários');
foreach ($erros as $er) {
    echo '<div class="alerta erro">' . e($er) . '</div>';
}
?>
<div class="cartao">
  <h2><?= $id ? 'Alterar funcionário' : 'Incluir funcionário' ?></h2>
  <p>Objetivo: permitir o gerenciamento completo do quadro de colaboradores do hospital. Campos com * são obrigatórios.</p>
  <form method="post" action="<?= $self ?>" autocomplete="off" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="grade">
      <div><label for="nome">Nome *</label><input type="text" id="nome" name="nome" maxlength="60" value="<?= e($v['nome']) ?>" required></div>
      <div><label for="sobrenome">Sobrenome *</label><input type="text" id="sobrenome" name="sobrenome" maxlength="100" value="<?= e($v['sobrenome']) ?>" required></div>
      <div><label for="data_nascimento">Data de Nascimento *</label><input type="date" id="data_nascimento" name="data_nascimento" max="<?= date('Y-m-d') ?>" value="<?= e($v['data_nascimento']) ?>" required></div>
      <div><label for="genero">Gênero *</label><select id="genero" name="genero" required><?= options(generos(), $v['genero']) ?></select></div>
      <div><label for="cpf">CPF *</label><input type="text" id="cpf" name="cpf" maxlength="14" inputmode="numeric" placeholder="000.000.000-00" value="<?= e($v['cpf'] ? fmt_cpf($v['cpf']) : '') ?>" required></div>
      <div><label for="cargo_id">Cargo *</label><select id="cargo_id" name="cargo_id" required><?= options($cargos, $v['cargo_id']) ?></select></div>
      <div><label for="numero_conselho">Número do Conselho *</label><input type="text" id="numero_conselho" name="numero_conselho" maxlength="30" placeholder="Ex.: CRM-CE 12345 (ou N/A)" value="<?= e($v['numero_conselho']) ?>" required></div>
      <div><label for="cns">Cartão Nacional de Saúde (CNS) *</label><input type="text" id="cns" name="cns" maxlength="15" inputmode="numeric" value="<?= e($v['cns']) ?>" required></div>
      <div><label for="celular">Celular *</label><input type="text" id="celular" name="celular" maxlength="15" placeholder="(85) 99999-9999" value="<?= e($v['celular']) ?>" required></div>
      <div><label for="email">E-mail *</label><input type="email" id="email" name="email" maxlength="100" value="<?= e($v['email']) ?>" required></div>
      <div><label for="senha">Senha * <?= $id ? '<span class="opc">(deixe vazio para manter)</span>' : '' ?></label><input type="password" id="senha" name="senha" maxlength="32" autocomplete="new-password" <?= $id ? '' : 'required' ?>></div>
      <div><label for="status">Status *</label><select id="status" name="status" required><?= options(['Ativo' => 'Ativo', 'Inativo' => 'Inativo'], $v['status'], false) ?></select></div>
      <div><label for="data_cadastro">Data de Cadastro *</label><input type="date" id="data_cadastro" name="data_cadastro" value="<?= e($v['data_cadastro']) ?>" required></div>
      <div class="larga">
        <label for="foto">Foto de perfil <span class="opc">(opcional – JPG, PNG ou WEBP até 2 MB)</span></label>
        <?php if ($fotoAtual): ?>
          <img class="avatar-foto" style="margin:0 0 10px" src="<?= e($fotoAtual) ?>" alt="Foto atual">
          <label style="font-weight:400"><input type="checkbox" name="remover_foto" value="1"> Remover foto atual</label>
        <?php endif; ?>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <div class="botoes">
      <button class="btn" type="submit"><?= $id ? 'Salvar alteração' : 'Cadastrar funcionário' ?></button>
      <?php if ($id): ?><a class="btn sec" href="<?= $self ?>">Cancelar</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Consulta e pesquisa</h2>
  <form method="get" action="<?= $self ?>" class="busca">
    <div><label for="q">Pesquisar por nome, CPF, e-mail ou cargo</label><input type="search" id="q" name="q" value="<?= e($q) ?>"></div>
    <button class="btn" type="submit">Pesquisar</button>
    <?php if ($q !== ''): ?><a class="btn sec" href="<?= $self ?>">Limpar</a><?php endif; ?>
  </form><br>
  <table>
    <thead><tr><th>Nome</th><th>CPF</th><th>Cargo</th><th>Conselho</th><th>E-mail</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (!$lista): ?><tr><td class="vazio" colspan="7">Nenhum funcionário encontrado.</td></tr><?php endif; ?>
    <?php foreach ($lista as $f): ?>
      <tr>
        <td><?= e($f['nome'] . ' ' . $f['sobrenome']) ?></td>
        <td><?= e(fmt_cpf($f['cpf'])) ?></td>
        <td><?= e($f['cargo']) ?></td>
        <td><?= e($f['numero_conselho']) ?></td>
        <td><?= e($f['email']) ?></td>
        <td><span class="tag <?= strtolower($f['status']) ?>"><?= e($f['status']) ?></span></td>
        <td class="acoes">
          <a class="btn sec peq" href="<?= $self ?>?id=<?= (int)$f['id'] ?>">Alterar</a>
          <form method="post" action="<?= $self ?>" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="acao" value="status">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
            <button class="btn peq <?= $f['status'] === 'Ativo' ? 'perigo' : '' ?>" type="submit">
              <?= $f['status'] === 'Ativo' ? 'Inativar' : 'Ativar' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

