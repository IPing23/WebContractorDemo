<?php

include 'db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Invalid Project ID.");
}
$project_id = (int)$_GET['id'];



$stmt_project = $conn->prepare("SELECT overlay_text, small_text, image_path FROM slieindex WHERE id = ?");
$stmt_project->bind_param("i", $project_id);
$stmt_project->execute();
$result_project = $stmt_project->get_result();

if ($result_project->num_rows === 0) {
    die("Error: Project not found.");
}
$project = $result_project->fetch_assoc();
$page_title = htmlspecialchars($project['overlay_text']);
$stmt_project->close();



$stmt_home = $conn->prepare("SELECT * FROM homeindex WHERE project_id = ?");
$stmt_home->bind_param("i", $project_id);
$stmt_home->execute();
$result_home = $stmt_home->get_result();
$home_content = $result_home->fetch_assoc();
$stmt_home->close();



$stmt_gallery = $conn->prepare("SELECT image_path, alt_text, grid_class FROM project_gallery WHERE project_id = ?");
$stmt_gallery->bind_param("i", $project_id);
$stmt_gallery->execute();
$gallery_images = $stmt_gallery->get_result(); 



?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $page_title; ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai+Looped&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" href="img/Subtract.png" />
  <link rel="stylesheet" href="css/home.css?v=2">
  
</head>
<body>

  <?php include 'header.php'?>

  <section class="hero">
    <img src="<?php echo htmlspecialchars($project['image_path']); ?>" alt="Hero Image" class="hero-img">
    <p class="text-big"><?php echo htmlspecialchars($project['overlay_text']); ?></p>
    <p class="text-small"><?php echo htmlspecialchars($project['small_text']); ?></p>
  </section>

  <?php if ($home_content): ?>
  <section>
    <div class="content">
      <p>
        <?php echo nl2br(htmlspecialchars($home_content['main_description'])); ?>
      </p>

      <h2><?php echo htmlspecialchars($home_content['concept_title']); ?></h2>
      <p>
        <?php echo nl2br(htmlspecialchars($home_content['concept_description'])); ?>
      </p>

      <h2><?php echo htmlspecialchars($home_content['features_title']); ?></h2>
      
      <?php
     
      $plain_text = $home_content['features_details'];
      
      
      $paragraphs = explode("\n", $plain_text);
      
      
      if (!empty($paragraphs)) {
          foreach ($paragraphs as $para) {
              
              $trimmed_para = trim($para);
              if (!empty($trimmed_para)) {
                
                  echo "<p>" . htmlspecialchars($trimmed_para) . "</p>\n";
              }
          }
      }
      ?>
      
    </div>
</section>
  <?php else: ?>
    <section><div class="content"><p>ไม่พบรายละเอียดสำหรับโปรเจกต์นี้</p></div></section>
  <?php endif; ?>

  <?php if ($gallery_images->num_rows > 0): ?>
    <section class="latest-gallery-grid" aria-label="Project gallery">
      <?php while ($img = $gallery_images->fetch_assoc()): ?>
        <?php
          $gallery_layout = preg_split('/\s+/', trim((string)$img['grid_class']));
          $gallery_layout = array_intersect($gallery_layout ?: [], ['span-2', 'tall', 'wide']);
        ?>
        <figure class="gallery-item <?php echo htmlspecialchars(implode(' ', $gallery_layout)); ?>">
          <img
            src="<?php echo htmlspecialchars($img['image_path']); ?>"
            class="gallery-image"
            alt="<?php echo htmlspecialchars($img['alt_text']); ?>"
            loading="lazy"
            decoding="async">
        </figure>
      <?php endwhile; ?>
    </section>
  <?php endif; ?>

  <?php
if (isset($home_content['video_url']) && !empty($home_content['video_url'])):
    $video_url = trim($home_content['video_url']);

    
    $poster_path = isset($home_content['poster_path']) ? trim($home_content['poster_path']) : '';

    if (preg_match('/youtu\.?be/', $video_url)) {
        
        $video_id = '';
        $video_url = preg_replace('/[?&]autoplay=1/', '', $video_url);
        $video_url = preg_replace('/[?&]mute=1/', '', $video_url);
        $video_url = preg_replace('/[?&]si=[^&]*/', '', $video_url);

        if (strpos($video_url, 'watch?v=') !== false) {
            parse_str(parse_url($video_url, PHP_URL_QUERY), $query);
            $video_id = $query['v'] ?? '';
        } elseif (strpos($video_url, 'youtu.be/') !== false) {
            $video_id = basename(parse_url($video_url, PHP_URL_PATH));
        } elseif (strpos($video_url, '/embed/') !== false) {
            $video_id = basename(parse_url($video_url, PHP_URL_PATH));
        }

        if (!empty($video_id)) {
            $embed_url = 'https://www.youtube.com/embed/' . htmlspecialchars($video_id) . '?rel=0';
        } else {
            $embed_url = htmlspecialchars($video_url);
        }

        
        ?>
        <section class="video-section">
          <div class="video-container">
            <iframe 
              src="<?php echo $embed_url; ?>" 
              title="YouTube video player" 
              frameborder="0" 
              allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              allowfullscreen>
            </iframe>
          </div>
        </section>
        <?php
    } else {
        
        ?>
        <section class="video-section">
          <div class="video-container">
            <video 
              controls 
              preload="metadata" 
              playsinline 
              <?php if (!empty($poster_path)) echo 'poster="' . htmlspecialchars($poster_path) . '"'; ?>>
              <source src="<?php echo htmlspecialchars($video_url); ?>" type="video/mp4">
              เบราว์เซอร์ของคุณไม่รองรับการเล่นวิดีโอ
            </video>
          </div>
        </section>
        <?php
    }
endif;
?>

 
  <hr class="hrtop">

    <?php include 'footer.php' ?>

  <hr class="hrbutton">
  
  <p class="footer-text">Privacy Policy  </p>



</body>
</html>
<?php

$gallery_images->close(); 


$stmt_gallery->close(); 


?>