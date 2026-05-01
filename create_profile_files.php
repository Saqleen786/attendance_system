<?php
$files = [
    'profile.php' => 'profile.php',
    'edit_profile.php' => 'edit_profile.php', 
    'change_password.php' => 'change_password.php',
    'settings.php' => 'settings.php'
];

foreach($files as $filename => $desc) {
    $path = __DIR__ . '/' . $filename;
    if(file_exists($path)) {
        echo "✓ $filename already exists<br>";
    } else {
        echo "✗ $filename is MISSING! Please create it manually.<br>";
    }
}
?>