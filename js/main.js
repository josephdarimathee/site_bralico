// Import Tailwind CSS from CDN
    // Tailwind CDN quick config — used for prototyping
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#c12429',
            accent: '#f6b000'
          }
        }
      }
    }
 

    // Initialize Flickity slider (robust init + diagnostics)
  ;(function(){
    function initFlickity(){
      var slider = document.getElementById('slider-1052238');
      if(!slider){ console.warn('Flickity: slider element not found (id=slider-1052238)'); return; }
      if(typeof Flickity === 'undefined'){ console.warn('Flickity: library not yet loaded, retrying on load'); return; }

      var flkty = new Flickity(slider, {
        cellAlign: 'center',
        imagesLoaded: true,
        lazyLoad: 1,
        freeScroll: false,
        wrapAround: true,
        autoPlay: 3000,
        pauseAutoPlayOnHover: false,
        prevNextButtons: true,
        contain: true,
        adaptiveHeight: false,
        dragThreshold: 10,
        percentPosition: true,
        pageDots: true,
        rightToLeft: false,
        draggable: true,
        selectedAttraction: 0.12,
        friction: 0.6
      });

      function animateSelection(index){
        var cells = slider.querySelectorAll('.img');
        cells.forEach(function(cell, i){
          var inner = cell.querySelector('.img-inner');
          if(i === index){
            // Active slide — add Tailwind utility classes
            cell.classList.remove('opacity-20','blur-sm','grayscale','scale-95');
            cell.classList.add('opacity-100','blur-0','grayscale-0','scale-105','z-20','shadow-2xl');
            if(inner){ inner.classList.remove('anim'); void inner.offsetWidth; inner.classList.add('anim'); }
          } else {
            // Inactive slides — dimmed
            cell.classList.remove('opacity-20','blur-0','grayscale-0','scale-105','z-20','shadow-2xl');
            cell.classList.add('opacity-100','blur-sm','grayscale','scale-95');
            if(inner){ inner.classList.remove('anim'); }
          }
        });
      }

      flkty.on('ready', function(){ animateSelection(flkty.selectedIndex); });
      flkty.on('select', function(){ animateSelection(flkty.selectedIndex); });

      // keyboard control
      document.addEventListener('keydown', function(e){
        if(e.key === 'ArrowRight') flkty.next();
        if(e.key === 'ArrowLeft') flkty.previous();
      });

      // add small delay to allow markup changes
      setTimeout(function(){
        try {
          if (typeof flkty.select === 'function') {
            flkty.select(flkty.selectedIndex);
          } else if (typeof animateSelection === 'function') {
            animateSelection(flkty.selectedIndex);
          }
        } catch (e) {
          console.warn('Flickity init: safe select failed', e);
          try { animateSelection && animateSelection(flkty.selectedIndex); } catch(_) {}
        }
      }, 50);

      // Ensure slider max-height fits viewport minus header and update on resize
      function updateSliderMaxHeight(){
        var header = document.querySelector('header');
        var sliderContainer = document.getElementById('slider-1052238');
        if(!sliderContainer) return;
        var headerHeight = header ? header.offsetHeight : 0;
        var maxH = window.innerHeight - headerHeight - 20; // small gap
        sliderContainer.style.maxHeight = maxH + 'px';
        try{ flkty.resize(); }catch(e){ /* ignore if not ready */ }
      }

      // initial size and on resize
      updateSliderMaxHeight();
      window.addEventListener('resize', function(){ updateSliderMaxHeight(); });

    }

    // Try to init immediately; also try again on window load if Flickity wasn't ready
    try { initFlickity(); } catch(e){ console.warn('Flickity init immediate error', e); }
    window.addEventListener('load', function(){ try { initFlickity(); } catch(e){ console.warn('Flickity init on load failed', e); } });
  })();

  
  // Mobile nav toggle — improved and robust
  document.addEventListener('DOMContentLoaded', function(){
    var toggle = document.getElementById('nav-toggle') || document.querySelector('.nav-toggle');
    var navWrap = document.getElementById('main-nav') || document.querySelector('.nav-wrap');
    var navList = navWrap ? navWrap.querySelector('.nav') : null;
    var backdrop = document.getElementById('menu-backdrop');
    if(!toggle || !navWrap || !navList) return;

    function setToggleIcon(open){
      if(!toggle) return;
      if(open){
        toggle.innerHTML = '<svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
      } else {
        toggle.innerHTML = '<svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
      }
    }

    function openMenu(){
      toggle.setAttribute('aria-expanded','true');
      setToggleIcon(true);
      navList.classList.add('open');
      navWrap.classList.add('translate-x-0');
      navWrap.setAttribute('aria-hidden','false');
      if(backdrop) backdrop.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
      navWrap.classList.remove('hidden');
      navWrap.style.display = 'block';

    }

    function closeMenu(){
      toggle.setAttribute('aria-expanded','false');
      setToggleIcon(false);
      navList.classList.remove('open');
      navWrap.classList.add('translate-x-full');
      navWrap.classList.remove('translate-x-0');
      navWrap.setAttribute('aria-hidden','true');
      if(backdrop) backdrop.classList.add('hidden');
      document.body.style.overflow = '';
    }

    // initialize state
    setToggleIcon(false);
    toggle.setAttribute('aria-expanded','false');
    navWrap.setAttribute('aria-hidden','true');

    // Toggle click
    toggle.addEventListener('click', function(e){
      e.stopPropagation(); // prevent document click handler from immediately closing
      var expanded = this.getAttribute('aria-expanded') === 'true';
      if(expanded) closeMenu(); else openMenu();
    });

    // Backdrop click closes menu
    if(backdrop){
      backdrop.addEventListener('click', function(e){
        e.stopPropagation();
        closeMenu();
      });
    }

    // Click outside closes menu (only when open)
    document.addEventListener('click', function(e){
      var isOpen = navList.classList.contains('open');
      if(!isOpen) return;
      if(!navWrap.contains(e.target) && !toggle.contains(e.target)){
        closeMenu();
      }
    });

    // Close menu on Escape
    document.addEventListener('keydown', function(e){
      if(e.key === 'Escape') closeMenu();
    });

    // Close when a nav link is clicked
    navList.addEventListener('click', function(e){
      if(e.target && e.target.tagName === 'A'){
        closeMenu();
      }
    });
  });



  // Set footer year dynamically
  (function(){
    var y = document.getElementById('year');
    if(y) y.textContent = new Date().getFullYear();
  })();

