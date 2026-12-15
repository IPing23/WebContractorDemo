<?php
// ไฟล์นี้คือ backend/pages/page_about.php
// (ไฟล์นี้ถูก include โดย index.php ซึ่งควรจะมี $conn และ session_start() อยู่แล้ว)

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants)
// -----------------------------------------------------------------
define('ABOUT_PAGE_TABLE', 'about_page_content');
define('EXPERTISE_TABLE', 'about_expertise_items');

// --- ค่าการอัปโหลด (สำหรับรูป Header และรูป Expertise) ---
define('UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/'); // (สมมติว่า uploads อยู่ที่ root)
define('UPLOAD_DIR_DB', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml']);

$edit_item = null; // ตัวแปรสำหรับเก็บข้อมูล Expertise ที่จะแก้ไข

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
function handle_generic_upload($file_input_name, $old_image_path = '') {
    // ถ้าไม่มีไฟล์ใหม่ ให้ออกเลย
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] != UPLOAD_ERR_OK) {
        return $old_image_path;
    }

    // --- มีไฟล์ใหม่ ---
    $file = $_FILES[$file_input_name];

    // ตรวจสอบขนาดและ Mime Type
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception("ไฟล์ " . $file_input_name . " มีขนาดใหญ่เกิน " . (MAX_FILE_SIZE / 1024 / 1024) . " MB");
    }
    $file_mime_type = mime_content_type($file['tmp_name']);
    if (!in_array($file_mime_type, ALLOWED_MIMES)) {
        throw new Exception("ไฟล์ " . $file_input_name . " ต้องเป็น JPG, PNG, GIF, หรือ SVG เท่านั้น");
    }
    
    // สร้างชื่อไฟล์ใหม่
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $file_name = uniqid('about-', true) . '.' . $file_ext;
    $target_path_server = UPLOAD_DIR_SERVER . $file_name;
    
    // ย้ายไฟล์
    if (move_uploaded_file($file['tmp_name'], $target_path_server)) {
        // ลบรูปเก่า (ถ้ามี)
        if (!empty($old_image_path)) {
            $old_server_path = dirname(__DIR__, 2) . '/' . $old_image_path;
            if (file_exists($old_server_path) && strpos($old_server_path, '/image/') === false) { 
                unlink($old_server_path);
            }
        }
        return UPLOAD_DIR_DB . $file_name;
    } else {
        throw new Exception("เกิดข้อผิดพลาดในการย้ายไฟล์ " . $file_input_name);
    }
}


// -----------------------------------------------------------------
// 4. จัดการ LOGIC (เพิ่ม / แก้ไข / ลบ)
// -----------------------------------------------------------------

