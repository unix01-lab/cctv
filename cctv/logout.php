<?php
require __DIR__ . '/inc/bootstrap.php';
if (!empty($_SESSION['uid'])) audit('logout');
$_SESSION = [];
session_destroy();
header('Location: ' . url('login.php'));
