<?php
session_start();
session_destroy();
header("Location: login.php"); // Root level
exit;
