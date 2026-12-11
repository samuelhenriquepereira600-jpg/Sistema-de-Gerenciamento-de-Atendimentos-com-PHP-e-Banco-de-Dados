<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/crud_aux.php';

crud_aux([
    'titulo' => 'Estado Civil', 'codigo' => '', 'tabela' => 'estado_civil',
    'campos' => [
        ['nome' => 'descricao', 'rotulo' => 'Descrição do Estado Civil', 'tipo' => 'text', 'max' => 60],
    ],
    'lista_sql' => 'SELECT id, descricao FROM estado_civil',
    'colunas'   => ['descricao' => 'Descrição do Estado Civil'],
    'busca_sql' => 'descricao', 'ordem' => 'descricao',
]);
