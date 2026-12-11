<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/pdf_simples.php';
$u   = exigir_login(['medico', 'enfermeiro']);
$pdo = db();


$aid = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT a.id, a.data_abertura, a.status,
        p.nome, p.cns, p.cpf, p.data_nascimento, p.genero, p.endereco, p.telefone, p.email, p.nome_mae,
        ec.descricao AS estado_civil, CONCAT(ci.nome,' - ',es.nome) AS naturalidade,
        t.temperatura, t.pressao_arterial, t.freq_cardiaca, t.freq_respiratoria, t.glicemia, t.peso, t.altura, t.imc,
        t.alergias, t.comorbidades, t.observacoes, t.data_triagem, r.descricao AS risco,
        CONCAT(fe.nome,' ',fe.sobrenome) AS enfermeiro, fe.numero_conselho AS enf_conselho,
        c.queixa_principal, c.relato_anamnese, c.cid, c.diagnostico, c.relato_diagnostico, c.medicamento,
        c.data_atendimento, c.horario_final,
        CONCAT(fm.nome,' ',fm.sobrenome) AS medico, fm.numero_conselho AS med_conselho
    FROM atendimento a
    JOIN paciente p ON p.id = a.paciente_id
    JOIN estado_civil ec ON ec.id = p.estado_civil_id
    JOIN cidade ci ON ci.id = p.naturalidade_id
    JOIN estado es ON es.id = ci.estado_id
    JOIN triagem t ON t.atendimento_id = a.id
    JOIN risco r ON r.id = t.risco_id
    JOIN funcionario fe ON fe.id = t.enfermeiro_id
    JOIN consulta c ON c.atendimento_id = a.id
    JOIN funcionario fm ON fm.id = c.medico_id
    WHERE a.id = ?");
$st->execute([$aid]);
$d = $st->fetch();
if (!$d) {
    http_response_code(404);
    exit('Atendimento não encontrado ou consulta ainda não finalizada.');
}

$n = fn($v, $c) => number_format((float)$v, $c, ',', '');

$pdf = new PdfSimples('SGA - ' . HOSPITAL . ' - Documento gerado em ' . date('d/m/Y H:i'));
$pdf->titulo(HOSPITAL, 14);
$pdf->texto_simples(HOSP_END . '  |  CNPJ: ' . HOSP_CNPJ);
$pdf->linha();
$pdf->titulo('RESUMO DO ATENDIMENTO Nº ' . $d['id'], 13);
$pdf->campo('Abertura do atendimento', fmt_datahora($d['data_abertura']));

$pdf->secao('DADOS DO PACIENTE');
$pdf->campo('Nome', $d['nome']);
$pdf->campo('CPF', fmt_cpf($d['cpf']));
$pdf->campo('Cartão Nacional de Saúde', $d['cns']);
$pdf->campo('Data de nascimento', fmt_data($d['data_nascimento']) . ' (' . idade($d['data_nascimento']) . ' anos)');
$pdf->campo('Gênero / Estado civil', $d['genero'] . ' / ' . $d['estado_civil']);
$pdf->campo('Naturalidade', $d['naturalidade']);
$pdf->campo('Nome da mãe', $d['nome_mae']);
$pdf->campo('Endereço', $d['endereco']);
$pdf->campo('Telefone / E-mail', $d['telefone'] . ' / ' . $d['email']);

$pdf->secao('TRIAGEM CLÍNICA - Grau de risco: ' . $d['risco']);
$pdf->campo('Temperatura', $n($d['temperatura'], 1) . ' °C');
$pdf->campo('Pressão arterial', $d['pressao_arterial'] . ' mmHg');
$pdf->campo('Frequência cardíaca', (int)$d['freq_cardiaca'] . ' bpm');
$pdf->campo('Frequência respiratória', (int)$d['freq_respiratoria'] . ' irpm');
$pdf->campo('Teste de glicemia', $n($d['glicemia'], 1) . ' mg/dL');
$pdf->campo('Peso / Altura / IMC', $n($d['peso'], 2) . ' kg / ' . $n($d['altura'], 2) . ' m / ' . $n($d['imc'], 2));
$pdf->campo('Alergias', $d['alergias']);
$pdf->campo('Comorbidades', $d['comorbidades']);
$pdf->campo('Observações', $d['observacoes']);
$pdf->campo('Enfermeiro(a) responsável', $d['enfermeiro'] . ' (' . $d['enf_conselho'] . ') em ' . fmt_datahora($d['data_triagem']));

$pdf->secao('CONSULTA MÉDICA');
$pdf->campo('Queixa principal', $d['queixa_principal']);
$pdf->campo('Relato de anamnese', $d['relato_anamnese']);
$pdf->campo('CID', $d['cid']);
$pdf->campo('Diagnóstico', $d['diagnostico']);
$pdf->campo('Relato do diagnóstico', $d['relato_diagnostico']);
$pdf->campo('Medicamento p/ tratamento', $d['medicamento']);
$pdf->campo('Data do atendimento', fmt_data($d['data_atendimento']));
$pdf->campo('Horário final', substr($d['horario_final'], 0, 5));
$pdf->espaco(25);
$pdf->campo('Médico(a) responsável', $d['medico'] . ' (' . $d['med_conselho'] . ')');

$saida = $pdf->saida();
$arq = 'atendimento_' . $d['id'] . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $arq . '"');
header('Content-Length: ' . strlen($saida));
header('Cache-Control: private, no-store');
echo $saida;
