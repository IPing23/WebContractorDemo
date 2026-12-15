<?php
// รวมไฟล์เชื่อมต่อฐานข้อมูล
include 'db_connect.php';

// --- แก้ไข: เพิ่มคอลัมน์ description_text ในคำสั่ง SELECT ---
$sql = "SELECT id, image_path, overlay_text, small_text, alt_text, description_text FROM slieindex ORDER BY id ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>WebContractor</title>
  <link rel="icon" type="image/png" href="img/web.png" />
  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css">
  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-PWP5ZKC6');</script>

</head>

<body>

  <?php include 'header.php'?>

  <div class="slider" id="slider">
    <div class="slides" id="slides">

      <?php
      // วนลูปแสดงผลสไลด์จากฐานข้อมูล
      if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
      ?>
          <div class="slide">
            <img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['alt_text']); ?>">
            
            <a href="home.php?id=<?php echo $row['id']; ?>" class="overlay-text"><?php echo htmlspecialchars($row['overlay_text']); ?></a>
            <a href="home.php?id=<?php echo $row['id']; ?>" class="small-text"><?php echo htmlspecialchars($row['small_text']); ?></a>
            
            <a href="home.php?id=<?php echo $row['id']; ?>" class="description-text"><?php echo htmlspecialchars($row['description_text']); ?></a>
            
          </div>
      <?php
        }
      } else {
        echo "<p>ไม่พบข้อมูลสไลด์</p>";
      }
      // ปิดการเชื่อมต่อฐานข้อมูล
      $conn->close();
      ?>

    </div>
    <div class="dots" id="dots"></div>
  </div>

 <script src="js/script.js"></script>
 
 <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PWP5ZKC6"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>

 
</body>
</html>