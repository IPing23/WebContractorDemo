document.addEventListener('DOMContentLoaded', () => {
    // --- Element Selections ---
    const htmlEl = document.documentElement; // <<< 1. เพิ่มตัวแปร <html>
    const body = document.body;
    const menuBtn = document.getElementById('menu-btn');
    const searchLink = document.querySelector('.search-link');
    const searchLinkMobile = document.querySelector('.search-link-moblie'); // << 1. เพิ่มบรรทัดนี้
    const closeBtn = document.getElementById('close-btn');
    const overlayMenu = document.getElementById('overlay-menu');
    const searchOverlay = document.getElementById('search-overlay');
    let savedScrollY; // <<< 2. เพิ่มตัวแปรสำหรับเก็บตำแหน่ง scroll

    // --- Function to open the Menu ---
    const openMenu = () => {
        savedScrollY = window.scrollY; // <<< 3. บันทึกตำแหน่ง scroll ปัจจุบัน
        closeSearch(); // ปิด Search ก่อน (ถ้าเปิดอยู่)
        overlayMenu.classList.add('active');
        htmlEl.classList.add('overlay-open'); // <<< 4. เพิ่มคลาสที่ <html>
        body.classList.add('overlay-open', 'menu-is-active'); // <<< เพิ่ม menu-is-active
        body.style.top = `-${savedScrollY}px`; // <<< 5. ตรึง body ไว้ที่ตำแหน่ง scroll เดิม
        body.classList.remove('search-is-active'); // <<< ลบคลาสของ search ออก
    };

    // --- Function to open the Search ---
    const openSearch = () => {
        savedScrollY = window.scrollY; // <<< 3. บันทึกตำแหน่ง scroll ปัจจุบัน
        closeMenu(); // ปิด Menu ก่อน (ถ้าเปิดอยู่)
        searchOverlay.classList.add('active');
        htmlEl.classList.add('overlay-open'); // <<< 4. เพิ่มคลาสที่ <html>
        body.classList.add('overlay-open', 'search-is-active'); // <<< เพิ่ม search-is-active
        body.style.top = `-${savedScrollY}px`; // <<< 5. ตรึง bodyไว้ที่ตำแหน่ง scroll เดิม
        body.classList.remove('menu-is-active'); // <<< ลบคลาสของ menu ออก
    };

    // --- Helper functions to close specific overlays ---
    const closeMenu = () => overlayMenu.classList.remove('active');
    const closeSearch = () => searchOverlay.classList.remove('active');
    
    // --- Universal Close Function ---
    const closeAllOverlays = () => {
        closeMenu();
        closeSearch();
        htmlEl.classList.remove('overlay-open'); // <<< 6. ลบคลาสออกจาก <html>
        body.classList.remove('overlay-open', 'menu-is-active', 'search-is-active');
        body.style.top = ''; // <<< 7. ล้างค่า top ของ body
        window.scrollTo(0, savedScrollY); // <<< 8. เลื่อนหน้ากลับไปยังตำแหน่งเดิม
    };

    // --- Event Listeners ---
    menuBtn.addEventListener('click', openMenu);
    searchLink.addEventListener('click', (e) => {
        e.preventDefault();
        openSearch();
    });

    // 3. เพิ่ม Event ของปุ่ม Mobile
    if (searchLinkMobile) {
        searchLinkMobile.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation(); // << นี่คือคำสั่ง "หยุด" ไม่ให้คลิกทะลุไปโดนโลโก้
            openSearch();
        });
    }
    
    closeBtn.addEventListener('click', closeAllOverlays);

    // --- Keyboard controls ---
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && body.classList.contains('overlay-open')) {
            closeAllOverlays();
        }
    });
});