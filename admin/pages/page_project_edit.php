<?php
// ไฟล์นี้คือ backend/pages/project_edit.php
// !!! สำคัญ: ต้องมี session_start() และ $conn (การเชื่อมต่อ) ที่ไฟล์ index.php !!!

// -----------------------------------------------------------------
// 0. ตรวจสอบ Project ID ที่ส่งมา
// -----------------------------------------------------------------
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Invalid Project ID.");
}
$project_id = (int)$_GET['id'];

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants)
// -----------------------------------------------------------------
define('SLIDER_TABLE', 'slieindex');
define('HOMEINDEX_TABLE', 'homeindex');
define('GALLERY_TABLE', 'project_gallery');

define('UPLOAD_BASE_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/');
define('UPLOAD_BASE_DIR_DB', 'uploads/');

define('POSTER_UPLOAD_DIR_SERVER', UPLOAD_BASE_DIR_SERVER . 'posters/');
define('POSTER_UPLOAD_DIR_DB', UPLOAD_BASE_DIR_DB . 'posters/');
define('POSTER_MAX_FILE_SIZE', 5 * 1024 * 1024);
define('POSTER_ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif']);

define('GALLERY_UPLOAD_DIR_SERVER', UPLOAD_BASE_DIR_SERVER . 'gallery/');
define('GALLERY_UPLOAD_DIR_DB', UPLOAD_BASE_DIR_DB . 'gallery/');
define('GALLERY_MAX_FILE_SIZE', 5 * 1024 * 1024);
define('GALLERY_ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif']);

define('VIDEO_UPLOAD_DIR_SERVER', UPLOAD_BASE_DIR_SERVER . 'videos/');
define('VIDEO_UPLOAD_DIR_DB', UPLOAD_BASE_DIR_DB . 'videos/');
define('VIDEO_MAX_FILE_SIZE', 50 * 1024 * 1024); 
define('VIDEO_ALLOWED_MIMES', ['video/mp4']); 

$project_title = '';
$home_content = null;
$gallery_images = [];
$edit_gallery_item = null; // --- ตัวแปรสำหรับเก็บข้อมูล gallery ที่จะแก้ไข ---

// -----------------------------------------------------------------
// 2. ฟังก์ชันแจ้งเตือน (Notification System)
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

// --- ฟังก์ชันสร้างชื่อไฟล์ให้ปลอดภัย และตรวจสอบไฟล์ซ้ำ ---
function sanitizeAndCheckFilename($dir_server, $original_filename) {
    $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
    $file_name_only = pathinfo($original_filename, PATHINFO_FILENAME);

    $safe_filename = preg_replace('/[^a-zA-Z0-9\-\_]/', '-', $file_name_only);
    $safe_filename = preg_replace('/\-+/', '-', $safe_filename);
    $safe_filename = trim($safe_filename, '-');
    if (empty($safe_filename)) {
        $safe_filename = 'file-' . time();
    }

    $file_name = $safe_filename . '.' . $file_ext;
    $target_path_server = $dir_server . $file_name;
    $counter = 1;

    while (file_exists($target_path_server)) {
        $file_name = $safe_filename . '-' . $counter . '.' . $file_ext;
        $target_path_server = $dir_server . $file_name;
        $counter++;
    }
    return ['filename' => $file_name, 'server_path' => $target_path_server];
}


