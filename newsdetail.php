<?php
// 1. เชื่อมต่อฐานข้อมูล
include 'db_connect.php';

// 2. ตรวจสอบและรับค่า ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // ถ้าไม่มี ID หรือ ID ไม่ใช่ตัวเลข, ให้ไปหน้าหลัก
    header('Location: news.php');
    exit;
}
$news_id = (int)$_GET['id'];

// 3. ดึงข้อมูลข่าวหลัก (จากตาราง news)
// (สมมติว่ามีคอลัมน์ description)
$stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result_news = $stmt->get_result();

if ($result_news->num_rows == 0) {
    // ถ้าไม่พบข่าว ID นี้
    header('Location: news.php'); // หรือหน้า 404
    exit;
}
$news = $result_news->fetch_assoc();

// 4. ดึงข้อมูลแกลเลอรี (จากตาราง news_images ที่เราสมมติขึ้น)
// (สมมติว่ามีตาราง news_images และคอลัมน์ news_id, image_path, alt_text)
$gallery_images = [];
$stmt_gallery = $conn->prepare("SELECT image_path, alt_text FROM news_images WHERE news_id = ? ORDER BY sort_order ASC");
$stmt_gallery->bind_param("i", $news_id);
$stmt_gallery->execute();
$result_gallery = $stmt_gallery->get_result();

if ($result_gallery->num_rows > 0) {
    while ($row = $result_gallery->fetch_assoc()) {
        $gallery_images[] = $row;
    }
}

$stmt->close();
$stmt_gallery->close();
$conn->close();

// 5. จัดการข้อมูลเพื่อแสดงผล

// 5.1. จัดรูปแบบวันที่ (ใช้ปี พ.ศ. เหมือน news.php)
$formatted_date = '';
if (!empty($news['publish_date'])) {
    $publish_ts = strtotime($news['publish_date']);
    $day = date('d', $publish_ts);
    $month = strtoupper(date('M', $publish_ts)); // เช่น OCT
    $year_buddhist = (int)date('Y', $publish_ts) + 543; // แปลงเป็น พ.ศ.
    $formatted_date = "$day $month $year_buddhist";
}

// 5.2. รวมหัวข้อ
$full_title = htmlspecialchars($news['title_part1'] . ' ' . $news['title_part2']);

// 5.3. นับจำนวนกลุ่มสไลด์ (สไลด์ของคุณแสดงทีละ 2 รูป)
$num_slide_groups = 0;
if (!empty($gallery_images)) {
    $num_slide_groups = ceil(count($gallery_images) / 2);
} elseif (!empty($news['image_path'])) {
    $num_slide_groups = 1; // ถ้าไม่มีแกลเลอรี ก็แสดงรูปปก 1 รูป
}

?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $full_title; ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/newsdetail.css">
</head>

