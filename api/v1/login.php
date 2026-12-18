<?php
require '../../includes/auth.php';
$dati = richiesta('POST');
$email = campo($dati, 'email', 150);
$password = $dati['password'] ?? '';
$utente = query('SELECT id_master, password FROM master WHERE email = ?', [$email])->fetch();
if (!$utente || !is_string($password) || !password_verify($password, $utente['password'])) {
    errore('Email o password errata', 401);
}

$id = $utente['id_master'];
$token = creaToken($id);
query('UPDATE master SET token = ? WHERE id_master = ?', [hash('sha256', $token), $id]);
rispondi(['token' => $token]);
