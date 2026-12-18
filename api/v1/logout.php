<?php
require '../../includes/auth.php';
richiesta('POST');
$utente = docente();
query('UPDATE docenti SET token = NULL WHERE id_docente = ? AND token = ?', [
    $utente['id_docente'],
    $utente['token'],
]);
rispondi(['message' => 'Accesso terminato']);