try {
    // --- A. ตรรกะการ "POST" (บันทึกข้อมูล) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $action = $_POST['action'] ?? '';

        // --- A.1: บันทึก "เนื้อหาหลัก" (ฟอร์มที่ 1) ---
        if ($action == 'save_main_content') {
            
            $result_old = $conn->query("SELECT header_image_path FROM " . ABOUT_PAGE_TABLE . " WHERE id = 1");
            $old_page = $result_old->fetch_assoc();
            $header_image_path = handle_generic_upload('header_image_path', $old_page['header_image_path'] ?? '');

            $header_text_main = $_POST['header_text_main'] ?? '';
            $header_text_sub = $_POST['header_text_sub'] ?? '';
            $header_alt_text = $_POST['header_alt_text'] ?? '';
            $expertise_title = $_POST['expertise_title'] ?? '';

            $main_content_from_form = $_POST['main_content_html'] ?? '';
            $paragraphs = explode("\n", $main_content_from_form);
            $main_content_html = ''; 
            foreach ($paragraphs as $para) {
                $trimmed_para = trim($para);
                if (!empty($trimmed_para)) {
                    $main_content_html .= '<p>' . $trimmed_para . '</p>';
                }
            }

            $sql = "UPDATE " . ABOUT_PAGE_TABLE . " SET 
                        header_image_path = ?, header_alt_text = ?, header_text_main = ?, 
                        header_text_sub = ?, main_content_html = ?, expertise_title = ? 
                    WHERE id = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssss", 
                $header_image_path, $header_alt_text, $header_text_main, 
                $header_text_sub, $main_content_html, $expertise_title
            );
            $stmt->execute();
            set_notification('บันทึกเนื้อหาหลักของหน้า About Us สำเร็จ');
            
            header("Location: index.php?page=about#form-main-content"); 
            exit;
            
        // --- A.2: บันทึก "รายการ Expertise" (ฟอร์มที่ 2) ---
        } else if ($action == 'add_expertise' || $action == 'update_expertise') {
            
            $id = (int)($_POST['id'] ?? 0);
            $label = $_POST['label'] ?? '';
            $alt_text = $_POST['alt_text'] ?? '';
            $old_image_path = $_POST['old_image_path'] ?? '';

            $image_path = handle_generic_upload('image_path', $old_image_path);
            
            if (empty($label)) throw new Exception("กรุณากรอก Label");
            if (empty($image_path) && $action == 'add_expertise') throw new Exception("กรุณาอัปโหลดรูปภาพสำหรับ Expertise Item ใหม่"); // Check image only on add

            if ($action == 'add_expertise') {
                $sql = "INSERT INTO " . EXPERTISE_TABLE . " (image_path, alt_text, label, display_order) VALUES (?, ?, ?, 99)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $image_path, $alt_text, $label);
                $stmt->execute();
                set_notification('เพิ่มรายการ Expertise ใหม่สำเร็จ');
            } else { // update_expertise
                 // Only update image path if a new image was uploaded
                if ($image_path !== $old_image_path) {
                     $sql = "UPDATE " . EXPERTISE_TABLE . " SET image_path = ?, alt_text = ?, label = ? WHERE id = ?";
                     $stmt = $conn->prepare($sql);
                     $stmt->bind_param("sssi", $image_path, $alt_text, $label, $id);
                } else {
                    // Update only text fields if no new image
                     $sql = "UPDATE " . EXPERTISE_TABLE . " SET alt_text = ?, label = ? WHERE id = ?";
                     $stmt = $conn->prepare($sql);
                     $stmt->bind_param("ssi", $alt_text, $label, $id);
                }
                $stmt->execute();
                set_notification('บันทึกการแก้ไข Expertise (ID: ' . $id . ') สำเร็จ');
            }
            
            header("Location: index.php?page=about#form-expertise"); 
            exit;
        }
    }

    // --- B. ตรรกะการ "GET" (ลบ / แก้ไข Expertise) ---
    if (isset($_GET['action'])) {
        $action = $_GET['action'];

        // --- B.1: ลบ "Expertise Item" ---
        if ($action == 'delete_expertise' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            
            $stmt_find = $conn->prepare("SELECT image_path FROM " . EXPERTISE_TABLE . " WHERE id = ?");
            $stmt_find->bind_param("i", $id);
            $stmt_find->execute();
            $result = $stmt_find->get_result();
            if ($row = $result->fetch_assoc()) {
                if (!empty($row['image_path'])) {
                    $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
                    if (file_exists($server_path) && strpos($server_path, '/image/') === false) {
                        unlink($server_path); 
                    }
                }
            }
            
            $stmt_delete = $conn->prepare("DELETE FROM " . EXPERTISE_TABLE . " WHERE id = ?");
            $stmt_delete->bind_param("i", $id);
            $stmt_delete->execute();
            
            set_notification('ลบรายการ Expertise (ID: ' . $id . ') สำเร็จ');
            
            header("Location: index.php?page=about#table-expertise"); 
            exit;
        }

        // --- B.2: ดึงข้อมูล "Expertise Item" มาแก้ไข ---
        if ($action == 'edit_expertise' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $conn->prepare("SELECT * FROM " . EXPERTISE_TABLE . " WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $edit_item = $result->fetch_assoc(); 
        }
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    header("Location: index.php?page=about#form-main-content"); 
    exit;
}

// -----------------------------------------------------------------
// 5. ดึงข้อมูลทั้งหมดมาแสดง (READ)
// -----------------------------------------------------------------

$result_page = $conn->query("SELECT * FROM about_page_content WHERE id = 1");
$page = $result_page ? $result_page->fetch_assoc() : []; // Handle potential query failure

$content_for_textarea = $page['main_content_html'] ?? '';
$content_for_textarea = preg_replace('/<p>(.*?)<\/p>/is', "$1\n", $content_for_textarea);
$content_for_textarea = strip_tags($content_for_textarea);
$content_for_textarea = trim($content_for_textarea);

$sql_items = "SELECT * FROM " . EXPERTISE_TABLE . " ORDER BY display_order ASC";
$result_list = $conn->query($sql_items);

?>

<!-- ----------------------------------------------------------------- -->
<!-- 6. ส่วนแสดงผล HTML (ฟอร์ม และ ตาราง)                           -->
<!-- ----------------------------------------------------------------- -->

<?php display_notification(); ?>


<!-- =============================================================== -->
<!-- ฟอร์มที่ 1: จัดการเนื้อหาหลัก (Header, Content, Title)            -->
<!-- =============================================================== -->
<div class="card-form" id="form-main-content">
    <h2>จัดการเนื้อหาหลัก (หน้า About Us)</h2>
    
    <form action="index.php?page=about#form-main-content" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save_main_content">
        
        
            
            <div class="form-group">
                <label for="header_image_path">อัปโหลดรูป Header ใหม่</label>
                <input type="file" id="header_image_path" name="header_image_path" accept="image/png, image/jpeg, image/gif">
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม)</small>
                <?php if (!empty($page['header_image_path'])): ?>
                    <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($page['header_image_path']); ?>" width="150" style="background: none;"></p>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="header_alt_text">คำอธิบายรูป (Alt Text)</label>
                <input type="text" id="header_alt_text" name="header_alt_text" value="<?php echo htmlspecialchars($page['header_alt_text'] ?? 'header image'); ?>">
            </div>
            <div class="form-group">
                <label for="header_text_main">ข้อความตัวใหญ่ (เช่น ABOUT)</label>
                <input type="text" id="header_text_main" name="header_text_main" value="<?php echo htmlspecialchars($page['header_text_main'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="header_text_sub">ข้อความตัวเล็ก (เช่น WebContractor)</label>
                <input type="text" id="header_text_sub" name="header_text_sub" value="<?php echo htmlspecialchars($page['header_text_sub'] ?? ''); ?>">
            </div>
        

        
            
            <div class="form-group">
                <label for="main_content_html">เนื้อหา (เว้นบรรทัดเพื่อขึ้นย่อหน้าใหม่)</label>
                <textarea id="main_content_html" name="main_content_html" rows="10"><?php echo htmlspecialchars($content_for_textarea); ?></textarea>
            </div>
                  

        
            
            <div class="form-group">
                <label for="expertise_title">หัวข้อ (เช่น EXPERTISE)</label>
                <input type="text" id="expertise_title" name="expertise_title" value="<?php echo htmlspecialchars($page['expertise_title'] ?? ''); ?>">
            </div>
        
        
        <div class="form-group" style="margin-top: 20px;">
            <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกเนื้อหาหลัก</button>
        </div>
    </form>
