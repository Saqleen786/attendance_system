<?php
// check_files.php - Run this to see what files exist
echo "<h2>File Structure Check</h2>";
echo "<pre>";

echo "Current directory: " . __DIR__ . "\n\n";

// Check main directory
echo "=== Files in main directory ===\n";
$main_files = scandir(__DIR__);
foreach($main_files as $file) {
    if($file != '.' && $file != '..') {
        echo $file . "\n";
    }
}

echo "\n=== Checking admin folder ===\n";
$admin_path = __DIR__ . '/admin';
if(is_dir($admin_path)) {
    echo "Admin folder exists!\n";
    $admin_files = scandir($admin_path);
    echo "Files in admin folder:\n";
    foreach($admin_files as $file) {
        if($file != '.' && $file != '..') {
            echo "  - " . $file . "\n";
        }
    }
} else {
    echo "Admin folder does NOT exist!\n";
    echo "Creating admin folder...\n";
    mkdir($admin_path, 0777, true);
    echo "Admin folder created!\n";
}

echo "\n=== Checking includes folder ===\n";
$includes_path = __DIR__ . '/includes';
if(is_dir($includes_path)) {
    echo "Includes folder exists!\n";
    $includes_files = scandir($includes_path);
    echo "Files in includes folder:\n";
    foreach($includes_files as $file) {
        if($file != '.' && $file != '..') {
            echo "  - " . $file . "\n";
        }
    }
} else {
    echo "Includes folder does NOT exist!\n";
}

echo "</pre>";
?>