<?php
// ไฟล์นี้คือ backend/pages/page_project_type.php
// (สันนิษฐานว่า session_start() และ $conn (MySQLi) ถูกเรียกใน index.php แล้ว)

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants)
// -----------------------------------------------------------------

define('PROJECTS_TABLE', 'projects');
define('PAGE_KEY', 'project_type'); // Key ที่ใช้ในคอลัมน์ page_name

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

$edit_project = null; // ตัวแปรสำหรับเก็บข้อมูล Project ที่จะแก้ไข

// -----------------------------------------------------------------
// 2. ฟังก์ชันสำหรับแจ้งเตือน (Notification System)
// (คัดลมาจาก page_lifeatwebcontractor.php)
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
 * ฟังก์ชันช่วยในการอัปโหลดไฟล์ (จาก page_lifeatwebcontractor.php)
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
    $file_name = uniqid('proj-', true) . '.' . $file_ext;
    
    $target_path_server = UPLOAD_DIR_SERVER . $file_name;
    $image_path_db = UPLOAD_DIR_DB . $file_name;

    if (move_uploaded_file($file_input['tmp_name'], $target_path_server)) {
        if (!empty($old_image_path)) {
            $old_server_path = dirname(__DIR__, 2) . '/' . $old_image_path;
            // ตรวจสอบว่า path เก่าเป็น img/ หรือ uploads/ ก็ได้
            $is_safe_to_delete = strpos($old_image_path, 'uploads/') === 0 || strpos($old_image_path, 'img/') === 0;

            if (file_exists($old_server_path) && $is_safe_to_delete) { 
                unlink($old_server_path);
            }
        }
        return $image_path_db; 
    } else {
        throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ไปยัง " . UPLOAD_DIR_SERVER);
    }
}


// -----------------------------------------------------------------
// 3. จัดการ LOGIC (เพิ่ม / แก้ไข / ลบ)
// -----------------------------------------------------------------

