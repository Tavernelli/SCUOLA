<?php
require '../../includes/api.php';
$dati = richiesta('POST');
$email = campo($dati, 'email', 150);
$scuola = campo($dati, 'scuola', 150);
$password = $dati['password'] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    errore('Email non valida');
}
if (
    !is_string($password) ||
    strlen($password) < 8 ||
    strlen($password) > 72 ||
    str_contains($password, "\0")
) {
    errore('Usa una password da 8 a 72 byte');
}

try {
    query('INSERT INTO docenti (email, password, scuola) VALUES (?, ?, ?)', [
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $scuola,
    ]);
} catch (PDOException $e) {
    if ($e->errorInfo[1] == 1062) {
        errore('Email già registrata', 409);
    }
    throw $e;
}
rispondi(['message' => 'Registrazione completata. Ora puoi accedere.'], 201);
