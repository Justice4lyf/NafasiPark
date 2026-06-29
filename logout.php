<?php
require_once __DIR__ . '/php/functions.php';
$_SESSION = [];
session_destroy();
redirect('login.php');
