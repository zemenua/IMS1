<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "1. PHP works<br>";
require 'config.php';
echo "2. Config & DB connected<br>";
require 'lang.php';
echo "3. Lang loaded<br>";
echo "4. Session User ID: " . ($_SESSION['user_id'] ?? 'NOT LOGGED IN') . "<br>";
?>
