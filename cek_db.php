<?php
require_once 'config/koneksi.php';
echo "<h2>Diagnostik Lengkap - Tiket Wisata</h2><pre style='font-family:monospace;font-size:13px;'>";

$tables = $conn->query("SHOW TABLES");
$tableNames = [];
while ($t = $tables->fetch_row()) {
    $tableNames[] = $t[0];
}

foreach ($tableNames as $tblName) {
    echo "\n========== TABEL: $tblName ==========\n";
    $cols = $conn->query("DESCRIBE `$tblName`");
    if ($cols) {
        echo "Kolom:\n";
        while ($c = $cols->fetch_assoc()) {
            echo "  [{$c['Field']}] {$c['Type']} | Null:{$c['Null']} | Key:{$c['Key']} | Default:{$c['Default']}\n";
        }
    }
    $rows = $conn->query("SELECT * FROM `$tblName` LIMIT 3");
    if ($rows && $rows->num_rows > 0) {
        echo "Data (maks 3 baris):\n";
        while ($r = $rows->fetch_assoc()) {
            echo "  " . json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
        }
    } else {
        echo "  (Tabel kosong)\n";
    }
}

echo "\n</pre>";
?>