// -----------------------------------------------------------------
// 3. จัดการ LOGIC (บันทึกเนื้อหา / เพิ่มรูป / ลบรูป / อัปโหลด Poster)
// -----------------------------------------------------------------
try {
    // --- A. ตรรกะการบันทึกข้อมูลหลัก (homeindex) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'save_content') {

        $main_description = $_POST['main_description'] ?? '';
        $concept_title = $_POST['concept_title'] ?? '';
        $concept_description = $_POST['concept_description'] ?? '';
        $features_title = $_POST['features_title'] ?? '';
        $features_details = $_POST['features_details'] ?? '';

        $old_poster_path = $_POST['old_poster_path'] ?? '';
        $old_video_path = $_POST['old_video_path'] ?? ''; 
        $poster_path_db = $old_poster_path;
        $video_path_db = $old_video_path; 

        // --- 1. ตรรกะอัปโหลด Poster ---
        if (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] == UPLOAD_ERR_OK) {
            if (!file_exists(POSTER_UPLOAD_DIR_SERVER)) {
                mkdir(POSTER_UPLOAD_DIR_SERVER, 0777, true);
            }
            if ($_FILES['poster_image']['size'] > POSTER_MAX_FILE_SIZE) {
                throw new Exception("ไฟล์ Poster ใหญ่เกิน " . (POSTER_MAX_FILE_SIZE / 1024 / 1024) . " MB");
            }
            $file_mime_type = mime_content_type($_FILES['poster_image']['tmp_name']);
            if (!in_array($file_mime_type, POSTER_ALLOWED_MIMES)) {
                throw new Exception("อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG, GIF) สำหรับ Poster");
            }
            $file_info = sanitizeAndCheckFilename(POSTER_UPLOAD_DIR_SERVER, $_FILES['poster_image']['name']);
            $target_path_server = $file_info['server_path'];
            $file_name = $file_info['filename'];

            if (move_uploaded_file($_FILES['poster_image']['tmp_name'], $target_path_server)) {
                $poster_path_db = POSTER_UPLOAD_DIR_DB . $file_name;
                if (!empty($old_poster_path)) {
                    $old_server_poster_path = dirname(__DIR__, 2) . '/' . $old_poster_path;
                    if (file_exists($old_server_poster_path) && $old_server_poster_path != $target_path_server) {
                        unlink($old_server_poster_path);
                    }
                }
            } else {
                throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ Poster");
            }
        }

        // --- 2. ตรรกะอัปโหลด Video ---
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] == UPLOAD_ERR_OK) {
            if (!file_exists(VIDEO_UPLOAD_DIR_SERVER)) {
                mkdir(VIDEO_UPLOAD_DIR_SERVER, 0777, true);
            }
            if ($_FILES['video_file']['size'] > VIDEO_MAX_FILE_SIZE) {
                throw new Exception("ไฟล์ Video ใหญ่เกิน " . (VIDEO_MAX_FILE_SIZE / 1024 / 1024) . " MB");
            }
            $file_mime_type = mime_content_type($_FILES['video_file']['tmp_name']);
            if (!in_array($file_mime_type, VIDEO_ALLOWED_MIMES)) {
                throw new Exception("อนุญาตเฉพาะไฟล์วิดีโอ (MP4) เท่านั้น");
            }
            $file_info = sanitizeAndCheckFilename(VIDEO_UPLOAD_DIR_SERVER, $_FILES['video_file']['name']);
            $target_path_server_video = $file_info['server_path'];
            $file_name_video = $file_info['filename'];

            if (move_uploaded_file($_FILES['video_file']['tmp_name'], $target_path_server_video)) {
                $video_path_db = VIDEO_UPLOAD_DIR_DB . $file_name_video;
                if (!empty($old_video_path)) {
                    $old_server_video_path = dirname(__DIR__, 2) . '/' . $old_video_path;
                    if (file_exists($old_server_video_path) && $old_server_video_path != $target_path_server_video) {
                        unlink($old_server_video_path);
                    }
                }
            } else {
                throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ Video");
            }
        }

        // --- 3. บันทึกลงฐานข้อมูล ---
        $sql_upsert = "INSERT INTO " . HOMEINDEX_TABLE .
                        " (project_id, main_description, concept_title, concept_description, features_title, features_details, video_url, poster_path) " .
                        " VALUES (?, ?, ?, ?, ?, ?, ?, ?) " .
                        " ON DUPLICATE KEY UPDATE " .
                        " main_description = VALUES(main_description), concept_title = VALUES(concept_title), concept_description = VALUES(concept_description), " .
                        " features_title = VALUES(features_title), features_details = VALUES(features_details), video_url = VALUES(video_url), poster_path = VALUES(poster_path)";
        $stmt_upsert = $conn->prepare($sql_upsert);
        $stmt_upsert->bind_param("isssssss", $project_id, $main_description, $concept_title, $concept_description, $features_title, $features_details, $video_path_db, $poster_path_db);
        $stmt_upsert->execute();
        set_notification('บันทึกเนื้อหาสำเร็จ');
        header("Location: index.php?page=project_edit&id=" . $project_id);
        exit;
    }

    // --- B. ตรรกะการเพิ่มรูปภาพ Gallery ---
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add_gallery') {
        $alt_text = $_POST['alt_text'] ?? '';
        $grid_class = $_POST['grid_class'] ?? '';

        if (isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] == UPLOAD_ERR_OK) {
            if (!file_exists(GALLERY_UPLOAD_DIR_SERVER)) {
                mkdir(GALLERY_UPLOAD_DIR_SERVER, 0777, true);
            }
            if ($_FILES['gallery_image']['size'] > GALLERY_MAX_FILE_SIZE) {
                throw new Exception("ไฟล์ Gallery ใหญ่เกิน " . (GALLERY_MAX_FILE_SIZE / 1024 / 1024) . " MB");
            }
            $file_mime_type = mime_content_type($_FILES['gallery_image']['tmp_name']);
            if (!in_array($file_mime_type, GALLERY_ALLOWED_MIMES)) {
                throw new Exception("อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG, GIF) สำหรับ Gallery");
            }
            $file_info = sanitizeAndCheckFilename(GALLERY_UPLOAD_DIR_SERVER, $_FILES['gallery_image']['name']);
            $target_path_server = $file_info['server_path'];
            $file_name = $file_info['filename'];
            $gallery_image_path_db = GALLERY_UPLOAD_DIR_DB . $file_name;

            if (move_uploaded_file($_FILES['gallery_image']['tmp_name'], $target_path_server)) {
                $sql_insert_gallery = "INSERT INTO " . GALLERY_TABLE . " (project_id, image_path, alt_text, grid_class) VALUES (?, ?, ?, ?)";
                $stmt_insert_gallery = $conn->prepare($sql_insert_gallery);
                $stmt_insert_gallery->bind_param("isss", $project_id, $gallery_image_path_db, $alt_text, $grid_class);
                $stmt_insert_gallery->execute();
                set_notification('เพิ่มรูปภาพในแกลเลอรี่สำเร็จ');
            } else {
                throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ Gallery");
            }
        } else {
            throw new Exception("กรุณาเลือกไฟล์รูปภาพสำหรับแกลเลอรี่");
        }
        // !!! แก้ไข: เพิ่ม Anchor Link เมื่อเพิ่มเสร็จ !!!
        header("Location: index.php?page=project_edit&id=" . $project_id . "#edit-gallery-form");
        exit;
    }

    // --- C. ตรรกะการลบรูปภาพ Gallery ---
    if (isset($_GET['action']) && $_GET['action'] == 'delete_gallery' && isset($_GET['gallery_id'])) {
        $gallery_id_to_delete = (int)$_GET['gallery_id'];
        $stmt_find_gal = $conn->prepare("SELECT image_path FROM " . GALLERY_TABLE . " WHERE gallery_id = ? AND project_id = ?");
        $stmt_find_gal->bind_param("ii", $gallery_id_to_delete, $project_id);
        $stmt_find_gal->execute();
        $result_gal = $stmt_find_gal->get_result();

        if ($row_gal = $result_gal->fetch_assoc()) {
            $server_path_gal = dirname(__DIR__, 2) . '/' . $row_gal['image_path'];
            if (file_exists($server_path_gal)) {
                unlink($server_path_gal);
            }
            $stmt_delete_gal = $conn->prepare("DELETE FROM " . GALLERY_TABLE . " WHERE gallery_id = ?");
            $stmt_delete_gal->bind_param("i", $gallery_id_to_delete);
            $stmt_delete_gal->execute();
            set_notification('ลบรูปภาพ (ID: ' . $gallery_id_to_delete . ') ออกจากแกลเลอรี่สำเร็จ');
        } else {
            set_notification('ไม่พบรูปภาพที่ต้องการลบ', 'error');
        }
        // !!! แก้ไข: เพิ่ม Anchor Link เมื่อลบเสร็จ !!!
        header("Location: index.php?page=project_edit&id=" . $project_id . "#edit-gallery-form");
        exit;
    }

    // --- D. ตรรกะการแก้ไขรูปภาพ Gallery (POST) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'edit_gallery') {
        $gallery_id = (int)$_POST['gallery_id'];
        $alt_text = $_POST['alt_text'] ?? '';
        $grid_class = $_POST['grid_class'] ?? '';
        $old_image_path = $_POST['old_image_path'] ?? '';
        $image_path_db = $old_image_path; 

        // ตรวจสอบว่ามีการอัปโหลดไฟล์ใหม่หรือไม่ (ใช้ชื่อ 'new_gallery_image' ตามฟอร์ม)
        if (isset($_FILES['new_gallery_image']) && $_FILES['new_gallery_image']['error'] == UPLOAD_ERR_OK) {
            if (!file_exists(GALLERY_UPLOAD_DIR_SERVER)) {
                mkdir(GALLERY_UPLOAD_DIR_SERVER, 0777, true);
            }
            if ($_FILES['new_gallery_image']['size'] > GALLERY_MAX_FILE_SIZE) {
                throw new Exception("ไฟล์ Gallery ใหม่ใหญ่เกิน " . (GALLERY_MAX_FILE_SIZE / 1024 / 1024) . " MB");
            }
            $file_mime_type = mime_content_type($_FILES['new_gallery_image']['tmp_name']);
            if (!in_array($file_mime_type, GALLERY_ALLOWED_MIMES)) {
                throw new Exception("อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG, GIF) สำหรับ Gallery");
            }
            $file_info = sanitizeAndCheckFilename(GALLERY_UPLOAD_DIR_SERVER, $_FILES['new_gallery_image']['name']);
            $target_path_server = $file_info['server_path'];
            $file_name = $file_info['filename'];
            
            if (move_uploaded_file($_FILES['new_gallery_image']['tmp_name'], $target_path_server)) {
                $image_path_db = GALLERY_UPLOAD_DIR_DB . $file_name;
                if (!empty($old_image_path)) {
                    $old_server_path = dirname(__DIR__, 2) . '/' . $old_image_path;
                    if (file_exists($old_server_path) && $old_server_path != $target_path_server) {
                        unlink($old_server_path);
                    }
                }
            } else {
                throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ Gallery ใหม่");
            }
        }

        // อัปเดตฐานข้อมูล
        $sql_update_gallery = "UPDATE " . GALLERY_TABLE . " SET image_path = ?, alt_text = ?, grid_class = ? WHERE gallery_id = ? AND project_id = ?";
        $stmt_update_gallery = $conn->prepare($sql_update_gallery);
        $stmt_update_gallery->bind_param("sssii", $image_path_db, $alt_text, $grid_class, $gallery_id, $project_id);
        $stmt_update_gallery->execute();
        set_notification('แก้ไขข้อมูลรูปภาพ (ID: ' . $gallery_id . ') สำเร็จ');
        // !!! แก้ไข: เพิ่ม Anchor Link เมื่อแก้ไขเสร็จ !!!
        header("Location: index.php?page=project_edit&id=" . $project_id . "#edit-gallery-form");
        exit;
    }

    // --- E. ตรรกะการ "ดึงข้อมูล Gallery มาแก้ไข" (GET) ---
    if (isset($_GET['action']) && $_GET['action'] == 'edit_gallery' && isset($_GET['gallery_id'])) {
        $gallery_id_to_edit = (int)$_GET['gallery_id'];
        $stmt_edit_gal = $conn->prepare("SELECT * FROM " . GALLERY_TABLE . " WHERE gallery_id = ? AND project_id = ?");
        $stmt_edit_gal->bind_param("ii", $gallery_id_to_edit, $project_id);
        $stmt_edit_gal->execute();
        $result_edit_gal = $stmt_edit_gal->get_result();
        $edit_gallery_item = $result_edit_gal->fetch_assoc();
        
        if (!$edit_gallery_item) {
            set_notification('ไม่พบรูปภาพแกลเลอรี่ที่ต้องการแก้ไข', 'error');
            // !!! แก้ไข: เพิ่ม Anchor Link แม้ว่าจะไม่พบ !!!
            header("Location: index.php?page=project_edit&id=" . $project_id . "#edit-gallery-form");
            exit;
        }
    }

    // -----------------------------------------------------------------
    // 4. ดึงข้อมูลมาแสดงผลในฟอร์ม (READ)
    // -----------------------------------------------------------------

    $stmt_proj_title = $conn->prepare("SELECT overlay_text FROM " . SLIDER_TABLE . " WHERE id = ?");
    $stmt_proj_title->bind_param("i", $project_id);
    $stmt_proj_title->execute();
    $result_proj_title = $stmt_proj_title->get_result();
    if ($proj_row = $result_proj_title->fetch_assoc()) {
        $project_title = $proj_row['overlay_text'];
    } else {
        die("Error: Project Title not found.");
    }

    $stmt_home = $conn->prepare("SELECT * FROM " . HOMEINDEX_TABLE . " WHERE project_id = ?");
    $stmt_home->bind_param("i", $project_id);
    $stmt_home->execute();
    $result_home = $stmt_home->get_result();
    $home_content = $result_home->fetch_assoc();

    $stmt_gallery = $conn->prepare("SELECT gallery_id, image_path, alt_text, grid_class FROM " . GALLERY_TABLE . " WHERE project_id = ? ORDER BY gallery_id ASC");
    $stmt_gallery->bind_param("i", $project_id);
    $stmt_gallery->execute();
    $result_gallery = $stmt_gallery->get_result();
    while ($row = $result_gallery->fetch_assoc()) {
        $gallery_images[] = $row;
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    // !!! แก้ไข: เพิ่ม Anchor Link เมื่อเกิด Error !!!
    header("Location: index.php?page=project_edit&id=" . $project_id . "#edit-gallery-form");
    exit;
}

