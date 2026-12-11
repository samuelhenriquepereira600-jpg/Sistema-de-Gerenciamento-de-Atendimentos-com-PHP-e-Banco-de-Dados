<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login(['medico']);
$pdo = db();
$self = 'consulta.php';

$aid = (int)($_GET['id'] ?? $_POST['atendimento_id'] ?? 0);

if (!$aid) {
    $fila = $pdo->query("SELECT a.id, a.data_abertura, p.nome, p.data_nascimento, r.descricao AS risco, t.data_triagem
        FROM atendimento a
        JOIN paciente p ON p.id = a.paciente_id
        JOIN triagem t ON t.atendimento_id = a.id
        JOIN risco r ON r.id = t.risco_id
        WHERE a.status = 'aguardando_consulta'
        ORDER BY r.prioridade, a.data_abertura")->fetchAll();

    page_header('Manter Consulta', 'RF011');
    ?>
    <div class="cartao"><h2>Pacientes aguardando consulta (por prioridade)</h2>
    <table><thead><tr><th>Nº</th><th>Paciente</th><th>Idade</th><th>Risco</th><th>Triagem</th><th>Ação</th></tr></thead><tbody>
    <?php if (!$fila): ?><tr><td class="vazio" colspan="6">Nenhum paciente aguardando consulta.</td></tr><?php endif; ?>
    <?php foreach ($fila as $f): ?>
      <tr><td><?= (int)$f['id'] ?></td><td><?= e($f['nome']) ?></td><td><?= idade($f['data_nascimento']) ?> anos</td>
          <td><?= risco_tag($f['risco']) ?></td><td><?= e(fmt_datahora($f['data_triagem'])) ?></td>
          <td><a class="btn peq" href="<?= $self ?>?id=<?= (int)$f['id'] ?>">Iniciar consulta</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php
    
    exit;
}

$st = $pdo->prepare("SELECT a.id AS atendimento, a.status, a.data_abertura, p.*, ec.descricao AS estado_civil,
        CONCAT(c.nome, ' - ', es.nome) AS naturalidade,
        t.temperatura, t.pressao_arterial, t.freq_cardiaca, t.freq_respiratoria, t.glicemia, t.peso, t.altura, t.imc,
        t.alergias, t.comorbidades, t.observacoes, t.data_triagem, r.descricao AS risco,
        CONCAT(fe.nome, ' ', fe.sobrenome) AS enfermeiro
    FROM atendimento a
    JOIN paciente p ON p.id = a.paciente_id
    JOIN estado_civil ec ON ec.id = p.estado_civil_id
    JOIN cidade c ON c.id = p.naturalidade_id
    JOIN estado es ON es.id = c.estado_id
    JOIN triagem t ON t.atendimento_id = a.id
    JOIN risco r ON r.id = t.risco_id
    JOIN funcionario fe ON fe.id = t.enfermeiro_id
    WHERE a.id = ?");
$st->execute([$aid]);
$at = $st->fetch();
if (!$at || $at['status'] !== 'aguardando_consulta') {
    flash_set('erro', 'Atendimento não disponível para consulta (verifique se a triagem foi concluída).');
    redirect($self);
}

$v = ['queixa_principal' => '', 'relato_anamnese' => '', 'cid' => '', 'diagnostico' => '',
      'relato_diagnostico' => '', 'medicamento' => '', 'data_atendimento' => date('Y-m-d'),
      'horario_final' => date('H:i')];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) {
        $v[$k] = post($k);
    }
    $v['cid'] = strtoupper($v['cid']);
    $rot = ['queixa_principal' => 'Queixa Principal', 'relato_anamnese' => 'Relato de Anamnese', 'cid' => 'CID',
            'diagnostico' => 'Diagnóstico', 'relato_diagnostico' => 'Relato do Diagnóstico',
            'medicamento' => 'Medicamento para Tratamento', 'data_atendimento' => 'Data do Atendimento',
            'horario_final' => 'Horário Final do Atendimento'];
    foreach ($rot as $k => $r) {
        if ($v[$k] === '') {
            $erros[] = "Informe: $r.";
        }
    }
    if (!$erros) {
        if (!preg_match('/^[A-Z]\d{2}(\.\d{1,2})?$/', $v['cid'])) $erros[] = 'CID inválido (formato esperado: J11 ou J11.1).';
        if (!validar_data($v['data_atendimento']))                $erros[] = 'Data do atendimento inválida.';
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v['horario_final'])) $erros[] = 'Horário final inválido.';
    }
    if (!$erros) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO consulta (atendimento_id, medico_id, queixa_principal, relato_anamnese, cid, diagnostico,
                    relato_diagnostico, medicamento, data_atendimento, horario_final)
                    VALUES (:a,:m,:q,:an,:cid,:d,:rd,:med,:da,:hf)')->execute([
                'a' => $aid, 'm' => $u['id'], 'q' => $v['queixa_principal'], 'an' => $v['relato_anamnese'],
                'cid' => $v['cid'], 'd' => $v['diagnostico'], 'rd' => $v['relato_diagnostico'],
                'med' => $v['medicamento'], 'da' => $v['data_atendimento'], 'hf' => $v['horario_final'] . ':00',
            ]);
            $pdo->prepare("UPDATE atendimento SET status='finalizado' WHERE id = ?")->execute([$aid]);
            $pdo->commit();
            redirect('atendimento_pdf.php?id=' . $aid);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erros[] = 'Erro ao gravar a consulta (ela pode já ter sido registrada).';
        }
    }
}

