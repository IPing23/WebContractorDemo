<?php
require_once __DIR__ . '/db_connection.php';

$conn_footer = create_database_connection();
$footer_projects = [];
$result_footer = $conn_footer->query(
    'SELECT id, image_path, alt_text FROM projects_items ORDER BY display_order ASC'
);

if ($result_footer) {
    $footer_projects = $result_footer->fetch_all(MYSQLI_ASSOC);
}

$conn_footer->close();
?>
<link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet" />

<style>
  .related-projects-section {
    padding: 100px 40px;
    color: #fff;
    display: flex;
    justify-content: center;
  }

  .container {
    max-width: 1200px;
    width: 100%;
    display: flex;
    justify-content: center;
  }

  .related-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 60px;
  }

  .related-title {
    flex: 0 0 auto;
  }

  .related-title h2 {
    font-size: 2.3rem;
    line-height: 1.2;
    margin: 0;
  }

  .slider-area {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    max-width: 800px;
  }

  .slider-viewport {
    overflow: hidden;
    width: 780px;
    /* แสดง 4 รูป (4×180 + margin) */
  }

  .image-gallery {
    display: flex;
    transition: transform 0.4s ease;
  }

  /* --- ⭐️ [CSS ที่แก้ไขแล้ว] --- */
  .image-gallery a {
    display: block;
    /* ทำให้ <a> เป็น block */
    width: 180px;
    height: 200px;
    margin-right: 15px;
    /* ย้าย margin มาไว้ที่ <a> */
    border-radius: 8px;
    /* ย้ายขอบมนมาไว้ที่ <a> */
    overflow: hidden;
    /* ซ่อนส่วนเกินของรูป */
    cursor: pointer;
    flex-shrink: 0;
    /* ⭐️ [สำคัญ] ห้ามบีบสไลด์ */
  }

  .image-gallery img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    margin-right: 0;
    /* ลบ margin เดิมจาก img */
    border-radius: 0;
    /* ลบขอบมนเดิมจาก img */
    transition: transform 0.3s ease;
  }

  .image-gallery a:hover img {
    transform: scale(1.05);
  }
  /* --- ⭐️ [จบส่วน CSS ที่แก้ไข] --- */


  .arrow {
    font-size: 2rem;
    cursor: pointer;
    user-select: none;
    color: #fff;
    border-radius: 50%;
    padding: 10px 14px;
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 5;
    transition: background 0.3s;
  }

  .arrow:hover {
    background: rgba(255, 255, 255, 0.2);
  }

  .arrow.left {
    left: -50px;
  }

  .arrow.right {
    right: -50px;
  }

  /* ========== Responsive ปรับ layout มือถือ ========== */
  @media (max-width: 992px) {
    .related-projects-section {
      padding: 60px 0;
    }

    .container {
      flex-direction: column;
      align-items: center;
    }

    .related-row {
      flex-direction: row;
      align-items: center;
      justify-content: center;
      gap: 20px;
    }

    .related-title {
      text-align: left;
    }

    .related-title h2 {
      font-size: 1.6rem;
      line-height: 1.1;
      margin: 0;
    }

    .slider-area {
      max-width: 180px;
    }

    .slider-viewport {
      width: 180px;
      overflow: hidden;
    }

    .image-gallery {
      transition: transform 0.4s ease;
    }

    .image-gallery a {
      /* ⬅️ [Responsive ที่แก้ไข] */
      width: 180px;
      height: 180px;
      margin-right: 7px;
    }

    .image-gallery img {
      /* ⬅️ [Responsive ที่แก้ไข] */
      width: 100%;
      height: 100%;
      margin-right: 0;
      object-fit: cover;
    }

    .arrow {
      font-size: 1.6rem;
      padding: 5px 10px;
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      z-index: 5;
    }

    .arrow.left {
      left: -30px;
    }

    .arrow.right {
      right: -30px;
    }

    .footer-text {
      color: #ccc;
      font-size: 0.7rem;
      margin: 0 10% 25px;
      text-align: center;
    }
  }

  @media (max-width: 768px) {
    /* (โค้ดสำหรับ 768px เหมือนกับ 992px, ตรวจสอบแล้วว่าถูกต้อง) */
    .related-projects-section {
      padding: 60px 0;
    }

    .container {
      flex-direction: column;
      align-items: center;
    }

    .related-row {
      flex-direction: row;
      align-items: center;
      justify-content: center;
      gap: 20px;
    }

    .related-title {
      text-align: left;
    }

    .related-title h2 {
      font-size: 1.6rem;
      line-height: 1.1;
      margin: 0;
    }

    .slider-area {
      max-width: 180px;
    }

    .slider-viewport {
      width: 180px;
      overflow: hidden;
    }

    .image-gallery {
      transition: transform 0.4s ease;
    }

    .image-gallery a {
      /* ⬅️ [Responsive ที่แก้ไข] */
      width: 180px;
      height: 180px;
      margin-right: 7px;
    }

    .image-gallery img {
      /* ⬅️ [Responsive ที่แก้ไข] */
      width: 100%;
      height: 100%;
      margin-right: 0;
      object-fit: cover;
    }

    .arrow {
      font-size: 1.6rem;
      padding: 5px 10px;
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      z-index: 5;
    }

    .arrow.left {
      left: -30px;
    }

    .arrow.right {
      right: -30px;
    }

    .footer-text {
      color: #ccc;
      font-size: 0.7rem;
      margin: 0 10% 25px;
      text-align: center;
    }
  }

  @media (max-width: 400px) {
    .related-row {
      gap: 40px;
    }

    .related-title h2 {
      font-size: 1.4rem;
    }

    .slider-area {
      max-width: 150px;
    }

    .slider-viewport {
      width: 150px;
    }

    .image-gallery a {
      /* ⬅️ [Responsive ที่แก้ไข] */
      width: 150px;
      height: 150px;
      margin-right: 7px;
    }
    
    .image-gallery img {
        /* ⬅️ [Responsive ที่แก้ไข] */
        width: 100%;
        height: 100%;
        margin-right: 0;
    }

    .arrow.left {
      left: -25px;
    }

    .arrow.right {
      right: -25px;
    }
  }
