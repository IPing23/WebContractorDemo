// รอให้หน้าเว็บโหลดเสร็จก่อน
document.addEventListener('DOMContentLoaded', () => {

    // 1. เลือกองค์ประกอบที่ต้องใช้ทั้งหมด
    const navContainer = document.querySelector('.news-nav');
    const navLinks = document.querySelectorAll('.news-nav a');
    const contentPanels = document.querySelectorAll('.news-content-wrapper .news-grid');
    const underline = document.querySelector('.nav-underline');
    const titleElement = document.querySelector('.news-title');

    // 2. ฟังก์ชันสำหรับย้ายเส้นใต้
    function moveUnderline(targetLink) {
        if (!targetLink) return;

        const navRect = navContainer.getBoundingClientRect();
        const targetRect = targetLink.getBoundingClientRect();

        const targetLeft = targetRect.left - navRect.left;
        const targetWidth = targetRect.width;

        underline.style.width = `${targetWidth}px`;
        underline.style.left = `${targetLeft}px`;
    }

    // 3. ฟังก์ชันสำหรับสลับแท็บ (นี่คือฟังก์ชันหลัก)
    function switchTab(targetLink) {
        const targetContentId = targetLink.dataset.contentId;
        const targetContent = document.getElementById(targetContentId);

        // --- ก. สลับคลาส active ของเมนู ---
        navLinks.forEach(link => {
            link.classList.remove('active');
        });
        targetLink.classList.add('active');

        // --- ข. อัปเดตข้อความใน H1 ---
        if (titleElement) {
            titleElement.textContent = targetLink.textContent.toUpperCase();
        }

        // --- ค. สลับเนื้อหาที่แสดง ---
        contentPanels.forEach(panel => {
            panel.classList.remove('active');
        });
        if (targetContent) {
            targetContent.classList.add('active');
        }

        // --- ง. ย้ายเส้นใต้ ---
        moveUnderline(targetLink);
    }

    // 4. ตั้งค่าเริ่มต้นเมื่อโหลดหน้า (รวมการตรวจสอบ Hash)
    // โค้ดนี้จะหาว่าแท็บไหนควรจะ "active" ตอนโหลดหน้า
    let initialLink = null;
    const hash = window.location.hash; // เช่น #event, #new, #video

    if (hash === '#event') {
        initialLink = document.querySelector('a[data-content-id="content-event"]');
    } else if (hash === '#video') {
        initialLink = document.querySelector('a[data-content-id="content-video"]');
    } else if (hash === '#new') { 
         initialLink = document.querySelector('a[data-content-id="content-new"]');
    }
    
    // ถ้าไม่มี hash หรือ hash ไม่ตรง, ให้หาแท็บที่มีคลาส .active (ค่า default จาก HTML)
    if (!initialLink) {
        initialLink = document.querySelector('.news-nav a.active');
    }

    // เรียกใช้ฟังก์ชันสลับแท็บสำหรับแท็บเริ่มต้น (ไม่ว่าจะเป็น 'News' หรือ 'Event' จาก hash)
    if (initialLink) {
        // ใช้ switchTab() เพื่อตั้งค่าทุกอย่างให้ถูกต้อง
        // (ย้ายเส้นใต้, สลับเนื้อหา, อัปเดต H1, และตั้งคลาส .active)
        switchTab(initialLink);
    }
    
    // 5. เพิ่ม Event Listener ให้ลิงก์ทุกตัว (สำหรับสลับแท็บ)
    navLinks.forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault(); // ป้องกันหน้าเว็บรีโหลด
            switchTab(link); // เรียกใช้ฟังก์ชันสลับแท็บ
        });
    });

    // 6. ฟังก์ชันสำหรับ "เล่นวิดีโอเดียว" (หยุดวิดีโออื่น)
    const allVideos = document.querySelectorAll('video');

    allVideos.forEach(video => {
        video.addEventListener('play', (event) => {
            const currentVideo = event.target; 
            
            allVideos.forEach(otherVideo => {
                if (otherVideo !== currentVideo) {
                    otherVideo.pause(); // สั่งให้วิดีโอตัวอื่นหยุด!
                }
            });
        });
    });

});