?>

<?php display_notification(); ?>

<h1>จัดการเนื้อหา: <?php echo htmlspecialchars($project_title); ?> (ID: <?php echo $project_id; ?>)</h1>

<div style="margin-bottom: 20px;">
    <a href="index.php?page=slider" class="btn-cancel">ย้อนกลับ</a> 
</div>

<div class="form-card">
    <h2>เนื้อหาหลัก & วิดีโอ</h2>
    <form action="index.php?page=project_edit&id=<?php echo $project_id; ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_content">
        <input type="hidden" name="old_poster_path" value="<?php echo htmlspecialchars($home_content['poster_path'] ?? ''); ?>">
        <input type="hidden" name="old_video_path" value="<?php echo htmlspecialchars($home_content['video_url'] ?? ''); ?>"> 
        
        <div class="form-group">
            <label for="main_description">คำอธิบายหลัก (Main Description):</label>
            <textarea id="main_description" name="main_description" rows="5"><?php echo htmlspecialchars($home_content['main_description'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="concept_title">หัวข้อ Concept:</label>
            <input type="text" id="concept_title" name="concept_title" value="<?php echo htmlspecialchars($home_content['concept_title'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="concept_description">คำอธิบาย Concept:</label>
            <textarea id="concept_description" name="concept_description" rows="5"><?php echo htmlspecialchars($home_content['concept_description'] ?? ''); ?></textarea>
        </div>

         <div class="form-group">
            <label for="features_title">หัวข้อ Features:</label>
            <input type="text" id="features_title" name="features_title" value="<?php echo htmlspecialchars($home_content['features_title'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="features_details">รายละเอียด Features (ใส่ 1 บรรทัดต่อ 1 ย่อหน้า):</label>
            <textarea id="features_details" name="features_details" rows="8"><?php echo htmlspecialchars($home_content['features_details'] ?? ''); ?></textarea>
        </div>

        <hr>

        <div class="form-group">
            <label for="video_file">อัปโหลดไฟล์วิดีโอ (MP4):</label>
            <input type="file" id="video_file" name="video_file" accept="<?php echo implode(',', VIDEO_ALLOWED_MIMES); ?>">
            
            <?php if (!empty($home_content['video_url'])): ?>
                <p>ไฟล์ปัจจุบัน: <?php echo htmlspecialchars($home_content['video_url']); ?></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้ไฟล์เดิม | ไม่เกิน <?php echo (VIDEO_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php else: ?>
                <small>(ไม่เกิน <?php echo (VIDEO_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="poster_image">ภาพปกวิดีโอ (Poster Image - สำหรับวิดีโอในเครื่อง):</label>
            <input type="file" id="poster_image" name="poster_image" accept="<?php echo implode(',', POSTER_ALLOWED_MIMES); ?>">
            <?php if (!empty($home_content['poster_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($home_content['poster_path']); ?>" width="150"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม | ไม่เกิน <?php echo (POSTER_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php else: ?>
                <small>(ไม่เกิน <?php echo (POSTER_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <button type="submit" class="btn-save">บันทึกเนื้อหา</button>
        </div>

    </form>
</div>
<div class="list-card">
    <h2>แกลเลอรี่รูปภาพ</h2>

    <div id="edit-gallery-form" class="form-card" style="margin-bottom: 20px; border: 1px solid #ccc;  <?php echo ($edit_gallery_item) ? '#fdf8e7' : '#fdfdfd'; ?>;">
        
        <h3><?php echo ($edit_gallery_item) ? 'แก้ไขรูปภาพ (ID: ' . $edit_gallery_item['gallery_id'] . ')' : 'เพิ่มรูปภาพใหม่'; ?></h3>
        
        <form action="index.php?page=project_edit&id=<?php echo $project_id; ?>" method="POST" enctype="multipart/form-data">
            
            <?php if ($edit_gallery_item): ?>
                <input type="hidden" name="action" value="edit_gallery">
                <input type="hidden" name="gallery_id" value="<?php echo $edit_gallery_item['gallery_id']; ?>">
                <input type="hidden" name="old_image_path" value="<?php echo htmlspecialchars($edit_gallery_item['image_path']); ?>">
            <?php else: ?>
                <input type="hidden" name="action" value="add_gallery">
            <?php endif; ?>

            <div class="form-group">
                <label for="gallery_image"><?php echo ($edit_gallery_item) ? 'เปลี่ยนรูปภาพ (เลือกไฟล์ใหม่):' : 'เลือกรูปภาพ:'; ?></label>
                
                <input type="file" id="gallery_image" 
                       name="<?php echo ($edit_gallery_item) ? 'new_gallery_image' : 'gallery_image'; ?>" 
                       accept="<?php echo implode(',', GALLERY_ALLOWED_MIMES); ?>" 
                       <?php echo ($edit_gallery_item) ? '' : 'required'; ?>>
                
                <?php if ($edit_gallery_item): ?>
                    <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_gallery_item['image_path']); ?>" width="100" style="margin-top: 5px; border: 1px solid #ddd; border-radius: 4px;"></p>
                    <small>(หากไม่เลือก จะใช้รูปเดิม | ไม่เกิน <?php echo (GALLERY_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
                <?php else: ?>
                    <small>(ไม่เกิน <?php echo (GALLERY_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="alt_text">คำอธิบายรูป (Alt Text):</label>
                <input type="text" id="alt_text" name="alt_text" placeholder="คำอธิบายสั้นๆ เกี่ยวกับรูป" value="<?php echo htmlspecialchars($edit_gallery_item['alt_text'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="grid_class">Grid Class (สำหรับ CSS):</label>
                <input type="text" id="grid_class" name="grid_class" placeholder="เช่น span-2, tall (ถ้ามี)" value="<?php echo htmlspecialchars($edit_gallery_item['grid_class'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <?php if ($edit_gallery_item): ?>
                    <button type="submit" class="btn-save">บันทึกการเปลี่ยนแปลง</button>
                    <a href="index.php?page=project_edit&id=<?php echo $project_id; ?>#edit-gallery-form" class="btn-cancel">ยกเลิก</a>
                <?php else: ?>
                    <button type="submit" class="btn-add">เพิ่มรูปภาพ</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <h3>รูปภาพที่มีอยู่</h3>
    <?php if (!empty($gallery_images)): ?>
        <table>
            <thead>
                <tr>
                    <th>Gallery ID</th>
                    <th>รูปภาพ (คลิกเพื่อแก้ไข)</th>
                    <th>Alt Text</th>
                    <th>Grid Class</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($gallery_images as $img): ?>
                <tr>
                    <td><?php echo $img['gallery_id']; ?></td>
                    <td>
                        <a href="index.php?page=project_edit&id=<?php echo $project_id; ?>&action=edit_gallery&gallery_id=<?php echo $img['gallery_id']; ?>#edit-gallery-form">
                            <img src="../<?php echo htmlspecialchars($img['image_path']); ?>" width="100">
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($img['alt_text']); ?></td>
                    <td><?php echo htmlspecialchars($img['grid_class']); ?></td>
                    <td>
                        <a href="index.php?page=project_edit&id=<?php echo $project_id; ?>&action=edit_gallery&gallery_id=<?php echo $img['gallery_id']; ?>#edit-gallery-form" 
                           class="btn-edit">
                            แก้ไข
                        </a>

                        <a href="index.php?page=project_edit&id=<?php echo $project_id; ?>&action=delete_gallery&gallery_id=<?php echo $img['gallery_id']; ?>"
                            class="btn-delete"
                            onclick="return confirm('ต้องการลบรูปภาพนี้ออกจากแกลเลอรี่?');">ลบ</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>ยังไม่มีรูปภาพในแกลเลอรี่</p>
    <?php endif; ?>

</div>


</div> 
<style>
/* --- Basic Layout & Spacing --- */
.project-edit-container {
    padding: 20px;
}

h1 {
    margin-bottom: 25px;
    border-bottom: 2px solid #eee;
    padding-bottom: 10px;
}

h2, h3 {
    margin-top: 0;
    margin-bottom: 15px;
}

.form-card, .list-card {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.form-group {
    margin-bottom: 20px;
}

hr {
    border: 0;
    border-top: 1px solid #eee;
    margin: 30px 0;
}

/* --- Form Elements --- */
label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #333;
}

input[type="text"],
input[type="url"],
input[type="file"],
textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    box-sizing: border-box; 
    font-size: 1em;
    line-height: 1.5;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

input[type="file"] {
    padding: 8px 12px;
}

small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 0.9em;
}

/* --- Image Previews --- */
.form-group p img,
.list-card table img {
    border: 1px solid #eee;
    border-radius: 4px;
    margin-top: 5px;
    max-width: 150px;
    height: auto;
    display: block;
}

/* --- Buttons --- */
button, .btn-cancel, .btn-edit, .btn-delete, .btn-add, .btn-save {
    display: inline-block;
    padding: 10px 18px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    font-size: 1em;
    margin-right: 10px;
    transition: background-color 0.2s ease;
}
button:last-child, .btn-cancel:last-child {
    margin-right: 0;
}

.btn-save, .btn-add {
    background-color: #28a745;
    color: white;
}
.btn-save:hover, .btn-add:hover {
    background-color: #218838;
}

.btn-cancel {
    background-color: #6c757d;
    color: white;
}
.btn-cancel:hover {
    background-color: #5a6268;
}

.btn-delete {
    background-color: #dc3545;
    color: white;
}
.btn-delete:hover {
    background-color: #c82333;
}

.btn-edit {
    background-color: #007bff;
    color: white;
}
.btn-edit:hover {
    background-color: #0056b3;
}


/* --- Table Styling --- */
.list-card table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.list-card th,
.list-card td {
    border: 1px solid #ddd;
    padding: 10px 12px;
    text-align: left;
    vertical-align: middle;
}

.list-card th {
    font-weight: bold;
}

.list-card tbody tr:nth-child(even) {
}

.list-card td img {
    max-width: 100px;
    display: block;
    margin: 0 auto; 
}
/* !!! เพิ่ม: ทำให้รูปในตารางเป็น cursor pointer !!! */
.list-card td img:hover {
    cursor: pointer;
    opacity: 0.8;
}

.list-card td:last-child { 
    white-space: nowrap;
    width: 1%;
}

/* --- Notification Styling --- */
.notification {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
    font-weight: bold;
    border: 1px solid;
}
.notification-success {
    background-color: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
}
.notification-error {
    background-color: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}

</style>