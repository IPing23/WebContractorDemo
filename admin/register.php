<?php
session_start();

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../db_connect.php';

$setup_error = '';
$setup_complete = false;
$error = '';
try {
    $conn->query(
        "CREATE TABLE IF NOT EXISTS admins (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(100) NOT NULL,
            password VARCHAR(255) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_admins_username (username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $result = $conn->query('SELECT COUNT(*) AS total FROM admins');
    $setup_complete = (int) $result->fetch_assoc()['total'] > 0;
} catch (mysqli_sql_exception $exception) {
    $setup_error = 'ตารางบัญชีแอดมินในฐานข้อมูลใช้งานไม่ได้ ต้องซ่อมหรือสร้างตารางใหม่ก่อน';
    $error = $setup_error;
}

if (!isset($_SESSION['setup_token'])) {
    $_SESSION['setup_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$setup_complete && $setup_error === '') {
    if (
        !isset($_POST['setup_token'])
        || !hash_equals($_SESSION['setup_token'], (string) $_POST['setup_token'])
    ) {
        $error = 'คำขอไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $password_confirmation = (string) ($_POST['password_confirmation'] ?? '');

        if ($username === '' || strlen($username) > 100) {
            $error = 'กรุณากรอก Username ไม่เกิน 100 ตัวอักษร';
        } elseif (strlen($password) < 12) {
            $error = 'รหัสผ่านต้องมีอย่างน้อย 12 ตัวอักษร';
        } elseif ($password !== $password_confirmation) {
            $error = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
        } else {
            $result = $conn->query('SELECT COUNT(*) AS total FROM admins');
            $setup_complete = (int) $result->fetch_assoc()['total'] > 0;

            if ($setup_complete) {
                $error = 'ตั้งค่าบัญชีแอดมินแล้ว กรุณาเข้าสู่ระบบ';
            } else {
                try {
                    $stmt = $conn->prepare(
                        'INSERT INTO admins (username, password) VALUES (?, ?)'
                    );
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt->bind_param('ss', $username, $password_hash);
                    $stmt->execute();
                    $stmt->close();

                    unset($_SESSION['setup_token']);
                    header('Location: login.php?setup=complete');
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    $error = $exception->getCode() === 1062
                        ? 'Username นี้ถูกใช้แล้ว กรุณาเลือกชื่ออื่น'
                        : 'สร้างบัญชีไม่สำเร็จ กรุณาตรวจสอบการเชื่อมต่อฐานข้อมูล';
                }
            }
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าบัญชีแอดมิน</title>
    <link rel="stylesheet" href="css/login_style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="background-aurora"></div>
    <main class="login-container">
        <h2><?= $setup_complete ? 'ตั้งค่าบัญชีแล้ว' : 'สร้างบัญชีแอดมิน' ?></h2>

        <?php if ($error !== ''): ?>
            <div class="message error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($setup_error !== ''): ?>
            <p>ยังไม่สามารถตั้งค่าบัญชีแอดมินได้ เนื่องจากตาราง admins ใน MySQL มีปัญหา</p>
        <?php elseif ($setup_complete): ?>
            <p>มีบัญชีแอดมินในระบบแล้ว กรุณาเข้าสู่ระบบด้วยบัญชีนั้น</p>
        <?php else: ?>
            <p>ตั้งค่าครั้งแรกได้เฉพาะจากเครื่องนี้ และจะปิดการสร้างบัญชีเมื่อมีแอดมินคนแรกแล้ว</p>
            <form method="POST" action="register.php">
                <input type="hidden" name="setup_token" value="<?= htmlspecialchars($_SESSION['setup_token'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="password">รหัสผ่าน (อย่างน้อย 12 ตัวอักษร)</label>
                    <input type="password" id="password" name="password" minlength="12" required>
                </div>
                <div class="form-group">
                    <label for="password_confirmation">ยืนยันรหัสผ่าน</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="12" required>
                </div>
                <button type="submit" class="btn-login">สร้างบัญชีแอดมิน</button>
            </form>
        <?php endif; ?>

        <div class="toggle-link"><a href="login.php">ไปหน้าเข้าสู่ระบบ</a></div>
    </main>
</body>
</html>
