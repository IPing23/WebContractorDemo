<?php
// --- 1. เรียกใช้ไฟล์เชื่อมต่อ ---
require_once 'db_connect.php'; // $conn จะถูกสร้างจากไฟล์นี้

// --- 2. เตรียมค่าเริ่มต้น ---
$hero_title = "Default Title"; 
$hero_image_path = "";
$content_title = "Default Content Title"; // <-- เพิ่ม
$content_paragraph = "Default paragraph text."; // <-- เพิ่ม
$content_title = "Default Content Title"; // <-- เพิ่ม
$content_paragraph = "Default paragraph text."; // <-- เพิ่ม 
$gallery_images = []; // <-- (เพิ่มบรรทัดนี้) สร้าง Array ว่างๆ ไว้รอ
$button_text = "Back"; // <-- เพิ่มบรรทัดนี้
$button_link = "index.php"; // <-- เพิ่มบรรทัดนี้

 


try {
    // --- 3. ดึงข้อมูล HERO ---
   // (แก้ไขบรรทัดนี้)
$stmt = $conn->prepare("SELECT hero_title, hero_image_path, content_title, content_paragraph, button_text, button_link FROM page_hero WHERE page_name = 'life_at_webcontractor'");
    $stmt->execute();
    
    $result = $stmt->get_result(); // <-- (แก้ไข) 1. ต้อง get result ก่อน
    if ($row = $result->fetch_assoc()) { // <-- (แก้ไข) 2. ใช้ fetch_assoc()
        $hero_title = $row['hero_title'];
        $hero_image_path = $row['hero_image_path'];
        $content_title = $row['content_title'];      
        $content_paragraph = $row['content_paragraph']; 
        $button_text = $row['button_text']; // <-- เพิ่มบรรทัดนี้
        $button_link = $row['button_link']; // <-- เพิ่มบรรทัดนี้
    }
    $stmt->close(); // <-- (แก้ไข) 3. สำคัญมาก! ปิด statement เพื่อแก้ "Commands out of sync"

    
    // --- (สำคัญ!) แก้ไข Path จาก DB ---
    $hero_image_path = str_replace('../img/', 'img/', $hero_image_path);

    
    // --- (NEW) 5. ดึงข้อมูล Gallery ---
    $stmt_gallery = $conn->prepare("SELECT image_path, image_alt FROM page_gallery WHERE page_name = 'life_at_webcontractor' ORDER BY sort_order ASC");
    $stmt_gallery->execute();
    
    $result_gallery = $stmt_gallery->get_result(); // <-- (แก้ไข) 1. Get result
    $gallery_images = $result_gallery->fetch_all(MYSQLI_ASSOC); // <-- (แก้ไข) 2. ใช้ fetch_all(MYSQLI_ASSOC)
    $stmt_gallery->close(); // <-- (แก้ไข) 3. ปิด statement ที่ 2

} catch(mysqli_sql_exception $e) { // <-- (แก้ไข) 4. เปลี่ยนเป็น mysqli_sql_exception
    // หาก Query ล้มเหลว
    echo "Query failed: " . $e->getMessage();
}

// --- 4. ปิดการเชื่อมต่อ ---
$conn->close(); // <-- (แก้ไข) 5. วิธีปิดของ mysqli
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebContractor Life</title>
    <link rel="stylesheet" href="css/life_at_webcontractor.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
</head>
<body>

<?php require_once 'header.php'; ?>

    <div class="hero-image" style="background-image: url('<?php echo htmlspecialchars($hero_image_path); ?>');">
    <h2><?php echo htmlspecialchars($hero_title); ?></h2>
</div>

    <div class="main-container">
        <section class="content-section">
            <h2><?php echo htmlspecialchars($content_title); ?></h2>
            <p>
                <?php echo $content_paragraph; ?>
            </p>
        </section>
    </div> 
    
    <div class="gallery-section">
        <?php foreach ($gallery_images as $image): ?>
            <img src="<?php echo htmlspecialchars($image['image_path']); ?>" 
                 alt="<?php echo htmlspecialchars($image['image_alt']); ?>">
        <?php endforeach; ?>
    </div>

    <!-- <section class="event-section">
    <div class="event-container">

        <div class="slider-container">
            <div class="event-title">
            <h2>EVENT IN <br> WebContractor</h2>
        </div>
                <span class="arrow left-arrow">&lt;</span>
                <div class="slider-track">
                    <img src="img/Rectangle_1.png" alt="Event Future">
                    <img src="img/Rectangle_2.png" alt="Event Creators">
                    <img src="img/Rectangle_1.png" alt="Event Future">
                    <img src="img/Rectangle_2.png" alt="Event Creators">
                </div>
                <span class="arrow right-arrow">&gt;</span>
        </div>

    </div> -->

    <div class="button-container">
 <a href="<?php echo htmlspecialchars($button_link); ?>" class="btn-careers">
            <?php echo htmlspecialchars($button_text); ?>
        </a>
</div>

    <?php require_once 'footer.php'; ?>
    
    <footer class="page-footer">
        <div class="footer-content">
            <hr>
            <p>Privacy Policy</p>
        </div>
    </footer>

    <script src="js/life_at_webcontractor.js"></script>
</body>
</html>