<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login(['recepcionista']);
$pdo = db();
$self = 'pacientes.php';

$id    = (int)($_GET['id'] ?? 0);
$q     = trim((string)($_GET['q'] ?? ''));
$erros = [];
$ecivis = pares('SELECT id, descricao FROM estado_civil ORDER BY descricao');
$cidades = pares('SELECT c.id, CONCAT(c.nome, " - ", e.nome) FROM cidade c JOIN estado e ON e.id = c.estado_id ORDER BY e.nome, c.nome');

$campos = ['nome', 'cns', 'data_nascimento', 'genero', 'cpf', 'endereco', 'estado_civil_id', 'telefone',
           'email', 'naturalidade_id', 'nome_mae', 'escolaridade', 'nome_responsavel'];
$v = array_fill_keys($campos, '');

if ($id) {
    $st = $pdo->prepare('SELECT * FROM paciente WHERE id = ?');
    $st->execute([$id]);
    $reg = $st->fetch();
    if (!$reg) {
        flash_set('erro', 'Paciente não encontrado.');
        redirect($self);
    }
    foreach ($campos as $c) {
        $v[$c] = (string)($reg[$c] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id');
    foreach ($campos as $c) {
        $v[$c] = post($c);
    }
    $v['cpf'] = so_digitos($v['cpf']);
    $v['cns'] = so_digitos($v['cns']);

    $obrig = ['nome' => 'Nome', 'cns' => 'Cartão Nacional de Saúde (CNS)', 'data_nascimento' => 'Data de Nascimento',
              'genero' => 'Gênero', 'cpf' => 'CPF', 'endereco' => 'Endereço', 'estado_civil_id' => 'Estado Civil',
              'telefone' => 'Telefone', 'email' => 'E-mail para contato', 'naturalidade_id' => 'Naturalidade',
              'nome_mae' => 'Nome da Mãe'];
    foreach ($obrig as $k => $r) {
        if ($v[$k] === '') {
            $erros[] = "Informe: $r.";
        }
    }
    if (!$erros) {
        if (!validar_data($v['data_nascimento']))     $erros[] = 'Data de nascimento inválida.';
        if (!validar_cpf($v['cpf']))                  $erros[] = 'CPF inválido.';
        if (strlen($v['cns']) !== 15)                 $erros[] = 'O CNS deve ter 15 dígitos.';
        if (!validar_email($v['email']))              $erros[] = 'E-mail inválido.';
        if (!isset($ecivis[$v['estado_civil_id']]))   $erros[] = 'Estado civil inválido.';
        if (!isset($cidades[$v['naturalidade_id']]))  $erros[] = 'Naturalidade inválida.';
        if (!isset(generos()[$v['genero']]))          $erros[] = 'Gênero inválido.';
    }
    if (!$erros) {
        $d = [
            'nome' => $v['nome'], 'cns' => $v['cns'], 'dn' => $v['data_nascimento'], 'genero' => $v['genero'],
            'cpf' => $v['cpf'], 'end' => $v['endereco'], 'ec' => $v['estado_civil_id'], 'tel' => $v['telefone'],
            'email' => $v['email'], 'nat' => $v['naturalidade_id'], 'mae' => $v['nome_mae'],
            'esc' => $v['escolaridade'] ?: null, 'resp' => $v['nome_responsavel'] ?: null,
        ];
        try {
            if ($id) {
                $d['id'] = $id;
                $pdo->prepare('UPDATE paciente SET nome=:nome, cns=:cns, data_nascimento=:dn, genero=:genero, cpf=:cpf,
                    endereco=:end, estado_civil_id=:ec, telefone=:tel, email=:email, naturalidade_id=:nat,
                    nome_mae=:mae, escolaridade=:esc, nome_responsavel=:resp WHERE id=:id')->execute($d);
                flash_set('ok', 'Paciente alterado com sucesso.');
            } else {
                $pdo->prepare('INSERT INTO paciente (nome,cns,data_nascimento,genero,cpf,endereco,estado_civil_id,telefone,
                    email,naturalidade_id,nome_mae,escolaridade,nome_responsavel) VALUES
                    (:nome,:cns,:dn,:genero,:cpf,:end,:ec,:tel,:email,:nat,:mae,:esc,:resp)')->execute($d);
                flash_set('ok', 'Paciente cadastrado com sucesso. Agora você pode abrir o atendimento.');
            }
            redirect($self);
        } catch (PDOException $e) {
            $erros[] = $e->getCode() === '23000'
                ? 'CPF ou CNS já cadastrado para outro paciente.'
                : 'Erro ao gravar no banco de dados.';
        }
    }
}

$sql = 'SELECT p.id, p.nome, p.cpf, p.cns, p.data_nascimento, p.telefone FROM paciente p';
$par = [];
if ($q !== '') {
    $sql .= ' WHERE p.nome LIKE :q OR p.cpf LIKE :d OR p.cns LIKE :d';
    $dig = so_digitos($q);
    $par = ['q' => "%$q%", 'd' => $dig === '' ? '%__nada__%' : "%$dig%"];
}
$st = $pdo->prepare($sql . ' ORDER BY p.nome LIMIT 200');
$st->execute($par);
$lista = $st->fetchAll();

page_header('Pacientes', '');
foreach ($erros as $er) {
    echo '<div class="alerta erro">' . e($er) . '</div>';
}
if (!$cidades || !$ecivis) {
    echo '<div class="alerta info">Para cadastrar pacientes é necessário que o Administrador cadastre Estado Civil e Cidades.</div>';
}
?>
<div class="cartao">
  <h2><?= $id ? 'Alterar paciente' : 'Incluir paciente' ?></h2>
  <p>Dados obrigatórios (11) marcados com *. Dados opcionais: Escolaridade e Nome do Responsável.</p>
  <form method="post" action="<?= $self ?>" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="grade">
      <div class="larga"><label for="nome">Nome *</label><input type="text" id="nome" name="nome" maxlength="120" value="<?= e($v['nome']) ?>" required></div>
      <div><label for="cns">Cartão Nacional de Saúde (CNS) *</label><input type="text" id="cns" name="cns" maxlength="15" inputmode="numeric" value="<?= e($v['cns']) ?>" required></div>
      <div><label for="cpf">CPF *</label><input type="text" id="cpf" name="cpf" maxlength="14" inputmode="numeric" placeholder="000.000.000-00" value="<?= e($v['cpf'] ? fmt_cpf($v['cpf']) : '') ?>" required></div>
      <div><label for="data_nascimento">Data de Nascimento *</label><input type="date" id="data_nascimento" name="data_nascimento" max="<?= date('Y-m-d') ?>" value="<?= e($v['data_nascimento']) ?>" required></div>
      <div><label for="genero">Gênero *</label><select id="genero" name="genero" required><?= options(generos(), $v['genero']) ?></select></div>
      <div><label for="estado_civil_id">Estado Civil *</label><select id="estado_civil_id" name="estado_civil_id" required><?= options($ecivis, $v['estado_civil_id']) ?></select></div>
      <div><label for="naturalidade_id">Naturalidade *</label><select id="naturalidade_id" name="naturalidade_id" required><?= options($cidades, $v['naturalidade_id']) ?></select></div>
      <div class="larga"><label for="endereco">Endereço *</label><input type="text" id="endereco" name="endereco" maxlength="200" value="<?= e($v['endereco']) ?>" required></div>
      <div><label for="telefone">Telefone *</label><input type="text" id="telefone" name="telefone" maxlength="15" placeholder="(85) 99999-9999" value="<?= e($v['telefone']) ?>" required></div>
      <div><label for="email">E-mail para contato *</label><input type="email" id="email" name="email" maxlength="100" value="<?= e($v['email']) ?>" required></div>
      <div class="larga"><label for="nome_mae">Nome da Mãe *</label><input type="text" id="nome_mae" name="nome_mae" maxlength="120" value="<?= e($v['nome_mae']) ?>" required></div>
      <div><label for="escolaridade">Escolaridade <span class="opc">(opcional)</span></label><input type="text" id="escolaridade" name="escolaridade" maxlength="60" value="<?= e($v['escolaridade']) ?>"></div>
      <div><label for="nome_responsavel">Nome do Responsável <span class="opc">(opcional)</span></label><input type="text" id="nome_responsavel" name="nome_responsavel" maxlength="120" value="<?= e($v['nome_responsavel']) ?>"></div>
    </div>
    <div class="botoes">
      <button class="btn" type="submit"><?= $id ? 'Salvar alteração' : 'Cadastrar paciente' ?></button>
      <?php if ($id): ?><a class="btn sec" href="<?= $self ?>">Cancelar</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cartao">
  <h2>Consulta e pesquisa</h2>
  <form method="get" action="<?= $self ?>" class="busca">
    <div><label for="q">Pesquisar por nome, CPF ou CNS</label><input type="search" id="q" name="q" value="<?= e($q) ?>"></div>
    <button class="btn" type="submit">Pesquisar</button>
    <?php if ($q !== ''): ?><a class="btn sec" href="<?= $self ?>">Limpar</a><?php endif; ?>
  </form><br>
  <table>
    <thead><tr><th>Nome</th><th>CPF</th><th>CNS</th><th>Nascimento</th><th>Telefone</th><th>Ações</th></tr></thead>
    <tbody>
    <?php if (!$lista): ?><tr><td class="vazio" colspan="6">Nenhum paciente encontrado.</td></tr><?php endif; ?>
    <?php foreach ($lista as $p): ?>
      <tr>
        <td><?= e($p['nome']) ?></td><td><?= e(fmt_cpf($p['cpf'])) ?></td><td><?= e($p['cns']) ?></td>
        <td><?= e(fmt_data($p['data_nascimento'])) ?></td><td><?= e($p['telefone']) ?></td>
        <td class="acoes">
          <a class="btn sec peq" href="<?= $self ?>?id=<?= (int)$p['id'] ?>">Alterar</a>
          <a class="btn peq" href="atendimentos.php?q=<?= urlencode($p['cpf']) ?>">Abrir atendimento</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

