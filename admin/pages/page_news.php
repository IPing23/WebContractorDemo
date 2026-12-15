<?php
// ไฟล์นี้คือ backend/pages/page_news.php (เวอร์ชันรวมช่องอัปโหลดแกลเลอรีในฟอร์มหลัก)
// !!! สำคัญ: ต้องมี session_start() และ $conn (การเชื่อมต่อ) ที่ไฟล์ index.php !!!

// -----------------------------------------------------------------
// 1. กำหนดค่าคงที่ (Constants) - ทั้ง News และ Gallery
// -----------------------------------------------------------------
define('NEWS_TABLE', 'news');
define('NEWS_UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/news/');
define('NEWS_UPLOAD_DIR_DB', 'uploads/news/');
define('NEWS_MAX_FILE_SIZE', 10 * 1024 * 1024); // 10 MB
define('NEWS_ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif']);

define('NEWS_GALLERY_TABLE', 'news_images');
define('NEWS_GALLERY_UPLOAD_DIR_SERVER', dirname(__DIR__, 2) . '/uploads/news_gallery/');
define('NEWS_GALLERY_UPLOAD_DIR_DB', 'uploads/news_gallery/');
define('NEWS_GALLERY_MAX_FILE_SIZE', 10 * 1024 * 1024); // 10 MB
define('NEWS_GALLERY_ALLOWED_MIMES', ['image/jpeg', 'image/png', 'image/gif']);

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
// 3. (ใหม่) ฟังก์ชันช่วยสำหรับอัปโหลดแกลเลอรี
// -----------------------------------------------------------------
function handle_gallery_upload($conn, $news_id) {
    // ตรวจสอบว่ามีไฟล์ส่งมาหรือไม่ (ใช้ 'name'[0] เพื่อเช็คว่า input ไม่ได้ว่าง)
    if (isset($_FILES['gallery_images']) && !empty($_FILES['gallery_images']['name'][0])) {
        
        if (!file_exists(NEWS_GALLERY_UPLOAD_DIR_SERVER)) {
            mkdir(NEWS_GALLERY_UPLOAD_DIR_SERVER, 0777, true);
        }
        $image_count = 0;
        $total_files = count($_FILES['gallery_images']['name']);

        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['gallery_images']['error'][$i] == UPLOAD_ERR_OK) {
                
                // (ตรวจสอบขนาดและประเภทไฟล์)
                if ($_FILES['gallery_images']['size'][$i] > NEWS_GALLERY_MAX_FILE_SIZE) continue; 
                $file_mime_type = mime_content_type($_FILES['gallery_images']['tmp_name'][$i]);
                if (!in_array($file_mime_type, NEWS_GALLERY_ALLOWED_MIMES)) continue;

                // (Logic การตั้งชื่อไฟล์ที่ปลอดภัย)
                $original_filename = basename($_FILES['gallery_images']['name'][$i]);
                $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
                $file_name_only = pathinfo($original_filename, PATHINFO_FILENAME);
                $safe_filename = preg_replace('/[^a-zA-Z0-9\-\_]/', '-', $file_name_only);
                $safe_filename = preg_replace('/\-+/', '-', $safe_filename);
                $safe_filename = trim($safe_filename, '-');
                if (empty($safe_filename)) { $safe_filename = 'image-' . time(); }
                $file_name = $safe_filename . '.' . $file_ext;
                $target_path_server = NEWS_GALLERY_UPLOAD_DIR_SERVER . $file_name;
                $counter = 1;
                while (file_exists($target_path_server)) {
                    $file_name = $safe_filename . '-' . $counter . '.' . $file_ext;
                    $target_path_server = NEWS_GALLERY_UPLOAD_DIR_SERVER . $file_name;
                    $counter++;
                }
                $image_path_db = NEWS_GALLERY_UPLOAD_DIR_DB . $file_name;

                // ย้ายไฟล์และ INSERT ลง DB
                if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$i], $target_path_server)) {
                    $alt_text = "Gallery image " . $i;
                    $sort_order = 0;
                    $stmt_insert = $conn->prepare("INSERT INTO " . NEWS_GALLERY_TABLE . " (news_id, image_path, alt_text, sort_order) VALUES (?, ?, ?, ?)");
                    $stmt_insert->bind_param("issi", $news_id, $image_path_db, $alt_text, $sort_order);
                    $stmt_insert->execute();
                    $image_count++;
                }
            }
        }
    }
}


