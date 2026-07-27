<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: ' . dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/auth/login.php');
exit;
