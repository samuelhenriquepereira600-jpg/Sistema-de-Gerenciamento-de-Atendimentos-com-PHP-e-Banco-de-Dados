<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login(['enfermeiro', 'medico']);
$pdo = db();
$self = 'historico.php';

$q   = trim((string)($_GET['q'] ?? ''));
$pid = (int)($_GET['paciente'] ?? 0);

$achados = [];
if ($q !== '' && !$pid) {
    $dig = so_digitos($q);
    $st = $pdo->prepare('SELECT id, nome, cpf, cns, data_nascimento FROM paciente
                          WHERE nome LIKE :q OR (:d <> "" AND cpf LIKE :dl) ORDER BY nome LIMIT 50');
    $st->execute(['q' => "%$q%", 'd' => $dig, 'dl' => "%$dig%"]);
    $achados = $st->fetchAll();
    if (count($achados) === 1) {          
        $pid = (int)$achados[0]['id'];
    }
}

$paciente = null;
$atends = [];
if ($pid) {
    $st = $pdo->prepare('SELECT p.*, ec.descricao AS estado_civil FROM paciente p
                         JOIN estado_civil ec ON ec.id = p.estado_civil_id WHERE p.id = ?');
    $st->execute([$pid]);
    $paciente = $st->fetch();
    if ($paciente) {
        $st = $pdo->prepare("SELECT a.id, a.data_abertura, a.status,
                t.temperatura, t.pressao_arterial, t.freq_cardiaca, t.freq_respiratoria, t.glicemia, t.peso, t.altura, t.imc,
                t.alergias, t.comorbidades, t.observacoes, r.descricao AS risco,
                CONCAT(fe.nome,' ',fe.sobrenome) AS enfermeiro,
                c.queixa_principal, c.relato_anamnese, c.cid, c.diagnostico, c.relato_diagnostico, c.medicamento,
                c.data_atendimento, c.horario_final, CONCAT(fm.nome,' ',fm.sobrenome) AS medico
            FROM atendimento a
            LEFT JOIN triagem t ON t.atendimento_id = a.id
            LEFT JOIN risco r ON r.id = t.risco_id
            LEFT JOIN funcionario fe ON fe.id = t.enfermeiro_id
            LEFT JOIN consulta c ON c.atendimento_id = a.id
            LEFT JOIN funcionario fm ON fm.id = c.medico_id
            WHERE a.paciente_id = ? ORDER BY a.data_abertura DESC");
        $st->execute([$pid]);
        $atends = $st->fetchAll();
    }
}

page_header('Busca de Histórico do Paciente');
?>
<div class="cartao">
  <h2>Pesquisar paciente</h2>
  <form method="get" action="<?= $self ?>" class="busca">
    <div><label for="q">CPF ou Nome do paciente</label><input type="search" id="q" name="q" value="<?= e($q) ?>" autofocus></div>
    <button class="btn" type="submit">Buscar histórico</button>
  </form>
  <?php if ($q !== '' && !$pid): ?>
    <br><table><thead><tr><th>Nome</th><th>CPF</th><th>CNS</th><th>Nascimento</th><th>Ação</th></tr></thead><tbody>
    <?php if (!$achados): ?><tr><td class="vazio" colspan="5">Nenhum paciente encontrado.</td></tr><?php endif; ?>
    <?php foreach ($achados as $p): ?>
      <tr><td><?= e($p['nome']) ?></td><td><?= e(fmt_cpf($p['cpf'])) ?></td><td><?= e($p['cns']) ?></td>
          <td><?= e(fmt_data($p['data_nascimento'])) ?></td>
          <td><a class="btn peq" href="<?= $self ?>?paciente=<?= (int)$p['id'] ?>">Ver histórico</a></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  <?php endif; ?>
</div>

<?php if ($paciente): ?>
<div class="cartao">
  <h2><?= e($paciente['nome']) ?></h2>
  <dl class="dados">
    <dt>CPF / CNS</dt><dd><?= e(fmt_cpf($paciente['cpf'])) ?> / <?= e($paciente['cns']) ?></dd>
    <dt>Nascimento</dt><dd><?= e(fmt_data($paciente['data_nascimento'])) ?> (<?= idade($paciente['data_nascimento']) ?> anos) - <?= e($paciente['genero']) ?> - <?= e($paciente['estado_civil']) ?></dd>
    <dt>Nome da mãe</dt><dd><?= e($paciente['nome_mae']) ?></dd>
    <dt>Contato</dt><dd><?= e($paciente['telefone']) ?> | <?= e($paciente['email']) ?></dd>
  </dl>
</div>

<?php if (!$atends): ?>
  <div class="alerta info">Este paciente ainda não possui atendimentos.</div>
<?php endif; ?>

<?php foreach ($atends as $a): ?>
<div class="cartao">
  <h2>Atendimento nº <?= (int)$a['id'] ?> - <?= e(fmt_datahora($a['data_abertura'])) ?>
      <span class="tag <?= e($a['status']) ?>"><?= e(status_rotulo($a['status'])) ?></span></h2>

  <?php if ($a['risco']): ?>
  <h3>Triagem <?= risco_tag($a['risco']) ?></h3>
  <dl class="dados">
    <dt>Sinais vitais</dt><dd>Temp.: <?= e(number_format((float)$a['temperatura'], 1, ',', '')) ?> °C | PA: <?= e($a['pressao_arterial']) ?> | FC: <?= (int)$a['freq_cardiaca'] ?> | FR: <?= (int)$a['freq_respiratoria'] ?> | Glicemia: <?= e(number_format((float)$a['glicemia'], 1, ',', '')) ?></dd>
    <dt>Peso / Altura / IMC</dt><dd><?= e(number_format((float)$a['peso'], 2, ',', '')) ?> kg / <?= e(number_format((float)$a['altura'], 2, ',', '')) ?> m / <?= e(number_format((float)$a['imc'], 2, ',', '')) ?></dd>
    <dt>Alergias</dt><dd><?= e($a['alergias']) ?></dd>
    <dt>Comorbidades</dt><dd><?= e($a['comorbidades']) ?></dd>
    <dt>Observações</dt><dd><?= e($a['observacoes']) ?></dd>
    <dt>Enfermeiro(a)</dt><dd><?= e($a['enfermeiro']) ?></dd>
  </dl>
  <?php else: ?><p>Triagem ainda não realizada.</p><?php endif; ?>

  <?php if ($a['diagnostico']): ?>
  <h3>Consulta médica</h3>
  <dl class="dados">
    <dt>Queixa principal</dt><dd><?= e($a['queixa_principal']) ?></dd>
    <dt>Anamnese</dt><dd><?= e($a['relato_anamnese']) ?></dd>
    <dt>CID / Diagnóstico</dt><dd><?= e($a['cid']) ?> - <?= e($a['diagnostico']) ?></dd>
    <dt>Relato do diagnóstico</dt><dd><?= e($a['relato_diagnostico']) ?></dd>
    <dt>Medicamento</dt><dd><?= e($a['medicamento']) ?></dd>
    <dt>Data / Horário final</dt><dd><?= e(fmt_data($a['data_atendimento'])) ?> às <?= e(substr($a['horario_final'], 0, 5)) ?></dd>
    <dt>Médico(a)</dt><dd><?= e($a['medico']) ?></dd>
  </dl>
  <div class="botoes"><a class="btn peq" href="atendimento_pdf.php?id=<?= (int)$a['id'] ?>" target="_blank">Abrir documento PDF</a></div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>

