<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$id = docente()['id_master'];

$nome = campo($dati, 'nome_classe', 50);
query('INSERT INTO gruppoClasse (nome_classe, fk_master) VALUES (?, ?)', [$nome, $id]);
rispondi(['message' => 'Classe creata'], 201);
