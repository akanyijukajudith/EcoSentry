<?php
include 'db.php';
$_SESSION = [];
session_destroy();
header('Location: admin-login.php');
exit;
