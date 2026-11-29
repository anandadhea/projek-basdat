<?php
session_start();

$role = $SESSION['role'] ?? null;

$_SESSION = [];
session_destroy();

if ($role === 'admin') {
    header("Location: ../admin/login.php");
} else {
    header("Location: login.php");
}

exit;