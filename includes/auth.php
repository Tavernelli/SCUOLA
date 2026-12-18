<?php
require_once __DIR__ . '/api.php';

function base64url($testo) {
    return rtrim(strtr(base64_encode($testo), '+/', '-_'), '=');
}

function intestazione() {
    return base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
}

function firma($testo) {
    global $chiave;
    return base64url(hash_hmac('sha256', $testo, $chiave, true));
}

function creaToken($id) {
    $dati = [
        'sub' => (string) $id,
        'iat' => time(),
        'exp' => time() + 3600,
        'jti' => bin2hex(random_bytes(16))
    ];
    $testo = intestazione() . '.' . base64url(json_encode($dati));
    return $testo . '.' . firma($testo);
}

function docente() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($header, 'Bearer ')) errore('Accedi per continuare', 401);

    $token = substr($header, 7);
    $parti = explode('.', $token);
    if (count($parti) !== 3) errore('Token non valido', 401);
    [$tipo, $payload, $firma] = $parti;
    if ($tipo !== intestazione() || !hash_equals(firma("$tipo.$payload"), $firma)) {
        errore('Firma non valida', 401);
    }

    $dati = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
    if (($dati['exp'] ?? 0) <= time()) errore('Accesso scaduto', 401);

    // Il database permette di revocare il token anche prima della scadenza.
    $utente = query('SELECT id_docente, token FROM docenti WHERE id_docente = ?', [$dati['sub']])->fetch();
    if (!$utente || !hash_equals((string) $utente['token'], hash('sha256', $token))) {
        errore('Accesso revocato', 401);
    }
    return $utente;
}
