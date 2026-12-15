// รอให้หน้าเว็บโหลดเสร็จก่อน
document.addEventListener('DOMContentLoaded', () => {

    // สั่งให้ Swiper ทำงาน
    var swiper = new Swiper(".mySwiper", {
        
        loop: true, // ทำให้วนลูปได้

        // --- การตั้งค่าสำหรับ Desktop (จอใหญ่กว่า 768px) ---
        slidesPerView: 2,   // แสดง 2 รูป
        spaceBetween: 15,   // ระยะห่าง 15px

        // --- การตั้งค่าสำหรับ Mobile (จอเล็กกว่า 768px) ---
        breakpoints: {
            // เมื่อหน้าจอเล็กกว่าหรือเท่ากับ 768px
            768: {
                slidesPerView: 1.2, // แสดง 1 รูป และ "แอบ" รูปถัดไป (1.2)
                spaceBetween: 15,
                centeredSlides: true, // ให้สไลด์ที่ Active อยู่ตรงกลาง
            }
        },

        // เปิดใช้งานปุ่มลูกศร (สำหรับ Desktop)
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
    });

});