page_header('Consulta', '');
foreach ($erros as $er) {
    echo '<div class="alerta erro">' . e($er) . '</div>';
}
?>
<div class="cartao">
  <h2>Dados do paciente e da triagem</h2>
  <dl class="dados">
    <dt>Paciente</dt><dd><?= e($at['nome']) ?> (<?= idade($at['data_nascimento']) ?> anos, <?= e($at['genero']) ?>)</dd>
    <dt>CPF / CNS</dt><dd><?= e(fmt_cpf($at['cpf'])) ?> / <?= e($at['cns']) ?></dd>
    <dt>Estado civil / Naturalidade</dt><dd><?= e($at['estado_civil']) ?> / <?= e($at['naturalidade']) ?></dd>
    <dt>Grau de risco</dt><dd><?= risco_tag($at['risco']) ?></dd>
    <dt>Sinais vitais</dt><dd>Temp.: <?= e(number_format((float)$at['temperatura'], 1, ',', '')) ?> °C | PA: <?= e($at['pressao_arterial']) ?> mmHg | FC: <?= (int)$at['freq_cardiaca'] ?> bpm | FR: <?= (int)$at['freq_respiratoria'] ?> irpm | Glicemia: <?= e(number_format((float)$at['glicemia'], 1, ',', '')) ?> mg/dL</dd>
    <dt>Peso / Altura / IMC</dt><dd><?= e(number_format((float)$at['peso'], 2, ',', '')) ?> kg / <?= e(number_format((float)$at['altura'], 2, ',', '')) ?> m / <?= e(number_format((float)$at['imc'], 2, ',', '')) ?></dd>
    <dt>Alergias</dt><dd><?= e($at['alergias']) ?></dd>
    <dt>Comorbidades</dt><dd><?= e($at['comorbidades']) ?></dd>
    <dt>Observações da triagem</dt><dd><?= e($at['observacoes']) ?></dd>
    <dt>Enfermeiro(a) responsável</dt><dd><?= e($at['enfermeiro']) ?> em <?= e(fmt_datahora($at['data_triagem'])) ?></dd>
  </dl>
  <div class="botoes"><a class="btn sec peq" href="historico.php?q=<?= e($at['cpf']) ?>">Consultar histórico do paciente (RF012)</a></div>
</div>

<div class="cartao">
  <h2>Registro da consulta</h2>
  <form method="post" action="<?= $self ?>?id=<?= $aid ?>" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="atendimento_id" value="<?= $aid ?>">
    <div class="grade">
      <div class="larga"><label for="queixa_principal">Queixa Principal *</label><textarea id="queixa_principal" name="queixa_principal" required><?= e($v['queixa_principal']) ?></textarea></div>
      <div class="larga"><label for="relato_anamnese">Relato de Anamnese *</label><textarea id="relato_anamnese" name="relato_anamnese" required><?= e($v['relato_anamnese']) ?></textarea></div>
      <div><label for="cid">CID *</label><input type="text" id="cid" name="cid" maxlength="6" placeholder="Ex.: J11.1" value="<?= e($v['cid']) ?>" required></div>
      <div><label for="diagnostico">Diagnóstico *</label><input type="text" id="diagnostico" name="diagnostico" maxlength="255" value="<?= e($v['diagnostico']) ?>" required></div>
      <div class="larga"><label for="relato_diagnostico">Relato do Diagnóstico *</label><textarea id="relato_diagnostico" name="relato_diagnostico" required><?= e($v['relato_diagnostico']) ?></textarea></div>
      <div class="larga"><label for="medicamento">Medicamento para Tratamento *</label><textarea id="medicamento" name="medicamento" required><?= e($v['medicamento']) ?></textarea></div>
      <div><label for="data_atendimento">Data do Atendimento *</label><input type="date" id="data_atendimento" name="data_atendimento" max="<?= date('Y-m-d') ?>" value="<?= e($v['data_atendimento']) ?>" required></div>
      <div><label for="horario_final">Horário Final do Atendimento *</label><input type="time" id="horario_final" name="horario_final" value="<?= e($v['horario_final']) ?>" required></div>
    </div>
    <div class="botoes">
      <button class="btn" type="submit">Confirmar consulta e emitir PDF</button>
      <a class="btn sec" href="<?= $self ?>">Voltar à fila</a>
    </div>
    <p class="dica">Médico(a) responsável: <b><?= e($u['nome']) ?></b>. Após a confirmação o atendimento é finalizado e o documento PDF é emitido automaticamente.</p>
  </form>
</div>
<?php 
