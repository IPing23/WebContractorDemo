<?php
// backend/logout.php
session_start();

// ลบ session ทั้งหมด
session_unset();
session_destroy();

// เด้งกลับไปหน้า login
header("Location: login.php");
exit;
?>