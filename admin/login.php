<?php
// backend/login.php
session_start(); // เริ่ม session
include '../db_connect.php';
$error = '';

// ถ้า login อยู่แล้ว ให้เด้งไปหน้า index
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty($_POST['username']) || empty($_POST['password'])) {
        $error = 'กรุณากรอก Username และ Password';
    } else {
        $username = $_POST['username'];
        $password = $_POST['password'];

        // ค้นหา user จาก username
        $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $admin = $result->fetch_assoc();
            
            // ตรวจสอบรหัสผ่านที่ hash ไว้
            if (password_verify($password, $admin['password'])) {
                // รหัสผ่านถูกต้อง!
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                
                // ส่งไปหน้า Dashboard
                header("Location: index.php");
                exit;
            } else {
                $error = 'Username หรือ Password ไม่ถูกต้อง';
            }
        } else {
            $error = 'Username หรือ Password ไม่ถูกต้อง';
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="css/login_style.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="background-aurora"></div>
    <div class="login-container">
        <h2>Admin Login</h2>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-login">Login</button>
        </form>
        
    </div>
</body>
</html>