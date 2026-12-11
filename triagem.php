<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login(['enfermeiro']);
$pdo = db();
$self = 'triagem.php';

$aid   = (int)($_GET['id'] ?? $_POST['atendimento_id'] ?? 0);
$riscos = pares('SELECT id, descricao FROM risco ORDER BY prioridade, descricao');

if (!$aid) {
    $fila = $pdo->query("SELECT a.id, a.data_abertura, p.nome, p.data_nascimento
        FROM atendimento a JOIN paciente p ON p.id = a.paciente_id
        WHERE a.status = 'aguardando_triagem' ORDER BY a.data_abertura")->fetchAll();
    $feitas = $pdo->query("SELECT a.id, p.nome, t.data_triagem, r.descricao AS risco
        FROM atendimento a JOIN paciente p ON p.id = a.paciente_id
        JOIN triagem t ON t.atendimento_id = a.id JOIN risco r ON r.id = t.risco_id
        WHERE a.status = 'aguardando_consulta' ORDER BY t.data_triagem DESC")->fetchAll();

    page_header('Manter Triagem Clínica', 'RF010');
    ?>
    <div class="cartao"><h2>Pacientes aguardando triagem</h2>
    <table><thead><tr><th>Nº</th><th>Paciente</th><th>Idade</th><th>Chegada</th><th>Ação</th></tr></thead><tbody>
    <?php if (!$fila): ?><tr><td class="vazio" colspan="5">Nenhum paciente aguardando triagem.</td></tr><?php endif; ?>
    <?php foreach ($fila as $f): ?>
      <tr><td><?= (int)$f['id'] ?></td><td><?= e($f['nome']) ?></td><td><?= idade($f['data_nascimento']) ?> anos</td>
          <td><?= e(fmt_datahora($f['data_abertura'])) ?></td>
          <td><a class="btn peq" href="<?= $self ?>?id=<?= (int)$f['id'] ?>">Realizar triagem</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>

    <div class="cartao"><h2>Triados aguardando consulta (permite correção)</h2>
    <table><thead><tr><th>Nº</th><th>Paciente</th><th>Triagem</th><th>Risco</th><th>Ação</th></tr></thead><tbody>
    <?php if (!$feitas): ?><tr><td class="vazio" colspan="5">Nenhum paciente aguardando consulta.</td></tr><?php endif; ?>
    <?php foreach ($feitas as $f): ?>
      <tr><td><?= (int)$f['id'] ?></td><td><?= e($f['nome']) ?></td><td><?= e(fmt_datahora($f['data_triagem'])) ?></td>
          <td><?= risco_tag($f['risco']) ?></td>
          <td><a class="btn sec peq" href="<?= $self ?>?id=<?= (int)$f['id'] ?>">Alterar triagem</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php
    exit;
}

$st = $pdo->prepare("SELECT a.id, a.status, a.data_abertura, p.* FROM atendimento a
                     JOIN paciente p ON p.id = a.paciente_id WHERE a.id = ?");
$st->execute([$aid]);
$at = $st->fetch();
if (!$at || $at['status'] === 'finalizado') {
    flash_set('erro', 'Atendimento não disponível para triagem.');
    redirect($self);
}

$campos = ['temperatura', 'pressao_arterial', 'freq_cardiaca', 'freq_respiratoria', 'glicemia', 'peso', 'altura',
           'alergias', 'comorbidades', 'observacoes', 'risco_id'];
$v = array_fill_keys($campos, '');
$st = $pdo->prepare('SELECT * FROM triagem WHERE atendimento_id = ?');
$st->execute([$aid]);
$existente = $st->fetch();
if ($existente) {
    foreach ($campos as $c) {
        $v[$c] = (string)$existente[$c];
    }
}

$erros = [];
$imc = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($campos as $c) {
        $v[$c] = post($c);
        if (in_array($c, ['temperatura', 'glicemia', 'peso', 'altura'], true)) {
            $v[$c] = str_replace(',', '.', $v[$c]);
        }
    }
    $acao = post('acao');
    $peso = (float)$v['peso'];
    $alt  = (float)$v['altura'];
    if ($alt > 3) {                
        $alt = $alt / 100;
        $v['altura'] = number_format($alt, 2, '.', '');
    }
    if ($peso > 0 && $alt > 0) {
        $imc = calcular_imc($peso, $alt);     
    }

    if ($acao === 'salvar') {
        $rot = ['temperatura' => 'Temperatura', 'pressao_arterial' => 'Pressão Arterial', 'freq_cardiaca' => 'Frequência Cardíaca',
                'freq_respiratoria' => 'Frequência Respiratória', 'glicemia' => 'Teste de Glicemia', 'peso' => 'Peso',
                'altura' => 'Altura', 'alergias' => 'Alergias', 'comorbidades' => 'Comorbidades',
                'observacoes' => 'Observações', 'risco_id' => 'Grau de Risco'];
        foreach ($rot as $k => $r) {
            if ($v[$k] === '') {
                $erros[] = "Informe: $r.";
            }
        }
        if (!$erros) {
            if (!is_numeric($v['temperatura']) || $v['temperatura'] < 30 || $v['temperatura'] > 45) $erros[] = 'Temperatura inválida (30 a 45 °C).';
            if (!preg_match('/^\d{2,3}\s*[x\/]\s*\d{2,3}$/i', $v['pressao_arterial'])) $erros[] = 'Pressão arterial deve estar no formato 120x80.';
            if (!ctype_digit($v['freq_cardiaca']) || (int)$v['freq_cardiaca'] < 20 || (int)$v['freq_cardiaca'] > 300) $erros[] = 'Frequência cardíaca inválida.';
            if (!ctype_digit($v['freq_respiratoria']) || (int)$v['freq_respiratoria'] < 4 || (int)$v['freq_respiratoria'] > 100) $erros[] = 'Frequência respiratória inválida.';
            if (!is_numeric($v['glicemia']) || $v['glicemia'] <= 0 || $v['glicemia'] > 1000) $erros[] = 'Glicemia inválida.';
            if (!($peso > 0 && $peso < 500)) $erros[] = 'Peso inválido (kg).';
            if (!($alt > 0.3 && $alt < 3)) $erros[] = 'Altura inválida (metros, ex.: 1,70).';
            if (!isset($riscos[$v['risco_id']])) $erros[] = 'Grau de risco inválido.';
        }
        if (!$erros && $imc !== null) {
            $pa = preg_replace('/\s*[x\/]\s*/i', 'x', $v['pressao_arterial']);
            $d = [
                'a' => $aid, 'enf' => $u['id'], 't' => $v['temperatura'], 'pa' => $pa,
                'fc' => $v['freq_cardiaca'], 'fr' => $v['freq_respiratoria'], 'g' => $v['glicemia'],
                'peso' => $peso, 'alt' => round($alt, 2), 'imc' => $imc, 'al' => $v['alergias'],
                'co' => $v['comorbidades'], 'ob' => $v['observacoes'], 'r' => $v['risco_id'],
            ];
            $pdo->beginTransaction();
            try {
                if ($existente) {
                    $pdo->prepare('UPDATE triagem SET enfermeiro_id=:enf, temperatura=:t, pressao_arterial=:pa, freq_cardiaca=:fc,
                        freq_respiratoria=:fr, glicemia=:g, peso=:peso, altura=:alt, imc=:imc, alergias=:al, comorbidades=:co,
                        observacoes=:ob, risco_id=:r, data_triagem=NOW() WHERE atendimento_id=:a')->execute($d);
                } else {
                    $pdo->prepare('INSERT INTO triagem (atendimento_id, enfermeiro_id, temperatura, pressao_arterial, freq_cardiaca,
                        freq_respiratoria, glicemia, peso, altura, imc, alergias, comorbidades, observacoes, risco_id, data_triagem)
                        VALUES (:a,:enf,:t,:pa,:fc,:fr,:g,:peso,:alt,:imc,:al,:co,:ob,:r,NOW())')->execute($d);
                }
                $pdo->prepare("UPDATE atendimento SET status='aguardando_consulta' WHERE id = ?")->execute([$aid]);
                $pdo->commit();
                flash_set('ok', 'Triagem registrada. O paciente aguarda o chamado da consulta médica.');
                redirect($self);
            } catch (PDOException $e) {
                $pdo->rollBack();
                $erros[] = 'Erro ao gravar a triagem no banco de dados.';
            }
        }
    }
} elseif ($existente) {
    $imc = (float)$existente['imc'];
}

page_header('Triagem Clínica', '');
foreach ($erros as $er) {
    echo '<div class="alerta erro">' . e($er) . '</div>';
}
?>
<div class="cartao">
  <h2>Paciente</h2>
  <dl class="dados">
    <dt>Atendimento nº</dt><dd><?= (int)$at['id'] ?> (aberto em <?= e(fmt_datahora($at['data_abertura'])) ?>)</dd>
    <dt>Nome</dt><dd><?= e($at['nome']) ?></dd>
    <dt>Data de nascimento</dt><dd><?= e(fmt_data($at['data_nascimento'])) ?> (<?= idade($at['data_nascimento']) ?> anos)</dd>
    <dt>CPF / CNS</dt><dd><?= e(fmt_cpf($at['cpf'])) ?> / <?= e($at['cns']) ?></dd>
  </dl>
  <div class="botoes"><a class="btn sec peq" href="historico.php?q=<?= e($at['cpf']) ?>">Ver histórico do paciente</a></div>
</div>

<div class="cartao">
  <h2>Sinais vitais e classificação de risco</h2>
  <form method="post" action="<?= $self ?>?id=<?= $aid ?>" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="atendimento_id" value="<?= $aid ?>">
    <div class="grade">
      <div><label for="temperatura">Temperatura (°C) *</label><input type="text" id="temperatura" name="temperatura" inputmode="decimal" maxlength="5" placeholder="36,5" value="<?= e($v['temperatura']) ?>" required></div>
      <div><label for="pressao_arterial">Pressão Arterial (mmHg) *</label><input type="text" id="pressao_arterial" name="pressao_arterial" maxlength="9" placeholder="120x80" value="<?= e($v['pressao_arterial']) ?>" required></div>
      <div><label for="freq_cardiaca">Frequência Cardíaca (bpm) *</label><input type="number" id="freq_cardiaca" name="freq_cardiaca" min="20" max="300" value="<?= e($v['freq_cardiaca']) ?>" required></div>
      <div><label for="freq_respiratoria">Frequência Respiratória (irpm) *</label><input type="number" id="freq_respiratoria" name="freq_respiratoria" min="4" max="100" value="<?= e($v['freq_respiratoria']) ?>" required></div>
      <div><label for="glicemia">Teste de Glicemia (mg/dL) *</label><input type="text" id="glicemia" name="glicemia" inputmode="decimal" maxlength="6" value="<?= e($v['glicemia']) ?>" required></div>
      <div><label for="peso">Peso (kg) *</label><input type="text" id="peso" name="peso" inputmode="decimal" maxlength="6" placeholder="70,5" value="<?= e($v['peso']) ?>" required></div>
      <div><label for="altura">Altura (m) *</label><input type="text" id="altura" name="altura" inputmode="decimal" maxlength="4" placeholder="1,70" value="<?= e($v['altura']) ?>" required></div>
      <div><label for="imc">IMC (cálculo automático) *</label><input type="text" id="imc" readonly value="<?= $imc !== null ? e(number_format($imc, 2, ',', '')) : '' ?>" placeholder="calculado a partir do peso e altura"></div>
      <div class="larga"><label for="alergias">Alergias *</label><textarea id="alergias" name="alergias" placeholder="Informe 'Nenhuma' se não houver" required><?= e($v['alergias']) ?></textarea></div>
      <div class="larga"><label for="comorbidades">Comorbidades *</label><textarea id="comorbidades" name="comorbidades" placeholder="Informe 'Nenhuma' se não houver" required><?= e($v['comorbidades']) ?></textarea></div>
      <div class="larga"><label for="observacoes">Observações *</label><textarea id="observacoes" name="observacoes" required><?= e($v['observacoes']) ?></textarea></div>
      <div><label for="risco_id">Grau de Risco *</label><select id="risco_id" name="risco_id" required><?= options($riscos, $v['risco_id']) ?></select></div>
    </div>
    <div class="botoes">
      <button class="btn sec" type="submit" name="acao" value="calcular" formnovalidate>Calcular IMC</button>
      <button class="btn" type="submit" name="acao" value="salvar">Salvar triagem e encaminhar para consulta</button>
      <a class="btn sec" href="<?= $self ?>">Voltar à fila</a>
    </div>
    <p class="dica">Enfermeiro(a) responsável: <b><?= e($u['nome']) ?></b> (registrado automaticamente).</p>
  </form>
</div>

