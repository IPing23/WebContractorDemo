<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $to = "contact@example.com"; // Demo address; replace with the real contact email before launch.
    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject_selected = $_POST['subject'];
    $budget = $_POST['budget'];
    $phone = $_POST['phone'];
    $message = $_POST['message'];

    $email_subject = "ใหม่! ลูกค้าติดต่อจากเว็บ: $name";
    
    $email_body = "คุณมีคำขอรับคำปรึกษาใหม่\n\n".
                  "ชื่อ: $name\n".
                  "อีเมล: $email\n".
                  "เบอร์โทร: $phone\n".
                  "สนใจเรื่อง: $subject_selected\n".
                  "งบประมาณ: $budget\n".
                  "ข้อความ: \n$message";

    $headers = "From: $email";

    if(mail($to, $email_subject, $email_body, $headers)) {
        echo "<script>alert('ส่งข้อมูลสำเร็จ! เราจะติดต่อกลับโดยเร็วที่สุด'); window.location.href='index.php';</script>";
    } else {
        echo "ขออภัย เกิดข้อผิดพลาดในการส่งข้อมูล";
    }
}
?>