<?php
require '../../includes/auth.php';
richiesta('POST');
$utente = docente();
query('UPDATE master SET token = NULL WHERE id_master = ? AND token = ?',
    [$utente['id_master'], $utente['token']]);
rispondi(['message' => 'Accesso terminato']);
