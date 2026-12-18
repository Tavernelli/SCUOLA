<?php
require '../../includes/scuole.php';
header('Content-Type: application/json; charset=utf-8');
$ricerca = $_GET['search'] ?? '';
$risultati = [];
if (is_string($ricerca) && mb_strlen(trim($ricerca)) >= 3) {
    foreach (file(elencoScuole(), FILE_IGNORE_NEW_LINES) as $nome) {
        if (mb_stripos($nome, $ricerca) !== false) {
            $risultati[] = $nome;
        }
        if (count($risultati) === 10) {
            break;
        }
    }
}
echo json_encode(['scuole' => $risultati]);
