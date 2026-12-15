<?php
// ไฟล์นี้คือ backend/pages/page_slider.php
// 1. !!! สำคัญ: ต้องมี session_start() ที่ไฟล์ index.php (ไฟล์บนสุด) !!!
// session_start(); // (ถ้ายังไม่มีใน index.php)

// -----------------------------------------------------------------
// 2. กำหนดค่าคงที่ (Constants) - แก้ไขที่นี่ที่เดียว
// -----------------------------------------------------------------

/**
 * ชื่อตารางในฐานข้อมูล (!!! แก้ไขจาก slieindex เป็น slideindex !!!)
 * !!! ต้องไปแก้ชื่อตารางใน phpMyAdmin ด้วย !!!
 */
define('SLIDER_TABLE', 'slieindex');

/**
 * Path จริงของโฟลเดอร์ uploads (สำหรับ PHP)
 * (สมมติว่าไฟล์นี้อยู่ที่ backend/pages/ และ uploads อยู่ที่ root)
 * __DIR__ คือ backend/pages/
 * dirname(__DIR__) คือ backend/
 * dirname(__DIR__, 2) คือ root/
 */
define('UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/');

/**
 * Path ที่จะเก็บลง DB (สำหรับ HTML)
 * (เช่น 'uploads/image.png')
 */
define('UPLOAD_DIR_DB', 'uploads/');

// --- ค่าการอัปโหลด ---
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif']);

$edit_slide = null;

// -----------------------------------------------------------------
// 3. ฟังก์ชันสำหรับแจ้งเตือน (Notification System)
// -----------------------------------------------------------------

/**
 * ตั้งค่าข้อความแจ้งเตือน
 * @param string $message ข้อความ
 * @param string $type ประเภท (success, error, warning)
 */
function set_notification($message, $type = 'success') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * แสดงผลข้อความแจ้งเตือน (ถ้ามี)
 */
