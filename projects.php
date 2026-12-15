<?php
// 1. รวมไฟล์เชื่อมต่อฐานข้อมูล (MySQLi)
require_once 'db_connect.php'; // $conn (MySQLi)

// -----------------------------------------------------------------
// 2. ดึงข้อมูลหัวข้อ
// -----------------------------------------------------------------
$page_title = 'PROJECTS'; 
$result_page = $conn->query("SELECT page_title FROM projects_page WHERE id = 1 LIMIT 1");
if ($result_page && $row_page = $result_page->fetch_assoc()) {
    $page_title = $row_page['page_title'];
}

// -----------------------------------------------------------------
// 3. ⭐️ [โค้ดค้นหาที่เพิ่มเข้ามา] ⭐️
// -----------------------------------------------------------------
$projects = []; // เตรียม array ว่างไว้
$params = []; // ตัวแปรสำหรับ bind
$types = "";  // ชนิดข้อมูลสำหรับ bind

// -- สร้าง SQL พื้นฐาน --
// (ตาราง 'projects_items' คือตารางที่เก็บรูป Grid ของคุณ)
$sql_items = "SELECT id, image_path, alt_text, description FROM projects_items";

// -- ตรวจสอบว่ามีการส่ง ?search=... มาหรือไม่ (จาก Header) --
if (isset($_GET['search']) && !empty($_GET['search'])) {
    
    // 1. สร้าง term (เช่น "%home%")
    $search_term = "%" . $_GET['search'] . "%";
    
    // 2. เพิ่มเงื่อนไข WHERE 
    // (ค้นหาใน description และ alt_text ที่มีตัวหนังสือที่คุณต้องการ)
    $sql_items .= " WHERE description LIKE ? OR alt_text LIKE ? ";
    
    // 3. เตรียมค่าสำหรับ bind
    $params[] = $search_term; // สำหรับ description
    $params[] = $search_term; // สำหรับ alt_text
    $types .= "ss"; // "s" 2 ตัวสำหรับ 2 '?'
}

// -- เพิ่มการเรียงลำดับ --
$sql_items .= " ORDER BY display_order ASC";

// --- 4. Prepare, Bind, Execute (แบบ MySQLi) ---
$stmt = $conn->prepare($sql_items);

// (Bind พารามิเตอร์ ถ้ามี)
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

// (Execute และดึงผลลัพธ์)
$stmt->execute();
$result_items = $stmt->get_result();

if ($result_items) {
    // ดึงข้อมูลทั้งหมดมาเก็บใน array $projects
    $projects = $result_items->fetch_all(MYSQLI_ASSOC);
}

// 5. ปิด statement และ connection (สำคัญมาก)
$stmt->close();
$conn->close(); // ⭐️ ปิด $conn ที่นี่ (ป้องกัน error ใน footer)

?>
<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($page_title); ?> - WebContractor</title> <!-- ใช้ title จาก DB -->


  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" href="img/Subtract.png" />
  <link rel="stylesheet" href="css/projects.css">
</head>

<body>
 <?php include 'header.php'?>
  <!-- ใช้ page_title จาก DB -->
  <h1><?php echo htmlspecialchars($page_title); ?></h1>

  <div class="gallery-container">

    <?php if (!empty($projects)): ?>
        <?php foreach ($projects as $project): ?>
            <div class="gallery-item">
                <!-- ===== ⬇️ [แก้ไข] ⬇️ ===== (เพิ่ม <a> ครอบ <img>) -->
                <a href="project_detail.php?id=<?php echo $project['id']; ?>">
                    <img src="<?php echo htmlspecialchars($project['image_path']); ?>"
                         alt="<?php echo htmlspecialchars($project['alt_text'] ?? ''); ?>">
                </a>
                <!-- ===== ⬆️ [จบส่วนแก้ไข] ⬆️ ===== -->

                <!-- ดึง description จาก DB -->
                <p><?php echo htmlspecialchars($project['description'] ?? ''); ?></p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align: center; color: #a1a1a1ff; font-size: 3rem;">NOT FOUND</p>
    <?php endif; ?>

  </div>
<hr class="hrbutton">

  <p class="footer-text">Privacy Policy</p>
</body>

</html>

