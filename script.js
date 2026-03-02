document.addEventListener('DOMContentLoaded', function() {

    // ======================== BURGER MENU ========================
    var toggle = document.getElementById('navToggle');
    var menu   = document.getElementById('navMenu');
    if (toggle && menu) {
        toggle.addEventListener('click', function() {
            toggle.classList.toggle('active');
            menu.classList.toggle('active');
        });
    }

    // ======================== PHONE MASK ========================
    var phoneInputs = document.querySelectorAll('[data-mask="phone"]');
    phoneInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            var val = this.value.replace(/\D/g, '');
            // Убираем ведущую 7 или 8
            if (val.length > 0 && (val[0] === '7' || val[0] === '8')) {
                val = val.substring(1);
            }
            var result = '+7(';
            if (val.length > 0) result += val.substring(0, 3);
            if (val.length >= 3) result += ')-';
            if (val.length > 3) result += val.substring(3, 6);
            if (val.length >= 6) result += '-';
            if (val.length > 6) result += val.substring(6, 8);
            if (val.length >= 8) result += '-';
            if (val.length > 8) result += val.substring(8, 10);
            this.value = result;
        });
    });

    // ======================== DEPENDENT SELECTS ========================
    var depFields = document.querySelectorAll('[data-depends-on]');
    depFields.forEach(function(wrapper) {
        var select     = wrapper.querySelector('select');
        var parentName = wrapper.getAttribute('data-depends-on');
        var optionsMap = JSON.parse(wrapper.getAttribute('data-options-map') || '{}');
        var parentInput = document.querySelector('[name="' + parentName + '"]');

        if (!parentInput || !select) return;

        function updateOptions() {
            var parentVal = parentInput.value;
            var options   = optionsMap[parentVal] || [];
            select.innerHTML = '<option value="">— Выберите —</option>';
            options.forEach(function(opt) {
                var o = document.createElement('option');
                o.value = opt;
                o.textContent = opt;
                select.appendChild(o);
            });
        }

        parentInput.addEventListener('change', updateOptions);
        if (parentInput.value) updateOptions();
    });

    // ======================== FIELD ALERTS ========================
    var fieldAlerts = (window.APP_CONFIG && window.APP_CONFIG.fieldAlerts) ? window.APP_CONFIG.fieldAlerts : {};
    Object.keys(fieldAlerts).forEach(function(fieldName) {
        var input = document.querySelector('[name="' + fieldName + '"]');
        if (!input) return;
        input.addEventListener('change', function() {
            var alerts = fieldAlerts[fieldName];
            if (alerts && alerts[this.value]) {
                showNotification(alerts[this.value], 'warning');
            }
        });
    });

    // ======================== AGREEMENT CHECKBOX ========================
    var agreeCheck = document.getElementById('agreementCheck');
    var submitBtn  = document.getElementById('submitBtn');
    if (agreeCheck && submitBtn) {
        agreeCheck.addEventListener('change', function() {
            submitBtn.disabled = !this.checked;
        });
    }

    // ======================== AUTO-HIDE TOAST ========================
    var toast = document.getElementById('toast');
    if (toast) {
        setTimeout(function() { toast.remove(); }, 4000);
    }
});

// ======================== MODAL ========================
function openModal(html) {
    var overlay = document.getElementById('modalOverlay');
    var body    = document.getElementById('modalBody');
    if (overlay && body) {
        body.innerHTML = html;
        overlay.classList.add('active');
    }
}

function closeModal() {
    var overlay = document.getElementById('modalOverlay');
    if (overlay) overlay.classList.remove('active');
}

// Закрытие по клику на оверлей
document.addEventListener('click', function(e) {
    if (e.target && e.target.id === 'modalOverlay') {
        closeModal();
    }
});

// Закрытие по Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// ======================== NOTIFICATION ========================
function showNotification(msg, type) {
    type = type || 'warning';
    var t = document.createElement('div');
    t.className = 'toast toast--' + type;
    t.innerHTML = '<span>' + msg + '</span> <button class="toast-close" onclick="this.parentElement.remove()">×</button>';
    document.body.appendChild(t);
    setTimeout(function() { if (t.parentElement) t.remove(); }, 5000);
}

