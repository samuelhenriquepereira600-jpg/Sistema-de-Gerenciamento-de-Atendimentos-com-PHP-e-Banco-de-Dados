<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/crud_aux.php';

crud_aux([
    'titulo' => 'Cargos', 'codigo' => '', 'tabela' => 'cargo',
    'campos' => [
        ['nome' => 'nome', 'rotulo' => 'Nome do Cargo', 'tipo' => 'text', 'max' => 80],
        ['nome' => 'perfil', 'rotulo' => 'Perfil de acesso no sistema', 'tipo' => 'select',
         'opcoes' => [
             'administrador' => 'Administrador', 'recepcionista' => 'Recepcionista',
             'enfermeiro' => 'Enfermeiro(a)', 'medico' => 'Médico(a)']],
    ],
    'lista_sql' => 'SELECT id, nome, perfil FROM cargo',
    'colunas'   => ['nome' => 'Nome do Cargo', 'perfil' => 'Perfil de acesso'],
    'busca_sql' => 'nome', 'ordem' => 'nome',
]);
