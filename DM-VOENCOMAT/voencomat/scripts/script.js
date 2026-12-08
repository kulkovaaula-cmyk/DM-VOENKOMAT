document.addEventListener('DOMContentLoaded', function () {
    console.log('✅ script.js загружен');

    // ===== БУРГЕР-МЕНЮ =====
    var burgerBtn = document.getElementById('burgerBtn');
    var headerNav = document.getElementById('headerNav');
    if (burgerBtn && headerNav) {
        burgerBtn.addEventListener('click', function (e) {
            e.preventDefault();
            headerNav.classList.toggle('open');
            burgerBtn.classList.toggle('active');
        });
        var navLinks = headerNav.querySelectorAll('.nav-btn');
        for (var i = 0; i < navLinks.length; i++) {
            navLinks[i].addEventListener('click', function () {
                headerNav.classList.remove('open');
                burgerBtn.classList.remove('active');
            });
        }
        document.addEventListener('click', function (e) {
            if (!headerNav.contains(e.target) && !burgerBtn.contains(e.target)) {
                headerNav.classList.remove('open');
                burgerBtn.classList.remove('active');
            }
        });
    }

    // ===== СЛАЙДЕР С 6 СЛАЙДАМИ И СТРЕЛКАМИ =====
    var slider = document.getElementById('mainSlider');
    if (slider) {
        var track = document.getElementById('sliderTrack');
        var dots  = document.querySelectorAll('#sliderDots .dot');
        var prevBtn = document.getElementById('sliderPrev');
        var nextBtn = document.getElementById('sliderNext');

        if (track && dots.length > 0) {
            var currentIndex = 0;
            var totalSlides  = dots.length;
            var timer = null;

            function goToSlide(index) {
                if (index < 0) index = totalSlides - 1;
                if (index >= totalSlides) index = 0;
                currentIndex = index;
                track.style.transform = 'translateX(-' + (currentIndex * 100) + '%)';
                for (var i = 0; i < dots.length; i++) {
                    dots[i].classList.toggle('active', i === currentIndex);
                }
            }

            function startTimer() {
                timer = setInterval(function () { goToSlide(currentIndex + 1); }, 3000);
            }

            function resetTimer() {
                clearInterval(timer);
                startTimer();
            }

            // Клик по точкам
            for (var i = 0; i < dots.length; i++) {
                (function (idx) {
                    dots[idx].addEventListener('click', function () {
                        goToSlide(idx);
                        resetTimer();
                    });
                })(i);
            }

            // Стрелки вперёд/назад
            if (prevBtn) {
                prevBtn.addEventListener('click', function () {
                    goToSlide(currentIndex - 1);
                    resetTimer();
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function () {
                    goToSlide(currentIndex + 1);
                    resetTimer();
                });
            }

            // Свайп на мобильных (390x844)
            var touchStartX = 0;
            slider.addEventListener('touchstart', function (e) {
                touchStartX = e.touches[0].clientX;
            });
            slider.addEventListener('touchend', function (e) {
                var touchEndX = e.changedTouches[0].clientX;
                var diff = touchStartX - touchEndX;
                if (Math.abs(diff) > 50) {
                    if (diff > 0) goToSlide(currentIndex + 1);
                    else goToSlide(currentIndex - 1);
                    resetTimer();
                }
            });

            startTimer();
        }
    }

    // ===== МАСКА ТЕЛЕФОНА =====
    var phoneInput = document.getElementById('phone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function (e) {
            var x = e.target.value.replace(/\D/g, '');
            if (x.length > 0 && x[0] === '8') x = x.substring(1);
            var formatted = '';
            if (x.length > 0) formatted = '8(' + x.substring(0, 3);
            if (x.length >= 4) formatted += ')' + x.substring(3, 6);
            if (x.length >= 7) formatted += '-' + x.substring(6, 8);
            if (x.length >= 9) formatted += '-' + x.substring(8, 10);
            e.target.value = formatted;
        });
        phoneInput.addEventListener('keydown', function (e) {
            if ([46, 8, 9, 27, 13, 37, 38, 39, 40].indexOf(e.keyCode) !== -1) return;
            if ((e.keyCode === 65 || e.keyCode === 67 || e.keyCode === 86 || e.keyCode === 88) && (e.ctrlKey || e.metaKey)) return;
            if ((e.keyCode < 48 || e.keyCode > 57) && (e.keyCode < 96 || e.keyCode > 105)) e.preventDefault();
        });
    }

    // ===== АНИМАЦИЯ ПОЯВЛЕНИЯ КАРТОЧЕК (IntersectionObserver) =====
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, { threshold: 0.1 });

    var animatedElements = document.querySelectorAll('.news-card, .info-card, .application-card, .profile-card, .admin-section');
    animatedElements.forEach(function (el) {
        observer.observe(el);
    });
});