function display_notification() {
    if (isset($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        echo '<div class="notification notification-' . htmlspecialchars($notification['type']) . '">';
        echo htmlspecialchars($notification['message']);
        echo '</div>';
        unset($_SESSION['notification']); // ลบออกหลังจากแสดงผล
    }
}

// -----------------------------------------------------------------
// 4. จัดการ LOGIC (เพิ่ม / แก้ไข / ลบ)
// -----------------------------------------------------------------

try {
    // --- A. ตรรกะการ "เพิ่ม" (CREATE) / "แก้ไข" (UPDATE) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $action = $_POST['action'] ?? 'add';
        $id = (int)($_POST['id'] ?? 0);
        $overlay_text = $_POST['overlay_text'] ?? '';
        $small_text = $_POST['small_text'] ?? '';
        // --- ▼ เพิ่ม 1 บรรทัด ---
        $description_text = $_POST['description_text'] ?? '';
        $alt_text = $_POST['alt_text'] ?? '';
        $image_path_db = $_POST['old_image_path'] ?? ''; // ใช้รูปเดิมเป็นค่าเริ่มต้น

        // --- A.1: จัดการการอัปโหลดรูปภาพ ---
        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
            
            // ตรวจสอบขนาดไฟล์
            if ($_FILES['image']['size'] > MAX_FILE_SIZE) {
                throw new Exception("ไฟล์มีขนาดใหญ่เกิน " . (MAX_FILE_SIZE / 1024 / 1024) . " MB");
            }

            // ตรวจสอบ MIME Type (ปลอดภัยกว่านามสกุลไฟล์)
            $file_mime_type = mime_content_type($_FILES['image']['tmp_name']);
            if (!in_array($file_mime_type, ALLOWED_MIMES)) {
                throw new Exception("อนุญาตเฉพาะไฟล์ JPG, PNG, GIF เท่านั้น");
            }
            
            // สร้างชื่อไฟล์ใหม่
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $file_name = uniqid('slide-', true) . '.' . $file_ext;
            
            // Path จริงสำหรับย้ายไฟล์
            $target_path_server = UPLOAD_DIR_SERVER . $file_name;
            
            // Path ที่จะเก็บลง DB
            $image_path_db = UPLOAD_DIR_DB . $file_name;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path_server)) {
                // ลบรูปเก่า (ถ้ามี)
                if ($action == 'update' && !empty($_POST['old_image_path'])) {
                    $old_server_path = dirname(__DIR__, 2) . '/' . $_POST['old_image_path'];
                    if (file_exists($old_server_path)) {
                        unlink($old_server_path);
                    }
                }
            } else {
                throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ไปยัง " . UPLOAD_DIR_SERVER);
            }
        } else if ($action == 'add' && empty($image_path_db)) {
            // ถ้าเป็นการ "เพิ่ม" แต่ "ไม่ส่งรูป"
            throw new Exception("กรุณาเลือกรูปภาพสำหรับสไลด์ใหม่");
        }
        // --- จบการจัดการรูปภาพ ---


        // --- A.2: ตรรกะการบันทึกลง Database ---
        if ($action == 'add') {
            // --- ▼ แก้ไข SQL และ bind_param ---
            $sql = "INSERT INTO " . SLIDER_TABLE . " (image_path, overlay_text, small_text, description_text, alt_text) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $image_path_db, $overlay_text, $small_text, $description_text, $alt_text);
            $stmt->execute();
            set_notification('เพิ่มสไลด์ใหม่สำเร็จ');

        } else if ($action == 'update') {
            // --- ▼ แก้ไข SQL และ bind_param ---
            $sql = "UPDATE " . SLIDER_TABLE . " SET image_path = ?, overlay_text = ?, small_text = ?, description_text = ?, alt_text = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi", $image_path_db, $overlay_text, $small_text, $description_text, $alt_text, $id);
            $stmt->execute();
            set_notification('บันทึกการแก้ไข (ID: ' . $id . ') สำเร็จ');
        }
        
        // กลับไปหน้า admin
        header("Location: index.php?page=slider");
        exit;
    }

    // --- B. ตรรกะการ "ลบ" (DELETE) ---
    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];

        // 1. ค้นหา path รูปเพื่อลบไฟล์
        $stmt_find = $conn->prepare("SELECT image_path FROM " . SLIDER_TABLE . " WHERE id = ?");
        $stmt_find->bind_param("i", $id);
        $stmt_find->execute();
        $result = $stmt_find->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
            if (file_exists($server_path)) {
                unlink($server_path); // ลบไฟล์รูป
            }
        }
        
        // 2. ลบข้อมูลออกจากฐานข้อมูล
        $stmt_delete = $conn->prepare("DELETE FROM " . SLIDER_TABLE . " WHERE id = ?");
        $stmt_delete->bind_param("i", $id);
        $stmt_delete->execute();
        
        set_notification('ลบสไลด์ (ID: ' . $id . ') สำเร็จ');
        header("Location: index.php?page=slider");
        exit;
    }

    // --- C. ตรรกะการ "ดึงข้อมูลมาแก้ไข" (EDIT) ---
    // (ใช้ SELECT * จึงไม่ต้องแก้ไข)
    if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM " . SLIDER_TABLE . " WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $edit_slide = $result->fetch_assoc();
    }

} catch (Exception $e) {
    // หากเกิดข้อผิดพลาดใดๆ ใน Logic ด้านบน
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    // หากกำลังแก้ไข ให้โหลดข้อมูลแก้ไขมาแสดงอีกครั้ง
    if (isset($id) && $id > 0 && !$edit_slide) {
        header("Location: index.php?page=slider&action=edit&id=" . $id);
    } else {
        header("Location: index.php?page=slider");
    }
    exit;
}

// -----------------------------------------------------------------
// 5. ดึงข้อมูลสไลด์ทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------
// (ใช้ SELECT * จึงไม่ต้องแก้ไข)
$sql = "SELECT * FROM " . SLIDER_TABLE . " ORDER BY id ASC";
$result_list = $conn->query($sql);

?>

<?php display_notification(); ?>

