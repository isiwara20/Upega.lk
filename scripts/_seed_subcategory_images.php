<?php
/**
 * Download and assign images for all subcategories missing images.
 */
require __DIR__ . '/../config/database.php';

$db = Database::getInstance();
if (!$db) {
    fwrite(STDERR, "DB connection failed\n");
    exit(1);
}

$uploadDir = __DIR__ . '/../assets/uploads/categories/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Free Unsplash product/lifestyle photos (direct CDN URLs)
$imageMap = [
    'cookware-non-stick-pans' => 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=900&h=900&q=80',
    'knives-cutting-boards' => 'https://images.unsplash.com/photo-1593618998160-e34014e67546?auto=format&fit=crop&w=900&h=900&q=80',
    'airtight-food-containers' => 'https://images.unsplash.com/photo-1604719312566-8912e9227c6a?auto=format&fit=crop&w=900&h=900&q=80',
    'storage-racks-organizers' => 'https://images.unsplash.com/photo-1595428774223-ef52624120d2?auto=format&fit=crop&w=900&h=900&q=80',
    'kettles-blenders' => 'https://images.unsplash.com/photo-1570222094114-d054a817e56b?auto=format&fit=crop&w=900&h=900&q=80',
    'home-appliances' => 'https://images.unsplash.com/photo-1574269909862-7e1d70bb8078?auto=format&fit=crop&w=900&h=900&q=80',
    'building-sets-rc-toys' => 'https://images.unsplash.com/photo-1587654780291-39c9404d746b?auto=format&fit=crop&w=900&h=900&q=80',
    'learning-board-games' => 'https://images.unsplash.com/photo-1606167668584-78701c57f13d?auto=format&fit=crop&w=900&h=900&q=80',
    'drinkware-pitchers' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=900&h=900&q=80',
    'glass-bakeware-mugs' => 'https://images.unsplash.com/photo-1578500494198-246f612d3b3d?auto=format&fit=crop&w=900&h=900&q=80',
    'dinner-sets-plates' => 'https://images.unsplash.com/photo-1578749556568-bc2c40e68b61?auto=format&fit=crop&w=900&h=900&q=80',
    'ceramic-mugs-pots' => 'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?auto=format&fit=crop&w=900&h=900&q=80',
];

function download_image(string $url, string $destPath): bool
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_USERAGENT => 'Upega.lk subcategory seeder',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $data = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($data === false || $code < 200 || $code >= 300 || strlen($data) < 1000) {
        fwrite(STDERR, "Download failed ({$code}): {$err}\n");
        return false;
    }

    return file_put_contents($destPath, $data) !== false;
}

$rows = $db->query('SELECT id, name, slug, image FROM subcategories ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$update = $db->prepare('UPDATE subcategories SET image = :image WHERE id = :id');

$ok = 0;
$fail = 0;

foreach ($rows as $row) {
    $slug = $row['slug'];
    $url = $imageMap[$slug] ?? null;
    if (!$url) {
        echo "SKIP (no mapped image): {$row['name']} ({$slug})\n";
        $fail++;
        continue;
    }

    $filename = 'upega_subcat_' . preg_replace('/[^a-z0-9\-]+/i', '-', $slug) . '.jpg';
    $abs = $uploadDir . $filename;
    $rel = 'assets/uploads/categories/' . $filename;

    echo "Downloading {$row['name']}...\n";
    if (!download_image($url, $abs)) {
        echo "  FAILED download\n";
        $fail++;
        continue;
    }

    $update->execute([':image' => $rel, ':id' => (int)$row['id']]);
    echo "  OK -> {$rel} (" . filesize($abs) . " bytes)\n";
    $ok++;
}

echo "\nDone. Updated: {$ok}, Failed/Skipped: {$fail}\n";
