<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

function rispondi($dati, $codice = 200) {
    http_response_code($codice);
    echo json_encode($dati);
    exit();
}

function errore($messaggio, $codice = 400) {
    rispondi(['message' => $messaggio], $codice);
}

set_exception_handler(function ($errore) {
    error_log($errore->getMessage());
    errore('Errore del server. Controlla configurazione e database.', 500);
});

function richiesta($metodo) {
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        errore('Metodo non consentito', 405);
    }
    if ($metodo === 'GET') {
        return $_GET;
    }

    $dati = json_decode(file_get_contents('php://input'), true);
    if (!is_array($dati)) {
        errore('JSON non valido');
    }
    return $dati;
}

function campo($dati, $nome, $max) {
    $valore = $dati[$nome] ?? '';
    if (!is_string($valore) || trim($valore) === '' || mb_strlen($valore) > $max) {
        errore("Controlla il campo $nome");
    }
    return trim($valore);
}

function idClasse($dati) {
    $id = filter_var($dati['id_classe'] ?? null, FILTER_VALIDATE_INT);
    if ($id < 1) {
        errore('ID classe non valido');
    }
    return $id;
}

$config = parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW);
$chiave = $config['JWT_SECRET'] ?? '';
if (strlen($chiave) < 32) {
    errore('Configura JWT_SECRET nel file .env', 500);
}

$dsn = "mysql:host={$config['DB_HOST']};port={$config['DB_PORT']};dbname={$config['DB_NAME']};charset=utf8mb4";
$db = new PDO($dsn, $config['DB_USER'], $config['DB_PASSWORD'], [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_FOUND_ROWS => true,
]);

// I valori dei parametri restano separati dalle istruzioni SQL.
function query($sql, $parametri) {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($parametri);
    return $stmt;
}
