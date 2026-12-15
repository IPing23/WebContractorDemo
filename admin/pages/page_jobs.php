<?php
// ไฟล์นี้คือ backend/pages/page_jobs.php
// (ไฟล์นี้ถูก include โดย index.php ซึ่งควรจะมี $conn และ session_start() อยู่แล้ว)

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants)
// -----------------------------------------------------------------
define('JOB_IMAGE_TABLE', 'job_image');
define('JOB_INTRO_TABLE', 'job_intro');
define('JOB_CTA_TABLE', 'job_cta');
define('JOB_POSITIONS_TABLE', 'job_positions');
define('JOB_CONTACT_TABLE', 'job_contact');

// --- ค่าการอัปโหลด (ใช้ร่วมกัน) ---
if (!defined('UPLOAD_DIR_SERVER')) define('UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/');
if (!defined('UPLOAD_DIR_DB')) define('UPLOAD_DIR_DB', 'uploads/');
if (!defined('MAX_FILE_SIZE')) define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
if (!defined('ALLOWED_MIMES')) define('ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml']);

$edit_job = null; // ตัวแปรสำหรับเก็บข้อมูล Job Position ที่จะแก้ไข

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
try {
    // --- A. ตรรกะการ "POST" (บันทึกข้อมูล) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $action = $_POST['action'] ?? '';

        // --- A.1: บันทึก "Intro" ---
        if ($action == 'save_intro') {
            $content = $_POST['content'] ?? '';
            $sql = "UPDATE " . JOB_INTRO_TABLE . " SET content = ? WHERE id = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $content);
            $stmt->execute();
            set_notification('บันทึกข้อความแนะนำ (Intro) สำเร็จ');
            header("Location: index.php?page=jobs#form-intro");
            exit;
        
        // --- A.2: บันทึก "CTA Button" ---
        } else if ($action == 'save_cta') {
            $label = $_POST['label'] ?? 'Click Here';
            $link = $_POST['link'] ?? '#';
            $sql = "UPDATE " . JOB_CTA_TABLE . " SET label = ?, link = ? WHERE id = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $label, $link);
            $stmt->execute();
            set_notification('บันทึกปุ่ม CTA สำเร็จ');
            header("Location: index.php?page=jobs#form-cta");
            exit;

        // --- A.3: บันทึก "Contact Info" ---
        } else if ($action == 'save_contact') {
            $contact_name = $_POST['contact_name'] ?? '';
            $address = $_POST['address'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $email = $_POST['email'] ?? '';
            $sql = "UPDATE " . JOB_CONTACT_TABLE . " SET contact_name = ?, address = ?, phone = ?, email = ? WHERE id = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $contact_name, $address, $phone, $email);
            $stmt->execute();
            set_notification('บันทึกข้อมูลติดต่อสำเร็จ');
            header("Location: index.php?page=jobs#form-contact");
            exit;
        
        // --- A.4: บันทึก "Images" ---
        } else if ($action == 'save_images') {
            $sql_img = "INSERT INTO " . JOB_IMAGE_TABLE . " (section_name, file_path, alt_text) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), alt_text = VALUES(alt_text)";
            
            // 1. Header Image
            $old_path_header = $_POST['old_img_header'] ?? '';
            $alt_header = $_POST['alt_header'] ?? 'header image';
            $path_header = handle_generic_upload('img_header', $old_path_header, 'job-header-');
            $stmt_header = $conn->prepare($sql_img);
            $section_header = 'header';
            $stmt_header->bind_param("sss", $section_header, $path_header, $alt_header);
            $stmt_header->execute();

            // 2. Phone Icon
            $old_path_phone = $_POST['old_img_phone_icon'] ?? '';
            $alt_phone = $_POST['alt_phone_icon'] ?? 'phone icon';
            $path_phone = handle_generic_upload('img_phone_icon', $old_path_phone, 'job-icon-');
            $stmt_phone = $conn->prepare($sql_img);
            $section_phone = 'contact-phone';
            $stmt_phone->bind_param("sss", $section_phone, $path_phone, $alt_phone);
            $stmt_phone->execute();

            // 3. Email Icon
            $old_path_email = $_POST['old_img_email_icon'] ?? '';
            $alt_email = $_POST['alt_email_icon'] ?? 'email icon';
            $path_email = handle_generic_upload('img_email_icon', $old_path_email, 'job-icon-');
            $stmt_email = $conn->prepare($sql_img);
            $section_email = 'contact-email';
            $stmt_email->bind_param("sss", $section_email, $path_email, $alt_email);
            $stmt_email->execute();

            set_notification('บันทึกรูปภาพทั้งหมดสำเร็จ');
            header("Location: index.php?page=jobs#form-images");
            exit;

        // --- A.5: เพิ่ม/แก้ไข "Job Position" ---
        } else if ($action == 'add_job' || $action == 'update_job') {
            $id = (int)($_POST['id'] ?? 0);
            $position_name = $_POST['position_name'] ?? '';
            $location = $_POST['location'] ?? '';
            $deadline = $_POST['deadline'] ?? date('Y-m-d');
            $available_positions = $_POST['available_positions'] ?? '1';

            if (empty($position_name) || empty($location) || empty($deadline)) {
                throw new Exception("กรุณากรอกข้อมูลตำแหน่งงานให้ครบ (Position, Location, Deadline)");
            }

            if ($action == 'add_job') {
                $sql = "INSERT INTO " . JOB_POSITIONS_TABLE . " (position_name, location, deadline, available_positions) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssss", $position_name, $location, $deadline, $available_positions);
                $stmt->execute();
                set_notification('เพิ่มตำแหน่งงานใหม่สำเร็จ');
            } else { // update_job
                $sql = "UPDATE " . JOB_POSITIONS_TABLE . " SET position_name = ?, location = ?, deadline = ?, available_positions = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssi", $position_name, $location, $deadline, $available_positions, $id);
                $stmt->execute();
                set_notification('อัปเดตตำแหน่งงาน (ID: ' . $id . ') สำเร็จ');
            }
            header("Location: index.php?page=jobs#table-jobs");
            exit;
        }

    }

    // --- B. ตรรกะการ "GET" (ลบ / แก้ไข) ---
    if (isset($_GET['action'])) {
        $action = $_GET['action'];

        // --- B.1: ลบ "Job Position" ---
        if ($action == 'delete_job' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            // (ตารางนี้ไม่มีไฟล์ให้ลบ)
            $stmt_delete = $conn->prepare("DELETE FROM " . JOB_POSITIONS_TABLE . " WHERE id = ?");
            $stmt_delete->bind_param("i", $id);
            $stmt_delete->execute();
            set_notification('ลบตำแหน่งงาน (ID: ' . $id . ') สำเร็จ');
            header("Location: index.php?page=jobs#table-jobs");
            exit;
        }

        // --- B.2: ดึงข้อมูล "Job Position" มาแก้ไข ---
        if ($action == 'edit_job' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt_item = $conn->prepare("SELECT * FROM " . JOB_POSITIONS_TABLE . " WHERE id = ?");
            $stmt_item->bind_param("i", $id);
            $stmt_item->execute();
            $result_item = $stmt_item->get_result();
            $edit_job = $result_item ? $result_item->fetch_assoc() : null;
            if (!$edit_job) {
                 set_notification('ไม่พบตำแหน่งงานที่ต้องการแก้ไข (ID: ' . $id . ')', 'error');
                 header("Location: index.php?page=jobs#table-jobs");
                 exit;
            }
        }
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    // Redirect กลับไปที่ส่วนที่เหมาะสม
    if (strpos($action, 'job') !== false) {
         header("Location: index.php?page=jobs#table-jobs");
    } else {
         header("Location: index.php?page=jobs#form-intro");
    }
    exit;
}

