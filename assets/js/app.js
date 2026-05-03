/**
 * InstantIPE.com.ng — Frontend JavaScript
 */
document.addEventListener('DOMContentLoaded', function () {

    // --- Mobile Navigation ---
    var menuBtn = document.getElementById('mobileMenuBtn');
    var mainNav = document.getElementById('mainNav');
    if (menuBtn && mainNav) {
        menuBtn.addEventListener('click', function () {
            mainNav.classList.toggle('open');
        });
    }

    // --- Dashboard Sidebar Toggle ---
    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('dashSidebar');
    var sidebarClose = document.getElementById('sidebarClose');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.add('open');
        });
    }
    if (sidebarClose && sidebar) {
        sidebarClose.addEventListener('click', function () {
            sidebar.classList.remove('open');
        });
    }

    // --- NIN page: search method / slip type dynamic form ---
    var searchMethodSelect = document.getElementById('search_method');
    var slipTypeGroup = document.getElementById('slip_type_group');
    var slipTypeSelect = document.getElementById('slip_type');
    var searchInputGroup = document.getElementById('search_input_group');
    var searchValueInput = document.getElementById('search_value');
    var searchLabel = document.getElementById('search_label');
    var submitBtn = document.getElementById('submitBtn');

    var ninSlipTypes = {
        nin: [
            { value: 'NIN_BASIC',    label: 'Basic Slip',    price: '' },
            { value: 'NIN_REGULAR',  label: 'Regular Slip',  price: '' },
            { value: 'NIN_STANDARD', label: 'Standard Slip', price: '' },
            { value: 'NIN_PREMIUM',  label: 'Premium Slip',  price: '' },
            { value: 'VNIN_SLIP',    label: 'vNIN Slip',     price: '' }
        ],
        phone: [
            { value: 'NIN_REGULAR_PHONE',  label: 'Regular Slip',  price: '' },
            { value: 'NIN_STANDARD_PHONE', label: 'Standard Slip', price: '' },
            { value: 'NIN_PREMIUM_PHONE',  label: 'Premium Slip',  price: '' }
        ]
    };

    // Try to read prices from data attributes on the select options
    if (searchMethodSelect) {
        searchMethodSelect.addEventListener('change', function () {
            var method = this.value;
            if (!method) {
                if (slipTypeGroup) slipTypeGroup.style.display = 'none';
                if (searchInputGroup) searchInputGroup.style.display = 'none';
                return;
            }

            // Populate slip type dropdown
            if (slipTypeSelect && slipTypeGroup) {
                slipTypeSelect.innerHTML = '<option value="">-- Select Slip Type --</option>';
                var types = ninSlipTypes[method] || [];
                types.forEach(function (t) {
                    var opt = document.createElement('option');
                    opt.value = t.value;
                    var priceAttr = document.querySelector('[data-slip-price-' + t.value + ']');
                    var priceStr = priceAttr ? ' — ₦' + priceAttr.getAttribute('data-slip-price-' + t.value) : '';
                    opt.textContent = t.label + priceStr;
                    slipTypeSelect.appendChild(opt);
                });
                slipTypeGroup.style.display = 'block';
            }

            // Show search input
            if (searchInputGroup && searchLabel && searchValueInput) {
                if (method === 'phone') {
                    searchLabel.textContent = 'Phone Number *';
                    searchValueInput.placeholder = 'Enter 11-digit phone number (e.g. 08012345678)';
                } else {
                    searchLabel.textContent = 'NIN *';
                    searchValueInput.placeholder = 'Enter 11-digit NIN';
                }
                searchInputGroup.style.display = 'block';
            }
        });
    }

    // Legacy: if slip_type changes (for old form layout), update label
    if (slipTypeSelect && !searchMethodSelect) {
        slipTypeSelect.addEventListener('change', function () {
            if (searchLabel && searchValueInput) {
                if (this.value.includes('PHONE')) {
                    searchLabel.textContent = 'Phone Number *';
                    searchValueInput.placeholder = 'Enter 11-digit phone number (e.g. 08012345678)';
                } else {
                    searchLabel.textContent = 'NIN *';
                    searchValueInput.placeholder = 'Enter 11-digit NIN';
                }
            }
        });
    }

    // --- Auto-dismiss alerts after 5 seconds ---
    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .5s ease, transform .5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function () { alert.remove(); }, 500);
        }, 5000);
    });

    // --- Sticky header scroll effect ---
    var header = document.querySelector('.site-header');
    if (header) {
        var lastScrollY = 0;
        window.addEventListener('scroll', function () {
            if (window.scrollY > 20) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
            lastScrollY = window.scrollY;
        }, { passive: true });
    }

    // --- Scroll-reveal animations ---
    if ('IntersectionObserver' in window) {
        var revealEls = document.querySelectorAll('.feature-card, .service-card, .step-card, .dash-card, .quick-action-card, .hero-stat');
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        revealEls.forEach(function (el, i) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(24px)';
            el.style.transition = 'opacity .5s cubic-bezier(.4,0,.2,1) ' + (i % 4) * 0.1 + 's, transform .5s cubic-bezier(.4,0,.2,1) ' + (i % 4) * 0.1 + 's';
            revealObserver.observe(el);
        });
    }

    // --- Animated number counters ---
    var statNumbers = document.querySelectorAll('.stat-number');
    if (statNumbers.length && 'IntersectionObserver' in window) {
        var countObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    countObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        statNumbers.forEach(function (el) { countObserver.observe(el); });
    }

    function animateCounter(el) {
        var text = el.textContent.trim();
        var match = text.match(/^([\d,.]+)(.*)$/);
        if (!match) return;
        var targetStr = match[1].replace(/,/g, '');
        var suffix = match[2];
        var target = parseFloat(targetStr);
        var isDecimal = targetStr.indexOf('.') !== -1;
        var duration = 1500;
        var start = performance.now();

        function step(now) {
            var progress = Math.min((now - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            var current = target * eased;
            if (isDecimal) {
                el.textContent = current.toFixed(1) + suffix;
            } else {
                el.textContent = Math.floor(current).toLocaleString() + suffix;
            }
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }
});

// --- Copy text helper ---
function copyText(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(function () {
            showToast('Copied!', 'success');
        });
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        showToast('Copied!', 'success');
    }
}

// --- Toast ---
function showToast(message, type) {
    var toast = document.createElement('div');
    toast.className = 'toast toast-' + (type || 'success');
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(function () { toast.classList.add('show'); }, 10);
    setTimeout(function () {
        toast.classList.remove('show');
        setTimeout(function () { toast.remove(); }, 300);
    }, 2500);
}
