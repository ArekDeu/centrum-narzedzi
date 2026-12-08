<?php
// Router dla wbudowanego serwera PHP (php -S), który ignoruje pliki .htaccess.
// Blokuje to samo co .htaccess na Apache: dane sesji i statystyki nie są dostępne z przeglądarki (NF-S3).

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$real = realpath($_SERVER['DOCUMENT_ROOT'] . $path); // Windows akceptuje też np. "STATS.JSON."

foreach ([$path, (string) $real] as $candidate) {
    $candidate = strtolower(str_replace('\\', '/', $candidate));
    if (preg_match('~stats\.json|/inwentaryzacja/+scans(/|$)|/\.ht~', $candidate)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo '403 – brak dostępu';
        return true;
    }
}

return false; // pozostałe pliki serwer obsługuje normalnie
