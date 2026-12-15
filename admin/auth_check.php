<?php
// backend/auth_check.php
session_start();

// ถ้าไม่มี session 'admin_id' (ยังไม่ login)
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    
    // ให้เด้งกลับไปหน้า login
    header("Location: login.php");
    exit;
}
?>