// -----------------------------------------------------------------
// 4. เริ่มต้นตัวแปร
// -----------------------------------------------------------------
$edit_item = null;      // ตัวแปรสำหรับเก็บข้อมูล News ที่จะแก้ไข
$gallery_images = [];   // ตัวแปรสำหรับเก็บรูปแกลเลอรีของ News ที่แก้ไข

// -----------------------------------------------------------------
// 5. จัดการ LOGIC (POST และ GET)
// -----------------------------------------------------------------
try {
    
    // --- A. ตรรกะการ "บันทึกข้อมูล" (POST) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $action = $_POST['action'] ?? '';
        $redirect_url = "index.php?page=news"; // URL พื้นฐาน

        switch ($action) {
            
            // --- A.1: เพิ่ม News ใหม่ ---
            case 'add':
                $title_part1 = $_POST['title_part1'] ?? '';
                $title_part2 = $_POST['title_part2'] ?? '';
                $location = $_POST['location'] ?? '';
                $description = $_POST['description'] ?? '';
                $image_path_db = '';
                
                // 1. จัดการรูปปก
                if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                    // (Logic การตั้งชื่อไฟล์ที่ปลอดภัย... - เหมือนเดิม)
                    if (!file_exists(NEWS_UPLOAD_DIR_SERVER)) { mkdir(NEWS_UPLOAD_DIR_SERVER, 0777, true); }
                    if ($_FILES['image']['size'] > NEWS_MAX_FILE_SIZE) { throw new Exception("ไฟล์ปกขนาดใหญ่เกินไป"); }
                    $file_mime_type = mime_content_type($_FILES['image']['tmp_name']);
                    if (!in_array($file_mime_type, NEWS_ALLOWED_MIMES)) { throw new Exception("ไฟล์ปกไม่รองรับ"); }
                    $original_filename = basename($_FILES['image']['name']);
                    $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
                    $file_name_only = pathinfo($original_filename, PATHINFO_FILENAME);
                    $safe_filename = preg_replace('/[^a-zA-Z0-9\-\_]/', '-', $file_name_only);
                    $safe_filename = preg_replace('/\-+/', '-', $safe_filename);
                    $safe_filename = trim($safe_filename, '-');
                    if (empty($safe_filename)) { $safe_filename = 'file-' . time(); }
                    $file_name = $safe_filename . '.' . $file_ext;
                    $target_path_server = NEWS_UPLOAD_DIR_SERVER . $file_name;
                    $counter = 1;
                    while (file_exists($target_path_server)) {
                        $file_name = $safe_filename . '-' . $counter . '.' . $file_ext;
                        $target_path_server = NEWS_UPLOAD_DIR_SERVER . $file_name;
                        $counter++;
                    }
                    $image_path_db = NEWS_UPLOAD_DIR_DB . $file_name;
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_path_server)) {
                        throw new Exception("ย้ายไฟล์ปกไม่สำเร็จ");
                    }
                } else {
                    throw new Exception("กรุณาเลือกรูปภาพปก");
                }

                // 2. INSERT ข้อมูลหลัก
                $publish_date = date('Y-m-d H:i:s'); 
                $sql = "INSERT INTO " . NEWS_TABLE . " (title_part1, title_part2, publish_date, location, image_path, description) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssss", $title_part1, $title_part2, $publish_date, $location, $image_path_db, $description);
                $stmt->execute();
                
                // 3. (ใหม่) ดึง ID ที่เพิ่งสร้าง และอัปโหลดแกลเลอรี
                $new_news_id = $conn->insert_id;
                handle_gallery_upload($conn, $new_news_id);
                
                set_notification('เพิ่มข่าวใหม่สำเร็จ');
                break;

            // --- A.2: แก้ไข News ---
            case 'update':
                $id = (int)($_POST['id'] ?? 0);
                if ($id == 0) throw new Exception("ID ข่าวไม่ถูกต้อง");
                
                $title_part1 = $_POST['title_part1'] ?? '';
                $title_part2 = $_POST['title_part2'] ?? '';
                $location = $_POST['location'] ?? '';
                $description = $_POST['description'] ?? '';
                $image_path_db = $_POST['old_image_path'] ?? '';

                // 1. (Logic อัปโหลดรูปปก *ถ้ามี* การอัปโหลดใหม่ - เหมือนเดิม)
                if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                    // (Logic การตั้งชื่อไฟล์ที่ปลอดภัย... - เหมือนเดิม)
                    if (!file_exists(NEWS_UPLOAD_DIR_SERVER)) { mkdir(NEWS_UPLOAD_DIR_SERVER, 0777, true); }
                    if ($_FILES['image']['size'] > NEWS_MAX_FILE_SIZE) { throw new Exception("ไฟล์ปกขนาดใหญ่เกินไป"); }
                    $file_mime_type = mime_content_type($_FILES['image']['tmp_name']);
                    if (!in_array($file_mime_type, NEWS_ALLOWED_MIMES)) { throw new Exception("ไฟล์ปกไม่รองรับ"); }
                    $original_filename = basename($_FILES['image']['name']);
                    $file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
                    $file_name_only = pathinfo($original_filename, PATHINFO_FILENAME);
                    $safe_filename = preg_replace('/[^a-zA-Z0-9\-\_]/', '-', $file_name_only);
                    $safe_filename = preg_replace('/\-+/', '-', $safe_filename);
                    $safe_filename = trim($safe_filename, '-');
                    if (empty($safe_filename)) { $safe_filename = 'file-' . time(); }
                    $file_name = $safe_filename . '.' . $file_ext;
                    $target_path_server = NEWS_UPLOAD_DIR_SERVER . $file_name;
                    $counter = 1;
                    while (file_exists($target_path_server)) {
                        $file_name = $safe_filename . '-' . $counter . '.' . $file_ext;
                        $target_path_server = NEWS_UPLOAD_DIR_SERVER . $file_name;
                        $counter++;
                    }
                    $image_path_db = NEWS_UPLOAD_DIR_DB . $file_name;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path_server)) {
                        if (!empty($_POST['old_image_path'])) {
                            $old_server_path = dirname(__DIR__, 2) . '/' . $_POST['old_image_path'];
                            if (file_exists($old_server_path) && $old_server_path != $target_path_server) {
                                unlink($old_server_path);
                            }
                        }
                    } else {
                        throw new Exception("ย้ายไฟล์ปกใหม่ไม่สำเร็จ");
                    }
                }
                
                // 2. UPDATE ข้อมูลหลัก
                $sql = "UPDATE " . NEWS_TABLE . " SET title_part1 = ?, title_part2 = ?, location = ?, image_path = ?, description = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssi", $title_part1, $title_part2, $location, $image_path_db, $description, $id);
                $stmt->execute();
                
                // 3. (ใหม่) อัปโหลดแกลเลอรี (ถ้ามี)
                handle_gallery_upload($conn, $id);
                
                set_notification('บันทึกการแก้ไข (ID: ' . $id . ') สำเร็จ');
                $redirect_url = "index.php?page=news&action=edit&id=" . $id; // กลับมาหน้าแก้ไข
                break;

            // --- A.3: (ลบ) 'add_gallery_images' ออก ---
            // (เพราะ Logic ถูกย้ายไปรวมกับ 'add' และ 'update' แล้ว)
            
            // --- A.4: อัปเดตการจัดลำดับแกลเลอรี (ยังคงเดิม) ---
            case 'update_gallery_sort':
                $news_id = (int)($_POST['news_id'] ?? 0);
                if ($news_id == 0) throw new Exception("ID ข่าวสำหรับจัดลำดับไม่ถูกต้อง");

                if (isset($_POST['sort_order']) && is_array($_POST['sort_order'])) {
                    $stmt_sort = $conn->prepare("UPDATE " . NEWS_GALLERY_TABLE . " SET sort_order = ? WHERE id = ? AND news_id = ?");
                    foreach ($_POST['sort_order'] as $image_id => $order) {
                        $image_id = (int)$image_id;
                        $order = (int)$order;
                        $stmt_sort->bind_param("iii", $order, $image_id, $news_id);
                        $stmt_sort->execute();
                    }
                    set_notification('อัปเดตการจัดลำดับรูปภาพสำเร็จ');
                }
                $redirect_url = "index.php?page=news&action=edit&id=" . $news_id; // กลับมาหน้าแก้ไข
                break;
        }
        
        header("Location: " . $redirect_url);
        exit;
    }

    // --- B. ตรรกะการ "ดำเนินการ" (GET) ---
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        $id = (int)($_GET['id'] ?? 0);
        $redirect_url = "index.php?page=news"; // URL พื้นฐาน

        switch ($action) {

            // --- B.1: ลบ News (เหมือนเดิม) ---
            case 'delete':
                if ($id == 0) throw new Exception("ID ข่าวไม่ถูกต้อง");
                
                // 1. ลบรูปปก
                $stmt_find = $conn->prepare("SELECT image_path FROM " . NEWS_TABLE . " WHERE id = ?");
                $stmt_find->bind_param("i", $id); $stmt_find->execute(); $result = $stmt_find->get_result();
                if ($row = $result->fetch_assoc()) {
                    $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
                    if (file_exists($server_path)) { unlink($server_path); }
                }
                
                // 2. ลบไฟล์รูปในแกลเลอรี
                $stmt_find_gallery = $conn->prepare("SELECT image_path FROM " . NEWS_GALLERY_TABLE . " WHERE news_id = ?");
                $stmt_find_gallery->bind_param("i", $id); $stmt_find_gallery->execute(); $result_gallery = $stmt_find_gallery->get_result();
                while ($img_row = $result_gallery->fetch_assoc()) {
                    $gallery_server_path = dirname(__DIR__, 2) . '/' . $img_row['image_path'];
                    if (file_exists($gallery_server_path)) { unlink($gallery_server_path); }
                }
                
                // 3. ลบข้อมูลออกจากฐานข้อมูล (news และ news_images)
                $stmt_delete = $conn->prepare("DELETE FROM " . NEWS_TABLE . " WHERE id = ?");
                $stmt_delete->bind_param("i", $id); $stmt_delete->execute();
                
                set_notification('ลบข่าว (ID: ' . $id . ') และข้อมูลที่เกี่ยวข้องทั้งหมดสำเร็จ');
                header("Location: " . $redirect_url);
                exit;

            // --- B.2: ดึงข้อมูล News มาแก้ไข (เหมือนเดิม) ---
            case 'edit':
                if ($id == 0) throw new Exception("ID ข่าวไม่ถูกต้อง");
                
                // 1. ดึงข้อมูล News หลัก
                $stmt = $conn->prepare("SELECT * FROM " . NEWS_TABLE . " WHERE id = ?");
                $stmt->bind_param("i", $id); $stmt->execute(); $result = $stmt->get_result();
                $edit_item = $result->fetch_assoc();
                if(!$edit_item) throw new Exception("ไม่พบข่าว (ID: $id)");

                // 2. ดึงรูปในแกลเลอรีของ News นี้
                $sql_gallery = "SELECT * FROM " . NEWS_GALLERY_TABLE . " WHERE news_id = ? ORDER BY sort_order ASC, id ASC";
                $stmt_gallery = $conn->prepare($sql_gallery);
                $stmt_gallery->bind_param("i", $id); $stmt_gallery->execute(); $result_gallery = $stmt_gallery->get_result();
                if ($result_gallery->num_rows > 0) {
                    while($row = $result_gallery->fetch_assoc()) {
                        $gallery_images[] = $row;
                    }
                }
                break; // อยู่หน้าเดิม ไม่ต้อง redirect

            // --- B.3: ลบรูปแกลเลอรี (เหมือนเดิม) ---
            case 'delete_gallery_image':
                $image_id = (int)($_GET['image_id'] ?? 0);
                if ($id == 0 || $image_id == 0) throw new Exception("ID ไม่ถูกต้อง");

                // 1. ลบไฟล์
                $stmt_find = $conn->prepare("SELECT image_path FROM " . NEWS_GALLERY_TABLE . " WHERE id = ? AND news_id = ?");
                $stmt_find->bind_param("ii", $image_id, $id); $stmt_find->execute(); $result = $stmt_find->get_result();
                if ($row = $result->fetch_assoc()) {
                    $server_path = dirname(__DIR__, 2) . '/' . $row['image_path'];
                    if (file_exists($server_path)) { unlink($server_path); }
                }
                
                // 2. ลบข้อมูล
                $stmt_delete = $conn->prepare("DELETE FROM " . NEWS_GALLERY_TABLE . " WHERE id = ? AND news_id = ?");
                $stmt_delete->bind_param("ii", $image_id, $id); $stmt_delete->execute();
                
                set_notification('ลบรูปภาพ (ID: ' . $image_id . ') ออกจากแกลเลอรีสำเร็จ');
                $redirect_url = "index.php?page=news&action=edit&id=" . $id; // กลับมาหน้าแก้ไข
                header("Location: " . $redirect_url);
                exit;
        }
    }

} catch (Exception $e) {
    set_notification('เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
    $redirect_url = "index.php?page=news";
    if (isset($_GET['action']) && $_GET['action'] == 'edit') {
        $redirect_url = "index.php?page=news&action=edit&id=" . (int)$_GET['id'];
    }
    header("Location: " . $redirect_url);
    exit;
}

// -----------------------------------------------------------------
// 6. ดึงข้อมูล News ทั้งหมดมาแสดง (สำหรับตารางด้านล่าง)
// -----------------------------------------------------------------
$sql = "SELECT * FROM " . NEWS_TABLE . " ORDER BY publish_date DESC";
$result_list = $conn->query($sql);

?>

<?php display_notification(); ?>

<div class="form-card">
    <h2><?php echo ($edit_item) ? 'แก้ไข CONSTRUCT (ID: ' . $edit_item['id'] . ')' : 'เพิ่ม CONSTRUCT ใหม่'; ?></h2>
    
    <form action="index.php?page=news" method="POST" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo ($edit_item) ? 'update' : 'add'; ?>">
        <input type="hidden" name="id" value="<?php echo ($edit_item) ? $edit_item['id'] : ''; ?>">
        <input type="hidden" name="old_image_path" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['image_path']) : ''; ?>">

        <div class="form-group">
            <label for="title_part1">หัวข้อ (บรรทัด 1 - future-text):</label>
            <input type="text" id="title_part1" name="title_part1" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['title_part1']) : ''; ?>" required>
        </div>
        <div class="form-group">
            <label for="title_part2">หัวข้อ (บรรทัด 2 - innovate-text):</label>
            <input type="text" id="title_part2" name="title_part2" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['title_part2']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="location">สถานที่ (location):</label>
            <input type="text" id="location" name="location" value="<?php echo ($edit_item) ? htmlspecialchars($edit_item['location']) : ''; ?>">
        </div>
        
        <div class="form-group">
            <label for="image">รูปภาพปก:</label>
            <input type="file" id="image" name="image" accept="<?php echo implode(',', NEWS_ALLOWED_MIMES); ?>" <?php echo (!$edit_item) ? 'required' : ''; ?>>
            <?php if ($edit_item && !empty($edit_item['image_path'])): ?>
                <p>รูปปัจจุบัน: <img src="../<?php echo htmlspecialchars($edit_item['image_path']); ?>" width="100"></p>
                <small>(หากไม่อัปโหลดใหม่ จะใช้รูปเดิม | ไม่เกิน <?php echo (NEWS_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php else: ?>
                <small>(จำเป็นต้องใส่ | ไม่เกิน <?php echo (NEWS_MAX_FILE_SIZE / 1024 / 1024); ?> MB)</small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">เนื้อหา (Description):</label>
            <textarea id="description" name="description" rows="8" style="width: 100%; box-sizing: border-box;"><?php echo ($edit_item) ? htmlspecialchars($edit_item['description']) : ''; ?></textarea>
            <small>(เนื้อหาหลักที่จะแสดงในหน้ารายละเอียด)</small>
        </div>
        
        <div class="form-group">
            <label for="gallery_images">เพิ่มรูปภาพเข้าแกลเลอรี (เลือกหลายรูปได้):</label>
            <input type="file" id="gallery_images" name="gallery_images[]" multiple 
                   accept="<?php echo implode(',', NEWS_GALLERY_ALLOWED_MIMES); ?>">
            
            <?php if ($edit_item): ?>
                <small>(เลือกไฟล์ใหม่เพื่ออัปโหลดเพิ่มเข้าไป | ไม่เกิน <?php echo (NEWS_GALLERY_MAX_FILE_SIZE / 1024 / 1024); ?> MB ต่อไฟล์)</small>
            <?php else: ?>
                <small>(เลือกไฟล์เพื่ออัปโหลดพร้อมกันตอนเพิ่มข่าว | ไม่เกิน <?php echo (NEWS_GALLERY_MAX_FILE_SIZE / 1024 / 1024); ?> MB ต่อไฟล์)</small>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <?php if ($edit_item): ?>
                <button type="submit" class="btn-save">บันทึกการแก้ไข</button>
                <a href="index.php?page=news" class="btn-cancel">ยกเลิก</a>
            <?php else: ?>
                <button type="submit" class="btn-add">เพิ่ม CONSTRUCT</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($edit_item): ?>
    
    <div class="list-card" id="gallery-manager">
        <h3>จัดการรูปภาพในแกลเลอรี (<?php echo count($gallery_images); ?> รูป)</h3>
        
        <form action="index.php?page=news" method="POST">
            <input type="hidden" name="action" value="update_gallery_sort">
            <input type="hidden" name="news_id" value="<?php echo $edit_item['id']; ?>">
            
            <table>
                <thead>
                    <tr>
                        <th>รูปภาพ</th>
                        <th>Sort Order (เลขน้อยขึ้นก่อน)</th>
                        <th>Path</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($gallery_images)): ?>
                        <?php foreach ($gallery_images as $image): ?>
                        <tr>
                            <td>
                                <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($image['alt_text']); ?>" 
                                     width="150">
                            </td>
                            <td>
                                <input type="number" 
                                       name="sort_order[<?php echo $image['id']; ?>]" 
                                       value="<?php echo htmlspecialchars($image['sort_order']); ?>"
                                       style="width: 80px;">
                            </td>
                            <td><?php echo htmlspecialchars($image['image_path']); ?></td>
                            <td>
                                <a href="index.php?page=news&action=delete_gallery_image&id=<?php echo $edit_item['id']; ?>&image_id=<?php echo $image['id']; ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('ต้องการลบรูปนี้ออกจากแกลเลอรี?');">ลบ</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">ยังไม่มีรูปภาพในแกลเลอรีนี้</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php if (!empty($gallery_images)): ?>
            <div class="form-group" style="margin-top: 15px;">
                <button type="submit" class="btn-save">บันทึกการจัดลำดับ (Sort Order)</button>
            </div>
            <?php endif; ?>
        </form>
    </div>

<?php endif; // สิ้นสุด if ($edit_item) ?>


<div class="list-card">
    <h2>News ทั้งหมด</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>รูปภาพปก</th>
                <th>หัวข้อ</th>
                <th>วันที่ (publish_date)</th>
                <th>สถานที่</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result_list->num_rows > 0): ?>
                <?php while($row = $result_list->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td>
                        <a href="index.php?page=news&action=edit&id=<?php echo $row['id']; ?>">
                            <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['title_part1']); ?>" width="100">
                        </a>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['title_part1']); ?><br>
                        <strong><?php echo htmlspecialchars($row['title_part2']); ?></strong>
                    </td>
                    <td><?php echo htmlspecialchars($row['publish_date']); ?></td>
                    <td><?php echo htmlspecialchars($row['location']); ?></td>
                    <td>
                        <a href="index.php?page=news&action=edit&id=<?php echo $row['id']; ?>" class="btn-edit">แก้ไข</a>
                        <a href="index.php?page=news&action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('ต้องการลบข่าวนี้ (ID: <?php echo $row['id']; ?>) และข้อมูลที่เกี่ยวข้องทั้งหมด?');">ลบ</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">ไม่พบข้อมูล News</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>