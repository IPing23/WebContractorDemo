<?php
// ไฟล์นี้คือ backend/pages/page_projects.php
// (ไฟล์นี้ถูก include โดย index.php ซึ่งควรจะมี $conn และ session_start() อยู่แล้ว)

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants)
// -----------------------------------------------------------------
define('PROJECTS_PAGE_TABLE', 'projects_page');
define('PROJECTS_ITEMS_TABLE', 'projects_items');
define('PROJECT_DETAILS_TABLE', 'project_details');
define('PROJECT_GALLERY_TABLE', 'project_gallery_images'); // --- (ส่วนที่เพิ่ม) ---

// --- ค่าการอัปโหลด ---
if (!defined('UPLOAD_DIR_SERVER')) define('UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/');
if (!defined('UPLOAD_DIR_DB')) define('UPLOAD_DIR_DB', 'uploads/');
if (!defined('MAX_FILE_SIZE')) define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
if (!defined('ALLOWED_MIMES')) define('ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml']);

$edit_item = null;      // ตัวแปรสำหรับเก็บข้อมูล Project Item ที่จะแก้ไข
$edit_details = null;   // ตัวแปรสำหรับเก็บข้อมูล Project Detail ที่จะแก้ไข
$edit_gallery = [];     // --- (ส่วนที่เพิ่ม) --- ตัวแปรสำหรับเก็บรูป Gallery

// -----------------------------------------------------------------
// 2. ฟังก์ชันสำหรับแจ้งเตือน (Notification System)
// -----------------------------------------------------------------
if (!function_exists('set_notification')) {
    function set_notification($message, $type = 'success') {
        $_SESSION['notification'] = ['message' => $message, 'type' => $type];
    }
}
if (!function_exists('display_notification')) {
    function display_notification() {
        if (isset($_SESSION['notification'])) {
            $notification = $_SESSION['notification'];
            echo '<div class="notification notification-' . htmlspecialchars($notification['type']) . '">';
            echo htmlspecialchars($notification['message']);
            echo '</div>';
            unset($_SESSION['notification']);
        }
    }
}

// -----------------------------------------------------------------
// 3. ฟังก์ชันช่วยอัปโหลดรูปภาพ (Helper Function)
// -----------------------------------------------------------------
if (!function_exists('handle_generic_upload')) {
    function handle_generic_upload($file_input_name, $old_image_path = '', $prefix = 'generic-') {
        if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] != UPLOAD_ERR_OK) {
            return $old_image_path;
        }
        $file = $_FILES[$file_input_name];
        if ($file['size'] > MAX_FILE_SIZE) throw new Exception("ไฟล์ " . $file_input_name . " ใหญ่เกิน " . (MAX_FILE_SIZE / 1024 / 1024) . " MB");
        $file_mime_type = mime_content_type($file['tmp_name']);
        if (!in_array($file_mime_type, ALLOWED_MIMES)) throw new Exception("ไฟล์ " . $file_input_name . " ต้องเป็น JPG, PNG, GIF, หรือ SVG");
        
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $file_name = uniqid($prefix, true) . '.' . $file_ext;
        $target_path_server = UPLOAD_DIR_SERVER . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $target_path_server)) {
            if (!empty($old_image_path)) {
                $old_server_path = dirname(__DIR__, 2) . '/' . $old_image_path;
                if (file_exists($old_server_path) && strpos($old_image_path, UPLOAD_DIR_DB) === 0) {
                    unlink($old_server_path);
                }
            }
            return UPLOAD_DIR_DB . $file_name;
        } else {
            throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ " . $file_input_name);
        }
    }
}

// -----------------------------------------------------------------
// 4. จัดการ LOGIC (เพิ่ม / แก้ไข / ลบ)
// -----------------------------------------------------------------

$current_project_id_for_redirect = null; 

