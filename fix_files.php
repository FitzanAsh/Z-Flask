<?php
// Truncate files to remove orphan old modal code
$files = [
    'product-detail.php' => 750,
    'produk.php' => 606
];

foreach ($files as $file => $lines) {
    $content = file($file);
    $truncated = array_slice($content, 0, $lines);
    file_put_contents($file, implode('', $truncated));
    echo "Truncated $file to $lines lines\n";
}

// Add include statement to produk.php if not already there
$produk = file_get_contents('produk.php');
if (strpos($produk, 'login-modal.php') === false) {
    // Find position of </body>
    $produk = str_replace('</body>', "<?php if (!isset(\$_SESSION['user_id']) && !isset(\$_SESSION['admin_id'])) include 'includes/login-modal.php'; ?>\n\n</body>", $produk);
    file_put_contents('produk.php', $produk);
    echo "Added include to produk.php\n";
}

echo "Done!\n";