</div>


<!-- =============================================================== -->
<!-- ฟอร์มที่ 2: จัดการรายการ Expertise (Add/Edit)                    -->
<!-- =============================================================== -->
<div class="card-form" id="form-expertise">
    <h2><?php echo ($edit_item) ? 'แก้ไขรายการ Expertise (ID: ' . $edit_item['id'] . ')' : 'เพิ่มรายการ Expertise ใหม่'; ?></h2>
    
    <form action="index.php?page=about#form-expertise" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_item) ? 'update_expertise' : 'add_expertise'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_item) ? $edit_item['id'] : ''; ?>">
        <input type="hidden" name="old_image_path" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['image_path']) : ''; ?>">

        <div class="form-group">
            <label for="label">Label (เช่น ARCHITECTURE)</label>
            <input type="text" id="label" name="label" 
                   value="<?php echo htmlspecialchars($edit_item['label'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="alt_text">คำอธิบายรูป (Alt Text)</label>
            <input type="text" id="alt_text" name="alt_text" 
                   value="<?php echo htmlspecialchars($edit_item['alt_text'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="image_path">รูปภาพ</label>
            <input type="file" id="image_path" name="image_path" accept="image/png, image/jpeg, image/gif, image/svg+xml">
            <?php if ($edit_item && !empty($edit_item['image_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_item['image_path']); ?>" width="100" style="background: none;"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม)</small>
            <?php else: ?>
                <small>(จำเป็นต้องใส่ สำหรับการเพิ่มใหม่)</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <?php if ($edit_item): ?>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> บันทึกการแก้ไข</button>
                <a href="index.php?page=about#table-expertise" class="btn btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> เพิ่มรายการ Expertise</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- =============================================================== -->
<!-- ตารางที่ 1: รายการ Expertise ทั้งหมด                             -->
<!-- =============================================================== -->
<div class="card-table" id="table-expertise"> 
    <h2>รายการ Expertise ทั้งหมด</h2>
    <small>(หมายเหตุ: รายการสุดท้ายจะแสดงผลแบบ "full-width" อัตโนมัติในหน้าบ้าน)</small>
    
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>ลำดับ (Order)</th>
                <th>รูปภาพ</th>
                <th>Label</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list && $result_list->num_rows > 0): ?> // Check if $result_list is valid
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['display_order']; ?></td>
                    <td><img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['alt_text']); ?>" width="100" style="background: none;"></td>
                    <td><?php echo htmlspecialchars($row['label']); ?></td>
                    <td>
                        <a href="index.php?page=about&action=edit_expertise&id=<?php echo $row['id']; ?>#form-expertise" class="btn btn-warning">
                            <i class="fas fa-edit"></i> แก้ไข
                        </a>
                        <a href="index.php?page=about&action=delete_expertise&id=<?php echo $row['id']; ?>" class="btn btn-danger" 
                           onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบรายการนี้?');">
                            <i class="fas fa-trash"></i> ลบ
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">ไม่พบข้อมูล Expertise</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<!-- =============================================================== -->
<!-- CSS (รวมทั้งหมด) - ใช้สไตล์จาก page_slider.php ที่อ้างอิง        -->
<!-- =============================================================== -->
<style>
/* --- สไตล์ CSS ที่คัดลอก/ปรับปรุงจาก page_slider.php และปรับให้เข้ากับธีมมืด --- */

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

/* --- ฟอร์ม --- */
.form-group {
    margin-bottom: 20px; /* เพิ่มระยะห่างระหว่างกลุ่ม */
}
.form-group label {
    display: block;
    margin-bottom: 8px; /* เพิ่มระยะห่าง label กับ input */
    font-weight: 600;
    color: #cbd5e1; /* สี label */
}
.form-group input[type="text"],
.form-group input[type="date"],
.form-group input[type="number"],
.form-group input[type="file"],
.form-group textarea {
    width: 100%;
    padding: 12px; /* เพิ่ม padding */
    border: 1px solid rgba(30, 41, 59, 0.7); /* สีขอบ input */
    border-radius: 6px; /* เพิ่มความมน */
    box-sizing: border-box; 
    background: rgba(30, 41, 59, 0.7); /* พื้นหลัง input */
    color: #f1f5f9; /* สีตัวหนังสือใน input */
    transition: border-color 0.3s ease; /* เพิ่ม animation ตอน focus */
}
.form-group input:focus, 
.form-group textarea:focus {
    border-color: #38bdf8; /* สีขอบตอน focus */
    outline: none; /* เอา outline เริ่มต้นออก */
}

/* Placeholder */
.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #94a3b8; /* สี placeholder */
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
    padding: 10px 15px; /* ปรับ padding */
    border-radius: 6px;
    cursor: pointer;
    margin-right: 10px;
    font-weight: 600;
    transition: background-color 0.2s;
}
.form-group input[type="file"]::file-selector-button:hover {
    background: #0284c7; /* สีฟ้าเข้มขึ้น */
}