try {
    // --- A. ตรรกะการ "POST" (บันทึกข้อมูล) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $action = $_POST['action'] ?? '';
        
        // --- (ส่วนที่แก้ไข) --- หา project_id จากหลายแหล่งมากขึ้น
        $project_id_for_action = (int)($_POST['project_id'] ?? $_POST['project_id_for_detail'] ?? $_POST['id'] ?? 0); 

        if ($project_id_for_action > 0) {
            $current_project_id_for_redirect = $project_id_for_action;
        }

        // --- A.1: บันทึก "หัวข้อหลัก" ---
        if ($action == 'save_page_title') {
            $page_title = $_POST['page_title'] ?? 'PROJECTS';
            $sql = "UPDATE " . PROJECTS_PAGE_TABLE . " SET page_title = ? WHERE id = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $page_title);
            $stmt->execute();
            set_notification('บันทึกหัวข้อหน้า Projects สำเร็จ');
            header("Location: index.php?page=projects#form-title");
            exit;

        // --- A.2: บันทึก "รายการ Project หลัก" ---
        } else if ($action == 'add_project' || $action == 'update_project') {
            $id = (int)($_POST['id'] ?? 0);
            $description = $_POST['description'] ?? '';
            $alt_text = $_POST['alt_text'] ?? '';
            $hero_small_text = $_POST['hero_small_text'] ?? ''; 
            $old_image_path = $_POST['old_image_path'] ?? '';

            $image_path = handle_generic_upload('image_path', $old_image_path, 'project-hero-');
            
            if (empty($description)) throw new Exception("กรุณากรอกคำอธิบายโปรเจกต์ (ข้อความใต้ภาพ)");
            if ($action == 'add_project' && empty($image_path)) throw new Exception("กรุณาอัปโหลดรูปภาพสำหรับโปรเจกต์ใหม่");

            if ($action == 'add_project') {
                $sql = "INSERT INTO " . PROJECTS_ITEMS_TABLE . " (image_path, alt_text, description, hero_small_text, display_order) VALUES (?, ?, ?, ?, 99)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $image_path, $alt_text, $description, $hero_small_text);
                $stmt->execute();
                $new_project_id = $conn->insert_id; 
                 // สร้าง detail record ว่างๆ ไว้ให้เลย
                 $stmt_detail = $conn->prepare("INSERT INTO " . PROJECT_DETAILS_TABLE . " (project_id) VALUES (?) ON DUPLICATE KEY UPDATE project_id=project_id"); // ป้องกัน error ถ้ามีอยู่แล้ว
                 $stmt_detail->bind_param("i", $new_project_id);
                 $stmt_detail->execute();
                 $current_project_id_for_redirect = $new_project_id; 
                set_notification('เพิ่มโปรเจกต์ใหม่สำเร็จ');
                // Redirect ไปหน้า edit ของ item ที่เพิ่งสร้าง
                header("Location: index.php?page=projects&action=edit_project&id=" . $current_project_id_for_redirect . "#form-project-" . $current_project_id_for_redirect);
                exit; 
            } else { // update_project
                $current_project_id_for_redirect = $id; 
                if ($image_path !== $old_image_path) {
                    $sql = "UPDATE " . PROJECTS_ITEMS_TABLE . " SET image_path = ?, alt_text = ?, description = ?, hero_small_text = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssssi", $image_path, $alt_text, $description, $hero_small_text, $id);
                } else {
                     $sql = "UPDATE " . PROJECTS_ITEMS_TABLE . " SET alt_text = ?, description = ?, hero_small_text = ? WHERE id = ?";
                     $stmt = $conn->prepare($sql);
                     $stmt->bind_param("sssi", $alt_text, $description, $hero_small_text, $id);
                }
                $stmt->execute();
                set_notification('บันทึกการแก้ไขโปรเจกต์หลัก (ID: ' . $id . ') สำเร็จ');
                 // Redirect กลับไปที่ฟอร์มเดิม
                 header("Location: index.php?page=projects&action=edit_project&id=" . $current_project_id_for_redirect . "#form-project-" . $current_project_id_for_redirect);
                 exit; 
            }

        // --- A.3: บันทึก "รายละเอียด Project" ---
        } else if ($action == 'save_project_details') {
            $project_id = (int)($_POST['project_id_for_detail'] ?? 0);
              $current_project_id_for_redirect = $project_id; 
            if ($project_id <= 0) throw new Exception("Invalid Project ID for saving details.");

            $main_description = $_POST['main_description'] ?? '';
            // (ลบ field อื่นๆ ที่คุณลบออกจากฟอร์ม)

             // (ลบการจัดการ Poster)

            // ใช้ INSERT ... ON DUPLICATE KEY UPDATE
            // (แก้ไข SQL ให้เหลือเฉพาะ field ที่มี)
            $sql = "INSERT INTO " . PROJECT_DETAILS_TABLE . " (project_id, main_description) 
                  VALUES (?, ?)
                  ON DUPLICATE KEY UPDATE 
                       main_description = VALUES(main_description)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $project_id, $main_description);
            $stmt->execute();
            set_notification('บันทึกรายละเอียดโปรเจกต์ (ID: ' . $project_id . ') สำเร็จ');
            // กลับไปที่ฟอร์ม details ของ project เดิม
            header("Location: index.php?page=projects&action=edit_project&id=" . $project_id . "#form-details-" . $project_id);
            exit;

        // --- (ส่วนที่เพิ่ม) A.4: เพิ่ม "Gallery Image" ---
        } else if ($action == 'add_gallery_image') {
            $project_id = (int)($_POST['project_id'] ?? 0);
            $current_project_id_for_redirect = $project_id;
            if ($project_id <= 0) throw new Exception("Invalid Project ID for adding gallery image.");

            $alt_text = $_POST['alt_text'] ?? '';
            
            // ใช้อัปโหลดไฟล์ชื่อ 'gallery_image'
            $image_path = handle_generic_upload('gallery_image', '', 'project-gallery-');

            if (empty($image_path)) {
                throw new Exception("กรุณาเลือกไฟล์รูปภาพสำหรับ Gallery");
            }

            $sql = "INSERT INTO " . PROJECT_GALLERY_TABLE . " (project_id, image_path, alt_text, display_order) VALUES (?, ?, ?, 99)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $project_id, $image_path, $alt_text);
            $stmt->execute();
            
            set_notification('เพิ่มรูปภาพใน Gallery สำเร็จ');
            header("Location: index.php?page=projects&action=edit_project&id=" . $project_id . "#form-gallery-" . $project_id);
            exit;
        }

    }

    // --- B. ตรรกะการ "GET" ---
    if (isset($_GET['action'])) {
        $action = $_GET['action'];

        // --- B.1: ลบ "Project Item" (พร้อม Details และ Gallery) ---
        if ($action == 'delete_project' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            
            // --- (ส่วนที่เพิ่ม) --- 1. ค้นหาและลบไฟล์ Gallery
            $stmt_find_gallery = $conn->prepare("SELECT image_path FROM " . PROJECT_GALLERY_TABLE . " WHERE project_id = ?");
            $stmt_find_gallery->bind_param("i", $id);
            $stmt_find_gallery->execute();
            $result_gallery = $stmt_find_gallery->get_result();
            if ($result_gallery) {
                while ($img = $result_gallery->fetch_assoc()) {
                    if (!empty($img['image_path'])) {
                        $gallery_server_path = dirname(__DIR__, 2) . '/' . $img['image_path'];
                        if (file_exists($gallery_server_path) && strpos($img['image_path'], UPLOAD_DIR_DB) === 0) {
                            unlink($gallery_server_path);
                        }
                    }
                }
            }
            $stmt_find_gallery->close();

             // 2. Find and delete associated poster file (โค้ดเดิมของคุณ)
             $stmt_find_poster = $conn->prepare("SELECT poster_path FROM " . PROJECT_DETAILS_TABLE . " WHERE project_id = ?");
             $stmt_find_poster->bind_param("i", $id);
             $stmt_find_poster->execute();
             $res_poster = $stmt_find_poster->get_result();
             if($res_poster && $poster = $res_poster->fetch_assoc()){
                 if (!empty($poster['poster_path'])) {
                     $poster_server_path = dirname(__DIR__, 2) . '/' . $poster['poster_path'];
                     if (file_exists($poster_server_path) && strpos($poster['poster_path'], UPLOAD_DIR_DB) === 0) {
                         unlink($poster_server_path);
                     }
                 }
             }
             $stmt_find_poster->close();

            // 3. Find and delete main project image file (โค้ดเดิมของคุณ)
            $stmt_find_main = $conn->prepare("SELECT image_path FROM " . PROJECTS_ITEMS_TABLE . " WHERE id = ?");
            $stmt_find_main->bind_param("i", $id);
            $stmt_find_main->execute();
            $result_main = $stmt_find_main->get_result();
            if ($result_main && $row = $result_main->fetch_assoc()) {
                if (!empty($row['image_path'])) {
                    $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
                     if (file_exists($server_path) && strpos($row['image_path'], UPLOAD_DIR_DB) === 0) {
                         unlink($server_path); 
                     }
                }
            }
            $stmt_find_main->close();

            // 4. Delete from DB (CASCADE จะลบ details และ gallery ให้อัตโนมัติ)
            $stmt_delete = $conn->prepare("DELETE FROM " . PROJECTS_ITEMS_TABLE . " WHERE id = ?");
            $stmt_delete->bind_param("i", $id);
            $stmt_delete->execute();
            
            set_notification('ลบโปรเจกต์ (ID: ' . $id . ') และไฟล์ทั้งหมดสำเร็จ'); // แก้ข้อความ
            header("Location: index.php?page=projects#table-projects");
            exit;
        }

        // --- B.2: ดึงข้อมูล "Project Item" + "Details" + "Gallery" มาแก้ไข ---
        if ($action == 'edit_project' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
              $current_project_id_for_redirect = $id; 

            // Fetch main project item (โค้ดเดิม)
            $stmt_item = $conn->prepare("SELECT * FROM " . PROJECTS_ITEMS_TABLE . " WHERE id = ?");
            $stmt_item->bind_param("i", $id);
            $stmt_item->execute();
            $result_item = $stmt_item->get_result();
            $edit_item = $result_item ? $result_item->fetch_assoc() : null; 
            $stmt_item->close();

            if($edit_item){ // Only proceed if main item exists
                // Fetch project details (โค้ดเดิม)
                $stmt_details = $conn->prepare("SELECT * FROM " . PROJECT_DETAILS_TABLE . " WHERE project_id = ?");
                $stmt_details->bind_param("i", $id);
                $stmt_details->execute();
                $result_details = $stmt_details->get_result();
                $edit_details = $result_details ? $result_details->fetch_assoc() : null;
                $stmt_details->close();

                // --- (ส่วนที่เพิ่ม) --- Fetch project gallery
                $stmt_gallery = $conn->prepare("SELECT * FROM " . PROJECT_GALLERY_TABLE . " WHERE project_id = ? ORDER BY display_order ASC, id ASC");
                $stmt_gallery->bind_param("i", $id);
                $stmt_gallery->execute();
                $result_gallery = $stmt_gallery->get_result();
                $edit_gallery = $result_gallery ? $result_gallery->fetch_all(MYSQLI_ASSOC) : [];
                $stmt_gallery->close();

            } else {
                set_notification('ไม่พบโปรเจกต์ที่ต้องการแก้ไข (ID: ' . $id . ')', 'error');
                header("Location: index.php?page=projects#table-projects");
                exit;
            }
        }
        
        // --- (ส่วนที่เพิ่ม) B.3: ลบ "Gallery Image" ---
        if ($action == 'delete_gallery_image' && isset($_GET['id']) && isset($_GET['project_id'])) {
            $gallery_image_id = (int)$_GET['id'];
            $project_id = (int)$_GET['project_id']; // ID สำหรับ Redirect
            $current_project_id_for_redirect = $project_id;

            // 1. ค้นหาไฟล์เพื่อลบ
            $stmt_find = $conn->prepare("SELECT image_path FROM " . PROJECT_GALLERY_TABLE . " WHERE id = ?");
            $stmt_find->bind_param("i", $gallery_image_id);
            $stmt_find->execute();
            $result = $stmt_find->get_result();
            if ($result && $img = $result->fetch_assoc()) {
                if (!empty($img['image_path'])) {
                    $server_path = dirname(__DIR__, 2) . '/' . $img['image_path'];
                    if (file_exists($server_path) && strpos($img['image_path'], UPLOAD_DIR_DB) === 0) {
                        unlink($server_path);
                    }
                }
            }
            $stmt_find->close();

            // 2. ลบออกจากฐานข้อมูล
            $stmt_delete = $conn->prepare("DELETE FROM " . PROJECT_GALLERY_TABLE . " WHERE id = ?");
            $stmt_delete->bind_param("i", $gallery_image_id);
            $stmt_delete->execute();

            set_notification('ลบรูปภาพออกจาก Gallery สำเร็จ');
            header("Location: index.php?page=projects&action=edit_project&id=" . $project_id . "#form-gallery-" . $project_id);
            exit;
        }

    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    if ($current_project_id_for_redirect) {
         header("Location: index.php?page=projects&action=edit_project&id=" . $current_project_id_for_redirect . "#form-project-" . $current_project_id_for_redirect);
    } else {
         header("Location: index.php?page=projects#form-title");
    }
    exit;
}

