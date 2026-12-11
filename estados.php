<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/crud_aux.php';

crud_aux([
    'titulo' => 'Estados (UF)', 'codigo' => '', 'tabela' => 'estado',
    'campos' => [
        ['nome' => 'nome', 'rotulo' => 'Nome do Estado', 'tipo' => 'text', 'max' => 60],
    ],
    'lista_sql' => 'SELECT id, nome FROM estado',
    'colunas'   => ['nome' => 'Nome do Estado'],
    'busca_sql' => 'nome', 'ordem' => 'nome',
]);
