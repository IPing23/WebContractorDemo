<?php
// ไฟล์นี้คือ backend/pages/page_videos.php
// !!! สำคัญ: ต้องมี session_start() และ $conn (การเชื่อมต่อ) ที่ไฟล์ index.php !!!

// -----------------------------------------------------------------
// 2. กำหนดค่าคงที่ (Constants) - สำหรับ Videos
// -----------------------------------------------------------------
define('VIDEOS_TABLE', 'videos');
define('VIDEOS_UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/videos/');
define('VIDEOS_UPLOAD_DIR_DB', 'uploads/videos/');
define('VIDEOS_MAX_FILE_SIZE', 100 * 1024 * 1024); // 100 MB
define('VIDEOS_ALLOWED_MIMES', ['video/mp4']);

$edit_item = null; // ตัวแปรสำหรับเก็บข้อมูลที่จะแก้ไข

// -----------------------------------------------------------------
// 3. ฟังก์ชันสำหรับแจ้งเตือน (Notification System)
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
// 4. จัดการ LOGIC (เพิ่ม / แก้ไข / ลบ Video)
// -----------------------------------------------------------------
try {
    // --- A. ตรรกะการ "เพิ่ม" (CREATE) / "แก้ไข" (UPDATE) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $action = $_POST['action'] ?? 'add';
        $id = (int)($_POST['id'] ?? 0);

        // ดึงข้อมูลจากฟอร์ม
        $video_title = $_POST['video_title'] ?? '';
        
        // ใช้ไฟล์เดิมเป็นค่าเริ่มต้น
        $video_mp4_db = $_POST['old_video_mp4'] ?? '';

        if (!file_exists(VIDEOS_UPLOAD_DIR_SERVER)) {
            mkdir(VIDEOS_UPLOAD_DIR_SERVER, 0777, true);
        }
            
        // --- A.1: จัดการอัปโหลดไฟล์ MP4 ---
        if (isset($_FILES['video_mp4']) && $_FILES['video_mp4']['error'] == UPLOAD_ERR_OK) {
            if ($_FILES['video_mp4']['size'] > VIDEOS_MAX_FILE_SIZE) {
                throw new Exception("ไฟล์ MP4 มีขนาดใหญ่เกิน " . (VIDEOS_MAX_FILE_SIZE / 1024 / 1024) . " MB");
            }
            $file_mime_type = mime_content_type($_FILES['video_mp4']['tmp_name']);
            if (!in_array($file_mime_type, VIDEOS_ALLOWED_MIMES)) {
                throw new Exception("ไฟล์ MP4 ไม่ถูกต้อง (ต้องเป็น video/mp4)");
            }
            
            // --- !!! แก้ไข: ใช้ชื่อไฟล์เดิม + ลบเว้นวรรค/อักขระพิเศษ + ตรวจสอบไฟล์ซ้ำ ---
            
            // 1. ดึงชื่อไฟล์ดั้งเดิม
            $original_filename = basename($_FILES['video_mp4']['name']);

            // 2. แยกชื่อและนามสกุล
            $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
            $file_name_only = pathinfo($original_filename, PATHINFO_FILENAME);

            // 3. ทำความสะอาดชื่อไฟล์
            $safe_filename = preg_replace('/[^a-zA-Z0-9\-\_]/', '-', $file_name_only);
            $safe_filename = preg_replace('/\-+/', '-', $safe_filename);
            $safe_filename = trim($safe_filename, '-');
            if (empty($safe_filename)) {
                $safe_filename = 'video-' . time(); // ใช้ prefix 'video-'
            }

            // 4. ตั้งค่าชื่อไฟล์และ Path แรก
            $file_name = $safe_filename . '.' . $file_ext;
            $target_path_server = VIDEOS_UPLOAD_DIR_SERVER . $file_name;
            $counter = 1;

            // 5. วนลูปตรวจสอบไฟล์ซ้ำ
            while (file_exists($target_path_server)) {
                $file_name = $safe_filename . '-' . $counter . '.' . $file_ext;
                $target_path_server = VIDEOS_UPLOAD_DIR_SERVER . $file_name;
                $counter++;
            }

            // 6. กำหนด Path ที่จะเก็บลง DB
            $video_mp4_db = VIDEOS_UPLOAD_DIR_DB . $file_name;
            
            // --- จบส่วนแก้ไข ---

            if (move_uploaded_file($_FILES['video_mp4']['tmp_name'], $target_path_server)) {
                if ($action == 'update' && !empty($_POST['old_video_mp4'])) {
                    $old_server_path = dirname(__DIR__, 2) . '/' . $_POST['old_video_mp4'];
                    if (file_exists($old_server_path) && $old_server_path != $target_path_server) {
                         unlink($old_server_path);
                    }
                }
            } else { throw new Exception("ย้ายไฟล์ MP4 ไม่สำเร็จ"); }
        }

        // --- A.3: ตรวจสอบการ "เพิ่ม" (ต้องมี MP4) ---
        if ($action == 'add' && empty($video_mp4_db)) {
             throw new Exception("กรุณาอัปโหลดไฟล์วิดีโอ MP4");
        }

        // --- A.4: ตรรกะการบันทึกลง Database ---
        if ($action == 'add') {
            $video_date = date('Y-m-d H:i:s'); 
            
            $sql = "INSERT INTO " . VIDEOS_TABLE . " (video_title, video_date, video_mp4) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $video_title, $video_date, $video_mp4_db);
            $stmt->execute();
            set_notification('เพิ่มวิดีโอใหม่สำเร็จ');

        } else if ($action == 'update') {
            $sql = "UPDATE " . VIDEOS_TABLE . " SET video_title = ?, video_mp4 = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $video_title, $video_mp4_db, $id);
            $stmt->execute();
            set_notification('บันทึกการแก้ไข (ID: ' . $id . ') สำเร็จ');
        }
        
        header("Location: index.php?page=videos");
        exit;
    }

    // --- B. ตรรกะการ "ลบ" (DELETE) ---
    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];

        // 1. ค้นหา path รูปเพื่อลบไฟล์
        $stmt_find = $conn->prepare("SELECT video_mp4 FROM " . VIDEOS_TABLE . " WHERE id = ?");
        $stmt_find->bind_param("i", $id);
        $stmt_find->execute();
        $result = $stmt_find->get_result();
        
        if ($row = $result->fetch_assoc()) {
            if (!empty($row['video_mp4'])) {
                $server_path_mp4 = dirname(__DIR__, 2) . '/' . $row['video_mp4'];
                if (file_exists($server_path_mp4)) unlink($server_path_mp4);
            }
        }
        
        // 2. ลบข้อมูลออกจากฐานข้อมูล
        $stmt_delete = $conn->prepare("DELETE FROM " . VIDEOS_TABLE . " WHERE id = ?");
        $stmt_delete->bind_param("i", $id);
        $stmt_delete->execute();
        
        set_notification('ลบวิดีโอ (ID: ' . $id . ') สำเร็จ');
        header("Location: index.php?page=videos");
        exit;
    }

    // --- C. ตรรกะการ "ดึงข้อมูลมาแก้ไข" (EDIT) ---
    if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM " . VIDEOS_TABLE . " WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $edit_item = $result->fetch_assoc();
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    header("Location: index.php?page=videos");
    exit;
}

