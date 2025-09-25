<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/Auth.php';

$auth = new Auth();
$result = $auth->logout();

header("Location: login.php");
exit();
?>