<?php
// 1. เชื่อมต่อฐานข้อมูล
include 'db_connect.php'; // ไฟล์นี้สร้างตัวแปร $conn (MySQLi)

// 2. ตรวจสอบ ID ที่ส่งมา
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Invalid Project ID.");
}
$project_id = (int)$_GET['id'];


// 3. ดึงข้อมูลโปรเจกต์จาก 2 ตาราง (projects_items และ project_details)
//    โดยใช้ LEFT JOIN เพื่อให้ยังแสดงผลได้ แม้จะยังไม่มีข้อมูลในตาราง details
$stmt_project = $conn->prepare("
    SELECT 
        i.image_path, i.alt_text, i.description, i.hero_small_text,
        d.main_description, d.concept_title, d.concept_description, 
        d.features_title, d.features_details, d.video_url, d.poster_path
    FROM 
        projects_items AS i
    LEFT JOIN 
        project_details AS d ON i.id = d.project_id
    WHERE 
        i.id = ?
");
$stmt_project->bind_param("i", $project_id);
$stmt_project->execute();
$result_project = $stmt_project->get_result();

if ($result_project->num_rows === 0) {
    die("Error: Project not found.");
}
$project = $result_project->fetch_assoc();

// ใช้ description (หัวข้อใหญ่) เป็น page title
$page_title = !empty($project['description']) ? htmlspecialchars($project['description']) : 'Project Detail';

$stmt_project->close();


// 4. (ส่วนที่เพิ่มเข้ามา) ดึงข้อมูล Gallery
// *** สมมติว่าตารางชื่อ 'project_gallery_images' ***
$gallery_images = [];
$stmt_gallery = $conn->prepare("
    SELECT image_path, alt_text 
    FROM project_gallery_images 
    WHERE project_id = ? 
    ORDER BY display_order ASC, id ASC
");
$stmt_gallery->bind_param("i", $project_id);
$stmt_gallery->execute();
$result_gallery = $stmt_gallery->get_result();
if ($result_gallery) {
    $gallery_images = $result_gallery->fetch_all(MYSQLI_ASSOC);
}
$stmt_gallery->close();


// 5. (Helper Function) ฟังก์ชันสำหรับแปลงลิงก์ YouTube
function get_youtube_embed_url($url)
{
    if (preg_match('/(youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return 'https://www.youtube.com/embed/' . $matches[2];
    }
    return ''; // ไม่ใช่ลิงก์ YouTube
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Project Detail</title>
    <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    

    <!--<link rel="stylesheet" href="css/project_detail.css">-->

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Anton', sans-serif;
            /* ใช้ฟอนต์ Taviraj หรือฟอนต์อื่นสำหรับเนื้อหา */
            background-image: url('img/Bg-about.png');
            /* สีพื้นหลังหลักของเว็บ */
            background: cover;
            /* background-position: 50% 70%; */
            color: #e0e0e0;
            /* สีตัวอักษรหลัก */

        }


        .hero {
            position: relative;
            text-align: center;
            color: white;
        }

        .hero-img {
            width: 100%;
            height: 100vh;
            object-fit: cover;

        }

        .hero .text-big {
            position: absolute;
            bottom: 15%;
            right: 10%;

            font-family: 'Anton', sans-serif;
            font-size: 6rem;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.7);
            margin: 0;
        }

        /* Style สำหรับ Hero Small Text (จากแอดมิน) */
        .hero .text-small {
            position: absolute;
            bottom: 9%;
            /* Adjust as needed */
            right: 10%;

            font-size: 1.4rem;
            text-shadow: 1px 1px 4px rgba(0, 0, 0, 0.8);
            margin-top: 10px;
        }

        /* --- Section ใหม่สำหรับเนื้อหา --- */
        .content-wrapper {
            max-width: 800px;
            margin: 30px auto;
            padding: 20px;
        }

        /* เนื้อหาหลัก (ย่อหน้าแรก) */
        .main-description {
            font-size: 1.1rem;
            line-height: 1.7;
            color: #555;
            margin-bottom: 40px;
        }

        /* --- (ส่วนที่เพิ่ม) บังคับตัดคำในย่อหน้าหลัก --- */
        .main-description p {
            overflow-wrap: break-word;
            word-wrap: break-word;
            font-size: 1.3rem;
            color: #ffff;
        }

        /* ------------------------------------------- */

        /* ส่วนเนื้อหาที่มีหัวข้อ (Concept, Features) */
        .content-section {
            margin-bottom: 40px;
        }

        .content-section h2 {
            font-family: 'Anton', sans-serif;
            font-size: 2rem;
            color: #333;
            margin-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 5px;
        }

        .content-section p {
            line-height: 1.7;
            color: #555;
            white-space: pre-wrap;
            /* เพื่อให้ nl2br() ทำงานคู่กับ CSS ได้ดี */

            /* --- (ส่วนที่เพิ่ม) บังคับตัดคำในย่อหน้าอื่นๆ --- */
            overflow-wrap: break-word;
            word-wrap: break-word;
            /* ------------------------------------------- */
        }

        /* --- (ส่วนที่เพิ่มเข้ามา) CSS สำหรับ Gallery --- */
        .gallery-container {
            column-count: 3;
            column-gap: 5px;

            /* --- (เพิ่ม) นี่คือส่วน breakout --- */
            width: 1100px;
            /* 1. ตั้งค่าความกว้างใหม่ที่ต้องการ */
            max-width: 1100px;
            transform: translateX(calc((800px - 1100px) / 2));
            /* 2. ย้ายมันไปทางซ้าย */
            /* (ผลลัพธ์: transform: translateX(-150px);) */
            margin-top: 150px;
            /* ---------------------------------- */
        }

        .gallery-item {
            margin-bottom: 5px;
            /* ระยะห่างด้านล่างของแต่ละรูป */
            break-inside: avoid-column;
            /* ป้องกันรูปภาพถูกตัดข้ามคอลัมน์ */
        }

        .gallery-item img {
            width: 100%;
            /* นี่คือส่วนที่ทำให้ความสูงเป็นไปตามขนาดจริง */
            display: block;
            border-radius: 2px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            /* <--- เพิ่มบรรทัดนี้เพื่อกำหนดความสูง */
            object-fit: cover;
            /* <--- เพิ่มบรรทัดนี้เพื่อไม่ให้รูปบิดเบี้ยว */
        }

        /* ------------------------------------------- */


        /* --- ส่วนวิดีโอ --- */
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            /* 16:9 Aspect Ratio */
            height: 0;
            overflow: hidden;
            max-width: 100%;
            background: #000;
            margin-top: 20px;
            border-radius: 8px;
        }

        .video-container iframe,
        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }


        .hrtop {
            margin: 20px auto;
            width: 80%;
            border: 0;
            border-top: 1px solid #eee;
        }

        .hrbutton {
            width: 80%;
            margin: 20px auto;
            border: none;
            border-top: 2px solid #ccc;
            border-radius: 2px;
        }

        .footer-text {
            text-align :center ;
            color: #888;
            font-size: 0.9em;
            padding-bottom: 20px;
            margin-bottom: 40px;
            
        }
