<?php
// Rejestruje kliknięcie kafla narzędzia na stronie głównej (wywoływane z index.php przez sendBeacon).
require __DIR__ . '/stats_log.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}

$data = json_decode((string) file_get_contents('php://input', false, null, 0, 4096), true);
if (!is_array($data)) {
    http_response_code(400);
    exit;
}

// Wartości pochodzą od klienta - ograniczamy długość, żeby nie rozdmuchać pliku statystyk.
$limit = static function ($value): string {
    $value = (string) $value;
    return function_exists('mb_substr') ? mb_substr($value, 0, 200) : substr($value, 0, 200);
};

log_stat([
    'type'        => 'click',
    'page'        => 'Strona Główna',
    'target_name' => $limit($data['target_name'] ?? ''),
    'target_url'  => $limit($data['target_url'] ?? ''),
    'timestamp'   => date('Y-m-d H:i:s'),
    'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? '',
    'user_agent'  => $limit($_SERVER['HTTP_USER_AGENT'] ?? ''),
]);

http_response_code(204);