/* Textarea */
.form-group textarea {
    font-family: inherit; 
    min-height: 150px; 
}

/* Fieldset */
.form-group fieldset {
    /* ===== ⬇️ [แก้ไข] ⬇️ ===== */
    border: 1px solid #64748b; /* เปลี่ยนสีเส้นขอบ */
    border-radius: 6px;
    padding: 20px;
    margin-bottom: 20px;
}
.form-group fieldset legend {
    font-weight: bold;
    padding: 0 10px;
    color: #e2e8f0; /* สี legend */
}
.form-group small {
    color: #94a3b8; /* สีข้อความ small */
    display: block; /* ทำให้ small ขึ้นบรรทัดใหม่ */
    margin-top: 5px;
}
.form-group p {
    color: #cbd5e1; /* สีข้อความ 'รูปปัจจุบัน' */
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
    padding: 12px 15px; /* ปรับ padding */
    border: 1px solid #475569; /* สีเส้นขอบตาราง */
    text-align: left;
    vertical-align: middle;
    color: #e2e8f0; /* สีตัวหนังสือในตาราง */
}
.table th { 
    background: #334155; /* พื้นหลังหัวตาราง */
    font-weight: 600; /* ทำให้หัวตารางหนาขึ้น */
}
/* ไม่ต้องใช้ :nth-child(even) แล้ว ถ้าอยากให้เหมือน slider */
.table tr {
    background: transparent; /* ทำให้พื้นหลังโปร่งใส */
    transition: background-color 0.2s ease; /* เพิ่ม animation ตอน hover */
}
.table tr:hover {
     background: rgba(51, 65, 85, 0.5); /* สีพื้นหลังตอน hover */
}

/* --- ปุ่ม --- */
.btn {
    display: inline-block;
    padding: 10px 15px; /* ปรับ padding ปุ่ม */
    color: #fff;
    text-decoration: none;
    border-radius: 6px; /* เพิ่มความมนปุ่ม */
    font-size: 0.9rem;
    margin-right: 8px; /* ปรับระยะห่างปุ่ม */
    border: none; 
    cursor: pointer; 
    transition: opacity 0.2s ease; /* เพิ่ม animation */
    font-weight: 500; /* ปรับความหนาตัวหนังสือ */
}
.btn:hover {
    opacity: 0.85; /* ลดความสว่างตอน hover */
}
.btn-success { background: #10b981; } /* สีเขียว */
.btn-danger { background: #ef4444; } /* สีแดง */
.btn-warning { background: #f59e0b; color: #1f2937; } /* สีเหลือง, ตัวหนังสือเข้ม */
.btn-cancel { background: #64748b; } /* สีเทา */
.btn-icon { margin-right: 6px; } /* ปรับระยะห่างไอคอน */

/* --- Notification --- */
.notification {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 6px; /* เพิ่มความมน */
    font-weight: 500; /* ปรับความหนา */
    border: 1px solid;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* เพิ่มเงา */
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

