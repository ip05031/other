<?php
// api/solicitudes.php
declare(strict_types=1);

date_default_timezone_set('America/El_Salvador');

header('Content-Type: application/json; charset=utf-8');
// Si sirves desde otro origen, podrías habilitar CORS controlado:
// header('Access-Control-Allow-Origin: https://tudominio');
// header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
// header('Access-Control-Allow-Headers: Content-Type');
// if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

const DATA_DIR  = __DIR__ . '/../data';
const DATA_FILE = DATA_DIR . '/solicitudes.json';

ensureStorage();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $items = loadItems();
        echo json_encode(['ok' => true, 'data' => $items], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = file_get_contents('php://input');
        $payload = json_decode($body, true);

        if (!is_array($payload)) {
            fail('JSON inválido.');
        }

        $titulo      = trim((string)($payload['titulo'] ?? ''));
        $tipo        = trim((string)($payload['tipo'] ?? ''));
        $descripcion = trim((string)($payload['descripcion'] ?? ''));
        $criterios   = trim((string)($payload['criterios'] ?? ''));
        $asignado    = trim((string)($payload['asignado'] ?? ''));
        $celula      = trim((string)($payload['celula'] ?? ''));

        // Validación server-side
        if ($titulo === '' || $tipo === '' || $descripcion === '' || $criterios === '' || $asignado === '' || $celula === '') {
            fail('Campos requeridos faltantes.');
        }

        $items = loadItems();
        $newId = makeId(count($items));
        $nowIso = date('c');

        // MODELO JSON (dominio)
        $record = [
            "id"                 => $newId,
            "title"              => $titulo,
            "requestType"        => $tipo,
            "description"        => $descripcion,
            "acceptanceCriteria" => $criterios,
            "createdAt"          => $nowIso,
            "assignedTo"         => $asignado,
            "squad"              => $celula,
            "status"             => "open"
        ];

        $items[] = $record;
        saveItems($items);

        echo json_encode(['ok' => true, 'data' => $record], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok'=>false,'error'=>'Método no permitido']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Error del servidor: '.$e->getMessage()]);
}

// ---------- helpers ----------
function ensureStorage(): void {
    if (!is_dir(DATA_DIR)) {
        @mkdir(DATA_DIR, 0775, true);
    }
    if (!file_exists(DATA_FILE)) {
        file_put_contents(DATA_FILE, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
function loadItems(): array {
    $raw = @file_get_contents(DATA_FILE);
    $arr = $raw ? json_decode($raw, true) : [];
    return is_array($arr) ? $arr : [];
}
function saveItems(array $items): void {
    $json = json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $fp = fopen(DATA_FILE, 'c+');
    if (!$fp) fail('No se pudo abrir el archivo de datos.');
    if (!flock($fp, LOCK_EX)) { fclose($fp); fail('No se pudo bloquear el archivo.'); }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}
function makeId(int $count): string {
    return 'REQ-' . date('Ymd') . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);
}
function fail(string $msg): void {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>$msg], JSON_UNESCAPED_UNICODE);
    exit;
}