// -----------------------------------------------------------------
// 5. ดึงข้อมูลทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------

// (ส่วนที่ 1: ดึงข้อมูลหัวข้อหลัก)
$result_page = $conn->query("SELECT * FROM " . PROJECTS_PAGE_TABLE . " WHERE id = 1");
$page = $result_page ? $result_page->fetch_assoc() : ['page_title' => 'PROJECTS'];

// (ส่วนที่ 2: ดึงข้อมูลรายการ Projects สำหรับตาราง)
$sql_items = "SELECT * FROM " . PROJECTS_ITEMS_TABLE . " ORDER BY display_order ASC, id DESC"; 
$result_list = $conn->query($sql_items);

?>

<?php display_notification(); ?>


<div class="card-form" id="form-title">
    <h2>จัดการหัวข้อหน้า Projects</h2>
    
    <form action="index.php?page=projects#form-title" method="POST">
        <input type="hidden" name="action" value="save_page_title">

        <div class="form-group">
            <label for="page_title">หัวข้อหลัก (เช่น PROJECTS)</label>
            <input type="text" id="page_title" name="page_title" value="<?php echo htmlspecialchars($page['page_title'] ?? 'PROJECTS'); ?>" required>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกหัวข้อ</button>
        </div>
    </form>
</div>


<div class="card-form" id="form-project<?php echo ($edit_item ? '-' . $edit_item['id'] : ''); ?>">
    <h2><?php echo ($edit_item) ? 'แก้ไขโปรเจกต์หลัก (ID: ' . $edit_item['id'] . ')' : 'เพิ่มโปรเจกต์ใหม่'; ?></h2>
    
    <form action="index.php?page=projects#form-project<?php echo ($edit_item ? '-' . $edit_item['id'] : ''); ?>" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_item) ? 'update_project' : 'add_project'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_item) ? $edit_item['id'] : ''; ?>">
        <input type="hidden" name="old_image_path" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['image_path']) : ''; ?>">

        <div class="form-group">
            <label for="image_path">รูปภาพหลัก (แสดงในหน้ารวม และ Hero)</label>
            <input type="file" id="image_path" name="image_path" accept="image/png, image/jpeg, image/gif, image/svg+xml">
            <?php if ($edit_item && !empty($edit_item['image_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_item['image_path']); ?>" width="150" style="background: none;"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม | ขนาดไม่เกิน <?php echo (MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php else: ?>
                <small>(จำเป็นต้องใส่ สำหรับการเพิ่มใหม่ | ขนาดไม่เกิน <?php echo (MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
            <label for="alt_text">คำอธิบายรูป (Alt Text)</label>
            <input type="text" id="alt_text" name="alt_text" 
                   value="<?php echo htmlspecialchars($edit_item['alt_text'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="description">คำอธิบายโปรเจกต์ (ข้อความใต้ภาพรวม / หัวข้อใหญ่ Detail)</label>
            <textarea id="description" name="description" rows="3" required><?php echo htmlspecialchars($edit_item['description'] ?? ''); ?></textarea>
        </div>

         <div class="form-group">
            <label for="hero_small_text">ข้อความเล็กบนรูป Hero (แสดงในหน้า Detail)</label>
            <input type="text" id="hero_small_text" name="hero_small_text"
                   value="<?php echo htmlspecialchars($edit_item['hero_small_text'] ?? '') ?>">
         </div>

        <div class="form-group">
            <?php if ($edit_item): ?>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกการแก้ไขโปรเจกต์หลัก</button>
                <a href="index.php?page=projects#table-projects" class="btn btn-cancel">ยกเลิก/กลับไปที่ตาราง</a>
            <?php else: ?>
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> เพิ่มโปรเจกต์ใหม่</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($edit_item): ?>
    
    <div class="card-form" id="form-details-<?php echo $edit_item['id']; ?>">
        <h2>แก้ไขรายละเอียดโปรเจกต์ (ID: <?php echo $edit_item['id']; ?>)</h2>
        <form action="index.php?page=projects#form-details-<?php echo $edit_item['id']; ?>" method="POST" enctype="multipart/form-data">
              <input type="hidden" name="action" value="save_project_details">
              <input type="hidden" name="project_id_for_detail" value="<?php echo $edit_item['id']; ?>">

                <fieldset> <legend>เนื้อหา</legend>
                    <div class="form-group">
                        <label for="main_description">เนื้อหาหลัก (ย่อหน้าแรก)</label>
                        <textarea id="main_description" name="main_description" rows="5"><?php echo htmlspecialchars($edit_details['main_description'] ?? ''); ?></textarea>
                    </div>
                </fieldset> <div class="form-group" style="margin-top: 20px;">
                   <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกรายละเอียด</button>
              </div>
        </form>
    </div>

    <div class="card-form" id="form-gallery-<?php echo $edit_item['id']; ?>">
        <h2>จัดการ Gallery (ID: <?php echo $edit_item['id']; ?>)</h2>
        
        <form action="index.php?page=projects#form-gallery-<?php echo $edit_item['id']; ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_gallery_image">
            <input type="hidden" name="project_id" value="<?php echo $edit_item['id']; ?>">

            <fieldset>
                <legend>อัปโหลดรูปใหม่</legend>
                <div class="form-group">
                    <label for="gallery_image">ไฟล์รูปภาพ (JPG, PNG, GIF, SVG)</label>
                    <input type="file" id="gallery_image" name="gallery_image" accept="image/png, image/jpeg, image/gif, image/svg+xml" required>
                    <small>(ขนาดไม่เกิน <?php echo (MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
                </div>
                <div class="form-group">
                    <label for="alt_text_gallery">คำอธิบายรูป (Alt Text)</label>
                    <input type="text" id="alt_text_gallery" name="alt_text" placeholder="คำอธิบายรูป (ไม่บังคับ)">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> เพิ่มรูปภาพ</button>
                </div>
            </fieldset>
        </form>

        <fieldset>
            <legend>รูปภาพใน Gallery (<?php echo count($edit_gallery); ?> รูป)</legend>
            <?php if (empty($edit_gallery)): ?>
                <p>ยังไม่มีรูปภาพใน Gallery</p>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>รูปภาพ</th>
                            <th>Alt Text</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($edit_gallery as $img): ?>
                            <tr>
                                <td><img src="../<?php echo htmlspecialchars($img['image_path']); ?>" width="150" style="background: none;"></td>
                                <td><?php echo htmlspecialchars($img['alt_text'] ?? '-'); ?></td>
                                <td>
                                    <a href="index.php?page=projects&action=delete_gallery_image&id=<?php echo $img['id']; ?>&project_id=<?php echo $edit_item['id']; ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบรูปนี้?');">
                                       <i class="fas fa-trash"></i> ลบ
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </fieldset>
    </div>


<?php endif; // จบเงื่อนไข if ($edit_item) ?>


<div class="card-table" id="table-projects"> 
    <h2>โปรเจกต์ทั้งหมด</h2>
    <small>(เรียงตามลำดับการแสดงผล)</small>
    
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>ลำดับ</th>
                <th>รูปภาพหลัก</th>
                <th>คำอธิบาย (ใต้ภาพรวม)</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list && $result_list->num_rows > 0): ?>
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['display_order']; ?></td>
                    <td><img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['alt_text']); ?>" width="150" style="background: none;"></td>
                    <td><?php echo nl2br(htmlspecialchars($row['description'])); ?></td>
                    <td>
                        <a href="index.php?page=projects&action=edit_project&id=<?php echo $row['id']; ?>#form-project-<?php echo $row['id']; ?>" class="btn btn-warning"> 
                             <i class="fas fa-edit"></i> แก้ไขหลัก/รายละเอียด
                        </a>
                        <a href="index.php?page=projects&action=delete_project&id=<?php echo $row['id']; ?>" class="btn btn-danger" 
                           onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบโปรเจกต์นี้และรายละเอียดทั้งหมด?');"> <i class="fas fa-trash"></i> ลบ
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">ไม่พบข้อมูลโปรเจกต์</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<style>
/* --- สไตล์ CSS ที่คัดลอก/ปรับปรุงจาก page_about.php --- */

/* --- การ์ดหลัก --- */
.card-form, .card-table {
    background: rgba(30, 41, 59, 0.7); /* พื้นหลังการ์ด */
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1); /* เงาอ่อนๆ */
    margin-bottom: 20px;
    color: #e2e8f0; /* สีตัวหนังสือหลักในการ์ด */
}
.card-form h2, .card-table h2 {
    margin-top: 0;
    color: #fff; /* สีหัวข้อ H2 */
    border-bottom: 1px solid rgba(255, 255, 255, 0.1); /* เส้นคั่นใต้ H2 */
    padding-bottom: 10px;
    margin-bottom: 20px;
}
/* ลบ H3 ออก */


/* --- ฟอร์ม --- */
.form-group {
    margin-bottom: 20px; 
}
.form-group label {
    display: block;
    margin-bottom: 8px; 
    font-weight: 600;
    color: #cbd5e1; /* สี label */
}
.form-group input[type="text"],
.form-group input[type="date"], /* อาจจะไม่ใช้ */
.form-group input[type="number"], /* อาจจะไม่ใช้ */
.form-group input[type="file"],
.form-group textarea {
    width: 100%;
    padding: 12px; 
    border: 1px solid #475569; /* สีขอบ input */
    border-radius: 6px; 
    box-sizing: border-box; 
    background: #334155; /* พื้นหลัง input */
    color: #f1f5f9; /* สีตัวหนังสือใน input */
    transition: border-color 0.3s ease; 
}
.form-group input:focus, 
.form-group textarea:focus {
    border-color: #38bdf8; 
    outline: none; 
}

/* Placeholder */
.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #94a3b8; 
}
/* Date picker */
.form-group input[type="date"] {
    color-scheme: dark;
}

/* File Upload Button */
.form-group input[type="file"]::file-selector-button {
    background: #0ea5e9; /* สีฟ้า */
    color: #fff;
    border: none;
    padding: 10px 15px; 
    border-radius: 6px;
    cursor: pointer;
    margin-right: 10px;
    font-weight: 600;
    transition: background-color 0.2s;
}
.form-group input[type="file"]::file-selector-button:hover {
    background: #0284c7; 
}

/* Textarea */
.form-group textarea {
    font-family: inherit; 
    min-height: 80px; 
}
/* ความสูง textarea สำหรับ details */
#main_description, #concept_description { min-height: 100px; }
#features_details { min-height: 150px; }


/* Fieldset */
.form-group fieldset, /* แก้ไข Selector */
fieldset { /* เพิ่ม CSS สำหรับ fieldset ทั่วไป */
    border: 1px solid #64748b; /* สีเส้นขอบ */
    border-radius: 6px;
    padding: 20px;
    margin-top: 20px; /* เพิ่มระยะห่างด้านบน */
    margin-bottom: 20px;
}
.form-group fieldset legend, /* แก้ไข Selector */
fieldset legend { /* เพิ่ม CSS สำหรับ legend ทั่วไป */
    font-weight: bold;
    padding: 0 10px;
    color: #e2e8f0; /* สี legend */
}
.form-group small {
    color: #94a3b8; 
    display: block; 
    margin-top: 5px;
}
.form-group p {
    color: #cbd5e1; 
    margin-top: 10px;
}

/* --- ตาราง --- */
.card-table small {
    color: #94a3b8;
}
.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
.table th, .table td {
    padding: 12px 15px; 
    border: 1px solid #475569; /* สีเส้นขอบตาราง */
    text-align: left;
    vertical-align: middle;
    color: #e2e8f0; /* สีตัวหนังสือในตาราง */
}
.table th { 
    background: #334155; /* พื้นหลังหัวตาราง */
    font-weight: 600; 
}
.table tr {
    background: transparent; 
    transition: background-color 0.2s ease; 
}
.table tr:hover {
    background: rgba(51, 65, 85, 0.5); 
}

/* --- ปุ่ม --- */
.btn {
    display: inline-block;
    padding: 10px 15px; 
    color: #fff;
    text-decoration: none;
    border-radius: 6px; 
    font-size: 0.9rem;
    margin-right: 8px; 
    margin-bottom: 5px; 
    border: none; 
    cursor: pointer; 
    transition: opacity 0.2s ease; 
    font-weight: 500; 
}
.btn:hover {
    opacity: 0.85; 
}
.btn-success { background: #10b981; } /* สีเขียว */
.btn-danger { background: #ef4444; } /* สีแดง */
.btn-warning { background: #f59e0b; color: #1f2937; } /* สีเหลือง */
.btn-cancel { background: #64748b; } /* สีเทา */
.btn-icon { margin-right: 6px; } 

/* --- Notification --- */
.notification {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 6px; 
    font-weight: 500; 
    border: 1px solid;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
}
.notification-success {
    background-color: #d1fae5;
    border-color: #a7f3d0;
    color: #065f46;
}
.notification-error {
    background-color: #fee2e2;
    border-color: #fecaca;
    color: #991b1b;
}
.notification-warning {
    background-color: #fef3c7;
    border-color: #fde68a;
    color: #92400e;
}

</style>