
    const slidesContainer = document.getElementById("slides");
    const slides = Array.from(slidesContainer.children);
    const totalSlides = slides.length;
    const dotsContainer = document.getElementById("dots");

    // Clone for seamless loop
    const firstClone = slides[0].cloneNode(true);
    const lastClone = slides[slides.length-1].cloneNode(true);
    slidesContainer.appendChild(firstClone);
    slidesContainer.insertBefore(lastClone, slidesContainer.firstChild);

    let index = 1;
    let isDragging = false;
    let startX = 0;
    let currentTranslate = 0;
    let prevTranslate = -index*window.innerWidth;
    let autoSlide;

    // Dots
    const updateDots = () => {
      dotsContainer.innerHTML = "";
      for (let i=0;i<totalSlides;i++){
        const dot = document.createElement("div");
        dot.className = "dot"+(i===index-1?" active":"");
        dot.addEventListener("click",()=>goToSlide(i+1));
        dotsContainer.appendChild(dot);
      }
    };

    function goToSlide(i, transition=true){
      index=i;
      slidesContainer.style.transition = transition ? "transform 0.7s ease-in-out" : "none";
      slidesContainer.style.transform = `translateX(-${index*window.innerWidth}px)`;
      updateDots();

      // Fix loop ทันที
      if(index===0){
        index = totalSlides;
        setTimeout(()=>{ slidesContainer.style.transition="none"; slidesContainer.style.transform = `translateX(-${index*window.innerWidth}px)`; }, 20);
      } else if(index===totalSlides+1){
        index = 1;
        setTimeout(()=>{ slidesContainer.style.transition="none"; slidesContainer.style.transform = `translateX(-${index*window.innerWidth}px)`; }, 20);
      }
    }

    function startAutoSlide(){
      stopAutoSlide();
      autoSlide = setInterval(()=>{ index++; goToSlide(index); },5000);
    }

    function stopAutoSlide(){ clearInterval(autoSlide); }

    slidesContainer.addEventListener("dragstart", e=>e.preventDefault());

    // Drag functions
    slidesContainer.addEventListener("mousedown", startDrag);
    slidesContainer.addEventListener("touchstart", startDrag, {passive:true});
    slidesContainer.addEventListener("mousemove", drag);
    slidesContainer.addEventListener("touchmove", drag, {passive:true});
    slidesContainer.addEventListener("mouseup", endDrag);
    slidesContainer.addEventListener("mouseleave", endDrag);
    slidesContainer.addEventListener("touchend", endDrag);

    function startDrag(e){
      stopAutoSlide();
      isDragging = true;
      startX = getX(e);
      prevTranslate = -index*window.innerWidth;
      currentTranslate = prevTranslate;
      slidesContainer.style.transition="none";
      slidesContainer.style.cursor="grabbing";
    }

    function drag(e){
      if(!isDragging) return;
      const currentX = getX(e);
      const diff = currentX-startX;
      currentTranslate = prevTranslate+diff;
      slidesContainer.style.transform = `translateX(${currentTranslate}px)`;
    }

    function endDrag(){
      if(!isDragging) return;
      isDragging=false;
      slidesContainer.style.cursor="grab";
      const moved = currentTranslate-prevTranslate;
      if(moved<-100) index++;
      if(moved>100) index--;
      goToSlide(index);
      startAutoSlide();
    }

    function getX(e){ return e.type.includes("mouse")?e.pageX:e.touches[0].clientX; }

    // Initialize
    goToSlide(index,false);
    startAutoSlide();
    updateDots();

    window.addEventListener("resize", ()=>{
      slidesContainer.style.transition="none";
      slidesContainer.style.transform = `translateX(-${index*window.innerWidth}px)`;
    });