// ======================== PASSWORD RECOVERY MODAL ========================
function showRecoveryModal() {
    var html = '<h3>Восстановление пароля</h3>'
        + '<form>'
        + '<div class="form-field">'
        + '<label>Email</label>'
        + '<input type="email" placeholder="Введите email" class="form-field">'
        + '</div>'
        + '<button type="button" class="btn btn--primary btn--block" onclick="showNotification(\'Функция в разработке\', \'warning\'); closeModal();">Восстановить</button>'
        + '</form>';
    openModal(html);
}

document.addEventListener('DOMContentLoaded', function() {

    // ======================== BURGER MENU ========================
    var toggle = document.getElementById('navToggle');
    var menu   = document.getElementById('navMenu');
    if (toggle && menu) {
        toggle.addEventListener('click', function() {
            toggle.classList.toggle('active');
            menu.classList.toggle('active');
        });
    }

    // ======================== PHONE MASK ========================
    var phoneInputs = document.querySelectorAll('[data-mask="phone"]');
    phoneInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            var val = this.value.replace(/\D/g, '');
            if (val.length > 0 && (val[0] === '7' || val[0] === '8')) {
                val = val.substring(1);
            }
            var result = '+7(';
            if (val.length > 0) result += val.substring(0, 3);
            if (val.length >= 3) result += ')-';
            if (val.length > 3) result += val.substring(3, 6);
            if (val.length >= 6) result += '-';
            if (val.length > 6) result += val.substring(6, 8);
            if (val.length >= 8) result += '-';
            if (val.length > 8) result += val.substring(8, 10);
            this.value = result;
        });
    });

    // ======================== DEPENDENT SELECTS ========================
    var depFields = document.querySelectorAll('[data-depends-on]');
    depFields.forEach(function(wrapper) {
        var select     = wrapper.querySelector('select');
        var parentName = wrapper.getAttribute('data-depends-on');
        var optionsMap = JSON.parse(wrapper.getAttribute('data-options-map') || '{}');
        var parentInput = document.querySelector('[name="' + parentName + '"]');

        if (!parentInput || !select) return;

        function updateOptions() {
            var parentVal = parentInput.value;
            var options   = optionsMap[parentVal] || [];
            select.innerHTML = '<option value="">— Выберите —</option>';
            options.forEach(function(opt) {
                var o = document.createElement('option');
                o.value = opt;
                o.textContent = opt;
                select.appendChild(o);
            });
        }

        parentInput.addEventListener('change', updateOptions);
        if (parentInput.value) updateOptions();
    });

    // ======================== FIELD ALERTS ========================
    var fieldAlerts = (window.APP_CONFIG && window.APP_CONFIG.fieldAlerts) ? window.APP_CONFIG.fieldAlerts : {};
    Object.keys(fieldAlerts).forEach(function(fieldName) {
        var input = document.querySelector('[name="' + fieldName + '"]');
        if (!input) return;
        input.addEventListener('change', function() {
            var alerts = fieldAlerts[fieldName];
            if (alerts && alerts[this.value]) {
                showNotification(alerts[this.value], 'warning');
            }
        });
    });

    // ======================== AGREEMENT CHECKBOX ========================
    var agreeCheck = document.getElementById('agreementCheck');
    var submitBtn  = document.getElementById('submitBtn');
    if (agreeCheck && submitBtn) {
        agreeCheck.addEventListener('change', function() {
            submitBtn.disabled = !this.checked;
        });
    }

    // ======================== AUTO-HIDE TOAST ========================
    var toast = document.getElementById('toast');
    if (toast) {
        setTimeout(function() { if (toast.parentElement) toast.remove(); }, 4000);
    }

    // ======================== CAROUSEL ========================
    initCarousel();

    // ======================== SCROLL ANIMATIONS ========================
    initScrollAnimations();
});