// -----------------------------------------------------------------
// 5. ดึงข้อมูลสไลด์ทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------
$sql = "SELECT * FROM " . VIDEOS_TABLE . " ORDER BY video_date DESC";
$result_list = $conn->query($sql);

?>

<?php display_notification(); ?>

<div class="form-card">
    <h2><?php echo ($edit_item) ? 'แก้ไข Video (ID: ' . $edit_item['id'] . ')' : 'เพิ่ม Video ใหม่'; ?></h2>
    
    <form action="index.php?page=videos" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_item) ? 'update' : 'add'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_item) ? $edit_item['id'] : ''; ?>">
        <input type="hidden" name="old_video_mp4" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['video_mp4']) : ''; ?>">
        
        <div class="form-group">
            <label for="video_title">หัวข้อ (video_title):</label>
            <input type="text" id="video_title" name="video_title" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['video_title']) : ''; ?>" required>
        </div>

        <div class="form-group">
            <label for="video_mp4">ไฟล์ MP4:</label>
            <input type="file" id="video_mp4" name="video_mp4" accept="<?php echo implode(',', VIDEOS_ALLOWED_MIMES); ?>" <?php echo (!$edit_item) ? 'required' : ''; ?>>
            <?php if ($edit_item && !empty($edit_item['video_mp4'])): ?>
                <p>ไฟล์ปัจจุบัน: <a href="../<?php echo htmlspecialchars($edit_item['video_mp4']); ?>" target="_blank">ดูไฟล์ MP4</a></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม | ไม่เกิน <?php echo (VIDEOS_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php else: ?>
                <small>(จำเป็นต้องใส่ | ไม่เกิน <?php echo (VIDEOS_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php endif; ?>
        </div>
        
        <div class="form-group">
            <?php if ($edit_item): ?>
                <button type="submit" class="btn-save">บันทึกการแก้ไข</button>
                <a href="index.php?page=videos" class="btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn-add">เพิ่ม Video</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="list-card">
    <h2>Video ทั้งหมด</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ตัวอย่าง</th>
                <th>หัวข้อ</th>
                <th>วันที่</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list->num_rows > 0): ?>
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td>
                        <video width="200" controls>
                            <source src="../<?php echo htmlspecialchars($row['video_mp4']); ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </td>
                    <td><?php echo htmlspecialchars($row['video_title']); ?></td>
                    <td><?php echo htmlspecialchars($row['video_date']); ?></td>
                    <td>
                        <a href="index.php?page=videos&action=edit&id=<?php echo $row['id']; ?>" class="btn-edit">แก้ไข</a>
                        <a href="index.php?page=videos&action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('ต้องการลบวิดีโอนี้?');">ลบ</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">ไม่พบข้อมูล Video</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>