// -----------------------------------------------------------------
// 5. ดึงข้อมูลทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------

// 1. Intro
$result_intro = $conn->query("SELECT * FROM " . JOB_INTRO_TABLE . " LIMIT 1");
$intro = $result_intro ? $result_intro->fetch_assoc() : ['content' => ''];

// 2. CTA
$result_cta = $conn->query("SELECT * FROM " . JOB_CTA_TABLE . " LIMIT 1");
$cta = $result_cta ? $result_cta->fetch_assoc() : ['label' => '', 'link' => ''];

// 3. Contact
$result_contact = $conn->query("SELECT * FROM " . JOB_CONTACT_TABLE . " LIMIT 1");
$contact = $result_contact ? $result_contact->fetch_assoc() : ['contact_name' => '', 'address' => '', 'phone' => '', 'email' => ''];

// 4. Images (จัดกลุ่มตาม section_name)
$result_img = $conn->query("SELECT * FROM " . JOB_IMAGE_TABLE);
$images = [];
if ($result_img) {
    while ($row = $result_img->fetch_assoc()) {
        $images[$row['section_name']] = $row;
    }
}
// ตั้งค่า default เผื่อยังไม่มีใน DB
$img_header = $images['header'] ?? ['file_path' => '', 'alt_text' => 'header image'];
$img_phone = $images['contact-phone'] ?? ['file_path' => '', 'alt_text' => 'phone icon'];
$img_email = $images['contact-email'] ?? ['file_path' => '', 'alt_text' => 'email icon'];


