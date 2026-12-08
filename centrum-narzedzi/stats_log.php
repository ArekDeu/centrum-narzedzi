<?php
// Wspólny zapis zdarzeń statystyk (odwiedziny i kliknięcia) do stats.json.
// Najnowsze zdarzenie jest na początku listy. Cały cykl odczyt-zmiana-zapis odbywa się
// pod jedną blokadą, więc równoległe wejścia nie gubią wpisów.

const STATS_FILE = __DIR__ . '/stats.json';

function log_stat(array $entry): void
{
    $handle = @fopen(STATS_FILE, 'c+'); // @ - bez ostrzeżenia PHP na stronie, gdy pliku nie da się zapisać
    if (!$handle) {
        return; // brak możliwości zapisu nie może blokować działania strony (NF-R6)
    }
    if (flock($handle, LOCK_EX)) {
        $logs = json_decode((string) stream_get_contents($handle), true);
        if (!is_array($logs)) {
            $logs = [];
        }
        array_unshift($logs, $entry);
        $json = json_encode($logs, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json !== false) {
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $json);
            fflush($handle);
        }
        flock($handle, LOCK_UN);
    }
    fclose($handle);
}
