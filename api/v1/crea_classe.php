<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$id = docente()['id_docente'];

$nome = campo($dati, 'nome_classe', 50);
query('INSERT INTO classi (nome_classe, id_docente) VALUES (?, ?)', [$nome, $id]);
rispondi(['message' => 'Classe creata'], 201);