// 5. Job Positions List
$result_list = $conn->query("SELECT * FROM " . JOB_POSITIONS_TABLE . " ORDER BY id ASC");

?>

<?php display_notification(); ?>

<div class="card-form" id="form-intro">
    <h2>จัดการข้อความแนะนำ (Intro)</h2>
    <form action="index.php?page=jobs#form-intro" method="POST">
        <input type="hidden" name="action" value="save_intro">
        <div class="form-group">
            <label for="content">เนื้อหา Intro</label>
            <textarea id="content" name="content" rows="6"><?php echo htmlspecialchars($intro['content'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึก Intro</button>
        </div>
    </form>
</div>

<div class="card-form" id="form-cta">
    <h2>จัดการปุ่ม CTA</h2>
    <form action="index.php?page=jobs#form-cta" method="POST">
        <input type="hidden" name="action" value="save_cta">
        <div class="form-group">
            <label for="label">ข้อความบนปุ่ม (Label)</label>
            <input type="text" id="label" name="label" value="<?php echo htmlspecialchars($cta['label'] ?? 'Click Here'); ?>">
        </div>
         <div class="form-group">
            <label for="link">ลิงก์ (URL)</label>
            <input type="text" id="link" name="link" value="<?php echo htmlspecialchars($cta['link'] ?? '#'); ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกปุ่ม CTA</button>
        </div>
    </form>
</div>

<div class="card-form" id="form-contact">
    <h2>จัดการข้อมูลติดต่อ</h2>
    <form action="index.php?page=jobs#form-contact" method="POST">
        <input type="hidden" name="action" value="save_contact">
        <div class="form-group">
            <label for="contact_name">ชื่อ (เช่น Company Name)</label>
            <input type="text" id="contact_name" name="contact_name" value="<?php echo htmlspecialchars($contact['contact_name'] ?? ''); ?>">
        </div>
         <div class="form-group">
            <label for="address">ที่อยู่ (Address)</label>
            <textarea id="address" name="address" rows="4"><?php echo htmlspecialchars($contact['address'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label for="phone">โทรศัพท์ (Phone)</label>
            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($contact['phone'] ?? ''); ?>">
        </div>
         <div class="form-group">
            <label for="email">อีเมล (Email)</label>
            <input type="text" id="email" name="email" value="<?php echo htmlspecialchars($contact['email'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกข้อมูลติดต่อ</button>
        </div>
    </form>
</div>


<div class="card-form" id="form-images">
    <h2>จัดการรูปภาพ</h2>
    <form action="index.php?page=jobs#form-images" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_images">
        
        <fieldset>
            <legend>รูป Header</legend>
            <input type="hidden" name="old_img_header" value="<?php echo htmlspecialchars($img_header['file_path']); ?>">
            <div class="form-group">
                <label for="img_header">อัปโหลดรูป Header (CAREERS)</label>
                <input type="file" id="img_header" name="img_header" accept="image/png, image/jpeg, image/gif, image/svg+xml">
                <?php if (!empty($img_header['file_path'])): ?>
                    <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($img_header['file_path']); ?>" width="200"></p>
                <?php endif; ?>
            </div>
             <div class="form-group">
                <label for="alt_header">Alt Text (Header)</label>
                <input type="text" id="alt_header" name="alt_header" value="<?php echo htmlspecialchars($img_header['alt_text']); ?>">
            </div>
        </fieldset>

        <fieldset>
            <legend>ไอคอน (Contact)</legend>
            <input type="hidden" name="old_img_phone_icon" value="<?php echo htmlspecialchars($img_phone['file_path']); ?>">
            <input type="hidden" name="old_img_email_icon" value="<?php echo htmlspecialchars($img_email['file_path']); ?>">

            <div class="form-group">
                <label for="img_phone_icon">ไอคอนโทรศัพท์ (Phone Icon)</label>
                <input type="file" id="img_phone_icon" name="img_phone_icon" accept="image/png, image/jpeg, image/gif, image/svg+xml">
                 <?php if (!empty($img_phone['file_path'])): ?>
                    <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($img_phone['file_path']); ?>" width="50"></p>
                <?php endif; ?>
            </div>
             <div class="form-group">
                <label for="alt_phone_icon">Alt Text (Phone Icon)</label>
                <input type="text" id="alt_phone_icon" name="alt_phone_icon" value="<?php echo htmlspecialchars($img_phone['alt_text']); ?>">
            </div>
            
            <hr style="border-color: #475569; margin: 20px 0;">

             <div class="form-group">
                <label for="img_email_icon">ไอคอนอีเมล (Email Icon)</label>
                <input type="file" id="img_email_icon" name="img_email_icon" accept="image/png, image/jpeg, image/gif, image/svg+xml">
                 <?php if (!empty($img_email['file_path'])): ?>
                    <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($img_email['file_path']); ?>" width="50"></p>
                <?php endif; ?>
            </div>
             <div class="form-group">
                <label for="alt_email_icon">Alt Text (Email Icon)</label>
                <input type="text" id="alt_email_icon" name="alt_email_icon" value="<?php echo htmlspecialchars($img_email['alt_text']); ?>">
            </div>
        </fieldset>

        <div class="form-group" style="margin-top: 20px;">
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกรูปภาพทั้งหมด</button>
        </div>
    </form>
</div>


<div class="card-form" id="form-job">
    <h2><?php echo ($edit_job) ? 'แก้ไขตำแหน่งงาน (ID: ' . $edit_job['id'] . ')' : 'เพิ่มตำแหน่งงานใหม่'; ?></h2>
    
    <form action="index.php?page=jobs#form-job" method="POST">
        
        <input type="hidden" name="action" value="<?php echo ($edit_job) ? 'update_job' : 'add_job'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_job) ? $edit_job['id'] : ''; ?>">

        <div class="form-group">
            <label for="position_name">ชื่อตำแหน่ง (Position)</label>
            <input type="text" id="position_name" name="position_name" value="<?php echo htmlspecialchars($edit_job['position_name'] ?? ''); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="location">สถานที่ (Location)</label>
            <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($edit_job['location'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="deadline">Deadline</label>
            <input type="date" id="deadline" name="deadline" value="<?php echo htmlspecialchars($edit_job['deadline'] ?? date('Y-m-d')); ?>" required>
        </div>

        <div class="form-group">
            <label for="available_positions">จำนวนที่รับ (Available)</label>
            <input type="text" id="available_positions" name="available_positions" value="<?php echo htmlspecialchars($edit_job['available_positions'] ?? '1'); ?>">
        </div>

        <div class="form-group">
            <?php if ($edit_job): ?>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกการแก้ไข</button>
                <a href="index.php?page=jobs#table-jobs" class="btn btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> เพิ่มตำแหน่งงาน</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card-table" id="table-jobs"> 
    <h2>ตำแหน่งงานทั้งหมด (Available Jobs)</h2>
    
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Position</th>
                <th>Location</th>
                <th>Deadline</th>
                <th>Available</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list && $result_list->num_rows > 0): ?>
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['position_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['location']); ?></td>
                    <td><?php echo date("d M Y", strtotime($row['deadline'])); ?></td>
                    <td><?php echo htmlspecialchars($row['available_positions']); ?></td>
                    <td>
                        <a href="index.php?page=jobs&action=edit_job&id=<?php echo $row['id']; ?>#form-job" class="btn btn-warning"> 
                            <i class="fas fa-edit"></i> แก้ไข
                        </a>
                        <a href="index.php?page=jobs&action=delete_job&id=<?php echo $row['id']; ?>" class="btn btn-danger" 
                           onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบตำแหน่งงานนี้?');"> 
                            <i class="fas fa-trash"></i> ลบ
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">ไม่พบข้อมูลตำแหน่งงาน</td> 
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<style>
/* --- สไตล์ CSS ที่คัดลอก/ปรับปรุงจาก page_about.php --- */
/* --- การ์ดหลัก --- */
.card-form, .card-table { background: rgba(30, 41, 59, 0.7); padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 20px; color: #e2e8f0; }
.card-form h2, .card-table h2 { margin-top: 0; color: #fff; border-bottom: 1px solid rgba(255, 255, 255, 0.1); padding-bottom: 10px; margin-bottom: 20px; }
/* --- ฟอร์ม --- */
.form-group { margin-bottom: 20px; }
.form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #cbd5e1; }
.form-group input[type="text"], .form-group input[type="date"], .form-group input[type="file"], .form-group textarea { width: 100%; padding: 12px; border: 1px solid #475569; border-radius: 6px; box-sizing: border-box; background: #334155; color: #f1f5f9; transition: border-color 0.3s ease; }
.form-group input:focus, .form-group textarea:focus { border-color: #38bdf8; outline: none; }
.form-group input::placeholder, .form-group textarea::placeholder { color: #94a3b8; }
.form-group input[type="file"]::file-selector-button { background: #0ea5e9; color: #fff; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; margin-right: 10px; font-weight: 600; transition: background-color 0.2s; }
.form-group input[type="file"]::file-selector-button:hover { background: #0284c7; }
.form-group textarea { font-family: inherit; min-height: 80px; }
.form-group fieldset { border: 1px solid #64748b; border-radius: 6px; padding: 20px; margin-bottom: 20px; }
.form-group fieldset legend { font-weight: bold; padding: 0 10px; color: #e2e8f0; }
.form-group small { color: #94a3b8; display: block; margin-top: 5px; }
.form-group p { color: #cbd5e1; margin-top: 10px; }
/* --- ตาราง --- */
.card-table small { color: #94a3b8; }
.table { width: 100%; border-collapse: collapse; margin-top: 20px; }
.table th, .table td { padding: 12px 15px; border: 1px solid #475569; text-align: left; vertical-align: middle; color: #e2e8f0; }
.table th { background: #334155; font-weight: 600; }
.table tr { background: transparent; transition: background-color 0.2s ease; }
.table tr:hover { background: rgba(51, 65, 85, 0.5); }
/* --- ปุ่ม --- */
.btn { display: inline-block; padding: 10px 15px; color: #fff; text-decoration: none; border-radius: 6px; font-size: 0.9rem; margin-right: 8px; margin-bottom: 5px; border: none; cursor: pointer; transition: opacity 0.2s ease; font-weight: 500; }
.btn:hover { opacity: 0.85; }
.btn-success { background: #10b981; } 
.btn-danger { background: #ef4444; } 
.btn-warning { background: #f59e0b; color: #1f2937; } 
.btn-cancel { background: #64748b; } 
.btn-info { background: #0ea5e9; } 
.btn-info:hover { background: #0284c7; opacity: 1;} 
.btn-icon { margin-right: 6px; } 
/* --- Notification --- */
.notification { padding: 15px; margin-bottom: 20px; border-radius: 6px; font-weight: 500; border: 1px solid; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
.notification-success { background-color: #d1fae5; border-color: #a7f3d0; color: #065f46; }
.notification-error { background-color: #fee2e2; border-color: #fecaca; color: #991b1b; }
.notification-warning { background-color: #fef3c7; border-color: #fde68a; color: #92400e; }
</style>