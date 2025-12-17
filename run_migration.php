<?php
// Migration script to add missing columns
require_once 'config/database.php';

$conn = getDBConnection();

$queries = [
    "ALTER TABLE user_addresses ADD COLUMN kelurahan VARCHAR(100) DEFAULT '' AFTER kecamatan",
    "ALTER TABLE user_addresses ADD COLUMN label VARCHAR(50) DEFAULT 'Rumah' AFTER user_id",
    "ALTER TABLE user_addresses ADD COLUMN nama_penerima VARCHAR(100) DEFAULT '' AFTER label",
    "ALTER TABLE user_addresses ADD COLUMN no_telepon VARCHAR(20) DEFAULT '' AFTER nama_penerima",
    "ALTER TABLE user_addresses ADD COLUMN latitude DECIMAL(10, 8) DEFAULT NULL AFTER kode_pos",
    "ALTER TABLE user_addresses ADD COLUMN longitude DECIMAL(11, 8) DEFAULT NULL AFTER latitude"
];

echo "<h2>Running Migration...</h2>";

foreach ($queries as $sql) {
    $result = $conn->query($sql);
    if ($result) {
        echo "✓ Success: " . substr($sql, 0, 60) . "...<br>";
    } else {
        // Column might already exist
        if (strpos($conn->error, 'Duplicate column') !== false) {
            echo "~ Already exists: " . substr($sql, 0, 60) . "...<br>";
        } else {
            echo "✗ Error: " . $conn->error . "<br>";
        }
    }
}

echo "<h2>Verification</h2>";
$result = $conn->query("DESCRIBE user_addresses");
echo "<table border='1'><tr><th>Field</th><th>Type</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td></tr>";
}
echo "</table>";

echo "<br><a href='test_address.php'>Test INSERT →</a>";
