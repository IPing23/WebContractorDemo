<?php
// 1. เชื่อมต่อฐานข้อมูล
include 'db_connect.php';

// 2. ดึงข้อมูล News
$news_items = [];
$sql_news = "SELECT * FROM news ORDER BY sort_order ASC, id DESC";
$result_news = $conn->query($sql_news);
if ($result_news->num_rows > 0) {
    while($row = $result_news->fetch_assoc()) {
        $news_items[] = $row;
    }
}

// 3. ดึงข้อมูล Event
$event_items = [];
$sql_events = "SELECT * FROM events ORDER BY sort_order ASC, id DESC";
$result_events = $conn->query($sql_events);
if ($result_events->num_rows > 0) {
    while($row = $result_events->fetch_assoc()) {
        $event_items[] = $row;
    }
}

// 4. ดึงข้อมูล Video
$video_items = [];
$sql_videos = "SELECT * FROM videos ORDER BY sort_order ASC, id DESC";
$result_videos = $conn->query($sql_videos);
if ($result_videos->num_rows > 0) {
    while($row = $result_videos->fetch_assoc()) {
        $video_items[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Section</title>
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    <link rel="stylesheet" href="css/news.css?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" type="image/png" href="img/Subtract.png" />
    <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body>

    <?php include 'header.php'?>

    <div class="container">
        <div class="news-header">
            <nav class="news-nav">
                <a href="#" class="active" data-content-id="content-new">CONSTRUCT</a>
                <a href="#" data-content-id="content-event">EVENT</a>
                <a href="#" data-content-id="content-video">VIDEO</a>
                
                <div class="nav-underline"></div>
            </nav>
            
            <h1 class="news-title">construct</h1>
        </div>

        <main class="news-content-wrapper">

            <div id="content-new" class="news-grid active">

                <?php if (!empty($news_items)): ?>
                    <?php foreach ($news_items as $item): ?>
                    <a href="newsdetail.php?id=<?php echo $item['id']; ?>" class="news-card-link">
                        <article class="news-card">
                            <img 
                                src="<?php echo htmlspecialchars($item['image_path']); ?>" 
                                alt="<?php echo htmlspecialchars(isset($item['alt_text']) ? $item['alt_text'] : '', ENT_QUOTES, 'UTF-8'); ?>" 
                                class="card-background-image">
                            
                            <div class="card-content">
                                <div class="card-bottom-content">
                                    <!--<div class="event-details">-->
                                    <!--    <?php-->
                                        
                                    <!--    $details_output = '';-->
                                        
                                        
                                    <!--    if (!empty($item['publish_date'])) {-->
                                    <!--        $publish_ts = strtotime($item['publish_date']);-->
                                    <!--        $day = date('d', $publish_ts);-->
                                    <!--        $month = strtoupper(date('M', $publish_ts));-->
                                    <!--        $year_buddhist = (int)date('Y', $publish_ts) + 543;-->
                                            
                                    <!--        $details_output = "$day $month $year_buddhist";-->
                                    <!--    }-->

                                        
                                    <!--    if (!empty($item['location'])) {-->
                                    <!--        if (!empty($details_output)) {-->
                                    <!--            $details_output .= ' | '; -->
                                    <!--        }-->
                                    <!--        $details_output .= htmlspecialchars($item['location']);-->
                                    <!--    }-->
                                        
                                    <!--    ?>-->
                                        
                                    <!--    <p><?php echo $details_output; ?></p>-->
                                    <!--    <div class="card-link-box"></div> -->
                                    <!--</div>-->
                                    <div class="event-name">
                                        <div class="future-text"><?php echo htmlspecialchars($item['title_part1']); ?></div>
                                        <div class="innovate-text"><?php echo htmlspecialchars($item['title_part2']); ?></div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </a> 
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>ไม่พบข้อมูล News</p>
                <?php endif; ?>
            
            </div>

            <div id="content-event" class="news-grid">

                <?php if (!empty($event_items)): ?>
                    <?php foreach ($event_items as $item): ?>
                    <a href="eventdetail.php?id=<?php echo $item['id']; ?>" class="news-card-link">
                        <article class="news-card">
                            <img 
                                src="<?php echo htmlspecialchars($item['image_path']); ?>" 
                                alt="<?php echo htmlspecialchars($item['alt_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                                class="card-background-image">
                            
                            <div class="card-content">
                                <div class="card-bottom-content">
                                    <div class="event-details">
                                        <?php
                                        // --- โค้ดใหม่สำหรับ Event (เหมือน News) ---
                                        $details_output = '';
                                        
                                        // 1. จัดรูปแบบวันที่ลง (publish_date)
                                        if (!empty($item['publish_date'])) {
                                            $publish_ts = strtotime($item['publish_date']);
                                            $day = date('d', $publish_ts);
                                            $month = strtoupper(date('M', $publish_ts));
                                            $year_buddhist = (int)date('Y', $publish_ts) + 543;
                                            
                                            $details_output = "$day $month $year_buddhist";
                                        }

                                        // 2. รวมกับสถานที่ (location)
                                        if (!empty($item['location'])) {
                                            if (!empty($details_output)) {
                                                $details_output .= ' | '; // ตัวคั่น
                                            }
                                            $details_output .= htmlspecialchars($item['location']);
                                        }
                                        // --- จบโค้ดใหม่ ---
                                        ?>
                                        
                                        <p><?php echo $details_output; ?></p>
                                        <div class="card-link-box"></div> 
                                    </div>
                                    <div class="event-name">
                                        <div class="future-text"><?php echo htmlspecialchars($item['title_part1']); ?></div>
                                        <div class="innovate-text"><?php echo htmlspecialchars($item['title_part2']); ?></div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>ไม่พบข้อมูล Event</p>
                <?php endif; ?>

            </div>

            <div id="content-video" class="news-grid">
                <?php if (!empty($video_items)): ?>
                    <?php foreach ($video_items as $video): ?>
                    <div class="video-item-wrapper">
                        <div class="video-responsive">
                            <video controls controlsList="nodownload">
                                <source src="<?php echo htmlspecialchars($video['video_mp4']); ?>" type="video/mp4">
                                <source src="<?php echo htmlspecialchars($video['video_webm']); ?>" type="video/webm">
                            </video>
                        </div>
                        <div class="video-info">
                            <?php if (!empty($video['video_title'])): ?>
                                <h3><?php echo htmlspecialchars($video['video_title']); ?></h3>
                            <?php endif; ?>
                            
                            <?php if (!empty($video['video_date'])): ?>
                                <?php
                                    // แปลง 'YYYY-MM-DD' ให้เป็น Timestamp
                                    $timestamp = strtotime($video['video_date']); 
                                    
                                    // จัดรูปแบบใหม่เป็น '27 Nov 2019'
                                    $formatted_date = date('d M Y', $timestamp); 
                                ?>
                                <p><?php echo $formatted_date; ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>ไม่พบข้อมูล Video</p>
                <?php endif; ?>
            </div>

        </main>
    </div> 
    
    <footer class="main-footer">
        <div class="container">
            <hr>
            <p> Privacy Policy</p>
        </div>
    </footer>

    <script src="js/new.js"></script>
</body>
</html>