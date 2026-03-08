/**
 * Main Application JavaScript
 * Uses jQuery for menu interactions and Swiper for sliders
 * Optimized for Lighthouse performance
 */

// Global error handler to prevent DOM manipulation errors
window.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // Wait for jQuery to be ready
    function waitForJQuery(callback, attempts = 50) {
        if (typeof jQuery !== 'undefined') {
            callback(jQuery);
            return;
        }
        if (attempts > 0) {
            setTimeout(function() {
                waitForJQuery(callback, attempts - 1);
            }, 50);
        } else {
            console.warn('jQuery not loaded after timeout');
        }
    }

    waitForJQuery(function($) {
        // ============================================
        // SWIPER INITIALIZATION WITH ERROR HANDLING
        // ============================================
        function initSwiperSafely(selector, initFn) {
            try {
                if (document.querySelector(selector)) {
                    return initFn();
                }
            } catch (e) {
                console.warn('Swiper initialization failed for ' + selector + ':', e);
            }
            return null;
        }

        // Hero Swiper
        initSwiperSafely('.hero-swiper', function() {
            return new Swiper('.hero-swiper', {
                effect: 'slide',
                grabCursor: true,
                centeredSlides: true,
                slidesPerView: 1,
                spaceBetween: 0,
                loop: true,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: '.hero-swiper .swiper-pagination',
                    clickable: true,
                    dynamicBullets: true,
                },
                navigation: {
                    nextEl: '.hero-swiper .swiper-button-next',
                    prevEl: '.hero-swiper .swiper-button-prev'
                }
            });
        });

        // ============================================
        // MOBILE MENU TOGGLE - Bootstrap collapse events
        // ============================================
        $('#navbarNav').on('shown.bs.collapse', function() {
            $('.navbar-toggler').addClass('collapsed').attr('aria-expanded', 'true');
        });
        
        $('#navbarNav').on('hidden.bs.collapse', function() {
            $('.navbar-toggler').removeClass('collapsed').attr('aria-expanded', 'false');
            // Reset all dropdowns to closed state
            $('.nav-item.dropdown').removeClass('active');
            $('.mobile-submenu-toggle').removeClass('active').find('i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
            $('.dropdown-menu').css('display', '');
        });

        // ============================================
        // MOBILE DROPDOWN PARENT LINK TOGGLE
        // ============================================
        $(document).on('click', '.nav-item.dropdown > .d-flex > .nav-link', function(e) {
            if ($(window).width() <= 991) {
                e.preventDefault();
                e.stopPropagation();
                var $toggle = $(this).siblings('.mobile-submenu-toggle');
                if ($toggle.length) {
                    $toggle.trigger('click');
                }
            }
        });

        // ============================================
        // MOBILE SUBMENU TOGGLE
        // ============================================
        $(document).on('click', '.mobile-submenu-toggle', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var $btn = $(this);
            var $parent = $btn.closest('.nav-item.dropdown');
            var $dropdown = $parent.find('.dropdown-menu, .dropdown-menu-mobile').first();
            var $icon = $btn.find('i');
            
            var isCurrentlyActive = $parent.hasClass('active');
            
            // Close ALL dropdowns first
            $('.nav-item.dropdown').removeClass('active');
            $('.mobile-submenu-toggle').removeClass('active');
            $('.nav-item.dropdown').find('.dropdown-menu, .dropdown-menu-mobile').css('display', '');
            $('.nav-item.dropdown').find('.mobile-submenu-toggle i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
            
            if (!isCurrentlyActive) {
                $parent.addClass('active');
                $btn.addClass('active');
                $dropdown.css('display', 'block');
                if ($icon.length) {
                    $icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
                }
            }
        });

        // ============================================
        // CLOSE MOBILE MENU ON LINK CLICKS
        // ============================================
        function closeMobileMenu() {
            var navbarNav = document.getElementById('navbarNav');
            if (navbarNav) {
                var bsCollapse = bootstrap.Collapse.getInstance(navbarNav);
                if (bsCollapse) {
                    bsCollapse.hide();
                }
            }
        }

        $(document).on('click', '.navbar-nav .nav-link:not(.dropdown-toggle)', function(e) {
            if ($(window).width() <= 991) {
                closeMobileMenu();
            }
        });

        $(document).on('click', '.navbar-nav .dropdown-item', function(e) {
            if ($(window).width() <= 991) {
                var href = $(this).attr('href');
                if (href && href !== '#' && href !== 'javascript:void(0)') {
                    closeMobileMenu();
                }
            }
        });

        // ============================================
        // PREVENT DROPDOWN FROM CLOSING ON CLICK INSIDE
        // ============================================
        $(document).on('click', '.dropdown-menu', function(e) {
            e.stopPropagation();
        });

        // ============================================
        // SWIPER SLIDER INITIALIZATION HELPER
        // ============================================
        function initializeSwiper(selector, options) {
            return initSwiperSafely(selector, function() {
                return new Swiper(selector, {
                    effect: 'slide',
                    grabCursor: true,
                    centeredSlides: false,
                    slidesPerView: 1,
                    spaceBetween: options.spaceBetween || 20,
                    autoplay: options.autoplay || { delay: 4000, disableOnInteraction: false },
                    pagination: options.pagination || {
                        el: options.paginationEl,
                        clickable: true,
                        dynamicBullets: true,
                    },
                    navigation: options.navigation || {
                        nextEl: options.nextEl,
                        prevEl: options.prevEl,
                    },
                    breakpoints: options.breakpoints || {
                        640: { slidesPerView: 2, spaceBetween: 20 },
                        768: { slidesPerView: 2, spaceBetween: 30 },
                        1024: { slidesPerView: 3, spaceBetween: 30 },
                    }
                });
            });
        }

        // Initialize all swiper sliders with error handling
        var testimonialsSwiper = initializeSwiper('.testimonial-swiper', {
            spaceBetween: 30,
            autoplay: { delay: 6000, disableOnInteraction: false },
            paginationEl: '.testimonial-swiper .swiper-pagination',
            nextEl: '.testimonial-swiper .testimonial-swiper-button-next',
            prevEl: '.testimonial-swiper .testimonial-swiper-button-prev',
            loop: false,
            breakpoints: { 640: { slidesPerView: 1 }, 768: { slidesPerView: 2 }, 1024: { slidesPerView: 3 }, 1440: { slidesPerView: 3 } }
        });

        initializeSwiper('.portfolio-slider', {
            paginationEl: '.portfolio-pagination',
            nextEl: '.portfolio-next',
            prevEl: '.portfolio-prev',
        });

        initializeSwiper('.team-slider', {
            paginationEl: '.team-pagination',
            nextEl: '.team-next',
            prevEl: '.team-prev',
            breakpoints: { 640: { slidesPerView: 2 }, 768: { slidesPerView: 2 }, 1024: { slidesPerView: 4 } }
        });

        initializeSwiper('.services-slider', {
            autoplay: { delay: 3500, disableOnInteraction: false },
            paginationEl: '.services-pagination',
            nextEl: '.services-next',
            prevEl: '.services-prev',
        });

        // ============================================
        // LOGO SWIPER (Auto-sliding)
        // ============================================
        initSwiperSafely('.logo-swiper', function() {
            return new Swiper('.logo-swiper', {
                slidesPerView: 2,
                spaceBetween: 20,
                loop: true,
                freeMode: true,
                autoplay: {
                    delay: 0,
                    disableOnInteraction: false,
                },
                speed: 3000,
                grabCursor: true,
                breakpoints: {
                    576: { slidesPerView: 3, spaceBetween: 30 },
                    768: { slidesPerView: 4, spaceBetween: 40 },
                    992: { slidesPerView: 5, spaceBetween: 50 },
                    1200: { slidesPerView: 6, spaceBetween: 60 },
                }
            });
        });

        // ============================================
        // SMOOTH SCROLL FOR ANCHOR LINKS
        // ============================================
        $(document).on('click', 'a[href^="#"]', function(e) {
            var href = this.getAttribute('href');
            if (href === '#' || href === '') return;
            e.preventDefault();
            var target = $(href);
            if (target.length) {
                $('html, body').stop().animate({ scrollTop: target.offset().top - 80 }, 1000);
            }
        });

        // ============================================
        // NAVBAR ACTIVE LINK HIGHLIGHTING
        // ============================================
        function updateActiveNav() {
            var currentUrl = window.location.pathname;
            $('.navbar-nav .nav-link').each(function() {
                var linkUrl = $(this).attr('href');
                if (currentUrl === linkUrl || (linkUrl && currentUrl.includes(linkUrl.replace(/\/$/, '')))) {
                    $(this).addClass('active');
                } else {
                    $(this).removeClass('active');
                }
            });
        }
        updateActiveNav();

        // ============================================
        // FORM VALIDATION
        // ============================================
        $('form').on('submit', function(e) {
            var isValid = true;
            $(this).find('[required]').each(function() {
                if ($(this).val().trim() === '') {
                    $(this).addClass('is-invalid');
                    isValid = false;
                } else {
                    $(this).removeClass('is-invalid');
                }
            });
            if (!isValid) { e.preventDefault(); return false; }
        });

        // ============================================
        // CONTACT FORM AJAX SUBMISSION
        // ============================================
        $('#contactPageForm').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var originalText = $btn.text();
            var isValid = true;
            
            $form.find('[required]').each(function() {
                if ($(this).val().trim() === '') {
                    $(this).addClass('is-invalid');
                    isValid = false;
                } else {
                    $(this).removeClass('is-invalid');
                }
            });
            
            if (!isValid) return false;
            
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Sending...');
            
            $.ajax({
                url: BASE_URL + '/ajax/contact.php',
                type: 'POST',
                data: $form.serialize() + '&action=contact',
                dataType: 'json',
                success: function(response) {
                    var alertClass = response.success ? 'alert-success' : 'alert-danger';
                    var message = response.success ? response.message : response.message;
                    $form.before('<div class="alert ' + alertClass + ' alert-dismissible fade show" role="alert">' + 
                        message + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
                    if (response.success) $form[0].reset();
                },
                error: function() {
                    $form.before('<div class="alert alert-danger alert-dismissible fade show" role="alert">An error occurred. Please try again.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });

        // ============================================
        // FLOATING CONTACT BUTTONS ANIMATION
        // ============================================
        $('.contact-btn').hover(function() {
            $(this).find('.contact-tooltip').fadeIn(200);
        }, function() {
            $(this).find('.contact-tooltip').fadeOut(200);
        });

        // ============================================
        // DROPDOWN HOVER (Desktop)
        // ============================================
        function initDropdownHover() {
            if ($(window).width() > 992) {
                $('.nav-item.dropdown').off('mouseenter mouseleave').on('mouseenter', function() {
                    $(this).find('.dropdown-menu').stop(true, true).fadeIn(200);
                    $(this).find('.dropdown-toggle').addClass('show');
                }).on('mouseleave', function() {
                    $(this).find('.dropdown-menu').stop(true, true).fadeOut(200);
                    $(this).find('.dropdown-toggle').removeClass('show');
                });
            }
        }
        initDropdownHover();

        // ============================================
        // RESPONSIVE WINDOW RESIZE
        // ============================================
        $(window).on('resize', function() {
            initDropdownHover();
            if ($(this).width() > 992) {
                $('.nav-item.dropdown').removeClass('active');
                $('.mobile-submenu-toggle').removeClass('active').find('i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
                $('.dropdown-menu, .dropdown-menu-mobile').hide();
            }
        });

        // ============================================
        // HEADER SCROLL BEHAVIOR
        // ============================================
        var lastScroll = 0;
        var header = document.getElementById('header');
        if (header) {
            window.addEventListener('scroll', function() {
                var currentScroll = window.pageYOffset || document.documentElement.scrollTop;
                if (currentScroll > lastScroll && currentScroll > 80) {
                    header.classList.add('navbar-hidden');
                } else {
                    header.classList.remove('navbar-hidden');
                }
                lastScroll = currentScroll <= 0 ? 0 : currentScroll;
            });
        }

        // ============================================
        // PORTFOLIO FILTERING
        // ============================================
        function initPortfolioFilter() {
            var filterButtons = document.querySelectorAll('.filter-btn');
            var portfolioItems = document.querySelectorAll('.portfolio-item, .portfolio-card-wrapper');
            var noResults = document.getElementById('no-results');
            
            if (!filterButtons.length || !portfolioItems.length) return;
            
            filterButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    filterButtons.forEach(function(btn) { btn.classList.remove('active'); });
                    this.classList.add('active');
                    
                    var filterValue = this.getAttribute('data-filter');
                    var visibleItems = 0;
                    
                    portfolioItems.forEach(function(item) {
                        var category = item.getAttribute('data-category');
                        if (filterValue === 'all' || category === filterValue) {
                            item.style.display = 'block';
                            item.style.opacity = '0';
                            item.style.transform = 'translateY(20px)';
                            setTimeout(function() {
                                item.style.transition = 'all 0.4s ease';
                                item.style.opacity = '1';
                                item.style.transform = 'translateY(0)';
                            }, 10);
                            visibleItems++;
                        } else {
                            item.style.display = 'none';
                        }
                    });
                    
                    if (noResults) {
                        noResults.classList.toggle('d-none', visibleItems === 0);
                    }
                });
            });
        }
        initPortfolioFilter();

        // ============================================
        // RESET PORTFOLIO FILTERS
        // ============================================
        window.resetFilters = window.resetPortfolioFilters = function() {
            var allFilterBtn = document.querySelector('.filter-btn[data-filter="all"]');
            if (allFilterBtn) allFilterBtn.click();
            var searchInput = document.querySelector('.portfolio-filter input[type="text"]');
            if (searchInput) searchInput.value = '';
        };

        console.log('✓ App.js loaded successfully');
    });
});