try {
    
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
        
        // ดึงข้อมูลจากฟอร์ม
        $title = $_POST['title'] ?? '';
        $image_alt = $_POST['image_alt'] ?? '';
        $css_class = $_POST['css_class'] ?? '';
        $display_column = (int)($_POST['display_column'] ?? 1);
        $sort_order = (int)($_POST['sort_order'] ?? 10);
        
        switch ($_POST['action']) {

            // --- A.1: เพิ่ม Project ---
            case 'add_project':
                if (!isset($_FILES['image']) || $_FILES['image']['error'] != UPLOAD_ERR_OK) {
                    throw new Exception("กรุณาเลือกรูปภาพสำหรับโปรเจกต์");
                }
                
                $image_path_db = handle_upload($_FILES['image'], '');
                
                $sql = "INSERT INTO " . PROJECTS_TABLE . " 
                            (page_name, title, image_path, image_alt, css_class, display_column, sort_order) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                
                $page_key_var = PAGE_KEY; // แก้ไข bind_param
                $stmt->bind_param("sssssii", $page_key_var, $title, $image_path_db, $image_alt, $css_class, $display_column, $sort_order);
                
                $stmt->execute();
                set_notification('เพิ่มโปรเจกต์ใหม่สำเร็จ');
                break;

            // --- A.2: แก้ไข Project ---
             case 'update_project':
                $id = (int)$_POST['id'];
                $old_image_path = $_POST['old_image_path'] ?? '';
                
                $image_path_db = handle_upload($_FILES['image'], $old_image_path);

                $sql = "UPDATE " . PROJECTS_TABLE . " SET 
                            title = ?, 
                            image_path = ?, 
                            image_alt = ?, 
                            css_class = ?, 
                            display_column = ?, 
                            sort_order = ?
                        WHERE id = ?";
                $stmt = $conn->prepare($sql);

                // แก้ไข bind_param (s, s, s, s, i, i, i)
                $stmt->bind_param("ssssiii", $title, $image_path_db, $image_alt, $css_class, $display_column, $sort_order, $id); 
                
                $stmt->execute();
                set_notification('บันทึกการแก้ไขโปรเจกต์ (ID: ' . $id . ') สำเร็จ');
                break;
        }

        header("Location: index.php?page=project_type");
        exit;
    }

    if (isset($_GET['action']) && isset($_GET['id'])) {
        
        $id = (int)$_GET['id'];
        
        switch ($_GET['action']) {
        
            // --- B.1: ลบ Project ---
            case 'delete_project':
                $stmt_find = $conn->prepare("SELECT image_path FROM " . PROJECTS_TABLE . " WHERE id = ?");
                $stmt_find->bind_param("i", $id);
                $stmt_find->execute();
                $result = $stmt_find->get_result();
                
                if ($row = $result->fetch_assoc()) {
                    $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
                    if (file_exists($server_path)) {
                        unlink($server_path); 
                    }
                }
                
                $stmt_delete = $conn->prepare("DELETE FROM " . PROJECTS_TABLE . " WHERE id = ?");
                $stmt_delete->bind_param("i", $id);
                $stmt_delete->execute();
                
                set_notification('ลบโปรเจกต์ (ID: ' . $id . ') สำเร็จ');
                header("Location: index.php?page=project_type");
                exit;
                
            // --- B.2: ดึงข้อมูลมาแก้ไข ---
            case 'edit_project':
                $stmt = $conn->prepare("SELECT * FROM " . PROJECTS_TABLE . " WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $edit_project = $result->fetch_assoc();
                break;
        }
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    header("Location: index.php?page=project_type");
    exit;
}

// -----------------------------------------------------------------
// 4. ดึงข้อมูลทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------

$sql = "SELECT * FROM " . PROJECTS_TABLE . " WHERE page_name = '" . PAGE_KEY . "' ORDER BY display_column ASC, sort_order ASC, id DESC";
$result_list = $conn->query($sql);

?>

<?php display_notification(); ?>


<div class="form-card">
    <h2><?php echo ($edit_project) ? 'แก้ไขโปรเจกต์ (ID: ' . $edit_project['id'] . ')' : 'เพิ่มโปรเจกต์ใหม่'; ?></h2>
    
    <form action="index.php?page=project_type" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_project) ? 'update_project' : 'add_project'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_project) ? $edit_project['id'] : ''; ?>">
        <input type="hidden" name="old_image_path" value="<?php echo ($edit_project) ? htmlspecialchars($edit_project['image_path']) : ''; ?>">
        
        <div class="form-group">
            <label for="title">Title:</label>
            <input type="text" id="title" name="title" value="<?php echo ($edit_project) ? htmlspecialchars($edit_project['title']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="image_alt">คำอธิบายรูป (Alt Text):</label>
            <input type="text" id="image_alt" name="image_alt" value="<?php echo ($edit_project) ? htmlspecialchars($edit_project['image_alt']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="css_class">CSS Class (เช่น 'tall' หรือเว้นว่าง):</label>
            <input type="text" id="css_class" name="css_class" value="<?php echo ($edit_project) ? htmlspecialchars($edit_project['css_class']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="display_column">คอลัมน์ (1, 2, หรือ 3):</label>
            <input type="number" id="display_column" name="display_column" min="1" max="3" value="<?php echo ($edit_project) ? htmlspecialchars($edit_project['display_column']) : '1'; ?>">
        </div>

        <div class="form-group">
            <label for="sort_order">ลำดับการแสดง (Sort Order):</label>
            <input type="number" id="sort_order" name="sort_order" value="<?php echo ($edit_project) ? htmlspecialchars($edit_project['sort_order']) : '10'; ?>">
        </div>
        
        <div class="form-group">
            <label for="image">รูปภาพโปรเจกต์:</label>
            <input type="file" id="image" name="image" accept="image/*">
            <?php if ($edit_project && !empty($edit_project['image_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_project['image_path']); ?>" width="100" style="margin-top: 10px;"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม)</small>
            <?php else: ?>
                <small>(<?php echo ($edit_project) ? 'ไม่จำเป็นถ้าไม่เปลี่ยน' : 'จำเป็นต้องใส่'; ?>)</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <?php if ($edit_project): ?>
                <button type="submit" class="btn-save">บันทึกการแก้ไข</button>
                <a href="index.php?page=project_type" class="btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn-add">เพิ่มโปรเจกต์</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="list-card">
    <h2>รายการโปรเจกต์ทั้งหมด</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Col/Sort</th>
                <th>รูปภาพ (คลิกเพื่อแก้ไข)</th>
                <th>Title</th>
                <th>Class</th>
                <th>Path</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list->num_rows > 0): ?>
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['display_column']; ?> / <?php echo $row['sort_order']; ?></td>
                    <td>
                        <a href="index.php?page=project_type&action=edit_project&id=<?php echo $row['id']; ?>">
                            <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['image_alt']); ?>" width="150" style="object-fit: cover;">
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                    <td><?php echo htmlspecialchars($row['css_class']); ?></td>
                    <td><?php echo htmlspecialchars($row['image_path']); ?></td>
                    <td>
                        <a href="index.php?page=project_type&action=edit_project&id=<?php echo $row['id']; ?>" class="btn-edit">แก้ไข</a>
                        <a href="index.php?page=project_type&action=delete_project&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบโปรเจกต์นี้ (ID: <?php echo $row['id']; ?>)?');">ลบ</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">ไม่พบข้อมูลโปรเจกต์</td>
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