<div class="form-card">
    <h2><?php echo ($edit_slide) ? 'แก้ไขสไลด์ (ID: ' . $edit_slide['id'] . ')' : 'เพิ่มสไลด์ใหม่'; ?></h2>
    
    <form action="index.php?page=slider" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_slide) ? 'update' : 'add'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_slide) ? $edit_slide['id'] : ''; ?>">
        
        <input type="hidden" name="old_image_path" value="<?php echo ($edit_slide) ? htmlspecialchars($edit_slide['image_path']) : ''; ?>">

        <div class="form-group">
            <label for="overlay_text">ข้อความตัวใหญ่ (Overlay Text):</label>
            <input type="text" id="overlay_text" name="overlay_text" value="<?php echo ($edit_slide) ? htmlspecialchars($edit_slide['overlay_text']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="small_text">ข้อความตัวเล็ก (Small Text):</label>
            <input type="text" id="small_text" name="small_text" value="<?php echo ($edit_slide) ? htmlspecialchars($edit_slide['small_text']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="description_text">ข้อความล่างสุด (Description Text):</label>
            <input type="text" id="description_text" name="description_text" value="<?php echo ($edit_slide) ? htmlspecialchars($edit_slide['description_text']) : ''; ?>">
        </div>
        <div class="form-group">
            <label for="alt_text">คำอธิบายรูป (Alt Text):</label>
            <input type="text" id="alt_text" name="alt_text" value="<?php echo ($edit_slide) ? htmlspecialchars($edit_slide['alt_text']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="image">รูปภาพสไลด์:</label>
            <input type="file" id="image" name="image" accept="image/png, image/jpeg, image/gif">
            <?php if ($edit_slide && !empty($edit_slide['image_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_slide['image_path']); ?>" width="100"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม | ขนาดไม่เกิน <?php echo (MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php else: ?>
                <small>(จำเป็นต้องใส่ สำหรับการเพิ่มใหม่ | ขนาดไม่เกิน <?php echo (MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <?php if ($edit_slide): ?>
                <button type="submit" class="btn-save">บันทึกการแก้ไข</button>
                <a href="index.php?page=slider" class="btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn-add">เพิ่มสไลด์</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="list-card">
    <h2>สไลด์ทั้งหมด</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>รูปภาพ (คลิกเพื่อแก้ไข)</th>
                <th>ข้อความตัวใหญ่</th>
                <th>ข้อความตัวเล็ก</th>
                <th>ข้อความล่างสุด</th> <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list->num_rows > 0): ?>
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td>
                        <a href="index.php?page=slider&action=edit&id=<?php echo $row['id']; ?>">
                            <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['alt_text']); ?>" width="150">
                        </a>
                        </td>
                    <td><?php echo htmlspecialchars($row['overlay_text']); ?></td>
                    <td><?php echo htmlspecialchars($row['small_text']); ?></td>
                    <td><?php echo htmlspecialchars($row['description_text']); ?></td>
                    
                    <td>
                        <a href="index.php?page=slider&action=edit&id=<?php echo $row['id']; ?>" class="btn-edit">แก้ไขหลัก</a>
                        
                        <a href="index.php?page=project_edit&id=<?php echo $row['id']; ?>" class="btn-manage">จัดการเนื้อหา</a> 
                        
                        <a href="index.php?page=slider&action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบสไลด์นี้?');">ลบ</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">ไม่พบข้อมูลสไลด์</td> </tr>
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
.notification-warning {
    background-color: #fff3cd;
    border-color: #ffeeba;
    color: #856404;
}

/* css/admin-style.css */

/* ... (สไตล์อื่นๆ) ... */

/* Button Styles */
/* ... (สไตล์ .btn-add, .btn-save, .btn-edit, .btn-delete) ... */

/* เพิ่มสไตล์สำหรับ .btn-manage ที่นี่ย */
.btn-manage { 
    background-color: #1abc9c; /* สีเขียวมิ้นท์ (หรือสีอื่นตามชอบ) */
    color: #fff; 
    padding: 5px 10px; 
    text-decoration: none; 
    border-radius: 3px; 
}

/* ... (สไตล์ Table) ... */

/* และอัปเดตตรงนี้เพื่อให้ .btn-manage มี margin เหมือนปุ่มอื่น */
.list-card .btn-edit, 
.list-card .btn-delete,
.list-card .btn-manage { /* <-- เพิ่ม .btn-manage ตรงนี้ */
    display: inline-block;
    margin: 2px;
    border-radius: 5px;
}
</style>