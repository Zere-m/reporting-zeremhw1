<?php
session_start();

// check if visitors are logged in at all
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

//helper function to protect Super Admin pages
function requireSuperAdmin() {
    if ($_SESSION['role'] !== 'super_admin') {
        header("Location: 403.php"); 
        exit();
    }
}

// helper function to protect Analyst pages
function requireAnalystOrAdmin() {
    if ($_SESSION['role'] === 'viewer') {
        header("Location: 403.php");
        exit();
    }
}
?>
