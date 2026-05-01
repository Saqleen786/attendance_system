<?php
// Run this once to create the admin file
$content = '<?php
require_once "../config/database.php";
session_start();
echo "<h1>Admin file created successfully!</h1>";
?>';
file_put_contents('admin/test_create.php', $content);
echo "File created: admin/test_create.php<br>";
echo "<a href='admin/test_create.php'>Click here to test</a>";
?>