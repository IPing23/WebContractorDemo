<?php
// 1. เชื่อมต่อฐานข้อมูล
include 'db_connect.php';

// 2. ตรวจสอบและรับค่า ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // ถ้าไม่มี ID หรือ ID ไม่ใช่ตัวเลข, ให้กลับไปหน้า news (ที่มีแท็บ)
    header('Location: news.php');
    exit;
}
$event_id = (int)$_GET['id'];

// 3. ดึงข้อมูลอีเวนต์หลัก (จากตาราง events)
// (สมมติว่ามีคอลัมน์ description)
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result_event = $stmt->get_result();

if ($result_event->num_rows == 0) {
    // ถ้าไม่พบอีเวนต์ ID นี้
    header('Location: news.php'); // หรือหน้า 404
    exit;
}
$event = $result_event->fetch_assoc();

// 4. ดึงข้อมูลแกลเลอรี (จากตาราง event_images)
$gallery_images = [];
$stmt_gallery = $conn->prepare("SELECT image_path, alt_text FROM event_images WHERE event_id = ? ORDER BY sort_order ASC");
$stmt_gallery->bind_param("i", $event_id);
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
if (!empty($event['publish_date'])) {
    $publish_ts = strtotime($event['publish_date']);
    $day = date('d', $publish_ts);
    $month = strtoupper(date('M', $publish_ts)); // เช่น OCT
    $year_buddhist = (int)date('Y', $publish_ts) + 543; // แปลงเป็น พ.ศ.
    $formatted_date = "$day $month $year_buddhist";
}

// 5.2. รวมหัวข้อ
$full_title = htmlspecialchars($event['title_part1'] . ' ' . $event['title_part2']);

// 5.3. นับจำนวนกลุ่มสไลด์ (สไลด์ของคุณแสดงทีละ 2 รูป)
$num_slide_groups = 0;
if (!empty($gallery_images)) {
    $num_slide_groups = ceil(count($gallery_images) / 2);
} elseif (!empty($event['image_path'])) {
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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    <link rel="stylesheet" href="css/newsdetail.css"> 
</head>

<body>
<?php include 'header.php'?>
    <section class="box-head">
        <div class="head-container">
            <div class="head-news">
                <p><?php echo $full_title; ?></p>
                <p><?php echo $formatted_date; ?></p>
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
                                <img src="<?php echo htmlspecialchars($event['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($event['alt_text'] ?? $full_title); ?>">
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
                echo nl2br(htmlspecialchars($event['description'] ?? 'ไม่พบเนื้อหา')); 
                ?>
            </p>
        </div>
    </section>

    <?php include 'footer.php' ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const track = document.querySelector('.slider-track');
            if (!track) return; 
            
            const slides = Array.from(track.children);
            const nextButton = document.querySelector('.arrow-right');
            const prevButton = document.querySelector('.arrow-left');
            const dotsNav = document.querySelector('.slider-pagination');
            
            if (slides.length === 0 || !nextButton || !prevButton || !dotsNav) return;

            const dots = Array.from(dotsNav.children);
            let slideWidth = slides.length > 0 ? slides[0].getBoundingClientRect().width : 0;
            let currentIndex = 0; 

            const moveToSlide = (targetIndex) => {
                let currentSlideWidth = slides[0].getBoundingClientRect().width;
                if (currentSlideWidth === 0) {
                     const wrapper = document.querySelector('.slider-wrapper');
                     if(wrapper) currentSlideWidth = wrapper.getBoundingClientRect().width;
                }
                if (currentSlideWidth === 0) return; 

                track.style.transform = 'translateX(-' + currentSlideWidth * targetIndex + 'px)';

                if (dots.length > currentIndex) {
                    dots[currentIndex].classList.remove('active');
                }
                if (dots.length > targetIndex) {
                    dots[targetIndex].classList.add('active');
                }
                currentIndex = targetIndex;
            };

            nextButton.addEventListener('click', e => {
                let nextIndex = currentIndex + 1;
                if (nextIndex > slides.length - 1) {
                    nextIndex = 0;
                }
                moveToSlide(nextIndex);
            });

            prevButton.addEventListener('click', e => {
                let prevIndex = currentIndex - 1;
                if (prevIndex < 0) {
                    prevIndex = slides.length - 1;
                }
                moveToSlide(prevIndex);
            });

            dotsNav.addEventListener('click', e => {
                const targetDot = e.target.closest('.dot');
                if (!targetDot) return;
                const targetIndex = dots.findIndex(dot => dot === targetDot);
                if (targetIndex === -1 || targetIndex === currentIndex) return;
                moveToSlide(targetIndex);
            });

            window.addEventListener('resize', () => {
                const newSlideWidth = slides[0].getBoundingClientRect().width;
                if (newSlideWidth === 0) return;
                track.style.transition = 'none'; 
                track.style.transform = 'translateX(-' + newSlideWidth * currentIndex + 'px)';
                setTimeout(() => {
                    track.style.transition = 'transform 0.5s ease-in-out';
                }, 50);
            });

            if (slides.length > 0) {
                 moveToSlide(0);
            }
        });
    </script>
<hr class="hrbutton">

  <p class="footer-text">Privacy Policy</p>
</body>
</html>