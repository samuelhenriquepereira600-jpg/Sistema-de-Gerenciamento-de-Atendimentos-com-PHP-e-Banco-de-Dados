<?php
require __DIR__ . '/includes/init.php';
$u   = exigir_login();
$pdo = db();

function contar(string $sql): int
{
    return (int)db()->query($sql)->fetchColumn();
}

page_header('Painel Inicial');
echo '<div class="cartao"><h2>Bem-vindo(a), ' . e($u['nome']) . '</h2>
<h3>Tenho um bom trabalho e um excelente dia.</h3></div>';

echo '<div class="indice">';
switch ($u['perfil']) {
    case 'administrador':
        $cards = [
            ['Funcionários ativos', contar("SELECT COUNT(*) FROM funcionario WHERE status='Ativo'"), 'funcionarios.php'],
            ['Funcionários inativos', contar("SELECT COUNT(*) FROM funcionario WHERE status='Inativo'"), 'funcionarios.php'],
            ['Cargos', contar('SELECT COUNT(*) FROM cargo'), 'cargos.php'],
            ['Cidades', contar('SELECT COUNT(*) FROM cidade'), 'cidades.php'],
        ];
        break;
    case 'recepcionista':
        $cards = [
            ['Pacientes cadastrados', contar('SELECT COUNT(*) FROM paciente'), 'pacientes.php'],
            ['Aguardando triagem', contar("SELECT COUNT(*) FROM atendimento WHERE status='aguardando_triagem'"), 'atendimentos.php'],
            ['Aguardando consulta', contar("SELECT COUNT(*) FROM atendimento WHERE status='aguardando_consulta'"), 'atendimentos.php'],
        ];
        break;
    case 'enfermeiro':
        $cards = [
            ['Aguardando triagem', contar("SELECT COUNT(*) FROM atendimento WHERE status='aguardando_triagem'"), 'triagem.php'],
            ['Aguardando consulta', contar("SELECT COUNT(*) FROM atendimento WHERE status='aguardando_consulta'"), 'historico.php'],
        ];
        break;
    default:
        $cards = [
            ['Aguardando consulta', contar("SELECT COUNT(*) FROM atendimento WHERE status='aguardando_consulta'"), 'consulta.php'],
            ['Finalizados hoje', contar("SELECT COUNT(*) FROM consulta WHERE data_atendimento = CURDATE()"), 'historico.php'],
        ];
}
foreach ($cards as [$rot, $n, $href]) {
    echo '<a class="cartao" style="text-decoration:none;color:inherit" href="' . e($href) . '"><div class="num">'
       . $n . '</div>' . e($rot) . '</a>';
}
echo '</div>';