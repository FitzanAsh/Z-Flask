<?php
// Debug script to test address API
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h2>1. Database Connection Test</h2>";
$conn = getDBConnection();
if ($conn) {
    echo "✓ Connected to database<br>";
} else {
    echo "✗ Connection failed<br>";
    exit;
}

echo "<h2>2. Table Structure</h2>";
$result = $conn->query("DESCRIBE user_addresses");
if ($result) {
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "Error: " . $conn->error;
}

echo "<h2>3. Test INSERT</h2>";
$stmt = $conn->prepare("INSERT INTO user_addresses 
    (user_id, label, nama_penerima, no_telepon, alamat, provinsi, kota, kecamatan, kelurahan, kode_pos, catatan, is_primary, latitude, longitude) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    echo "Prepare failed: " . $conn->error . "<br>";
} else {
    $user_id = 1;
    $label = 'Test';
    $nama = 'Test User';
    $phone = '08123456';
    $alamat = 'Jl Test';
    $provinsi = 'Sumatera Utara';
    $kota = 'Medan';
    $kecamatan = 'Medan Baru';
    $kelurahan = 'Babura';
    $kode_pos = '20153';
    $catatan = '';
    $is_primary = 1;
    $lat = null;
    $lng = null;
    
    $stmt->bind_param("issssssssssidd", $user_id, $label, $nama, $phone, $alamat, $provinsi, $kota, $kecamatan, $kelurahan, $kode_pos, $catatan, $is_primary, $lat, $lng);
    
    if ($stmt->execute()) {
        echo "✓ Insert successful! ID: " . $conn->insert_id;
    } else {
        echo "✗ Insert failed: " . $stmt->error;
    }
}
