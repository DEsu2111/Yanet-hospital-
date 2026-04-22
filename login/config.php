<?php
// config.php
define('ROOT_PATH', dirname(__DIR__));
define('DB_PATH', ROOT_PATH . '/db_connect.php');
?>

Then in your files:
<?php
require_once __DIR__ . '/../config.php';
require_once DB_PATH;
?>