<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$email = campo($dati, 'email', 150);
$password = $dati['password'] ?? '';
$utente = query('SELECT id_docente, password FROM docenti WHERE email = ?', [$email])->fetch();
if (!$utente || !is_string($password) || !password_verify($password, $utente['password'])) {
    errore('Email o password errata', 401);
}

$id = $utente['id_docente'];
$token = creaToken($id);
query('UPDATE docenti SET token = ? WHERE id_docente = ?', [hash('sha256', $token), $id]);
rispondi(['token' => $token]);
