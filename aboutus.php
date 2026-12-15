<?php
// 1. รวมไฟล์เชื่อมต่อฐานข้อมูล (MySQLi)
// (ไฟล์นี้ต้องอยู่ใน directory เดียวกับ aboutus.php)
require_once 'db_connect.php'; // ($conn)

// 2. ดึงเนื้อหาหลัก (จากตารางแถวเดียว)
$result_page = $conn->query("SELECT * FROM about_page_content WHERE id = 1");
$page = $result_page->fetch_assoc();
if (!$page) {
    // ใส่ค่าเริ่มต้นไว้เผื่อตารางว่าง
    $page = [
        'header_image_path' => '/image/head-about.png',
        'header_alt_text' => 'house',
        'header_text_main' => 'ABOUT',
        'header_text_sub' => 'WebContractor',
        'main_content_html' => '<p>Please add content to the about_page_content table.</p>',
        'expertise_title' => 'EXPERTISE'
    ];
}

// 3. ดึงรายการ Expertise (จากตารางหลายแถว)
$result_items = $conn->query("SELECT * FROM about_expertise_items ORDER BY display_order ASC");
$expertise_items = $result_items->fetch_all(MYSQLI_ASSOC);
$total_items = count($expertise_items);
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Taviraj&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped:wght@400;700&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" href="img/Subtract.png" />
  <link rel="stylesheet" href="css/aboutus.css">
  <title>About WebContractor</title>
</head>

<body>
  <?php include 'header.php'?>
  <section class="headtitle">
    <div class="head-img">
      <!-- PHP: ดึงรูปภาพ Header และ Alt Text -->
      <img src="<?= htmlspecialchars($page['header_image_path']); ?>" 
           alt="<?= htmlspecialchars($page['header_alt_text']); ?>" class="head-image">

      <div class="box-head">
        <div class="head-text">
          <div class="head-text1">
            <!-- PHP: ดึงข้อความ Header หลัก -->
            <?= htmlspecialchars($page['header_text_main']); ?>
          </div>
          <div class="head-text2">
            <!-- PHP: ดึงข้อความ Header รอง -->
            <?= htmlspecialchars($page['header_text_sub']); ?>
          </div>
        </div>
      </div>
    </div>
</section>

  <section class="about-content">
    <div class="text-container">
      <!-- PHP: ดึงเนื้อหา HTML ทั้งหมด (7 ย่อหน้า) -->
      <!-- (เราไม่ต้องใช้ htmlspecialchars ที่นี่เพราะเราเก็บ HTML ไว้ใน DB) -->
      <?= $page['main_content_html']; ?>
    </div>
  </section>

  <section class="expertise-section">
    <!-- PHP: ดึงหัวข้อ Expertise -->
    <h2 class="section-title"><?= htmlspecialchars($page['expertise_title']); ?></h2>

    <div class="expertise-grid">
      
      <!-- PHP: วนลูปสร้างรายการ Expertise ทั้งหมด -->
      <?php if ($total_items > 0): ?>
          <?php foreach ($expertise_items as $index => $item): ?>
              <?php
              // ตรวจสอบเพื่อเพิ่ม class 'full-width' ให้รายการสุดท้าย
              // (ตามโครงสร้าง HTML เดิมของคุณ)
              $item_class = 'expertise-item';
              if ($index === ($total_items - 1)) {
                  $item_class .= ' full-width';
              }
              ?>
              <div class="<?= $item_class; ?>">
                  <img src="<?= htmlspecialchars($item['image_path']); ?>" alt="<?= htmlspecialchars($item['alt_text']); ?>">
                  <div class="expertise-label"><?= htmlspecialchars($item['label']); ?></div>
              </div>
          <?php endforeach; ?>
      <?php else: ?>
          <p>No expertise items found in the database.</p>
      <?php endif; ?>
      
    </div>
  </section>
  <hr class="hrbutton">

  <p class="footer-text">Privacy Policy</p>

</body>
</html>