.main-description p {
    font-family: 'IBM Plex Sans Thai Looped', sans-serif;
}
        /* Responsive */
        @media (max-width: 768px) {
            .hero-img{
                height: 60vh;
            }
            
            .hero .text-big {
                font-size: 2rem;
                bottom: 18%;
            }

            .hero .text-small {
                font-size: 1rem;
            }

            .content-wrapper {
                padding: 20px;
            }

            .content-section h2 {
                font-size: 1.8rem;
            }

            /* (ส่วนที่เพิ่มเข้ามา) Responsive Gallery */
            .gallery-container {
                column-count: 2;
                /* 2 คอลัมน์สำหรับ Tablet */
                column-gap: 10px;

                /* --- ↓↓↓ เพิ่ม 4 บรรทัดนี้เพื่อแก้ล้นจอ ↓↓↓ --- */
                width: auto;
                /* คืนค่าความกว้าง (ยกเลิก 1100px) */
                max-width: none;
                /* ยกเลิก max-width ที่กำหนดไว้ */
                transform: none;
                /* ยกเลิกการเลื่อน (translateX) */
                margin-top: 80px;
                /* (ปรับได้) ลดระยะห่างด้านบน */
                /* --- ↑↑↑ สิ้นสุดส่วนที่เพิ่ม ↑↑↑ --- */
            }

            .gallery-item {
                margin-bottom: 10px;
            }
            .main-description p{
                font-size: 0.8rem;
            }
        }
    </style>
</head>

<body>

    <?php include 'header.php' ?>
    <main>
        <section class="hero">
            <img src="<?php echo htmlspecialchars($project['image_path']); ?>" alt="<?php echo htmlspecialchars($project['alt_text'] ?? 'Project Image'); ?>" class="hero-img">

            <p class="text-big"><?php echo htmlspecialchars($project['description']); ?></p>

            <?php if (!empty($project['hero_small_text'])): ?>
                <p class="text-small"><?php echo htmlspecialchars($project['hero_small_text']); ?></p>
            <?php endif; ?>
        </section>

        <div class="content-wrapper">

            <?php if (!empty($project['main_description'])): ?>
                <section class="main-description">
                    <p><?php echo nl2br(htmlspecialchars($project['main_description'])); ?></p>
                </section>
            <?php endif; ?>

            <?php if (!empty($project['concept_description'])): ?>
                <section class="content-section">
                    <h2><?php echo htmlspecialchars($project['concept_title'] ?? 'CONCEPT'); ?></h2>
                    <p><?php echo nl2br(htmlspecialchars($project['concept_description'])); ?></p>
                </section>
            <?php endif; ?>

            <?php if (!empty($project['features_details'])): ?>
                <section class="content-section">
                    <h2><?php echo htmlspecialchars($project['features_title'] ?? 'FEATURES'); ?></h2>
                    <p><?php echo nl2br(htmlspecialchars($project['features_details'])); ?></p>
                </section>
            <?php endif; ?>


            <?php if (!empty($gallery_images)): ?>
                <section class="content-section" id="gallery">

                    <div class="gallery-container">
                        <?php foreach ($gallery_images as $image): ?>
                            <div class="gallery-item">

                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>"
                                    alt="<?php echo htmlspecialchars($image['alt_text'] ?? 'Gallery Image'); ?>"
                                    loading="lazy">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            

        </div>
        <hr class="hrtop">

        <?php include 'footer.php' ?>

        <hr class="hrbutton">

        <p class="footer-text">Privacy Policy</p>
    </main>
</body>

</html>
<?php
// ปิดการเชื่อมต่อฐานข้อมูล
if (isset($conn) && $conn->ping()) {
    $conn->close();
}
?>