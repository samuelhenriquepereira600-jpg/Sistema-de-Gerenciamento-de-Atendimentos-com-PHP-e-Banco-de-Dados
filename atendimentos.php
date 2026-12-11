<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login(['recepcionista']);
$pdo = db();
$self = 'atendimentos.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('acao') === 'abrir') {
    csrf_check();
    $pid = (int)post('paciente_id');
    $existe = $pdo->prepare('SELECT COUNT(*) FROM paciente WHERE id = ?');
    $existe->execute([$pid]);
    if (!$existe->fetchColumn()) {
        flash_set('erro', 'Paciente não encontrado.');
    } else {
        $aberto = $pdo->prepare("SELECT COUNT(*) FROM atendimento WHERE paciente_id = ? AND status <> 'finalizado'");
        $aberto->execute([$pid]);
        if ($aberto->fetchColumn()) {
            flash_set('erro', 'Este paciente já possui um atendimento em andamento.');
        } else {
            $pdo->prepare("INSERT INTO atendimento (paciente_id, recepcionista_id, data_abertura, status)
                           VALUES (?, ?, NOW(), 'aguardando_triagem')")->execute([$pid, $u['id']]);
            flash_set('ok', 'Atendimento aberto. O paciente entrou na fila e aguarda ser chamado para a triagem.');
        }
    }
    redirect($self);
}

$q = trim((string)($_GET['q'] ?? ''));
$resultados = [];
if ($q !== '') {
    $dig = so_digitos($q);
    $st = $pdo->prepare("SELECT p.id, p.nome, p.cpf, p.cns, p.data_nascimento,
            (SELECT COUNT(*) FROM atendimento a WHERE a.paciente_id = p.id AND a.status <> 'finalizado') AS aberto
        FROM paciente p WHERE p.nome LIKE :q OR p.cpf LIKE :d OR p.cns LIKE :d ORDER BY p.nome LIMIT 50");
    $st->execute(['q' => "%$q%", 'd' => $dig === '' ? '%__nada__%' : "%$dig%"]);
    $resultados = $st->fetchAll();
}

$fila = $pdo->query("SELECT a.id, a.data_abertura, a.status, p.nome, p.cpf, r.descricao AS risco
    FROM atendimento a
    JOIN paciente p ON p.id = a.paciente_id
    LEFT JOIN triagem t ON t.atendimento_id = a.id
    LEFT JOIN risco r ON r.id = t.risco_id
    WHERE a.status <> 'finalizado' ORDER BY a.data_abertura")->fetchAll();

$rotulos = ['aguardando_triagem' => 'Aguardando triagem', 'aguardando_consulta' => 'Aguardando consulta', 'finalizado' => 'Finalizado'];

page_header('Atendimentos', '');
?>
<div class="cartao">
  <h2>Abrir atendimento</h2>
  <p>Busque o paciente no banco de dados e confirme a solicitação de atendimento.</p>
  <form method="get" action="<?= $self ?>" class="busca">
    <div><label for="q">Nome, CPF ou CNS do paciente</label><input type="search" id="q" name="q" value="<?= e($q) ?>" autofocus></div>
    <button class="btn" type="submit">Buscar paciente</button>
    <a class="btn sec" href="pacientes.php">Cadastrar novo paciente</a>
  </form>
  <?php if ($q !== ''): ?>
  <br>
  <table>
    <thead><tr><th>Nome</th><th>CPF</th><th>CNS</th><th>Nascimento</th><th>Ação</th></tr></thead>
    <tbody>
    <?php if (!$resultados): ?><tr><td class="vazio" colspan="5">Paciente não encontrado. Cadastre-o antes de abrir o atendimento.</td></tr><?php endif; ?>
    <?php foreach ($resultados as $p): ?>
      <tr>
        <td><?= e($p['nome']) ?></td><td><?= e(fmt_cpf($p['cpf'])) ?></td><td><?= e($p['cns']) ?></td>
        <td><?= e(fmt_data($p['data_nascimento'])) ?></td>
        <td class="acoes">
        <?php if ($p['aberto']): ?>
          <span class="tag aguardando_consulta">Atendimento em andamento</span>
        <?php else: ?>
          <form method="post" action="<?= $self ?>">
            <?= csrf_field() ?><input type="hidden" name="acao" value="abrir"><input type="hidden" name="paciente_id" value="<?= (int)$p['id'] ?>">
            <button class="btn peq" type="submit">Confirmar e abrir atendimento</button>
          </form>
        <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<div class="cartao">
  <h2>Fila de atendimentos em andamento</h2>
  <table>
    <thead><tr><th>Nº</th><th>Paciente</th><th>Abertura</th><th>Situação</th><th>Risco</th></tr></thead>
    <tbody>
    <?php if (!$fila): ?><tr><td class="vazio" colspan="5">Nenhum atendimento em andamento.</td></tr><?php endif; ?>
    <?php foreach ($fila as $a): ?>
      <tr>
        <td><?= (int)$a['id'] ?></td><td><?= e($a['nome']) ?></td><td><?= e(fmt_datahora($a['data_abertura'])) ?></td>
        <td><span class="tag <?= e($a['status']) ?>"><?= e($rotulos[$a['status']]) ?></span></td>
        <td><?= $a['risco'] ? '<span class="tag ' . e(strtolower(str_replace(['Ê', ' '], ['e', '-'], $a['risco']))) . '">' . e($a['risco']) . '</span>' : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

