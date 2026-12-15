<?php
include 'auth_check.php';
include '../db_connect.php'; 
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="th">
<head>
     <meta charset="UTF-8">
     <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Admin WebContractor</title>
     <link rel="icon" type="image/png" href="../img/Subtract.png" />

         <link rel="preconnect" href="https://fonts.googleapis.com">
          <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
          <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400..700&family=Silkscreen:wght@400;700&display=swap" rel="stylesheet">
    
         <link rel="stylesheet" href="css/admin_style_new.css">

         <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
     
              </head>
<body>


     <div class="background-aurora"></div>

     <div class="sidebar-overlay" id="sidebar-overlay"></div>

     <?php include 'admin_sidebar.php'; // Sidebar จะลอยอยู่ด้านซ้าย ?>

     <main class="main-content"> <header class="main-header">
               
               <button class="mobile-menu-toggle" id="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
               </button>

               <div class="header-title">
                    <?php
                         if ($page == 'slider') echo 'จัดการสไลด์';
                         elseif ($page == '') echo 'จัดการหาHome';
                         elseif ($page == 'news') echo 'จัดการข่าว (CONSTRUCT)';
                         elseif ($page == 'events') echo 'จัดการอีเวนต์ (Events)';
                         elseif ($page == 'about') echo 'จัดการหน้า about us';
                         else echo 'หน้าหลัก (slider)';
                    ?>
               </div>
               <div class="header-user">
                    <i class="fas fa-user-circle"></i>
                                    <span>Hello, Admin</span> 
                    <a href="logout.php">ออกจากระบบ</a>
               </div>
          </header>

          <div class="content-wrapper">
               <?php
               $page_path = "pages/page_{$page}.php";
               if (file_exists($page_path)) {
                    include $page_path;
               } else {
                    // เปลี่ยนข้อความต้อนรับให้เข้ากับธีม
                    echo '<div class="welcome-card">';
                    echo '<h2>ยินดีต้อนรับสู่ระบบหลังบ้าน</h2>';
                    echo '<p>กรุณาเลือกเมนูจากด้านซ้ายเพื่อเริ่มจัดการข้อมูล</p>';
                    echo '</div>';
               }
               ?>
          </div>
     </main>

     <script>
          document.addEventListener('DOMContentLoaded', () => {
               const menuToggle = document.getElementById('mobile-menu-toggle');
               const overlay = document.getElementById('sidebar-overlay');
               const sidebar = document.querySelector('.sidebar');

               function toggleMenu() {
                    document.body.classList.toggle('sidebar-open');
               }
               if (menuToggle) menuToggle.addEventListener('click', toggleMenu);
               if (overlay) overlay.addEventListener('click', toggleMenu);
          });
     </script>
</body>
</html>
<?php
$conn->close();
?>