</style>




<section class="related-projects-section">

  <div class="container">

    <div class="related-row">

      <div class="related-title">
        <h2>RELATED<br>PROJECTS</h2>
      </div>

      <div class="slider-area">

        <span class="arrow left">&lt;</span>

        <div class="slider-viewport">

          <div class="image-gallery">

            <?php
            // ⭐️ [PHP Loop ที่แก้ไขแล้ว]
            // วนลูป $footer_projects ที่ดึงมาจากด้านบน
            if (!empty($footer_projects)):
              foreach ($footer_projects as $project):
            ?>

                <a href="project_detail.php?id=<?php echo $project['id']; ?>">
                  <img src="<?php echo htmlspecialchars($project['image_path']); ?>" 
                       alt="<?php echo htmlspecialchars($project['alt_text'] ?? ''); ?>">
                </a>

            <?php
              endforeach;
            endif;
            ?>

          </div>

        </div>

        <span class="arrow right">&gt;</span>

      </div>

    </div>

  </div>

</section>


<script>
  // ⭐️ [JavaScript ที่แก้ไขแล้ว]
  const gallery = document.querySelector('.image-gallery');
  const leftArrow = document.querySelector('.arrow.left');
  const rightArrow = document.querySelector('.arrow.right');
  
  if (gallery) {
    const totalSlides = gallery.children.length;
    let currentPosition = 0;

    function getSliderValues() {
      const viewport = document.querySelector('.slider-viewport');
      // ⭐️ แก้ไขให้มองหา 'a' (ตัวสไลด์) แทน 'img'
      const firstSlide = gallery.querySelector('a'); 

      if (!firstSlide || !viewport) {
        return { slideWidth: 0, visibleSlides: 0 };
      }

      const slideStyle = window.getComputedStyle(firstSlide);
      // คำนวณความกว้างจาก 'a' (offsetWidth) และ margin 'a'
      const slideWidth = firstSlide.offsetWidth + parseFloat(slideStyle.marginRight || 0);

      const viewportWidth = viewport.offsetWidth;
      const visibleSlides = Math.round(viewportWidth / slideWidth);

      return { slideWidth, visibleSlides };
    }

    rightArrow.addEventListener('click', () => {
      const { slideWidth, visibleSlides } = getSliderValues();
      if (slideWidth === 0 || totalSlides <= visibleSlides) return; 

      const maxPosition = -(totalSlides - visibleSlides) * slideWidth;

      if (currentPosition > maxPosition) {
        currentPosition -= slideWidth;
        if (currentPosition < maxPosition) {
          currentPosition = maxPosition;
        }
        gallery.style.transform = `translateX(${currentPosition}px)`;
      }
    });

    leftArrow.addEventListener('click', () => {
      const { slideWidth } = getSliderValues();
      if (slideWidth === 0) return;

      if (currentPosition < 0) {
        currentPosition += slideWidth;
        if (currentPosition > 0) {
          currentPosition = 0;
        }
        gallery.style.transform = `translateX(${currentPosition}px)`;
      }
    });

    window.addEventListener('resize', () => {
      currentPosition = 0;
      gallery.style.transform = 'translateX(0px)';
    });
    
  } // สิ้นสุด if (gallery)
</script>