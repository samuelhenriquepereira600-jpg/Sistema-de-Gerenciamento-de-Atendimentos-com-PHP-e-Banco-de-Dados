<?php
declare(strict_types=1);

function crud_aux(array $c): void
{
    exigir_login(['administrador']);
    $pdo   = db();
    $id    = (int)($_GET['id'] ?? 0);
    $q     = trim((string)($_GET['q'] ?? ''));
    $erros = [];
    $vals  = [];
    $self  = basename($_SERVER['SCRIPT_NAME']);

    if ($id) {
        $st = $pdo->prepare("SELECT * FROM `{$c['tabela']}` WHERE id = ?");
        $st->execute([$id]);
        $reg = $st->fetch();
        if (!$reg) {
            flash_set('erro', 'Registro não encontrado.');
            redirect($self);
        }
        foreach ($c['campos'] as $f) {
            $vals[$f['nome']] = (string)$reg[$f['nome']];
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $id = (int)post('id');
        foreach ($c['campos'] as $f) {
            $v = post($f['nome']);
            $vals[$f['nome']] = $v;
            if ($v === '') {
                $erros[] = 'Informe: ' . $f['rotulo'] . '.';
            } elseif (($f['tipo'] ?? 'text') === 'select' && !isset($f['opcoes'][$v])) {
                $erros[] = 'Valor inválido em: ' . $f['rotulo'] . '.';
            } elseif (mb_strlen($v) > ($f['max'] ?? 100)) {
                $erros[] = $f['rotulo'] . ' excede ' . ($f['max'] ?? 100) . ' caracteres.';
            }
        }
        if (!$erros) {
            $cols = array_column($c['campos'], 'nome');
            try {
                if ($id) {
                    $set = implode(', ', array_map(fn($n) => "`$n` = :$n", $cols));
                    $st = $pdo->prepare("UPDATE `{$c['tabela']}` SET $set WHERE id = :id");
                    $st->execute($vals + ['id' => $id]);
                    flash_set('ok', 'Registro alterado com sucesso.');
                } else {
                    $ph = implode(', ', array_map(fn($n) => ":$n", $cols));
                    $st = $pdo->prepare("INSERT INTO `{$c['tabela']}` (`" . implode('`, `', $cols) . "`) VALUES ($ph)");
                    $st->execute($vals);
                    flash_set('ok', 'Registro incluído com sucesso.');
                }
                redirect($self);
            } catch (PDOException $e) {
                $erros[] = ($e->getCode() === '23000')
                    ? 'Já existe um registro com esses dados.'
                    : 'Erro ao gravar no banco de dados.';
            }
        }
    }

    $sql = $c['lista_sql'];
    $par = [];
    if ($q !== '') {
        $sql .= ' WHERE ' . $c['busca_sql'] . ' LIKE :q';
        $par['q'] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY ' . $c['ordem'];
    $st = $pdo->prepare($sql);
    $st->execute($par);
    $linhas = $st->fetchAll();

    page_header($c['titulo'], $c['codigo']);
    foreach ($erros as $er) {
        echo '<div class="alerta erro">' . e($er) . '</div>';
    }

    echo '<div class="cartao"><h2>' . ($id ? 'Alterar registro' : 'Incluir registro') . '</h2>'
       . '<form method="post" action="' . e($self) . '" autocomplete="off">' . csrf_field()
       . '<input type="hidden" name="id" value="' . $id . '"><div class="grade">';
    foreach ($c['campos'] as $f) {
        $v = $vals[$f['nome']] ?? '';
        echo '<div><label for="' . e($f['nome']) . '">' . e($f['rotulo']) . ' *</label>';
        if (($f['tipo'] ?? 'text') === 'select') {
            echo '<select id="' . e($f['nome']) . '" name="' . e($f['nome']) . '" required>'
               . options($f['opcoes'], $v) . '</select>';
        } else {
            echo '<input type="text" id="' . e($f['nome']) . '" name="' . e($f['nome'])
               . '" maxlength="' . (int)($f['max'] ?? 100) . '" value="' . e($v) . '" required>';
        }
        echo '</div>';
    }
    echo '</div><div class="botoes"><button class="btn" type="submit">' . ($id ? 'Salvar alteração' : 'Incluir') . '</button>';
    if ($id) {
        echo '<a class="btn sec" href="' . e($self) . '">Cancelar</a>';
    }
    echo '</div></form></div>';

    echo '<div class="cartao"><h2>Consulta e pesquisa</h2>'
       . '<form method="get" action="' . e($self) . '" class="busca"><div><label for="q">Pesquisar</label>'
       . '<input type="search" id="q" name="q" value="' . e($q) . '" placeholder="Digite parte do nome"></div>'
       . '<button class="btn" type="submit">Pesquisar</button>'
       . ($q !== '' ? '<a class="btn sec" href="' . e($self) . '">Limpar</a>' : '') . '</form><br>';
    echo '<table><thead><tr><th>#</th>';
    foreach ($c['colunas'] as $rot) {
        echo '<th>' . e($rot) . '</th>';
    }
    echo '<th>Ações</th></tr></thead><tbody>';
    if (!$linhas) {
        echo '<tr><td class="vazio" colspan="' . (count($c['colunas']) + 2) . '">Nenhum registro encontrado.</td></tr>';
    }
    foreach ($linhas as $l) {
        echo '<tr><td>' . (int)$l['id'] . '</td>';
        foreach ($c['colunas'] as $k => $rot) {
            echo '<td>' . e($l[$k]) . '</td>';
        }
        echo '<td class="acoes"><a class="btn sec peq" href="' . e($self) . '?id=' . (int)$l['id'] . '">Alterar</a></td></tr>';
    }
    echo '</tbody></table></div>';
}