<body>
<?php include 'header.php'?>
    <section class="box-head">
        <div class="head-container">
            <div class="head-news">
                <p><?php echo $full_title; ?></p>
                <!--<p><?php echo $formatted_date; ?></p>-->
            </div>
        </div>
    </section>

    <section class="slider-section">
        <div class="slider-arrow arrow-left">‹</div>

        <div class="slider-wrapper">
            <div class="slider-track">

                <?php if ($num_slide_groups > 0): ?>

                    <?php if (!empty($gallery_images)): ?>
                        <?php // --- กรณีมีแกลเลอรี: วนลูปสร้าง .slide-group ทีละ 2 รูป ---
                        $image_count = count($gallery_images);
                        for ($i = 0; $i < $image_count; $i += 2): 
                            $img1 = $gallery_images[$i];
                            $img2 = isset($gallery_images[$i + 1]) ? $gallery_images[$i + 1] : null;
                        ?>
                            <div class="slide-group">
                                <div class="slide-item">
                                    <img src="<?php echo htmlspecialchars($img1['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($img1['alt_text'] ?? $full_title); ?>">
                                </div>
                                
                                <?php if ($img2): // ตรวจสอบว่ามีรูปที่ 2 ในกลุ่มหรือไม่ ?>
                                <div class="slide-item">
                                    <img src="<?php echo htmlspecialchars($img2['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($img2['alt_text'] ?? $full_title); ?>">
                                </div>
                                <?php else: ?>
                                <div class="slide-item"></div> <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    
                    <?php else: ?>
                        <?php // --- กรณีไม่มีแกลเลอรี: ใช้รูปปก (image_path) แทน --- ?>
                        <div class="slide-group">
                            <div class="slide-item">
                                <img src="<?php echo htmlspecialchars($news['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($news['alt_text'] ?? $full_title); ?>">
                            </div>
                            <div class="slide-item"></div> </div>
                    <?php endif; ?>

                <?php else: ?>
                    <p style="text-align: center; color: white;">ไม่มีรูปภาพ</p>
                <?php endif; ?>

            </div>
        </div>
        <div class="slider-arrow arrow-right">›</div>
    </section>

    <div class="slider-pagination">
        <?php // สร้างจุด .dot ตามจำนวนกลุ่มสไลด์ ($num_slide_groups)
        for ($j = 0; $j < $num_slide_groups; $j++):
        ?>
            <div class="dot <?php echo ($j == 0) ? 'active' : ''; ?>"></div>
        <?php endfor; ?>
    </div>

    <section class="description-box">
        <div class="description-text">
            
            <p>
                <?php 
                // (สมมติว่าคอลัมน์เนื้อหาชื่อ 'description')
                echo nl2br(htmlspecialchars($news['description'] ?? 'ไม่พบเนื้อหา')); 
                ?>
            </p>
        </div>
    </section>

    <?php include 'footer.php' ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {

            const track = document.querySelector('.slider-track');
            const nextButton = document.querySelector('.arrow-right');
            const prevButton = document.querySelector('.arrow-left');
            const dotsNav = document.querySelector('.slider-pagination');
            
            // --- 1. ตรวจสอบหน้าจอมือถือ ---
            const isMobile = window.innerWidth <= 768;

            // ตรวจสอบว่ามี element ครบหรือไม่
            if (!track || !nextButton || !prevButton || !dotsNav) {
                console.warn("Slider elements not found. Stopping script.");
                return;
            }

            let slides = Array.from(track.children);
            let dots = [];

            if (isMobile && slides.length > 0) {
                // --- 2. (สำหรับมือถือ) รื้อโครงสร้างสไลด์ ---
                const allItems = Array.from(track.querySelectorAll('.slide-item'));
                track.innerHTML = ''; // ล้าง track เก่า (ที่มีกลุ่ม 2 รูป)

                allItems.forEach(item => {
                    // ตรวจสอบว่า slide-item นี้มีรูปภาพจริงๆ (ไม่ใช่ช่องว่าง)
                    if (item.querySelector('img')) {
                        const newGroup = document.createElement('div');
                        newGroup.className = 'slide-group'; // สร้าง group ใหม่
                        newGroup.appendChild(item); // ย้าย item (ที่มีรูปเดียว) เข้าไป
                        track.appendChild(newGroup); // เพิ่ม group ใหม่ (ที่มีรูปเดียว) ลง track
                    }
                });
                
                // อัปเดต slides ให้เป็นโครงสร้างใหม่ (1 รูปต่อ 1 group)
                slides = Array.from(track.children);
            }

            // --- 3. สร้าง "จุด" ---
            if (isMobile && slides.length > 0) {
                // (สำหรับมือถือ) สร้าง "จุด" ใหม่ ให้ตรงกับจำนวนรูป
                dotsNav.innerHTML = ''; // ล้าง "จุด" เก่า (ที่นับแบบ 2 รูป)
                
                slides.forEach((slide, index) => {
                    const dot = document.createElement('div');
                    dot.className = 'dot';
                    if (index === 0) dot.classList.add('active');
                    dotsNav.appendChild(dot);
                    dots.push(dot);
                });
            } else {
                // (สำหรับ Desktop) ใช้ "จุด" เดิมที่ PHP สร้างไว้
                dots = Array.from(dotsNav.children);
            }
            
            // --- 4. โค้ดสไลเดอร์ (ตอนนี้มันจะทำงานถูกต้อง) ---
            if (slides.length === 0) {
                return; // ออก ถ้าไม่มีสไลด์
            }

            let currentIndex = 0;

            const moveToSlide = (targetIndex) => {
                if (!slides[0]) return; // ป้องกันถ้า slides ว่าง
                
                let currentSlideWidth = slides[0].getBoundingClientRect().width;
                if (currentSlideWidth === 0) {
                    const wrapper = document.querySelector('.slider-wrapper');
                    if (wrapper) currentSlideWidth = wrapper.getBoundingClientRect().width;
                }
                if (currentSlideWidth === 0) return;

                track.style.transform = 'translateX(-' + currentSlideWidth * targetIndex + 'px)';

                // อัปเดต Active Dot
                if (dots[currentIndex]) {
                    dots[currentIndex].classList.remove('active');
                }
                if (dots[targetIndex]) {
                    dots[targetIndex].classList.add('active');
                }
                currentIndex = targetIndex;
            };

            // --- คลิกปุ่มลูกศรขวา ---
            nextButton.addEventListener('click', e => {
                let nextIndex = currentIndex + 1;
                if (nextIndex > slides.length - 1) { 
                    nextIndex = 0;
                }
                moveToSlide(nextIndex);
            });

            // --- คลิกปุ่มลูกศรซ้าย ---
            prevButton.addEventListener('click', e => {
                let prevIndex = currentIndex - 1;
                if (prevIndex < 0) {
                    prevIndex = slides.length - 1; 
                }
                moveToSlide(prevIndex);
            });

            // --- คลิกที่จุด Pagination ---
            dotsNav.addEventListener('click', e => {
                const targetDot = e.target.closest('.dot');
                if (!targetDot) return;
                
                const targetIndex = dots.findIndex(dot => dot === targetDot);

                if (targetIndex === -1 || targetIndex === currentIndex) return;
                moveToSlide(targetIndex);
            });

            // --- ปรับขนาดหน้าจอ ---
            window.addEventListener('resize', () => {
                if (!slides[0]) return;
                
                const newSlideWidth = slides[0].getBoundingClientRect().width;
                if (newSlideWidth === 0) return;

                track.style.transition = 'none'; 
                track.style.transform = 'translateX(-' + newSlideWidth * currentIndex + 'px)';
                
                setTimeout(() => {
                    track.style.transition = 'transform 0.5s ease-in-out';
                }, 50);
            });

            // เรียกใช้ครั้งแรก
            if (slides.length > 0) {
                moveToSlide(0);
            }
        });
    </script>
<hr class="hrbutton">

  <p class="footer-text">Privacy Policy</p>
</body>

</html>