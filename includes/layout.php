<?php
declare(strict_types=1);

/**
 * NF002 - Interface amigável:
 *  - idioma português, fontes Verdana/Arial (10 e 12 pt)
 *  - fundo cinza com logotipo da empresa Hórus
 *  - menu fixo à esquerda (fonte 12, preta)
 */
function menu_itens(string $perfil): array
{
    $m = [['index.php', 'Início']];
    switch ($perfil) {
        case 'administrador':
            $m[] = ['funcionarios.php',  'Funcionários'];
            $m[] = ['cargos.php',        'Cargos'];
            $m[] = ['riscos.php',        'Riscos'];
            $m[] = ['estado_civil.php',  'Estado Civil'];
            $m[] = ['estados.php',       'Estados (UF)'];
            $m[] = ['cidades.php',       'Cidades'];
            break;
        case 'recepcionista':
            $m[] = ['pacientes.php',     'Pacientes'];
            $m[] = ['atendimentos.php',  'Atendimentos'];
            break;
        case 'enfermeiro':
            $m[] = ['triagem.php',       'Triagem'];
            $m[] = ['historico.php',     'Histórico do Paciente'];
            break;
        case 'medico':
            $m[] = ['consulta.php',      'Consultas'];
            $m[] = ['historico.php',     'Histórico do Paciente'];
            break;
    }
    return $m;
}

/**
 * Avatar do menu: foto de perfil do funcionário logado ou o desenho padrão.
 */
function avatar_html(array $u): string
{
    // a sessão guarda só id/nome/perfil/cargo: busca a foto atual no banco
    $foto = null;
    if (!empty($u['id'])) {
        $st = db()->prepare('SELECT foto FROM funcionario WHERE id = ?');
        $st->execute([(int)$u['id']]);
        $foto = $st->fetchColumn() ?: null;
    }
    if ($foto) {
        return '<img class="avatar-menu" src="' . e($foto) . '" alt="Foto de ' . e($u['nome']) . '">';
    }
    return '<span class="avatar-menu avatar-padrao" aria-hidden="true"></span>';
}

function page_header(string $titulo, string $codigo = ''): void
{
    $u    = usuario();
    $atual = basename($_SERVER['SCRIPT_NAME'] ?? '');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">';
    if ($u) {
        echo '<meta http-equiv="refresh" content="' . SESSAO_TIMEOUT . ';url=logout.php?motivo=inatividade">';
    }
    echo '<title>Hospital e Maternidade Antonina Aderaldo Castelo</title>'
       . '<link rel="stylesheet" href="assets/style.css"></head><body class="' . ($u ? 'logado' : 'deslogado') . '">';

    if ($u) {
        echo '<nav class="menu"><div class="menu-logo"><img src="assets/logo-hospital.png" alt="Logo do Hospital e Maternidade Antonina Aderaldo Castelo"></div>'
           . '<div class="menu-user">' . avatar_html($u)
           . '<b>' . e($u['nome']) . '</b><br>' . e($u['cargo']) . '</div><ul>';
        foreach (menu_itens($u['perfil']) as [$href, $rot]) {
            $c = $href === $atual ? ' class="ativo"' : '';
            echo '<li><a' . $c . ' href="' . e($href) . '">' . e($rot) . '</a></li>';
        }
        echo '<li><a class="sair" href="logout.php">Sair</a></li></ul></nav>';
    }

    echo '<main class="conteudo">'
       . '<header class="topo"><h1>' . e($titulo) . '</h1>'
       . ($codigo ? '<span class="selo">' . e($codigo) . '</span>' : '')
       . '</header>' . flash_show();
}