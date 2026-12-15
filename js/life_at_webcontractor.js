document.addEventListener('DOMContentLoaded', () => {

    const sliderContainer = document.querySelector('.slider-container');
    const sliderTrack = document.querySelector('.slider-track');
    const slides = Array.from(sliderTrack.querySelectorAll('img'));
    const nextButton = document.querySelector('.right-arrow');
    const prevButton = document.querySelector('.left-arrow');

    if (!sliderTrack) return; // ถ้าไม่มีสไลด์ ก็ไม่ต้องทำอะไร

    let currentIndex = 0;
    let slideWidth = 0;
    let slideGap = 0;

    // --- ตัวแปรสำหรับ Touch Swipe ---
    let isDragging = false;
    let startPos = 0;
    let currentTranslate = 0;
    let prevTranslate = 0;

    // --- ฟังก์ชันอัปเดตขนาดและช่องว่าง ---
    function updateDimensions() {
        // 1. หาความกว้างของสไลด์แรก
        slideWidth = slides[0].offsetWidth;
        
        // 2. หาช่องว่าง (gap)
        const style = window.getComputedStyle(sliderTrack);
        slideGap = parseFloat(style.gap) || 0;
    }

    // --- ฟังก์ชันสั่งเลื่อนสไลด์ ---
    function setSliderPosition() {
        // คำนวณตำแหน่งที่จะเลื่อนไป
        // (ความกว้างสไลด์ + ช่องว่าง) * ลำดับสไลด์
        // และลบ padding-left ของมือถือออก (7.5%)
        let offset = 0;
        if (window.innerWidth <= 768) {
             offset = sliderContainer.offsetWidth * 0.075; // 7.5%
        }

        currentTranslate = -currentIndex * (slideWidth + slideGap) + offset;
        sliderTrack.style.transform = `translateX(${currentTranslate}px)`;
    }

    // --- 1. ควบคุมด้วยปุ่ม (Desktop) ---
    nextButton.addEventListener('click', () => {
        if (currentIndex < slides.length - 1) {
            currentIndex++;
        } else {
             currentIndex = 0; // (วนกลับสไลด์แรก)
        }
        setSliderPosition();
    });

    prevButton.addEventListener('click', () => {
        if (currentIndex > 0) {
            currentIndex--;
        } else {
            currentIndex = slides.length - 1; // (วนกลับสไลด์สุดท้าย)
        }
        setSliderPosition();
    });

    // --- 2. ควบคุมด้วยนิ้ว (Mobile) ---
    
    // (ป้องกันการลากรูปภาพปกติบน Desktop)
    slides.forEach(slide => {
        slide.addEventListener('dragstart', (e) => e.preventDefault());
    });

    sliderTrack.addEventListener('touchstart', touchStart);
    sliderTrack.addEventListener('touchmove', touchMove);
    sliderTrack.addEventListener('touchend', touchEnd);

    function touchStart(event) {
        startPos = event.touches[0].clientX;
        isDragging = true;
        sliderTrack.style.transition = 'none'; // ปิด transition ตอนลาก
        prevTranslate = currentTranslate;
    }

    function touchMove(event) {
        if (!isDragging) return;
        const currentPosition = event.touches[0].clientX;
        const diff = currentPosition - startPos;
        
        // ลากตามนิ้ว
        currentTranslate = prevTranslate + diff;
        sliderTrack.style.transform = `translateX(${currentTranslate}px)`;
    }

    function touchEnd() {
        if (!isDragging) return;
        isDragging = false;
        sliderTrack.style.transition = 'transform 0.4s ease-out'; // เปิด transition

        const movedBy = currentTranslate - prevTranslate;

        // ถ้าปัดเกิน 1 ใน 4 ของความกว้างสไลด์ ให้เลื่อน
        if (movedBy < -slideWidth / 4 && currentIndex < slides.length - 1) {
            currentIndex++; // ปัดซ้าย (ไปหน้า)
        } else if (movedBy > slideWidth / 4 && currentIndex > 0) {
            currentIndex--; // ปัดขวา (ย้อนกลับ)
        }

        // กลับเข้าที่
        setSliderPosition();
    }

    // --- อัปเดตขนาดเมื่อเริ่ม และเมื่อย่อจอ ---
    window.addEventListener('resize', () => {
        updateDimensions();
        setSliderPosition();
    });

    // เริ่มทำงานครั้งแรก
    updateDimensions();
    setSliderPosition();
});