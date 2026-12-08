<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$scanDir = __DIR__ . '/scans/';
if (!is_dir($scanDir)) {
    mkdir($scanDir, 0775, true);
}
// Dane sesji (skany, podpisy) nie mogą być pobierane przez przeglądarkę (NF-S3).
// Jeśli katalog powstał bez pliku .htaccess, odtwarzamy go.
$scanHtaccess = $scanDir . '.htaccess';
if (!file_exists($scanHtaccess)) {
    @file_put_contents($scanHtaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
}

$action = $_REQUEST['action'] ?? null;
$session = $_REQUEST['session'] ?? null;

if (!$session || !ctype_digit($session)) {
    echo json_encode(['error' => 'Brak lub niepoprawny format kodu sesji.']);
    exit;
}

$sessionConnectionFile = $scanDir . $session . '_conn.flag'; 
$sessionScanFile = $scanDir . $session . '.txt';             
$sessionSignatureFile1 = $scanDir . $session . '_sig1.txt';    
$sessionSignatureFile2 = $scanDir . $session . '_sig2.txt';    

switch ($action) {
    case 'create_session':
        touch($sessionConnectionFile); 
        echo json_encode(['status' => 'session_created', 'sessionCode' => $session]);
        break;

    case 'join_session':
        if (file_exists($sessionConnectionFile)) {
            echo json_encode(['status' => 'ok', 'message' => 'Połączono pomyślnie.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Sesja o podanym kodzie nie istnieje.']);
        }
        break;

    case 'save_scan':
        $code = trim($_POST['code'] ?? '');
        if ($code === '') {
            echo json_encode(['status' => 'error', 'message' => 'Brak kodu do zapisania.']);
        } elseif (!file_exists($sessionConnectionFile)) {
            echo json_encode(['status' => 'error', 'message' => 'Sesja o podanym kodzie nie istnieje lub wygasła.']);
        } else {
            // Kod jest jedną linią pliku - usuwamy znaki nowej linii, żeby jeden skan nie rozpadł się na kilka.
            $code = str_replace(["\r", "\n"], ' ', $code);
            file_put_contents($sessionScanFile, $code . PHP_EOL, FILE_APPEND | LOCK_EX);
            echo json_encode(['status' => 'ok']);
        }
        break;

    case 'get_scans':
        if (!file_exists($sessionScanFile)) {
            echo json_encode([]);
            break;
        }
        // Odczyt i wyczyszczenie pliku pod jedną blokadą: skan zapisany w międzyczasie
        // (save_scan też używa LOCK_EX) nie może zniknąć między odczytem a zerowaniem.
        $handle = fopen($sessionScanFile, 'c+');
        if (!$handle) {
            echo json_encode([]);
            break;
        }
        flock($handle, LOCK_EX);
        $scans = stream_get_contents($handle);
        ftruncate($handle, 0);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        // strlen zamiast domyślnego filtra, żeby kod "0" nie został odrzucony jako pusty.
        echo json_encode(array_values(array_filter(explode(PHP_EOL, $scans), 'strlen')));
        break;
        
    case 'save_signatures':
        $sig1 = $_POST['signature1'] ?? null;
        $sig2 = $_POST['signature2'] ?? null;
        if ($sig1 && $sig2 && file_exists($sessionConnectionFile)) {
            file_put_contents($sessionSignatureFile1, $sig1);
            file_put_contents($sessionSignatureFile2, $sig2);
            echo json_encode(['status' => 'signatures_saved']);
        } else {
            echo json_encode(['error' => 'Brak danych podpisu lub sesja nieaktywna.']);
        }
        break;

    case 'get_signatures':
        if (file_exists($sessionSignatureFile1) && file_exists($sessionSignatureFile2)) {
            $sig1 = file_get_contents($sessionSignatureFile1);
            $sig2 = file_get_contents($sessionSignatureFile2);
            unlink($sessionSignatureFile1);
            unlink($sessionSignatureFile2);
            echo json_encode(['status' => 'ok', 'signature1' => $sig1, 'signature2' => $sig2]);
        } else {
            echo json_encode(['status' => 'waiting']);
        }
        break;

    default:
        echo json_encode(['error' => 'Nieznana akcja.']);
        break;
}

if (rand(1, 20) === 1) {
    foreach (glob($scanDir . "*") as $file) {
        if (filemtime($file) < time() - 7200) {
            unlink($file);
        }
    }
}
?>