// ================================================================
//  CAROUSEL
// ================================================================
function initCarousel() {
    var slides = document.querySelectorAll('.carousel-slide');
    var dots   = document.querySelectorAll('.carousel-dot');
    var prev   = document.getElementById('carouselPrev');
    var next   = document.getElementById('carouselNext');

    if (slides.length === 0) return;

    var current  = 0;
    var total    = slides.length;
    var interval = null;
    var delay    = 5000; // 5 секунд

    function goTo(index) {
        // Убираем active со всех
        slides.forEach(function(s) { s.classList.remove('active'); });
        dots.forEach(function(d) { d.classList.remove('active'); });

        current = ((index % total) + total) % total;

        slides[current].classList.add('active');
        if (dots[current]) dots[current].classList.add('active');
    }

    function goNext() { goTo(current + 1); }
    function goPrev() { goTo(current - 1); }

    function startAutoplay() {
        stopAutoplay();
        interval = setInterval(goNext, delay);
    }
    function stopAutoplay() {
        if (interval) { clearInterval(interval); interval = null; }
    }

    // Кнопки
    if (next) {
        next.addEventListener('click', function() {
            goNext();
            startAutoplay();
        });
    }
    if (prev) {
        prev.addEventListener('click', function() {
            goPrev();
            startAutoplay();
        });
    }

    // Точки
    dots.forEach(function(dot) {
        dot.addEventListener('click', function() {
            var idx = parseInt(this.getAttribute('data-index'));
            goTo(idx);
            startAutoplay();
        });
    });

    // Свайпы (тач)
    var carousel = document.getElementById('carousel');
    if (carousel) {
        var touchStartX = 0;
        var touchEndX = 0;

        carousel.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        carousel.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            var diff = touchStartX - touchEndX;
            if (Math.abs(diff) > 50) {
                if (diff > 0) goNext(); else goPrev();
                startAutoplay();
            }
        }, { passive: true });
    }

    // Автопрокрутка
    if (total > 1) startAutoplay();

    // Пауза при наведении
    var carouselEl = document.getElementById('carousel');
    if (carouselEl) {
        carouselEl.addEventListener('mouseenter', stopAutoplay);
        carouselEl.addEventListener('mouseleave', startAutoplay);
    }
}

// ================================================================
//  SCROLL ANIMATIONS (IntersectionObserver)
// ================================================================
function initScrollAnimations() {
    var elements = document.querySelectorAll('.animate-on-scroll');
    if (elements.length === 0) return;

    // Поддержка IntersectionObserver
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.15,
            rootMargin: '0px 0px -50px 0px'
        });

        elements.forEach(function(el) {
            observer.observe(el);
        });
    } else {
        // Фолбэк — просто показываем
        elements.forEach(function(el) {
            el.classList.add('visible');
        });
    }
}


// ================================================================
//  MODAL
// ================================================================
function openModal(html) {
    var overlay = document.getElementById('modalOverlay');
    var body    = document.getElementById('modalBody');
    if (overlay && body) {
        body.innerHTML = html;
        overlay.classList.add('active');
    }
}

function closeModal() {
    var overlay = document.getElementById('modalOverlay');
    if (overlay) overlay.classList.remove('active');
}

document.addEventListener('click', function(e) {
    if (e.target && e.target.id === 'modalOverlay') closeModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// ================================================================
//  TOAST NOTIFICATION
// ================================================================
function showNotification(msg, type) {
    type = type || 'warning';
    var t = document.createElement('div');
    t.className = 'toast toast--' + type;
    t.innerHTML = '<span>' + msg + '</span> <button class="toast-close" onclick="this.parentElement.remove()">×</button>';
    document.body.appendChild(t);
    setTimeout(function() { if (t.parentElement) t.remove(); }, 5000);
}

// ================================================================
//  PASSWORD RECOVERY MODAL
// ================================================================
function showRecoveryModal() {
    var html = '<h3>Восстановление пароля</h3>'
        + '<form method="post" style="margin-top:1rem">'
        + '<div class="form-field">'
        + '<label>Email</label>'
        + '<input type="email" name="recovery_email" required placeholder="Ваш email">'
        + '</div>'
        + '<button type="button" class="btn btn--primary btn--block" onclick="showNotification(\'Функция в разработке\',\'warning\');closeModal();">Восстановить</button>'
        + '</form>';
    openModal(html);
}
