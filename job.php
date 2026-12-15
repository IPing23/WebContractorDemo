<?php
// รวมไฟล์เชื่อมต่อฐานข้อมูล (MySQLi)
require_once 'db_connect.php'; // ไฟล์นี้จะสร้างตัวแปร $conn

// ====== ดึงข้อมูลจากแต่ละตาราง (เปลี่ยนเป็น MySQLi) ======

// 1️⃣ รูปภาพทั้งหมด
$result = $conn->query("SELECT * FROM job_image");
$images = [];
while ($row = $result->fetch_assoc()) { // เปลี่ยนจาก fetch() เป็น fetch_assoc()
    $images[$row['section_name']] = $row;
}

// 2️⃣ ข้อความแนะนำ
$result = $conn->query("SELECT * FROM job_intro LIMIT 1");
$intro = $result->fetch_assoc(); // เปลี่ยนจาก fetch() เป็น fetch_assoc()

// 3️⃣ ปุ่ม CTA
$result = $conn->query("SELECT * FROM job_cta LIMIT 1");
$cta = $result->fetch_assoc(); // เปลี่ยนจาก fetch() เป็น fetch_assoc()

// 4️⃣ ข้อมูลงาน
$result = $conn->query("SELECT * FROM job_positions ORDER BY id ASC");
$jobs = $result->fetch_all(MYSQLI_ASSOC); // เปลี่ยนจาก fetchAll() เป็น fetch_all(MYSQLI_ASSOC)

// 5️⃣ ข้อมูลติดต่อ
$result = $conn->query("SELECT * FROM job_contact LIMIT 1");
$contact = $result->fetch_assoc(); // เปลี่ยนจาก fetch() เป็น fetch_assoc()
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped:wght@400;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="css/job.css">
    <title>CAREERS</title>
</head>

<body>
<?php include 'header.php'?>
    <section class="headtitle">
        <div class="head-img">
            <img src="<?= $images['header']['file_path'] ?? 'image/Rectangle5(1).png'; ?>"
                alt="<?= htmlspecialchars($images['header']['alt_text'] ?? 'header image'); ?>" class="head-image">
            <div class="box-head">
                <div class="head-text">CAREERS</div>
            </div>
        </div>
    </section>

    <main class="career-content">
        <div class="intro-text">
            <p><?= nl2br(htmlspecialchars($intro['content'] ?? '')); ?></p>
        </div>

        <div class="cta-button-container">
            <a href="<?= htmlspecialchars($cta['link'] ?? '#'); ?>" class="cta-button">
                <?= htmlspecialchars($cta['label'] ?? 'Click Here'); ?>
            </a>
        </div>
    </main>

    <section class="jobs-section">
        <div class="jobs-header">
            <p>AVAILABLE JOBS</p>
        </div>

        <div class="jobs-table">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Position</th>
                        <th>Location</th>
                        <th>Deadline</th>
                        <th>Available</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($jobs): ?>
                        <?php foreach ($jobs as $index => $job): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($job['position_name']) ?></td>
                                <td><?= htmlspecialchars($job['location']) ?></td>
                                <td><?= date("d M Y", strtotime($job['deadline'])) ?></td>
                                <td><?= htmlspecialchars($job['available_positions']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">No jobs available</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="contact-section">
        <div class="contact-container">
            <p class="contact-title">More information please contact</p>
            <div class="contact-details">
                <p class="company-name"><?= htmlspecialchars($contact['contact_name'] ?? ''); ?></p>
                <address><?= nl2br(htmlspecialchars($contact['address'] ?? '')); ?></address>

                <p class="phone">
                    <img src="<?= $images['contact-phone']['file_path'] ?? ''; ?>"
                        alt="<?= htmlspecialchars($images['contact-phone']['alt_text'] ?? 'phone icon'); ?>" class="contact-icon">
                    <?= htmlspecialchars($contact['phone'] ?? ''); ?>
                </p>

                <p class="email">
                    <img src="<?= $images['contact-email']['file_path'] ?? ''; ?>"
                        alt="<?= htmlspecialchars($images['contact-email']['alt_text'] ?? 'email icon'); ?>" class="contact-icon">
                    <?= htmlspecialchars($contact['email'] ?? ''); ?>
                </p>
            </div>
        </div>
        <div>
            
            <hr class="hrbutton">
  
  <p class="footer-text">Privacy Policy</p>
        </div>
    </section>
 

    

  
</body>

</html>