<?php
define('BASE_PATH', __DIR__ . '/');
define('FPDF_FONTPATH', BASE_PATH . 'font/');
define('APP_NAME', 'Hospital Management System');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'Africa/Addis_Ababa');
date_default_timezone_set(APP_TIMEZONE);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
