<?php
// ไฟล์นี้คือ backend/pages/page_lifeatwebcontractor.php
// (สันนิษฐานว่า session_start() และ $conn (MySQLi) ถูกเรียกใน index.php แล้ว)

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants)
// -----------------------------------------------------------------

define('HERO_TABLE', 'page_hero');
define('GALLERY_TABLE', 'page_gallery');
define('PAGE_KEY', 'life_at_webcontractor'); 

/**
 * Path จริงของโฟลเดอร์ uploads (สำหรับ PHP)
 * (แก้ไข) ชี้ไปที่ /uploads/ ที่ Root ให้เหมือน page_slider.php
 */
define('UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/');

/**
 * Path ที่จะเก็บลง DB (สำหรับ HTML)
 * (แก้ไข) เปลี่ยนเป็น 'uploads/' ให้เหมือน page_slider.php
 */
define('UPLOAD_DIR_DB', 'uploads/');

// --- ค่าการอัปโหลด ---
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml']); 

$edit_gallery_item = null; 

// -----------------------------------------------------------------
// 2. ฟังก์ชันสำหรับแจ้งเตือน (Notification System)
// -----------------------------------------------------------------

function set_notification($message, $type = 'success') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type
    ];
}

function display_notification() {
    if (isset($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        echo '<div class="notification notification-' . htmlspecialchars($notification['type']) . '">';
        echo htmlspecialchars($notification['message']);
        echo '</div>';
        unset($_SESSION['notification']); 
    }
}


/**
 * ฟังก์ชันช่วยในการอัปโหลดไฟล์ (จาก page_slider.php)
 */
function handle_upload($file_input, $old_image_path = '') {
    global $conn; 
    
    if (!isset($file_input) || $file_input['error'] != UPLOAD_ERR_OK) {
        return $old_image_path; 
    }
    
    if ($file_input['size'] > MAX_FILE_SIZE) {
        throw new Exception("ไฟล์มีขนาดใหญ่เกิน " . (MAX_FILE_SIZE / 1024 / 1024) . " MB");
    }

    $file_mime_type = mime_content_type($file_input['tmp_name']);
    if (!in_array($file_mime_type, ALLOWED_MIMES)) {
        throw new Exception("อนุญาตเฉพาะไฟล์ JPG, PNG, GIF, SVG เท่านั้น (พบ: $file_mime_type)");
    }
    
    $file_ext = strtolower(pathinfo($file_input['name'], PATHINFO_EXTENSION));
    $file_name = uniqid('img-', true) . '.' . $file_ext;
    
    $target_path_server = UPLOAD_DIR_SERVER . $file_name;
    $image_path_db = UPLOAD_DIR_DB . $file_name;

    if (move_uploaded_file($file_input['tmp_name'], $target_path_server)) {
        // ลบรูปเก่า (ถ้ามี)
        if (!empty($old_image_path)) {
            
            // (แก้ไข) ใช้ Path แบบ Root เหมือน page_slider.php
            $old_server_path = dirname(__DIR__, 2) . '/' . $old_image_path;
            
            // (สำคัญ) ตรวจสอบว่า path เก่าเป็น img/ (ของเก่า) หรือ uploads/ (ของใหม่)
            $is_safe_to_delete = strpos($old_image_path, 'uploads/') === 0 || strpos($old_image_path, 'img/') === 0;

            if (file_exists($old_server_path) && $is_safe_to_delete) { 
                unlink($old_server_path);
            }
        }
        return $image_path_db; // คืนค่า Path ใหม่
    } else {
        throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ไปยัง " . UPLOAD_DIR_SERVER);
    }
}


// -----------------------------------------------------------------
// 3. จัดการ LOGIC (เพิ่ม / แก้ไข / ลบ)
// -----------------------------------------------------------------

try {
    
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
        
        switch ($_POST['action']) {

            case 'update_hero':
                $hero_title = $_POST['hero_title'] ?? '';
                $content_title = $_POST['content_title'] ?? '';
                $content_paragraph = $_POST['content_paragraph'] ?? '';
                $old_image_path = $_POST['old_hero_image'] ?? '';

                $hero_image_path = handle_upload($_FILES['hero_image'], $old_image_path);
                
                $sql = "INSERT INTO " . HERO_TABLE . "
                            (page_name, hero_title, content_title, content_paragraph, hero_image_path)
                        VALUES (?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                            hero_title = VALUES(hero_title),
                            content_title = VALUES(content_title),
                            content_paragraph = VALUES(content_paragraph),
                            hero_image_path = VALUES(hero_image_path)";
                $stmt = $conn->prepare($sql);
                $page_key_var = PAGE_KEY;
                $stmt->bind_param("sssss", $page_key_var, $hero_title, $content_title, $content_paragraph, $hero_image_path);
                $stmt->execute();
                set_notification('อัปเดตข้อมูล Hero สำเร็จ');
                break;

            case 'add_gallery':
                if (!isset($_FILES['gallery_image']) || $_FILES['gallery_image']['error'] != UPLOAD_ERR_OK) {
                    throw new Exception("กรุณาเลือกรูปภาพสำหรับ Gallery");
                }
                
                $image_alt = $_POST['image_alt'] ?? '';
                $sort_order = (int)($_POST['sort_order'] ?? 10);
                
                $image_path_db = handle_upload($_FILES['gallery_image'], '');
                
                $sql = "INSERT INTO " . GALLERY_TABLE . " (page_name, image_path, image_alt, sort_order) 
                VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $page_key_var = PAGE_KEY; // <-- เพิ่มบรรทัดนี้
                $stmt->bind_param("sssi", $page_key_var, $image_path_db, $image_alt, $sort_order); // <-- แก้ไขตรงนี้
                $stmt->execute();
                set_notification('เพิ่มรูปภาพ Gallery ใหม่สำเร็จ');
                break;

             case 'update_gallery':
                $id = (int)$_POST['id'];
                $image_alt = $_POST['image_alt'] ?? '';
                $sort_order = (int)($_POST['sort_order'] ?? 10);
                $old_image_path = $_POST['old_image_path'] ?? '';
                
                $image_path_db = handle_upload($_FILES['gallery_image'], $old_image_path);

                $sql = "UPDATE " . GALLERY_TABLE . " SET 
                image_path = ?, 
                image_alt = ?, 
                sort_order = ?
                WHERE id = ?";
                $stmt = $conn->prepare($sql);
                // $page_key_var = PAGE_KEY; // <-- ลบบรรทัดนี้ทิ้ง
                 $stmt->bind_param("ssii", $image_path_db, $image_alt, $sort_order, $id); // <-- แก้ไขประเภทเป็น "ssii" และตัวแปรให้ถูกต้อง
                $stmt->execute();
                set_notification('บันทึกการแก้ไข Gallery (ID: ' . $id . ') สำเร็จ');
                break;
        }

        header("Location: index.php?page=lifeatwebcontractor");
        exit;
    }

    if (isset($_GET['action']) && isset($_GET['id'])) {
        
        $id = (int)$_GET['id'];
        
        switch ($_GET['action']) {
        
            case 'delete_gallery':
                $stmt_find = $conn->prepare("SELECT image_path FROM " . GALLERY_TABLE . " WHERE id = ?");
                $stmt_find->bind_param("i", $id);
                $stmt_find->execute();
                $result = $stmt_find->get_result();
                
                if ($row = $result->fetch_assoc()) {
                    
                    // (แก้ไข) ใช้ Path แบบ Root เหมือน page_slider.php
                    $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
                    if (file_exists($server_path)) {
                        unlink($server_path); 
                    }
                }
                
                $stmt_delete = $conn->prepare("DELETE FROM " . GALLERY_TABLE . " WHERE id = ?");
                $stmt_delete->bind_param("i", $id);
                $stmt_delete->execute();
                
                set_notification('ลบ Gallery Item (ID: ' . $id . ') สำเร็จ');
                header("Location: index.php?page=lifeatwebcontractor");
                exit;
                
            case 'edit_gallery':
                $stmt = $conn->prepare("SELECT * FROM " . GALLERY_TABLE . " WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $edit_gallery_item = $result->fetch_assoc();
                break;
        }
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    header("Location: index.php?page=lifeatwebcontractor");
    exit;
}

// -----------------------------------------------------------------
// 4. ดึงข้อมูลทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------

$hero_data = [];
$sql_hero = "SELECT * FROM " . HERO_TABLE . " WHERE page_name = '" . PAGE_KEY . "' LIMIT 1";
$result_hero = $conn->query($sql_hero);
if ($result_hero && $result_hero->num_rows > 0) {
    $hero_data = $result_hero->fetch_assoc();
}

$sql_gallery = "SELECT * FROM " . GALLERY_TABLE . " WHERE page_name = '" . PAGE_KEY . "' ORDER BY sort_order ASC, id DESC";
$result_gallery_list = $conn->query($sql_gallery);

?>

<?php display_notification(); ?>

<div class="form-card">
    <h2>จัดการส่วน Hero & Content</h2>
    
    <form action="index.php?page=lifeatwebcontractor" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="update_hero">
        <input type="hidden" name="old_hero_image" value="<?php echo htmlspecialchars($hero_data['hero_image_path'] ?? ''); ?>">

        <div class="form-group">
            <label for="hero_title">Hero Title:</label>
            <input type="text" id="hero_title" name="hero_title" value="<?php echo htmlspecialchars($hero_data['hero_title'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="content_title">Content Title:</label>
            <input type="text" id="content_title" name="content_title" value="<?php echo htmlspecialchars($hero_data['content_title'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="content_paragraph">Content Paragraph:</label>
            <textarea id="content_paragraph" name="content_paragraph" rows="4"><?php echo htmlspecialchars($hero_data['content_paragraph'] ?? ''); ?></textarea>
        </div>

        
        <div class="form-group">
            <label for="hero_image">Hero Image:</label>
            <input type="file" id="hero_image" name="hero_image" accept="image/*">
            <?php if (!empty($hero_data['hero_image_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($hero_data['hero_image_path']); ?>" width="200" style="margin-top: 10px;"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม)</small>
            <?php else: ?>
                <p>(ยังไม่มีรูปภาพ)</p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <button type="submit" class="btn-save">บันทึกข้อมูล Hero</button>
        </div>
    </form>
</div>


<div class="form-card">
    <h2><?php echo ($edit_gallery_item) ? 'แก้ไข Gallery Item (ID: ' . $edit_gallery_item['id'] . ')' : 'เพิ่ม Gallery Item ใหม่'; ?></h2>
    
    <form action="index.php?page=lifeatwebcontractor" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_gallery_item) ? 'update_gallery' : 'add_gallery'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_gallery_item) ? $edit_gallery_item['id'] : ''; ?>">
        <input type="hidden" name="old_image_path" value="<?php echo ($edit_gallery_item) ? htmlspecialchars($edit_gallery_item['image_path']) : ''; ?>">
        
        <div class="form-group">
            <label for="image_alt">คำอธิบายรูป (Alt Text):</label>
            <input type="text" id="image_alt" name="image_alt" value="<?php echo ($edit_gallery_item) ? htmlspecialchars($edit_gallery_item['image_alt']) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="sort_order">ลำดับการแสดง (Sort Order):</label>
            <input type="number" id="sort_order" name="sort_order" value="<?php echo ($edit_gallery_item) ? htmlspecialchars($edit_gallery_item['sort_order']) : '10'; ?>">
        </div>

        
        <div class="form-group">
            <label for="gallery_image">รูปภาพ:</label>
            <input type="file" id="gallery_image" name="gallery_image" accept="image/*">
            <?php if ($edit_gallery_item && !empty($edit_gallery_item['image_path'])): ?>
                 <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_gallery_item['image_path']); ?>" width="100" style="margin-top: 10px;"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม)</small>
            <?php else: ?>
                <small>(<?php echo ($edit_gallery_item) ? 'ไม่จำเป็นถ้าไม่เปลี่ยน' : 'จำเป็นต้องใส่'; ?>)</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <?php if ($edit_gallery_item): ?>
                <button type="submit" class="btn-save">บันทึกการแก้ไข</button>
                <a href="index.php?page=lifeatwebcontractor" class="btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn-add">เพิ่มรูปภาพ</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="list-card">
    <h2>รายการ Gallery ทั้งหมด</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Sort</th>
                <th>รูปภาพ (คลิกเพื่อแก้ไข)</th>
                <th>Alt Text</th>
                <th>Path</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_gallery_list->num_rows > 0): ?>
                <?php while($row = $result_gallery_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['sort_order']; ?></td>
                    <td>
                        <a href="index.php?page=lifeatwebcontractor&action=edit_gallery&id=<?php echo $row['id']; ?>">
                             <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['image_alt']); ?>" width="150" height="100" style="object-fit: cover;">
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($row['image_alt']); ?></td>
                    <td><?php echo htmlspecialchars($row['image_path']); ?></td>
                    <td>
                        <a href="index.php?page=lifeatwebcontractor&action=edit_gallery&id=<?php echo $row['id']; ?>" class="btn-edit">แก้ไข</a>
                        <a href="index.php?page=lifeatwebcontractor&action=delete_gallery&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบรูปนี้ (ID: <?php echo $row['id']; ?>)?');">ลบ</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">ไม่พบข้อมูล Gallery</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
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