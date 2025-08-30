(function($) {
    $(document).ready(function() {
    
    // Initialize advanced effects
    initParticleSystem();
    initParallaxEffects();
    initAdvancedInteractions();
    
    // Initialize optimized form
    initOptimizedForm();
    
    // Initialize sacred countdown - DISABLED for optimized flow
    // initSacredCountdown();
    
    // Initialize stats
    loadStats();
    loadWishes();
    
    // Refresh stats every 30 seconds
    setInterval(loadStats, 30000);
    
    // Refresh wishes every 45 seconds
    setInterval(loadWishes, 45000);
    
    // Modal functions
    window.openWishModal = function() {
        $('#wishModal').removeClass('hidden').addClass('flex');
        $('body').css('overflow', 'hidden');
        
        // Track modal open
        trackEvent('modal_opened', {
            modal_type: 'wish_form',
            timestamp: new Date().toISOString()
        });
    };
    
    window.closeWishModal = function() {
        $('#wishModal').addClass('hidden').removeClass('flex');
        $('body').css('overflow', 'auto');
    };
    
    window.closeSuccessModal = function() {
        $('#successModal').addClass('hidden').removeClass('flex');
        $('body').css('overflow', 'auto');
        
        // Scroll to wishes section to show the new wish
        const $wishesSection = $('#starryWishWall');
        if ($wishesSection.length && $wishesSection.offset()) {
            $('html, body').animate({
                scrollTop: $wishesSection.offset().top - 100
            }, 1000);
        }
    };
    
    // Event listeners
    // Make Wish button click handler - 支持新的大师级按钮
    $(document).on('click', '#makeWishBtn, #makeWishBtn2, .cta-button-epic', function(e) {
        e.preventDefault();
        console.log('Make wish button clicked');
        openWishModal();
    });
    
    // Form submission - 使用pipeline系统
    $('#wishForm').on('submit', function(e) {
        e.preventDefault();
        console.log('📝 Form submitted - checking pipeline availability');
        
        // 检查pipeline是否可用
        if (window.wishPipeline && typeof window.wishPipeline.startPipeline === 'function') {
            console.log('✅ Using pipeline system');
            window.wishPipeline.startPipeline(this);
        } else {
            console.log('⚠️ Pipeline not available, using fallback');
            handleFormSubmissionFallback($(this));
        }
    });
    
    // 备用的简单提交流程
    function handleFormSubmissionFallback($form) {
        const $submitBtn = $form.find('button[type="submit"]');
        const originalText = $submitBtn.text();
        
        // Show loading state
        showSubmitLoading($submitBtn, true);
        
        // Get form data
        const formData = {
            action: 'submit_wish',
            name: $form.find('input[name="name"]').val() || '',
            wish: $form.find('textarea[name="wish"]').val() || '',
            nonce: happybirthday_ajax.nonce
        };
        
        console.log('📤 Submitting with fallback method:', formData);
        
        // Submit via AJAX
        $.post(happybirthday_ajax.ajax_url, formData)
            .done(function(response) {
                console.log('📡 Fallback response:', response);
                
                if (response.success) {
                    // Close wish modal and show success
                    closeWishModal();
                    $('#successModal').removeClass('hidden').addClass('flex');
                    
                    // Create confetti
                    createConfetti();
                    
                    // Reset form
                    $form[0].reset();
                    
                    // Reload wishes after a delay
                    setTimeout(function() {
                        loadWishes();
                        loadStats();
                    }, 1000);
                    
                    console.log('✅ Wish submitted successfully via fallback');
                    
                } else {
                    console.error('❌ Submission failed:', response.data);
                    alert('Error: ' + (response.data?.message || response.data || 'Unknown error'));
                }
            })
            .fail(function(xhr, status, error) {
                console.error('❌ Network error:', xhr.status, error);
                alert('Network error. Please try again.');
            })
            .always(function() {
                // Re-enable button
                showSubmitLoading($submitBtn, false);
            });
    }
    
    // Load statistics
    function loadStats() {
        $.post(happybirthday_ajax.ajax_url, {
            action: 'get_stats',
            nonce: happybirthday_ajax.nonce
        })
        .done(function(response) {
            if (response.success) {
                const data = response.data;
                
                // Animate counter
                animateCounter('#wishCount', data.total);
                animateCounter('#todayWishes', data.today);
            }
        });
    }
    
    // Load wishes (legacy single-source loader)
    function loadWishes() {
        $.post(happybirthday_ajax.ajax_url, {
            action: 'get_wishes',
            limit: 6,
            offset: 0,
            nonce: happybirthday_ajax.nonce
        })
        .done(function(response) {
            if (response.success) {
                renderWishes(response.data);
            }
        });
    }

    // ================================
    // Unified Sky: Wishes + Celebrities in one wall
    // ================================
    const SUPERSTAR_THRESHOLD = 20; // blessings needed to glow like a superstar

    function loadUnifiedSky() {
        const wishesReq = $.post(happybirthday_ajax.ajax_url, {
            action: 'get_wishes',
            limit: 50,
            offset: 0,
            nonce: happybirthday_ajax.nonce
        });
        const celebsReq = $.post(happybirthday_ajax.ajax_url, {
            action: 'get_today_celebrities',
            nonce: happybirthday_ajax.nonce
        });

        $.when(wishesReq, celebsReq).done(function(wishesRes, celebsRes) {
            const wishesOk = wishesRes && wishesRes[0] && wishesRes[0].success;
            const celebsOk = celebsRes && celebsRes[0] && celebsRes[0].success;
            const wishes = wishesOk ? wishesRes[0].data : [];
            const celebs = celebsOk ? celebsRes[0].data : [];
            renderUnifiedStars(wishes, celebs);
            updateUnifiedStats(wishes, celebs);
        });
    }

    function renderUnifiedStars(wishes, celebrities) {
        const $wall = $('#starryWishWall');
        if (!$wall.length) return;

        $wall.find('.star-wish').remove();

        const total = wishes.length + celebrities.length;
        const placeStar = (idx, $el) => {
            const wallWidth = $wall.width() || 800;
            const wallHeight = $wall.height() || 600;
            const pad = 60;
            const x = pad + Math.random() * (wallWidth - 2 * pad);
            const y = pad + Math.random() * (wallHeight - 2 * pad);
            const floatDuration = 6 + Math.random() * 6;
            $el.css({
                left: x + 'px',
                top: y + 'px',
                '--float-duration': floatDuration + 's',
                '--float-delay': Math.random() * 2 + 's',
                '--pulse-delay': Math.random() * 3 + 's',
                opacity: 0,
                transform: 'scale(0)'
            });
            $wall.append($el);
            setTimeout(() => {
                $el.animate({ opacity: 1 }, 800).css({
                    transform: 'scale(1)',
                    transition: 'transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94)'
                });
            }, 100 + idx * 60);
        };

        // Wishes as stars
        wishes.forEach((wish, i) => {
            const $star = $('<div class="star-wish"></div>');
            if ((wish.blessings || 0) >= SUPERSTAR_THRESHOLD) {
                $star.addClass('superstar');
            }
            $star.data('wish', wish);
            $star.attr('data-wish-id', wish.id); // Add wish ID for highlighting
            $star.on('click', function(){ openWishDetail(wish, $(this)); });
            $star.on('mouseenter', function(){ $(this).css('transform','scale(1.3)'); createStarTrail($(this)); })
                 .on('mouseleave', function(){ $(this).css('transform','scale(1)'); });
            placeStar(i, $star);
        });

        // Celebrities as golden stars
        celebrities.forEach((celeb, i) => {
            const $star = $('<div class="star-wish celebrity"></div>');
            $star.data('celebrity', celeb);
            $star.on('click', function(){ openCelebrityDetail(celeb, null); });
            $star.on('mouseenter', function(){ $(this).css('transform','scale(1.3)'); })
                 .on('mouseleave', function(){ $(this).css('transform','scale(1)'); });
            placeStar(wishes.length + i, $star);
        });
    }

    function updateUnifiedStats(wishes, celebrities) {
        const totalStars = wishes.length + celebrities.length;
        const totalLikes = wishes.reduce((s,w)=>s+(w.likes||0),0);
        const totalBlessings = wishes.reduce((s,w)=>s+(w.blessings||0),0) + celebrities.reduce((s,c)=>s+(c.blessing_count||0),0);
        animateCounter('#totalStars', totalStars);
        animateCounter('#totalLikes', totalLikes);
        animateCounter('#totalBlessings', totalBlessings);
    }
    
    // Render wishes as stars in the starry wall
    function renderWishes(wishes) {
        const $wall = $('#starryWishWall');
        
        if (wishes.length === 0) {
            $wall.html('<div class="absolute inset-0 flex items-center justify-center text-muted">No wishes yet. Be the first to make a wish! ✨</div>');
            return;
        }
        
        // Clear existing stars
        $wall.find('.star-wish').remove();
        
        // Create stars for each wish
        wishes.forEach((wish, index) => {
            setTimeout(() => {
                createWishStar(wish, index);
            }, index * 200);
        });
        
        // Update stats
        updateWallStats(wishes);
    }
    
    // Create a star for a wish
    function createWishStar(wish, index) {
        const $wall = $('#starryWishWall');
        if (!$wall.length) return;
        
        const wallWidth = $wall.width() || 800;
        const wallHeight = $wall.height() || 600;
        
        // Random position avoiding edges
        const x = 60 + Math.random() * (wallWidth - 120);
        const y = 60 + Math.random() * (wallHeight - 120);
        
        // Random animation properties
        const floatDuration = 6 + Math.random() * 6;
        const pulseDuration = 2 + Math.random() * 2;
        const starSize = 20 + Math.random() * 8;
        
        const $star = $(`
            <div class="star-wish" data-wish-index="${index}">
            </div>
        `);
        
        // Set CSS custom properties for animations
        $star.css({
            '--float-duration': floatDuration + 's',
            '--float-delay': Math.random() * 2 + 's',
            '--pulse-delay': Math.random() * 3 + 's',
            '--star-size': starSize + 'px',
            left: x + 'px',
            top: y + 'px'
        });
        
        // Store wish data
        $star.data('wish', wish);
        
        // Add click handler
        $star.on('click', function() {
            openWishDetail(wish, $(this));
        });
        
        // Add hover effects
        $star.on('mouseenter', function() {
            $(this).css('transform', 'scale(1.3)');
            createStarTrail($(this));
        }).on('mouseleave', function() {
            $(this).css('transform', 'scale(1)');
        });
        
        // Animate star appearance
        $star.css({
            opacity: 0,
            transform: 'scale(0)'
        });
        
        $wall.append($star);
        
        // Animate in
        setTimeout(() => {
            $star.animate({
                opacity: 1
            }, 800).css({
                transform: 'scale(1)',
                transition: 'transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94)'
            });
        }, 100);
    }
    
    // Create star trail effect on hover
    function createStarTrail($star) {
        if (!$star || !$star.length) return;
        
        const starPosition = $star.position();
        if (!starPosition) return;
        
        for (let i = 0; i < 5; i++) {
            setTimeout(() => {
                const $trail = $('<div class="star-trail">✨</div>');
                $trail.css({
                    position: 'absolute',
                    left: starPosition.left + Math.random() * 40 - 20 + 'px',
                    top: starPosition.top + Math.random() * 40 - 20 + 'px',
                    fontSize: '12px',
                    pointerEvents: 'none',
                    zIndex: 5,
                    animation: 'starTrailFade 2s ease-out forwards'
                });
                
                const $wall = $('#starryWishWall');
                if ($wall.length) {
                    $wall.append($trail);
                }
                
                setTimeout(() => $trail.remove(), 2000);
            }, i * 100);
        }
    }
    
    // Update wall statistics
    function updateWallStats(wishes) {
        const totalWishes = wishes.length;
        const totalLikes = wishes.reduce((sum, wish) => sum + (wish.likes || 0), 0);
        const totalBlessings = wishes.reduce((sum, wish) => sum + (wish.blessings || 0), 0);
        
        animateCounter('#totalStars', totalWishes);
        animateCounter('#totalLikes', totalLikes);
        animateCounter('#totalBlessings', totalBlessings);
    }
    
    // Update wall stats from server
    function updateWallStatsFromServer() {
        $.post(happybirthday_ajax.ajax_url, {
            action: 'get_wishes',
            limit: 50, // Get more wishes for accurate stats
            offset: 0,
            nonce: happybirthday_ajax.nonce
        }).done(function(response) {
            if (response.success) {
                updateWallStats(response.data);
            }
        });
    }
    
    // Animate counter
    function animateCounter(selector, targetValue) {
        const $element = $(selector);
        const currentValue = parseInt($element.text().replace(/,/g, '')) || 0;
        
        if (currentValue === targetValue) return;
        
        const increment = targetValue > currentValue ? 1 : -1;
        const duration = Math.min(Math.abs(targetValue - currentValue) * 50, 2000);
        const steps = Math.abs(targetValue - currentValue);
        const stepDuration = duration / steps;
        
        let current = currentValue;
        const timer = setInterval(function() {
            current += increment;
            $element.text(current.toLocaleString());
            
            if (current === targetValue) {
                clearInterval(timer);
            }
        }, stepDuration);
    }
    
    // Create confetti effect
    function createConfetti() {
        const $confetti = $('#confetti');
        const colors = ['#ffd700', '#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57'];
        
        // Clear existing confetti
        $confetti.empty();
        
        for (let i = 0; i < 50; i++) {
            const $piece = $('<div class="confetti-piece"></div>');
            $piece.css({
                left: Math.random() * 100 + '%',
                backgroundColor: colors[Math.floor(Math.random() * colors.length)],
                animationDelay: Math.random() * 3 + 's'
            });
            
            $confetti.append($piece);
            
            // Remove after animation
            setTimeout(function() {
                $piece.remove();
            }, 3000);
        }
    }
    
    // Track events
    function trackEvent(eventType, eventData) {
        $.post(happybirthday_ajax.ajax_url, {
            action: 'track_event',
            event_type: eventType,
            event_data: JSON.stringify(eventData),
            nonce: happybirthday_ajax.nonce
        });
    }
    
    // Utility function to escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Track button clicks
    $(document).on('click', '.magic-button', function() {
        const buttonText = $(this).text().trim();
        trackEvent('button_clicked', {
            button_text: buttonText,
            button_location: $(this).attr('id') || 'unknown',
            timestamp: new Date().toISOString()
        });
    });
    
    // Track form field interactions
    $('#wishForm input, #wishForm textarea').on('focus', function() {
        trackEvent('form_field_focused', {
            field_name: $(this).attr('name'),
            timestamp: new Date().toISOString()
        });
    });
    
    // Track modal close events
    $('.modal-backdrop').on('click', function() {
        trackEvent('modal_closed', {
            close_method: 'backdrop_click',
            timestamp: new Date().toISOString()
        });
    });
    
    // Track wish card interactions
    $(document).on('mouseenter', '.wish-card', function() {
        trackEvent('wish_card_hovered', {
            timestamp: new Date().toISOString()
        });
    });
    
    // Performance tracking
    window.addEventListener('load', function() {
        setTimeout(function() {
            const perfData = performance.timing;
            const loadTime = perfData.loadEventEnd - perfData.navigationStart;
            
            trackEvent('page_performance', {
                load_time: loadTime,
                dom_ready: perfData.domContentLoadedEventEnd - perfData.navigationStart,
                first_paint: perfData.responseEnd - perfData.navigationStart,
                slogan_visible: $('.brand-slogan').is(':visible'),
                timestamp: new Date().toISOString()
            });
        }, 0);
    });
    
    // Track slogan visibility and engagement
    function trackSloganEngagement() {
        const $slogan = $('.brand-slogan');
        if ($slogan.length) {
            // Track when slogan comes into view
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        trackEvent('slogan_viewed', {
                            slogan_text: $slogan.text().trim(),
                            viewport_percentage: Math.round(entry.intersectionRatio * 100),
                            timestamp: new Date().toISOString()
                        });
                    }
                });
            }, { threshold: 0.5 });
            
            observer.observe($slogan[0]);
            
            // Track slogan clicks (if clickable)
            $slogan.on('click', function() {
                trackEvent('slogan_clicked', {
                    slogan_text: $(this).text().trim(),
                    timestamp: new Date().toISOString()
                });
            });
        }
    }
    
    // Initialize slogan tracking
    trackSloganEngagement();
    
    // Advanced Effects Functions
    
    // Initialize particle system
    function initParticleSystem() {
        const $container = $('#particlesContainer');
        if (!$container.length) return;
        
        // Create particles
        for (let i = 0; i < 50; i++) {
            createParticle($container);
        }
        
        // Continuously add new particles
        setInterval(() => {
            if (Math.random() > 0.7) {
                createParticle($container);
            }
        }, 2000);
    }
    
    function createParticle($container) {
        const $particle = $('<div class="particle"></div>');
        const startX = Math.random() * 100;
        const endX = startX + (Math.random() - 0.5) * 40;
        const duration = 10 + Math.random() * 10;
        const opacity = 0.3 + Math.random() * 0.5;
        
        $particle.css({
            '--start-x': startX + '%',
            '--end-x': endX + '%',
            '--duration': duration + 's',
            '--opacity': opacity,
            left: startX + '%'
        });
        
        $container.append($particle);
        
        // Remove particle after animation
        setTimeout(() => {
            $particle.remove();
        }, duration * 1000);
    }
    
    // Initialize parallax effects
    function initParallaxEffects() {
        let ticking = false;
        
        function updateParallax() {
            const scrolled = window.pageYOffset;
            const parallaxElements = document.querySelectorAll('.parallax-element');
            
            parallaxElements.forEach((element, index) => {
                const speed = 0.5 + (index * 0.1);
                const yPos = -(scrolled * speed);
                element.style.transform = `translateY(${yPos}px)`;
            });
            
            ticking = false;
        }
        
        function requestTick() {
            if (!ticking) {
                requestAnimationFrame(updateParallax);
                ticking = true;
            }
        }
        
        window.addEventListener('scroll', requestTick);
    }
    
    // Initialize advanced interactions
    function initAdvancedInteractions() {
        // Enhanced button interactions
        $('.magic-button').on('mouseenter', function() {
            $(this).addClass('breathing-glow');
            createButtonSparkles($(this));
        }).on('mouseleave', function() {
            $(this).removeClass('breathing-glow');
        });
        
        // Mouse trail effect
        let mouseTrail = [];
        $(document).on('mousemove', function(e) {
            if (mouseTrail.length > 10) {
                mouseTrail.shift();
            }
            
            mouseTrail.push({
                x: e.pageX,
                y: e.pageY,
                time: Date.now()
            });
            
            // Create trail particles occasionally
            if (Math.random() > 0.95) {
                createTrailParticle(e.pageX, e.pageY);
            }
        });
        
        // Enhanced form interactions
        $('#wishForm input, #wishForm textarea').on('focus', function() {
            $(this).parent().addClass('breathing-glow');
            createFormSparkles($(this));
        }).on('blur', function() {
            $(this).parent().removeClass('breathing-glow');
        });
        
        // Wish card interactions
        $(document).on('mouseenter', '.wish-card', function() {
            const $card = $(this);
            $card.addClass('breathing-glow');
            
            // Add floating hearts
            setTimeout(() => {
                createFloatingHearts($card);
            }, 200);
        }).on('mouseleave', '.wish-card', function() {
            $(this).removeClass('breathing-glow');
        });
    }
    
    // Create button sparkles
    function createButtonSparkles($button) {
        for (let i = 0; i < 5; i++) {
            setTimeout(() => {
                const $sparkle = $('<div class="sparkle-effect">✨</div>');
                $sparkle.css({
                    position: 'absolute',
                    left: Math.random() * 100 + '%',
                    top: Math.random() * 100 + '%',
                    fontSize: '12px',
                    pointerEvents: 'none',
                    zIndex: 10,
                    animation: 'sparkleFloat 2s ease-out forwards'
                });
                
                $button.append($sparkle);
                
                setTimeout(() => $sparkle.remove(), 2000);
            }, i * 100);
        }
    }
    
    // Create trail particle
    function createTrailParticle(x, y) {
        const $particle = $('<div class="trail-particle"></div>');
        $particle.css({
            position: 'fixed',
            left: x + 'px',
            top: y + 'px',
            width: '4px',
            height: '4px',
            background: 'radial-gradient(circle, rgba(255, 215, 0, 0.8) 0%, transparent 70%)',
            borderRadius: '50%',
            pointerEvents: 'none',
            zIndex: 1000,
            animation: 'trailFade 1s ease-out forwards'
        });
        
        $('body').append($particle);
        
        setTimeout(() => $particle.remove(), 1000);
    }
    
    // Create form sparkles
    function createFormSparkles($input) {
        const $container = $input.parent();
        
        for (let i = 0; i < 3; i++) {
            setTimeout(() => {
                const $sparkle = $('<div class="form-sparkle">✨</div>');
                $sparkle.css({
                    position: 'absolute',
                    right: '10px',
                    top: '50%',
                    transform: 'translateY(-50%)',
                    fontSize: '10px',
                    opacity: 0.7,
                    animation: 'formSparkle 1.5s ease-out forwards'
                });
                
                $container.css('position', 'relative').append($sparkle);
                
                setTimeout(() => $sparkle.remove(), 1500);
            }, i * 200);
        }
    }
    
    // Create floating hearts
    function createFloatingHearts($card) {
        for (let i = 0; i < 3; i++) {
            setTimeout(() => {
                const hearts = ['💖', '💝', '✨', '🌟', '💫'];
                const heart = hearts[Math.floor(Math.random() * hearts.length)];
                
                const $heart = $(`<div class="floating-heart">${heart}</div>`);
                $heart.css({
                    position: 'absolute',
                    left: Math.random() * 80 + 10 + '%',
                    top: '100%',
                    fontSize: '14px',
                    pointerEvents: 'none',
                    zIndex: 10,
                    animation: 'heartFloat 3s ease-out forwards'
                });
                
                $card.css('position', 'relative').append($heart);
                
                setTimeout(() => $heart.remove(), 3000);
            }, i * 300);
        }
    }
    
    // Add sparkle effect to wish cards
    function addSparkleEffect($card) {
        const $sparkleContainer = $card.find('.wish-sparkle');
        
        setInterval(() => {
            if (Math.random() > 0.8) {
                const $sparkle = $('<span>✨</span>');
                $sparkle.css({
                    position: 'absolute',
                    right: Math.random() * 20 + 'px',
                    top: Math.random() * 20 + 'px',
                    fontSize: '8px',
                    opacity: 0.6,
                    animation: 'wishSparkle 2s ease-out forwards'
                });
                
                $sparkleContainer.css('position', 'relative').append($sparkle);
                
                setTimeout(() => $sparkle.remove(), 2000);
            }
        }, 3000);
    }
    
    // Enhanced confetti with more particles and effects
    function createConfetti() {
        const $confetti = $('#confetti');
        const colors = ['#ffd700', '#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57', '#ff9ff3', '#54a0ff'];
        const shapes = ['●', '■', '▲', '★', '♦', '♥', '♠', '♣'];
        
        // Clear existing confetti
        $confetti.empty();
        
        // Create more particles with different shapes
        for (let i = 0; i < 100; i++) {
            const $piece = $('<div class="confetti-piece"></div>');
            const shape = shapes[Math.floor(Math.random() * shapes.length)];
            const color = colors[Math.floor(Math.random() * colors.length)];
            
            $piece.css({
                left: Math.random() * 100 + '%',
                color: color,
                fontSize: Math.random() * 10 + 10 + 'px',
                animationDelay: Math.random() * 3 + 's',
                animationDuration: (2 + Math.random() * 2) + 's'
            }).text(shape);
            
            $confetti.append($piece);
            
            // Remove after animation
            setTimeout(() => $piece.remove(), 5000);
        }
        
        // Add screen flash effect
        const $flash = $('<div class="screen-flash"></div>');
        $flash.css({
            position: 'fixed',
            top: 0,
            left: 0,
            width: '100%',
            height: '100%',
            background: 'rgba(255, 215, 0, 0.3)',
            pointerEvents: 'none',
            zIndex: 9999,
            animation: 'screenFlash 0.5s ease-out forwards'
        });
        
        $('body').append($flash);
        setTimeout(() => $flash.remove(), 500);
    }
    
    // Add CSS animations dynamically
    const dynamicStyles = `
        @keyframes sparkleFloat {
            0% { opacity: 1; transform: translateY(0) scale(1); }
            100% { opacity: 0; transform: translateY(-30px) scale(0.5); }
        }
        
        @keyframes trailFade {
            0% { opacity: 0.8; transform: scale(1); }
            100% { opacity: 0; transform: scale(0.3); }
        }
        
        @keyframes formSparkle {
            0% { opacity: 0; transform: translateY(-50%) scale(0.5); }
            50% { opacity: 1; transform: translateY(-50%) scale(1); }
            100% { opacity: 0; transform: translateY(-50%) scale(0.5); }
        }
        
        @keyframes heartFloat {
            0% { opacity: 1; transform: translateY(0) scale(1); }
            100% { opacity: 0; transform: translateY(-50px) scale(0.5); }
        }
        
        @keyframes wishSparkle {
            0% { opacity: 0.6; transform: scale(0.5); }
            50% { opacity: 1; transform: scale(1); }
            100% { opacity: 0; transform: scale(0.3); }
        }
        
        @keyframes screenFlash {
            0% { opacity: 0.3; }
            50% { opacity: 0.1; }
            100% { opacity: 0; }
        }
    `;
    
    $('<style>').text(dynamicStyles).appendTo('head');
    
    // Wish Detail Modal Functions
    let currentWish = null;
    let currentStar = null;
    
    // Open wish detail modal
    function openWishDetail(wish, $star) {
        currentWish = wish;
        currentStar = $star;
        
        // Populate modal content
        $('#modalWishText').text(wish.wish);
        $('#modalWisher').text(wish.name || 'Anonymous');
        $('#modalLocation').text(wish.country || '');
        $('#modalTime').text(wish.time || '');
        $('#modalLikes').text(wish.likes || 0);
        $('#modalBlessings').text(wish.blessings || 0);
        $('#modalViews').text(wish.views || 0);
        
        // Update star in modal based on wish state
        let starEmoji = '⭐';
        if (wish.blessed) starEmoji = '🌟';
        else if (wish.liked) starEmoji = '💫';
        $('#modalStar').text(starEmoji);
        
        // Update button states
        const $likeBtn = $('#likeBtn');
        const $blessBtn = $('#blessBtn');
        
        if (wish.liked) {
            $likeBtn.addClass('liked');
            $likeBtn.find('span:last').text('Liked');
        } else {
            $likeBtn.removeClass('liked');
            $likeBtn.find('span:last').text('Like');
        }
        
        if (wish.blessed) {
            $blessBtn.addClass('blessed');
            $blessBtn.find('span:last').text('Blessed');
        } else {
            $blessBtn.removeClass('blessed');
            $blessBtn.find('span:last').text('Bless');
        }
        
        // Show modal with animation
        $('#wishModalBackdrop').removeClass('hidden');
        $('#wishDetailModal').addClass('show');
        
        // Track view in database
        $.post(happybirthday_ajax.ajax_url, {
            action: 'track_wish_view',
            wish_id: wish.id,
            nonce: happybirthday_ajax.nonce
        });
        
        // Track view in analytics
        trackWishInteraction('view', wish);
        
        // Create divine light effect
        createDivineLight();
        
        // Play modal sound
        playModalSound();
    }
    
    // Close wish detail modal
    window.closeWishDetail = function() {
        $('#wishDetailModal').removeClass('show');
        setTimeout(() => {
            $('#wishModalBackdrop').addClass('hidden');
        }, 400);
        
        currentWish = null;
        currentStar = null;
    };
    
    // Like wish function
    $('#likeBtn').on('click', function() {
        if (!currentWish) return;
        
        const $btn = $(this);
        const isLiked = $btn.hasClass('liked');
        
        if (isLiked) {
            // Unlike
            currentWish.likes = Math.max(0, (currentWish.likes || 0) - 1);
            currentWish.liked = false;
            $btn.removeClass('liked');
            $btn.find('span:last').text('Like');
            
            if (currentStar) {
                currentStar.removeClass('liked');
            }
        } else {
            // Like
            currentWish.likes = (currentWish.likes || 0) + 1;
            currentWish.liked = true;
            $btn.addClass('liked');
            $btn.find('span:last').text('Liked');
            
            if (currentStar) {
                currentStar.addClass('liked');
            }
            
            // Create heart particles
            createHeartParticles();
            playLikeSound();
        }
        
        // Update display
        $('#modalLikes').text(currentWish.likes);
        
        // Save to database
        $.post(happybirthday_ajax.ajax_url, {
            action: 'wish_interaction',
            wish_id: currentWish.id,
            action: isLiked ? 'unlike' : 'like',
            nonce: happybirthday_ajax.nonce
        }).done(function(response) {
            if (response.success) {
                // Update all counters with server data
                currentWish.likes = response.data.likes;
                currentWish.blessings = response.data.blessings;
                currentWish.views = response.data.views;
                
                $('#modalLikes').text(currentWish.likes);
                $('#modalBlessings').text(currentWish.blessings);
                $('#modalViews').text(currentWish.views);
                
                // Update wall stats
                updateWallStatsFromServer();
            }
        });
        
        // Track interaction in analytics
        trackWishInteraction(isLiked ? 'unlike' : 'like', currentWish);
    });
    
    // Bless wish function
    $('#blessBtn').on('click', function() {
        if (!currentWish) return;
        
        const $btn = $(this);
        const isBlessed = $btn.hasClass('blessed');
        
        if (isBlessed) {
            // Remove blessing
            currentWish.blessings = Math.max(0, (currentWish.blessings || 0) - 1);
            currentWish.blessed = false;
            $btn.removeClass('blessed');
            $btn.find('span:last').text('Bless');
            
            if (currentStar) {
                currentStar.removeClass('blessed');
            }
        } else {
            // Bless
            currentWish.blessings = (currentWish.blessings || 0) + 1;
            currentWish.blessed = true;
            $btn.addClass('blessed');
            $btn.find('span:last').text('Blessed');
            
            if (currentStar) {
                currentStar.addClass('blessed');
            }
            
            // Create blessing particles
            createBlessingParticles();
            playBlessSound();
        }
        
        // Update display
        $('#modalBlessings').text(currentWish.blessings);
        
        // Save to database
        $.post(happybirthday_ajax.ajax_url, {
            action: 'wish_interaction',
            wish_id: currentWish.id,
            action: isBlessed ? 'unbless' : 'bless',
            nonce: happybirthday_ajax.nonce
        }).done(function(response) {
            if (response.success) {
                // Update all counters with server data
                currentWish.likes = response.data.likes;
                currentWish.blessings = response.data.blessings;
                currentWish.views = response.data.views;
                
                $('#modalLikes').text(currentWish.likes);
                $('#modalBlessings').text(currentWish.blessings);
                $('#modalViews').text(currentWish.views);
                
                // Update wall stats
                updateWallStatsFromServer();
            }
        });
        
        // Track interaction in analytics
        trackWishInteraction(isBlessed ? 'unbless' : 'bless', currentWish);
    });
    
    // Create heart particles for like
    function createHeartParticles() {
        const hearts = ['💖', '💕', '💗', '💓', '💝'];
        
        for (let i = 0; i < 8; i++) {
            setTimeout(() => {
                const heart = hearts[Math.floor(Math.random() * hearts.length)];
                const $heart = $(`<div class="heart-particle">${heart}</div>`);
                
                $heart.css({
                    position: 'fixed',
                    left: '50%',
                    top: '50%',
                    transform: 'translate(-50%, -50%)',
                    fontSize: '20px',
                    pointerEvents: 'none',
                    zIndex: 10000,
                    animation: `heartExplode${i} 2s ease-out forwards`
                });
                
                $('body').append($heart);
                
                setTimeout(() => $heart.remove(), 2000);
            }, i * 50);
        }
    }
    
    // Create blessing particles
    function createBlessingParticles() {
        const blessings = ['🙏', '✨', '🌟', '💫', '⭐'];
        
        for (let i = 0; i < 12; i++) {
            setTimeout(() => {
                const blessing = blessings[Math.floor(Math.random() * blessings.length)];
                const $blessing = $(`<div class="blessing-particle">${blessing}</div>`);
                
                $blessing.css({
                    position: 'fixed',
                    left: Math.random() * window.innerWidth + 'px',
                    top: window.innerHeight + 'px',
                    fontSize: '16px',
                    pointerEvents: 'none',
                    zIndex: 10000,
                    animation: 'blessingRise 3s ease-out forwards'
                });
                
                $('body').append($blessing);
                
                setTimeout(() => $blessing.remove(), 3000);
            }, i * 100);
        }
    }
    
    // Create divine light effect
    function createDivineLight() {
        const $light = $('#divineLight');
        $light.css({
            '--x': Math.random() * 100 + '%',
            '--y': Math.random() * 100 + '%'
        });
    }
    
    // Track wish interactions
    function trackWishInteraction(action, wish) {
        trackEvent('wish_interaction', {
            action: action,
            wish_id: wish.id || 'unknown',
            wish_text_length: wish.wish ? wish.wish.length : 0,
            has_name: !!wish.name,
            timestamp: new Date().toISOString()
        });
    }
    
    // Save wish interaction to localStorage
    function saveWishInteraction(wish) {
        const interactions = JSON.parse(localStorage.getItem('wish_interactions') || '{}');
        interactions[wish.id || wish.wish] = {
            liked: wish.liked,
            blessed: wish.blessed,
            likes: wish.likes,
            blessings: wish.blessings
        };
        localStorage.setItem('wish_interactions', JSON.stringify(interactions));
    }
    
    // Load wish interactions from localStorage
    function loadWishInteractions() {
        return JSON.parse(localStorage.getItem('wish_interactions') || '{}');
    }
    
    // Sound effects (using Web Audio API)
    function playModalSound() {
        playTone(440, 0.1, 0.1); // A note
    }
    
    function playLikeSound() {
        playTone(523, 0.1, 0.15); // C note
        setTimeout(() => playTone(659, 0.1, 0.15), 100); // E note
    }
    
    function playBlessSound() {
        playTone(523, 0.1, 0.2); // C note
        setTimeout(() => playTone(659, 0.1, 0.2), 100); // E note
        setTimeout(() => playTone(784, 0.1, 0.2), 200); // G note
    }
    
    // Global audio context - initialized on first user interaction
    let audioContext = null;
    let audioInitialized = false;
    let userHasInteracted = false;

    function initAudioContext() {
        if (!audioContext && !audioInitialized) {
            try {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
                audioInitialized = true;
                console.log('Audio context initialized');
            } catch (e) {
                console.log('Audio not supported:', e);
                audioInitialized = true; // Prevent further attempts
            }
        }
        return audioContext;
    }
    
    function playTone(frequency, duration, volume = 0.1) {
        // Only play sound after user interaction
        if (!userHasInteracted) {
            console.log('Audio blocked: no user interaction yet');
            return;
        }

        try {
            const ctx = initAudioContext();
            if (!ctx) return;

            // Resume context if suspended (required by browser policy)
            if (ctx.state === 'suspended') {
                ctx.resume().then(() => {
                    playToneInternal(ctx, frequency, duration, volume);
                }).catch(e => {
                    console.log('Could not resume audio context:', e);
                });
            } else {
                playToneInternal(ctx, frequency, duration, volume);
            }
        } catch (e) {
            // Fallback for browsers that don't support Web Audio API
            console.log('Audio not supported:', e);
        }
    }

    function playToneInternal(ctx, frequency, duration, volume) {
        try {
            const oscillator = ctx.createOscillator();
            const gainNode = ctx.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(ctx.destination);
            
            oscillator.frequency.setValueAtTime(frequency, ctx.currentTime);
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0, ctx.currentTime);
            gainNode.gain.linearRampToValueAtTime(volume, ctx.currentTime + 0.01);
            gainNode.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + duration);
            
            oscillator.start(ctx.currentTime);
            oscillator.stop(ctx.currentTime + duration);
        } catch (e) {
            console.log('Error playing tone:', e);
        }
    }
    
    // Sound effects function
    function playSound(type) {
        try {
            switch(type) {
                case 'hover':
                    playTone(440, 0.1, 0.05); // A note, soft
                    break;
                case 'open':
                    playTone(523, 0.15, 0.1); // C note
                    setTimeout(() => playTone(659, 0.15, 0.1), 100); // E note
                    break;
                case 'success':
                    playTone(523, 0.1, 0.15); // C note
                    setTimeout(() => playTone(659, 0.1, 0.15), 100); // E note
                    setTimeout(() => playTone(784, 0.1, 0.15), 200); // G note
                    break;
                case 'click':
                    playTone(660, 0.1, 0.08); // E note
                    break;
                default:
                    playTone(440, 0.1, 0.05); // Default A note
            }
        } catch (e) {
            // Silently fail if sound playing fails
            console.log('Sound playback failed:', e);
        }
    }
    
    // Add dynamic CSS for particle animations
    const particleStyles = `
        @keyframes heartExplode0 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(-30px, -80px) scale(1) rotate(360deg); opacity: 0; } }
        @keyframes heartExplode1 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(30px, -70px) scale(1) rotate(-360deg); opacity: 0; } }
        @keyframes heartExplode2 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(-60px, -40px) scale(1) rotate(180deg); opacity: 0; } }
        @keyframes heartExplode3 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(60px, -50px) scale(1) rotate(-180deg); opacity: 0; } }
        @keyframes heartExplode4 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(-80px, -20px) scale(1) rotate(90deg); opacity: 0; } }
        @keyframes heartExplode5 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(80px, -30px) scale(1) rotate(-90deg); opacity: 0; } }
        @keyframes heartExplode6 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(-40px, -90px) scale(1) rotate(270deg); opacity: 0; } }
        @keyframes heartExplode7 { 0% { transform: translate(-50%, -50%) scale(0); } 100% { transform: translate(40px, -85px) scale(1) rotate(-270deg); opacity: 0; } }
        
        @keyframes starTrailFade {
            0% { opacity: 1; transform: scale(1); }
            100% { opacity: 0; transform: scale(0.3) translateY(-20px); }
        }
    `;
    
    $('<style>').text(particleStyles).appendTo('head');
    
    // Initialize wish interactions on load
    const savedInteractions = loadWishInteractions();
    
    // ================================
    // Celebrity Birthday Functions
    // ================================
    
    let currentCelebrity = null;
    let celebrityInteractions = {};
    
    // Load today's celebrities
    function loadTodayCelebrities() {
        $.post(happybirthday_ajax.ajax_url, {
            action: 'get_today_celebrities',
            nonce: happybirthday_ajax.nonce
        }).done(function(response) {
            if (response.success) {
                renderCelebrities(response.data);
            } else {
                $('#celebrityLoading').html('<div class="text-center text-muted">No birthday stars today</div>');
            }
        }).fail(function() {
            $('#celebrityLoading').html('<div class="text-center text-muted">Failed to load celebrities</div>');
        });
    }
    
    // Render celebrities as floating cards
    function renderCelebrities(celebrities) {
        const $constellation = $('#celebrityConstellation');
        $('#celebrityLoading').hide();
        
        if (celebrities.length === 0) {
            $constellation.html('<div class="absolute inset-0 flex items-center justify-center text-muted">No birthday stars today ✨</div>');
            return;
        }
        
        // Create celebrity cards
        celebrities.forEach((celebrity, index) => {
            setTimeout(() => {
                createCelebrityCard(celebrity, index);
            }, index * 300);
        });
        
        // Update stats
        updateCelebrityStats(celebrities);
    }
    
    // Create a celebrity card
    function createCelebrityCard(celebrity, index) {
        const $constellation = $('#celebrityConstellation');
        if (!$constellation.length) return;
        
        const constellationWidth = $constellation.width() || 800;
        const constellationHeight = $constellation.height() || 600;
        
        // Random position avoiding edges
        const x = 80 + Math.random() * (constellationWidth - 160);
        const y = 80 + Math.random() * (constellationHeight - 160);
        
        // Random animation properties
        const floatDuration = 8 + Math.random() * 8;
        const floatDelay = Math.random() * 3;
        
        // Create avatar emoji based on profession
        const avatarEmojis = {
            '演员': '🎭', '歌手': '🎤', '音乐家': '🎵', '画家': '🎨', '作家': '📚',
            '科学家': '🔬', '物理学家': '⚛️', '政治家': '🏛️', '企业家': '💼',
            '时装设计师': '👗', '慈善家': '❤️', '动画师': '🎬', '民权领袖': '✊',
            '剧作家': '📝', '诗人': '📜'
        };
        const avatar = avatarEmojis[celebrity.profession] || '⭐';
        
        const $card = $(`
            <div class="celebrity-card ${celebrity.is_featured ? 'featured' : ''}" data-celebrity-index="${index}">
                <div class="celebrity-content">
                    <div class="celebrity-avatar">
                        ${celebrity.avatar_url ? `<img src="${celebrity.avatar_url}" alt="${celebrity.name}">` : avatar}
                    </div>
                    <div class="celebrity-name">${celebrity.name}</div>
                    <div class="celebrity-profession">${celebrity.profession}</div>
                    <div class="celebrity-age">
                        <span>${celebrity.zodiac_emoji}</span>
                        <span>${celebrity.is_alive ? celebrity.age + '岁' : celebrity.birth_year + '-' + (celebrity.death_year || '')}</span>
                    </div>
                </div>
            </div>
        `);
        
        // Set CSS custom properties for animations
        $card.css({
            '--float-duration': floatDuration + 's',
            '--float-delay': floatDelay + 's',
            left: x + 'px',
            top: y + 'px'
        });
        
        // Store celebrity data
        $card.data('celebrity', celebrity);
        
        // Add click handler
        $card.on('click', function() {
            openCelebrityDetail(celebrity, $(this));
        });
        
        // Add hover effects
        $card.on('mouseenter', function() {
            createCelebrityTrail($(this));
            playSound('hover');
        });
        
        // Animate card appearance
        $card.css({
            opacity: 0,
            transform: 'scale(0)'
        });
        
        $constellation.append($card);
        
        // Animate in
        setTimeout(() => {
            $card.animate({
                opacity: 1
            }, 1000).css({
                transform: 'scale(1)',
                transition: 'transform 1s cubic-bezier(0.25, 0.46, 0.45, 0.94)'
            });
        }, 100);
    }
    
    // Create celebrity trail effect
    function createCelebrityTrail($card) {
        if (!$card || !$card.length) return;
        
        const cardPosition = $card.position();
        if (!cardPosition) return;
        
        for (let i = 0; i < 3; i++) {
            setTimeout(() => {
                const $trail = $('<div class="celebrity-trail">✨</div>');
                $trail.css({
                    position: 'absolute',
                    left: cardPosition.left + $card.width()/2 + Math.random() * 30 - 15 + 'px',
                    top: cardPosition.top + $card.height()/2 + Math.random() * 30 - 15 + 'px',
                    fontSize: '16px',
                    pointerEvents: 'none',
                    zIndex: 5,
                    color: '#FFD700',
                    animation: 'starTrailFade 2s ease-out forwards'
                });
                
                const $constellation = $('#celebrityConstellation');
                if ($constellation.length) {
                    $constellation.append($trail);
                }
                
                setTimeout(() => $trail.remove(), 2000);
            }, i * 150);
        }
    }
    
    // Open celebrity detail modal
    function openCelebrityDetail(celebrity, $card) {
        currentCelebrity = celebrity;
        
        // Populate modal content
        $('#modalCelebrityName').text(celebrity.name);
        $('#modalCelebrityProfession').text(celebrity.profession);
        $('#modalCelebrityAge').text(celebrity.age);
        $('#modalCelebrityNationality').text(celebrity.nationality);
        $('#modalCelebrityBirthYear').text(celebrity.birth_year);
        $('#modalCelebrityZodiac').text(celebrity.zodiac_emoji);
        $('#modalCelebrityDescription').text(celebrity.description);
        $('#modalCelebrityAchievements').text(celebrity.achievements);
        $('#modalCelebrityBlessings').text(celebrity.blessing_count);
        
        // Set avatar
        const avatarEmojis = {
            '演员': '🎭', '歌手': '🎤', '音乐家': '🎵', '画家': '🎨', '作家': '📚',
            '科学家': '🔬', '物理学家': '⚛️', '政治家': '🏛️', '企业家': '💼',
            '时装设计师': '👗', '慈善家': '❤️', '动画师': '🎬', '民权领袖': '✊',
            '剧作家': '📝', '诗人': '📜'
        };
        const avatar = avatarEmojis[celebrity.profession] || '🌟';
        $('#modalCelebrityAvatar').html(celebrity.avatar_url ? 
            `<img src="${celebrity.avatar_url}" alt="${celebrity.name}" style="width:96px;height:96px;border-radius:50%;object-fit:cover;">` : 
            avatar
        );
        
        // Check if already blessed today
        const today = new Date().toDateString();
        const blessKey = `celebrity_${celebrity.id}_${today}`;
        const hasBlessed = localStorage.getItem(blessKey) === 'true';
        
        const $blessBtn = $('#celebrityBlessBtn');
        if (hasBlessed) {
            $blessBtn.addClass('blessed').find('span:last').text('已送出祝福 ✨');
        } else {
            $blessBtn.removeClass('blessed').find('span:last').text('送出生日祝福');
        }
        
        // Show modal
        $('#celebrityDetailModal').fadeIn(300);
        $('#celebrityModalBackdrop').removeClass('hidden');
        $('body').css('overflow', 'hidden');
        
        // Add sparkle effect to the clicked card
        if ($card) {
            createCelebritySparkles($card);
        }
        
        // Track analytics
        trackEvent('celebrity_view', {
            celebrity_id: celebrity.id,
            celebrity_name: celebrity.name
        });
        
        // Play sound
        playSound('open');
    }
    
    // Close celebrity detail modal
    function closeCelebrityDetail() {
        $('#celebrityDetailModal').fadeOut(300);
        $('#celebrityModalBackdrop').addClass('hidden');
        $('body').css('overflow', 'auto');
        currentCelebrity = null;
    }
    
    // Create sparkle effect for celebrity card
    function createCelebritySparkles($card) {
        const cardOffset = $card.offset();
        const sparkles = ['✨', '🌟', '💫', '⭐'];
        
        for (let i = 0; i < 8; i++) {
            setTimeout(() => {
                const $sparkle = $('<div class="celebrity-sparkle"></div>');
                const sparkle = sparkles[Math.floor(Math.random() * sparkles.length)];
                
                $sparkle.css({
                    position: 'fixed',
                    left: cardOffset.left + $card.width()/2 + 'px',
                    top: cardOffset.top + $card.height()/2 + 'px',
                    fontSize: '20px',
                    pointerEvents: 'none',
                    zIndex: 1000,
                    animation: `sparkleFloat 2s ease-out forwards`,
                    transform: `translate(-50%, -50%) rotate(${Math.random() * 360}deg)`
                }).text(sparkle);
                
                $('body').append($sparkle);
                
                setTimeout(() => $sparkle.remove(), 2000);
            }, i * 100);
        }
    }
    
    // Handle celebrity blessing
    $('#celebrityBlessBtn').on('click', function() {
        if (!currentCelebrity) return;
        
        const $btn = $(this);
        const hasBlessed = $btn.hasClass('blessed');
        
        if (hasBlessed) {
            return; // Already blessed
        }
        
        // Send blessing to server
        $.post(happybirthday_ajax.ajax_url, {
            action: 'bless_celebrity',
            celebrity_id: currentCelebrity.id,
            nonce: happybirthday_ajax.nonce
        }).done(function(response) {
            if (response.success) {
                // Update UI
                $btn.addClass('blessed').find('span:last').text('已送出祝福 ✨');
                $('#modalCelebrityBlessings').text(response.data.blessing_count);
                
                // Save to localStorage
                const today = new Date().toDateString();
                const blessKey = `celebrity_${currentCelebrity.id}_${today}`;
                localStorage.setItem(blessKey, 'true');
                
                // Create blessing particles
                createBlessingParticles();
                
                // Play success sound
                playSound('success');
                
                // Update stats
                updateCelebrityStatsFromServer();
                
                // Track analytics
                trackEvent('celebrity_blessing', {
                    celebrity_id: currentCelebrity.id,
                    celebrity_name: currentCelebrity.name
                });
            } else {
                alert(response.data || 'Already blessed today');
            }
        }).fail(function() {
            alert('Failed to send blessing');
        });
    });
    
    // Create blessing particles
    function createBlessingParticles() {
        const particles = ['🙏', '✨', '💫', '🌟', '💖'];
        const $btn = $('#celebrityBlessBtn');
        const btnOffset = $btn.offset();
        
        for (let i = 0; i < 12; i++) {
            setTimeout(() => {
                const $particle = $('<div class="blessing-particle"></div>');
                const particle = particles[Math.floor(Math.random() * particles.length)];
                
                $particle.css({
                    position: 'fixed',
                    left: btnOffset.left + $btn.width()/2 + 'px',
                    top: btnOffset.top + $btn.height()/2 + 'px',
                    fontSize: '24px',
                    pointerEvents: 'none',
                    zIndex: 1001,
                    transform: `translate(-50%, -50%) rotate(${Math.random() * 360}deg)`
                }).text(particle);
                
                $('body').append($particle);
                
                setTimeout(() => $particle.remove(), 2000);
            }, i * 80);
        }
    }
    
    // Update celebrity statistics
    function updateCelebrityStats(celebrities) {
        const totalCelebrities = celebrities.length;
        const totalBlessings = celebrities.reduce((sum, celebrity) => sum + (celebrity.blessing_count || 0), 0);
        
        $('#totalCelebrities').text(totalCelebrities);
        $('#totalCelebrityBlessings').text(totalBlessings);
    }
    
    // Update celebrity stats from server
    function updateCelebrityStatsFromServer() {
        $.post(happybirthday_ajax.ajax_url, {
            action: 'get_today_celebrities',
            nonce: happybirthday_ajax.nonce
        }).done(function(response) {
            if (response.success) {
                updateCelebrityStats(response.data);
            }
        });
    }
    
    // Initialize celebrity functionality
    function initializeCelebrityFeatures() {
        // loadTodayCelebrities(); // Disabled celebrity feature
    }
    
    // Safe wrappers to avoid ReferenceError by mapping to existing init functions
    if (typeof window.initializeParticles !== 'function') {
        window.initializeParticles = function() {
            if (typeof initParticleSystem === 'function') {
                try { initParticleSystem(); } catch (e) {}
            }
        };
    }
    if (typeof window.initializeParallax !== 'function') {
        window.initializeParallax = function() {
            if (typeof initParallaxEffects === 'function') {
                try { initParallaxEffects(); } catch (e) {}
            }
        };
    }
    if (typeof window.initializeAdvancedInteractions !== 'function') {
        window.initializeAdvancedInteractions = function() {
            if (typeof initAdvancedInteractions === 'function') {
                try { initAdvancedInteractions(); } catch (e) {}
            }
        };
    }
    if (typeof window.initializeSloganTracking !== 'function') {
        window.initializeSloganTracking = function() {
            // No-op if a specific tracker is not defined; keep compatible
            if (typeof startSloganTracking === 'function') {
                try { startSloganTracking(); } catch (e) {}
            }
        };
    }
    if (typeof window.initializeSound !== 'function') {
        window.initializeSound = function() {
            // Setup audio context initialization on first user interaction
            const initOnFirstInteraction = () => {
                userHasInteracted = true;
                initAudioContext();
                console.log('User interaction detected, audio enabled');
                
                // Remove listeners after first interaction
                document.removeEventListener('click', initOnFirstInteraction);
                document.removeEventListener('touchstart', initOnFirstInteraction);
                document.removeEventListener('keydown', initOnFirstInteraction);
            };

            // Add listeners for user interactions
            document.addEventListener('click', initOnFirstInteraction);
            document.addEventListener('touchstart', initOnFirstInteraction);
            document.addEventListener('keydown', initOnFirstInteraction);
            
            console.log('Audio initialization listeners added - waiting for user interaction');
        };
    }
    
    // Initialize everything when document is ready
    $(document).ready(function() {
        initializeParticles();
        initializeParallax();
        initializeAdvancedInteractions();
        initializeSloganTracking();
        // loadWishes(); // replaced by unified sky
        // initializeCelebrityFeatures(); // replaced by unified sky
        loadUnifiedSky();
        
        // Initialize sound
        initializeSound();
        
        // Initialize wish modal functionality
        initializeWishModal();
        
        // Initialize form optimization
        initOptimizedForm();
        
        // Initialize mobile optimization
        initMobileOptimizations();
        
        // Initialize hero enhancements
        initHeroEnhancements();
    });

    // ================================
    // 首屏增强功能
    // ================================
    
    function initHeroEnhancements() {
        // 实时活动模拟
        simulateLiveActivity();
        
        // CTA按钮增强效果
        enhanceCTAButton();
        
        // 动态计数器更新
        animateWisherCount();
        
        // 视差滚动效果
        initHeroParallax();
        
        // 鼠标跟踪效果
        initMouseTracking();
        
        // 大师级增强效果
        initMasterpieceEffects();
        
        // 移动端优化
        initMobileEnhancements();
        
        // AJAX连接测试
        testAjaxConnection();
        
        // 大师级交互体验
        initMasterInteractions();
    }
    
    function initMasterpieceEffects() {
        // 鼠标跟踪动态背景
        $(document).on('mousemove', function(e) {
            const mouseX = (e.clientX / window.innerWidth * 100);
            const mouseY = (e.clientY / window.innerHeight * 100);
            
            $('.hero-bg-dynamic').css({
                '--mouse-x': mouseX + '%',
                '--mouse-y': mouseY + '%'
            });
        });
        
        // 标题词汇动态效果
        $('.title-word').each(function(index) {
            $(this).on('mouseenter', function() {
                $(this).css({
                    'animation-play-state': 'paused',
                    'transform': 'translateY(-10px) scale(1.05)',
                    'text-shadow': '0 0 20px rgba(255, 215, 0, 0.8)'
                });
            }).on('mouseleave', function() {
                $(this).css({
                    'animation-play-state': 'running',
                    'transform': '',
                    'text-shadow': ''
                });
            });
        });
        
        // 信任卡片交互增强
        $('.trust-card').on('mouseenter', function() {
            $(this).find('.trust-icon').css({
                'transform': 'rotate(360deg) scale(1.2)',
                'transition': 'transform 0.6s ease'
            });
        }).on('mouseleave', function() {
            $(this).find('.trust-icon').css({
                'transform': 'rotate(0deg) scale(1)',
                'transition': 'transform 0.6s ease'
            });
        });
        
        // 动态计数器增强
        enhanceEpicCounter();
    }
    
    function enhanceEpicCounter() {
        let currentCount = 0;
        const targetCount = Math.floor(Math.random() * 2000) + 1000; // 1000-3000随机数
        
        const countUp = () => {
            if (currentCount < targetCount) {
                const increment = Math.ceil((targetCount - currentCount) / 30);
                currentCount += increment;
                
                const formattedCount = currentCount.toLocaleString();
                $('#wishCountEpic, #wishCount').text(formattedCount);
                
                // 添加数字变化效果
                $('#wishCountEpic').css({
                    'transform': 'scale(1.1)',
                    'transition': 'transform 0.1s ease'
                });
                
                setTimeout(() => {
                    $('#wishCountEpic').css('transform', 'scale(1)');
                }, 100);
                
                setTimeout(countUp, 80);
            }
        };
        
        setTimeout(countUp, 1500); // 延迟1.5秒开始动画
    }
    
    function initMobileEnhancements() {
        // 检测移动设备
        const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        const isTouch = 'ontouchstart' in window;
        
        if (isMobile || isTouch) {
            console.log('📱 Mobile device detected, applying mobile enhancements');
            
            // 移动端按钮增强
            $('.cta-button-epic').css({
                'min-height': '60px',
                'font-size': '1.2rem',
                'padding': '20px 32px'
            });
            
            // 触摸反馈
            $('.cta-button-epic, .trust-card').on('touchstart', function() {
                $(this).addClass('touch-feedback');
            }).on('touchend', function() {
                setTimeout(() => {
                    $(this).removeClass('touch-feedback');
                }, 150);
            });
            
            // 防止双击缩放
            $('.cta-button-epic').css('touch-action', 'manipulation');
            
            // 简化动画（移动端性能优化）
            if (window.innerWidth <= 768) {
                $('.hero-orb, .ambient-light, .network-node').css({
                    'animation-duration': '20s',
                    'animation-timing-function': 'linear'
                });
                
                // 减少粒子效果
                $('.hero-bg-particles').css('opacity', '0.5');
            }
            
            // 移动端视口修复
            const viewport = document.querySelector('meta[name=viewport]');
            if (viewport) {
                viewport.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no');
            }
        }
        
        // 屏幕方向变化处理
        window.addEventListener('orientationchange', function() {
            setTimeout(() => {
                // 重新计算尺寸
                if (typeof initHeroParallax === 'function') {
                    initHeroParallax();
                }
            }, 500);
        });
        
        // 添加触摸反馈CSS
        if (!document.getElementById('mobile-touch-styles')) {
            const touchStyles = document.createElement('style');
            touchStyles.id = 'mobile-touch-styles';
            touchStyles.innerHTML = `
                .touch-feedback {
                    transform: scale(0.98) !important;
                    opacity: 0.8 !important;
                    transition: all 0.1s ease !important;
                }
                
                @media (max-width: 768px) {
                    .hero-content-container {
                        padding: 0 16px;
                    }
                    
                    .hero-title-epic {
                        text-align: center;
                        word-break: break-word;
                    }
                    
                    .cta-button-epic {
                        width: 100% !important;
                        max-width: 320px !important;
                        margin: 0 auto !important;
                        display: flex !important;
                        align-items: center !important;
                        justify-content: center !important;
                    }
                }
            `;
            document.head.appendChild(touchStyles);
        }
    }
    
    function testAjaxConnection() {
        // 延迟测试，确保页面加载完成
        setTimeout(() => {
            console.log('🔧 Testing AJAX connection...');
            
            if (typeof happybirthday_ajax === 'undefined') {
                console.error('❌ happybirthday_ajax not defined');
                return;
            }
            
            $.ajax({
                url: happybirthday_ajax.ajax_url,
                method: 'POST',
                data: {
                    action: 'test_ajax',
                    nonce: happybirthday_ajax.nonce
                },
                timeout: 5000,
                success: function(response) {
                    console.log('✅ AJAX test successful:', response);
                },
                error: function(xhr, status, error) {
                    console.error('❌ AJAX test failed:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        responseText: xhr.responseText,
                        error: error
                    });
                }
            });
        }, 2000);
    }
    
    // ================================
    // 世界级大师交互体验系统
    // ================================
    
    function initMasterInteractions() {
        console.log("🎭 Initializing Master-Level Interactions");
        
        // 3D鼠标跟踪
        init3DMouseTracking();
        
        // 高级粒子交互
        initAdvancedParticleInteraction();
        
        // 沉浸式音效系统
        initImmersiveAudio();
        
        // 情感化反馈
        initEmotionalFeedback();
        
        // 视差深度效果
        initParallaxDepth();
    }
    
    // 3D鼠标跟踪
    function init3DMouseTracking() {
        let mouseX = 0, mouseY = 0;
        let targetX = 0, targetY = 0;
        
        $(document).on("mousemove", function(e) {
            mouseX = (e.clientX / window.innerWidth) * 2 - 1;
            mouseY = (e.clientY / window.innerHeight) * 2 - 1;
            
            // 3D变换应用
            $(".icon-sacred-container").css({
                "transform": `rotateY(${mouseX * 15}deg) rotateX(${mouseY * -10}deg) translateZ(20px)`
            });
            
            $(".hero-title-epic").css({
                "transform": `perspective(1000px) rotateY(${mouseX * 5}deg) rotateX(${mouseY * -3}deg)`
            });
            
            // 光束跟随
            $(".light-beam").each(function(index) {
                const offset = (index - 2) * 0.1;
                $(this).css({
                    "transform": `translateX(${mouseX * 20 + offset * 50}px) rotateZ(${mouseX * 10}deg)`
                });
            });
        });
        
        // 平滑动画
        function animate3D() {
            targetX += (mouseX - targetX) * 0.05;
            targetY += (mouseY - targetY) * 0.05;
            
            $(".cta-button-epic").css({
                "transform": `perspective(1000px) rotateY(${targetX * 8}deg) rotateX(${targetY * -5}deg) translateZ(10px)`
            });
            
            requestAnimationFrame(animate3D);
        }
        animate3D();
    }
    
    // 高级粒子交互
    function initAdvancedParticleInteraction() {
        // 鼠标磁场效应
        $(document).on("mousemove", function(e) {
            const mouseX = e.clientX;
            const mouseY = e.clientY;
            
            $(".storm-particle").each(function() {
                const $particle = $(this);
                const rect = this.getBoundingClientRect();
                const particleX = rect.left + rect.width / 2;
                const particleY = rect.top + rect.height / 2;
                
                const distance = Math.sqrt(
                    Math.pow(mouseX - particleX, 2) + Math.pow(mouseY - particleY, 2)
                );
                
                if (distance < 150) {
                    const force = (150 - distance) / 150;
                    const angle = Math.atan2(mouseY - particleY, mouseX - particleX);
                    
                    $particle.css({
                        "transform": `translate(${Math.cos(angle) * force * 20}px, ${Math.sin(angle) * force * 20}px) scale(${1 + force * 0.5})`,
                        "opacity": 1 + force * 0.5
                    });
                } else {
                    $particle.css({
                        "transform": "translate(0px, 0px) scale(1)",
                        "opacity": ""
                    });
                }
            });
        });
    }
    
    // 沉浸式音效系统
    function initImmersiveAudio() {
        // 创建空间音效
        function createSpatialTone(frequency, x, y) {
            if (!userHasInteracted) return;
            
            try {
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                oscillator.frequency.setValueAtTime(frequency, audioContext.currentTime);
                gainNode.gain.setValueAtTime(0.05, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.001, audioContext.currentTime + 0.3);
                
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.3);
            } catch (e) {
                console.log('Audio context not available:', e);
            }
        }
        
        // 交互音效
        $(".cta-button-epic").on("mouseenter", function() {
            createSpatialTone(440, 0, 0);
        });
        
        $(".title-word").on("mouseenter", function() {
            const index = $(this).index();
            createSpatialTone(220 + index * 55, (index - 2) * 0.5, 0.5);
        });
    }
    
    // 情感化反馈
    function initEmotionalFeedback() {
        // 心跳效果
        function createHeartbeat() {
            $(".sacred-candle-enhanced").addClass("heartbeat-pulse");
            setTimeout(() => {
                $(".sacred-candle-enhanced").removeClass("heartbeat-pulse");
            }, 600);
        }
        
        // 定期心跳
        setInterval(createHeartbeat, 4000);
        
        // 交互反馈
        $(".cta-button-epic").on("click", function() {
            // 创建涟漪效果
            const $ripple = $("<div class='emotional-ripple'></div>");
            $(this).append($ripple);
            
            setTimeout(() => {
                $ripple.remove();
            }, 1000);
            
            // 全屏闪光
            $("body").addClass("emotional-flash");
            setTimeout(() => {
                $("body").removeClass("emotional-flash");
            }, 200);
        });
    }
    
    // 视差深度效果
    function initParallaxDepth() {
        $(window).on("scroll", function() {
            const scrolled = $(window).scrollTop();
            const rate = scrolled * -0.5;
            
            $(".hero-background-layers").css("transform", `translateY(${rate}px)`);
            $(".advanced-lighting-system").css("transform", `translateY(${rate * 0.3}px)`);
            $(".hero-ambient-lights").css("transform", `translateY(${rate * 0.7}px)`);
        });
    }
    
    function simulateLiveActivity() {
        const activities = [
            '有人刚刚许了一个愿望...',
            'Someone just made a wish...',
            '一个新的愿望正在启航...',
            'A new dream is taking flight...',
            '又有人找到了自己的魔法...',
            'Another soul found their magic...',
            '愿望的力量正在聚集...',
            'Wish energy is gathering...'
        ];
        
        let currentIndex = 0;
        const $liveActivity = $('#liveActivity, #liveActivityEpic');
        
        setInterval(() => {
            if ($liveActivity.length) {
                $liveActivity.fadeOut(500, function() {
                    $(this).text(activities[currentIndex]).fadeIn(500);
                    currentIndex = (currentIndex + 1) % activities.length;
                });
            }
        }, 4000);
    }
    
    function enhanceCTAButton() {
        const $ctaBtn = $('#makeWishBtn, .cta-button-epic');
        
        if ($ctaBtn.length) {
            // 鼠标进入效果
            $ctaBtn.on('mouseenter', function() {
                $(this).addClass('cta-hover-enhanced');
                
                // 创建粒子爆发效果
                createCTAParticles($(this));
                
                // 播放音效
                if (typeof playSound === 'function') {
                    playSound('hover');
                }
            });
            
            $ctaBtn.on('mouseleave', function() {
                $(this).removeClass('cta-hover-enhanced');
            });
            
            // 点击效果增强
            $ctaBtn.on('click', function(e) {
                // 创建点击波纹效果
                createClickRipple($(this), e);
                
                // 增强的音效
                if (typeof playSound === 'function') {
                    playSound('open');
                }
            });
        }
    }
    
    function createCTAParticles($button) {
        const buttonPos = $button.offset();
        const buttonWidth = $button.outerWidth();
        const buttonHeight = $button.outerHeight();
        
        for (let i = 0; i < 8; i++) {
            const $particle = $('<div class="cta-particle">✨</div>');
            
            $particle.css({
                position: 'fixed',
                left: buttonPos.left + Math.random() * buttonWidth + 'px',
                top: buttonPos.top + Math.random() * buttonHeight + 'px',
                fontSize: '12px',
                color: '#ffd700',
                pointerEvents: 'none',
                zIndex: 10000,
                animation: `ctaParticleFloat 2s ease-out forwards`
            });
            
            $('body').append($particle);
            
            setTimeout(() => $particle.remove(), 2000);
        }
    }
    
    function createClickRipple($button, event) {
        const $ripple = $('<div class="click-ripple"></div>');
        const buttonPos = $button.offset();
        const x = event.pageX - buttonPos.left;
        const y = event.pageY - buttonPos.top;
        
        $ripple.css({
            position: 'absolute',
            left: x + 'px',
            top: y + 'px',
            width: '0px',
            height: '0px',
            background: 'rgba(255, 255, 255, 0.6)',
            borderRadius: '50%',
            transform: 'translate(-50%, -50%)',
            animation: 'rippleExpand 0.6s ease-out forwards'
        });
        
        $button.css('position', 'relative').append($ripple);
        
        setTimeout(() => $ripple.remove(), 600);
    }
    
    function animateWisherCount() {
        // 动态更新许愿者数量
        let currentCount = 0;
        const targetCount = Math.floor(Math.random() * 1000) + 500; // 500-1500随机数
        
        const countUp = () => {
            if (currentCount < targetCount) {
                currentCount += Math.ceil((targetCount - currentCount) / 20);
                $('#wishCount').text(currentCount.toLocaleString());
                setTimeout(countUp, 50);
            }
        };
        
        setTimeout(countUp, 1000); // 延迟1秒开始动画
    }
    
    function initHeroParallax() {
        $(window).on('scroll', function() {
            const scrollTop = $(this).scrollTop();
            const windowHeight = $(this).height();
            const scrollPercent = Math.min(scrollTop / windowHeight, 1);
            
            // 背景视差
            $('.hero-bg-gradient').css({
                'transform': `translateY(${scrollPercent * 50}px) scale(${1 + scrollPercent * 0.1})`
            });
            
            // 粒子视差
            $('.hero-orb-1').css('transform', `translateY(${scrollPercent * 30}px)`);
            $('.hero-orb-2').css('transform', `translateY(${scrollPercent * -20}px)`);
            $('.hero-orb-3').css('transform', `translateY(${scrollPercent * 40}px)`);
            
            // 内容渐出
            $('.hero-masterpiece .text-center').css({
                'opacity': 1 - scrollPercent * 0.8,
                'transform': `translateY(${scrollPercent * -30}px)`
            });
        });
    }
    
    function initMouseTracking() {
        let mouseX = 0;
        let mouseY = 0;
        
        $(document).on('mousemove', function(e) {
            mouseX = (e.clientX / window.innerWidth - 0.5) * 2;
            mouseY = (e.clientY / window.innerHeight - 0.5) * 2;
            
            // 光球跟随鼠标轻微移动
            $('.hero-orb-1').css('transform', `translate(${mouseX * 10}px, ${mouseY * 10}px)`);
            $('.hero-orb-2').css('transform', `translate(${mouseX * -5}px, ${mouseY * -5}px)`);
            $('.hero-orb-3').css('transform', `translate(${mouseX * 8}px, ${mouseY * 8}px)`);
            
            // 图标轻微跟随
            $('.hero-main-icon').css('transform', `translate(${mouseX * 3}px, ${mouseY * 3}px)`);
        });
    }

    // ================================
    // 许愿模态框功能
    // ================================
    
    function initializeWishModal() {
        // Make Wish buttons
        $(document).on('click', '#makeWishBtn, #makeWishBtn2, .cta-button-epic', function(e) {
            e.preventDefault();
            openWishModal();
        });
        
        // Close modal handlers
        $(document).on('click', '.modal-backdrop', function(e) {
            if (e.target === this) {
                closeWishModal();
            }
        });
        
        // Success modal close
        $(document).on('click', '#successModal .modal-backdrop', function(e) {
            if (e.target === this) {
                closeSuccessModal();
            }
        });
        
        // ESC key to close modals
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeWishModal();
                closeSuccessModal();
            }
        });
    }
    
    function openWishModal() {
        const $modal = $('#wishModal');
        if ($modal.length) {
            $modal.removeClass('hidden').addClass('flex');
            
            // Focus on textarea
            setTimeout(() => {
                const $textarea = $modal.find('textarea');
                if ($textarea.length) {
                    $textarea.focus();
                }
            }, 100);
            
            // Play modal open sound
            if (typeof playSound === 'function') {
                playSound('open');
            }
            
            // Track modal open
            if (typeof trackEvent === 'function') {
                trackEvent('wish_modal_opened', {
                    source: 'main_cta',
                    timestamp: new Date().toISOString()
                });
            }
        }
    }
    
    function closeWishModal() {
        const $modal = $('#wishModal');
        if ($modal.length) {
            $modal.addClass('hidden').removeClass('flex');
        }
    }
    
    function closeSuccessModal() {
        const $modal = $('#successModal');
        if ($modal.length) {
            $modal.addClass('hidden').removeClass('flex');
            
            // Scroll to wish wall to show the new wish
            const $wishWall = $('#starryWishWall');
            if ($wishWall.length && $wishWall.offset()) {
                $('html, body').animate({
                    scrollTop: $wishWall.offset().top - 100
                }, 1000);
            }
        }
    }

    // Make functions globally accessible for onclick handlers
    window.closeWishModal = closeWishModal;
    window.closeSuccessModal = closeSuccessModal;
    
    // ================================
    // 移动端优化功能
    // ================================
    
    function initMobileOptimizations() {
        // Detect mobile device
        const isMobile = /iPhone|iPad|iPod|Android|webOS|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        const isTablet = /iPad|Android/i.test(navigator.userAgent) && window.innerWidth >= 768;
        
        if (isMobile || window.innerWidth <= 768) {
            $('body').addClass('mobile-device');
            
            // Optimize touch interactions
            optimizeTouchInteractions();
            
            // Optimize modals for mobile
            optimizeMobileModals();
            
            // Optimize star wall for mobile
            optimizeMobileStarWall();
            
            // Add mobile-specific event listeners
            addMobileEventListeners();
        }
        
        // Handle orientation change
        $(window).on('orientationchange resize', function() {
            setTimeout(() => {
                handleOrientationChange();
            }, 100);
        });
    }
    
    function optimizeTouchInteractions() {
        // Increase touch targets for mobile
        $('.star-wish, .celebrity-star').css({
            'min-width': '44px',
            'min-height': '44px'
        });
        
        // Add touch feedback
        $(document).on('touchstart', '.star-wish, .celebrity-star, .magic-button, .wish-submit-btn', function() {
            $(this).addClass('touch-active');
        }).on('touchend touchcancel', '.star-wish, .celebrity-star, .magic-button, .wish-submit-btn', function() {
            $(this).removeClass('touch-active');
        });
        
        // Prevent double-tap zoom on buttons
        $('.magic-button, .wish-submit-btn, .action-btn').on('touchend', function(e) {
            e.preventDefault();
            $(this).trigger('click');
        });
    }
    
    function optimizeMobileModals() {
        // Make modals full-screen on mobile
        const $wishModal = $('#wishModal');
        const $successModal = $('#successModal');
        const $slipModal = $('#slipModal');
        
        [$wishModal, $successModal, $slipModal].forEach($modal => {
            if ($modal.length) {
                $modal.addClass('mobile-modal');
            }
        });
        
        // Adjust modal content for mobile
        $('.modal-content').css({
            'max-height': '90vh',
            'overflow-y': 'auto'
        });
        
        // Fix iOS viewport issues
        if (/iPad|iPhone|iPod/.test(navigator.userAgent)) {
            // Prevent zoom on input focus
            $('input, textarea, select').attr('data-original-font-size', function() {
                return $(this).css('font-size');
            }).on('focus', function() {
                $(this).css('font-size', '16px');
            }).on('blur', function() {
                const originalSize = $(this).attr('data-original-font-size');
                if (originalSize) {
                    $(this).css('font-size', originalSize);
                }
            });
        }
    }
    
    function optimizeMobileStarWall() {
        const $wall = $('#starryWishWall');
        if (!$wall.length) return;
        
        // Adjust star density for mobile
        if (window.innerWidth <= 480) {
            $wall.addClass('mobile-star-wall');
            
            // Reduce particle effects on low-end devices
            if (navigator.hardwareConcurrency <= 2) {
                $wall.addClass('low-performance');
            }
        }
        
        // Add swipe gestures for mobile
        let startX = 0;
        let startY = 0;
        
        $wall.on('touchstart', function(e) {
            startX = e.originalEvent.touches[0].clientX;
            startY = e.originalEvent.touches[0].clientY;
        });
        
        $wall.on('touchmove', function(e) {
            e.preventDefault(); // Prevent scrolling
        });
        
        $wall.on('touchend', function(e) {
            const endX = e.originalEvent.changedTouches[0].clientX;
            const endY = e.originalEvent.changedTouches[0].clientY;
            const diffX = startX - endX;
            const diffY = startY - endY;
            
            // Detect swipe gestures
            if (Math.abs(diffX) > Math.abs(diffY)) {
                if (Math.abs(diffX) > 50) {
                    if (diffX > 0) {
                        // Swipe left - could trigger some action
                        console.log('Swipe left detected');
                    } else {
                        // Swipe right
                        console.log('Swipe right detected');
                    }
                }
            }
        });
    }
    
    function addMobileEventListeners() {
        // Add shake to make wish (fun Easter egg)
        if (window.DeviceMotionEvent) {
            let shakeThreshold = 15;
            let lastUpdate = 0;
            let lastShake = 0;
            let x = 0, y = 0, z = 0, lastX = 0, lastY = 0, lastZ = 0;
            
            window.addEventListener('devicemotion', function(e) {
                const currentTime = new Date().getTime();
                
                if ((currentTime - lastUpdate) > 100) {
                    const diffTime = currentTime - lastUpdate;
                    lastUpdate = currentTime;
                    
                    x = e.accelerationIncludingGravity.x;
                    y = e.accelerationIncludingGravity.y;
                    z = e.accelerationIncludingGravity.z;
                    
                    const speed = Math.abs(x + y + z - lastX - lastY - lastZ) / diffTime * 10000;
                    
                    if (speed > shakeThreshold && (currentTime - lastShake) > 1000) {
                        lastShake = currentTime;
                        
                        // Show shake hint
                        showShakeHint();
                    }
                    
                    lastX = x;
                    lastY = y;
                    lastZ = z;
                }
            });
        }
        
        // Handle visibility change (app backgrounding)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // Pause animations to save battery
                $('body').addClass('animations-paused');
            } else {
                // Resume animations
                $('body').removeClass('animations-paused');
            }
        });
    }
    
    function handleOrientationChange() {
        // Recalculate star positions
        if (typeof loadUnifiedSky === 'function') {
            setTimeout(() => {
                loadUnifiedSky();
            }, 300);
        }
        
        // Adjust modal sizes
        $('.modal-content').css('max-height', window.innerHeight * 0.9 + 'px');
    }
    
    function showShakeHint() {
        const $hint = $('<div class="shake-hint">📱 摇一摇许愿！</div>');
        $hint.css({
            position: 'fixed',
            top: '20px',
            left: '50%',
            transform: 'translateX(-50%)',
            background: 'rgba(255, 215, 0, 0.9)',
            color: '#000',
            padding: '10px 20px',
            borderRadius: '20px',
            fontSize: '14px',
            fontWeight: 'bold',
            zIndex: 9999,
            animation: 'fadeInOut 2s ease-out forwards'
        });
        
        $('body').append($hint);
        
        // Auto-remove
        setTimeout(() => {
            $hint.remove();
        }, 2000);
        
        // Open wish modal after shake
        setTimeout(() => {
            if (!$('#wishModal').hasClass('flex')) {
                openWishModal();
            }
        }, 500);
    }

    // ================================
    // 优化表单功能
    // ================================
    
    function showSubmitLoading($btn, isLoading) {
        const $btnText = $btn.find('.btn-text');
        const $btnLoading = $btn.find('.btn-loading');
        
        if (isLoading) {
            $btn.prop('disabled', true);
            if ($btnText.length && $btnLoading.length) {
                $btnText.addClass('hidden');
                $btnLoading.removeClass('hidden');
            } else {
                $btn.text('提交中...');
            }
        } else {
            $btn.prop('disabled', false);
            if ($btnText.length && $btnLoading.length) {
                $btnText.removeClass('hidden');
                $btnLoading.addClass('hidden');
            } else {
                $btn.text('🌟 Make My Wish');
            }
        }
    }

    function initOptimizedForm() {
        // Character counter for wish textarea
        const $wishTextarea = $('.wish-textarea');
        const $charCounter = $('#charCount');
        
        if ($wishTextarea.length && $charCounter.length) {
            $wishTextarea.on('input', function() {
                const length = $(this).val().length;
                const maxLength = 280;
                
                $charCounter.text(length);
                
                // Update counter color based on length
                const $counter = $('.char-counter');
                $counter.removeClass('warning danger');
                
                if (length > maxLength * 0.9) {
                    $counter.addClass('danger');
                } else if (length > maxLength * 0.7) {
                    $counter.addClass('warning');
                }
                
                // Auto-resize textarea
                this.style.height = 'auto';
                this.style.height = Math.max(120, this.scrollHeight) + 'px';
            });
        }
        
        // Optional fields toggle
        const $optionalToggle = $('#optionalToggle');
        const $optionalContent = $('#optionalContent');
        
        if ($optionalToggle.length && $optionalContent.length) {
            $optionalToggle.on('click', function() {
                const $this = $(this);
                const isActive = $this.hasClass('active');
                
                if (isActive) {
                    // Hide optional fields
                    $this.removeClass('active');
                    $optionalContent.removeClass('show');
                    $this.find('.toggle-text').text(__('add_optional_info', 'Add name (optional)'));
                } else {
                    // Show optional fields
                    $this.addClass('active');
                    $optionalContent.addClass('show');
                    $this.find('.toggle-text').text(__('hide_optional_info', 'Hide optional info'));
                }
            });
        }
        
        // Enhanced form validation
        const $wishForm = $('#wishForm');
        if ($wishForm.length) {
            $wishForm.on('submit', function(e) {
                const $wish = $(this).find('textarea[name="wish"]');
                const wishText = $wish.val().trim();
                
                if (!wishText) {
                    e.preventDefault();
                    showFormError(__('wish_required', 'Please enter your wish'));
                    $wish.focus();
                    return false;
                }
                
                if (wishText.length < 5) {
                    e.preventDefault();
                    showFormError(__('wish_too_short', 'Your wish should be at least 5 characters'));
                    $wish.focus();
                    return false;
                }
                
                if (wishText.length > 280) {
                    e.preventDefault();
                    showFormError(__('wish_too_long', 'Your wish is too long (max 280 characters)'));
                    $wish.focus();
                    return false;
                }
            });
        }
        
        // Mobile-friendly focus handling
        if (window.innerWidth <= 768) {
            $wishTextarea.on('focus', function() {
                // Scroll to textarea on mobile to ensure it's visible
                setTimeout(() => {
                    $(this)[0].scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center' 
                    });
                }, 300);
            });
        }
        
        // Prevent form zoom on iOS
        if (/iPad|iPhone|iPod/.test(navigator.userAgent)) {
            $('input, textarea, select').on('focus', function() {
                $(this).css('font-size', '16px');
            });
        }
    }
    
    function showSubmitLoading($btn, isLoading) {
        const $btnText = $btn.find('.btn-text');
        const $btnLoading = $btn.find('.btn-loading');
        
        if (isLoading) {
            $btn.prop('disabled', true);
            $btnText.addClass('hidden');
            $btnLoading.removeClass('hidden');
        } else {
            $btn.prop('disabled', false);
            $btnText.removeClass('hidden');
            $btnLoading.addClass('hidden');
        }
    }
    
    function showFormError(message) {
        // Create or update error message
        let $error = $('.form-error-message');
        if (!$error.length) {
            $error = $('<div class="form-error-message"></div>');
            $('#wishForm').prepend($error);
        }
        
        $error.html(`
            <div class="bg-red-500/20 border border-red-500/50 rounded-lg p-3 mb-4 text-red-200 text-sm">
                <span class="mr-2">⚠️</span>
                ${message}
            </div>
        `).show();
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            $error.fadeOut();
        }, 5000);
        
        // Play error sound
        if (typeof playSound === 'function') {
            playSound('error');
        }
    }
    
    // Add error sound to playSound function
    const originalPlaySound = window.playSound;
    window.playSound = function(type) {
        if (type === 'error') {
            try {
                playTone(200, 0.2, 0.1); // Low error tone
            } catch (e) {
                console.log('Error sound failed:', e);
            }
        } else if (originalPlaySound) {
            originalPlaySound(type);
        }
    };
    
    // ================================
    // 神圣10秒圆形倒计时功能
    // ================================
    
    // 倒计时变量声明
    var countdownInterval;
    var currentSeconds = 10;
    var isUrgentMode = false;
    var countdownCycle = 0;
    
    function initSacredCountdown() {
        console.log('Initializing Sacred Countdown...');
        
        // Check if countdown elements exist
        const $countdown = $('#sacredCountdown');
        const $number = $('#countdownNumber');
        const $ring = $('#progressRing');
        
        if (!$countdown.length) {
            console.error('Sacred countdown container not found!');
            return;
        }
        if (!$number.length) {
            console.error('Countdown number element not found!');
            return;
        }
        if (!$ring.length) {
            console.error('Progress ring element not found!');
            return;
        }
        
        console.log('All countdown elements found, starting countdown...');
        
        // Start 10-second countdown
        startTenSecondCountdown();
        
        // Play sacred sound on load
        setTimeout(() => {
            if (typeof playSound === 'function') {
                playSound('sacred');
            }
        }, 500);
    }
    
    function startTenSecondCountdown() {
        currentSeconds = 10;
        isUrgentMode = false;
        countdownCycle++;
        
        // Reset visual state
        const $countdown = $('#sacredCountdown');
        if ($countdown.length) {
            $countdown.removeClass('countdown-urgent');
        }
        
        // Update initial display
        updateCircularDisplay();
        
        // Start countdown interval
        if (countdownInterval) {
            clearInterval(countdownInterval);
        }
        countdownInterval = setInterval(updateTenSecondCountdown, 100); // 100ms for smooth animation
    }
    
    function updateTenSecondCountdown() {
        currentSeconds -= 0.1; // Decrease by 0.1 second for smooth animation
        
        if (currentSeconds <= 0) {
            // Countdown ended - restart
            handleCountdownEnd();
            setTimeout(startTenSecondCountdown, 1000); // 1 second pause before restart
            return;
        }
        
        // Update display
        updateCircularDisplay();
        
        // Check for urgency mode (last 3 seconds)
        if (currentSeconds <= 3 && !isUrgentMode) {
            enterUrgentMode();
        }
    }
    
    function updateCircularDisplay() {
        const displaySeconds = Math.ceil(currentSeconds);
        const progress = (10 - currentSeconds) / 10; // Progress from 0 to 1
        
        console.log(`Updating display: ${displaySeconds} seconds, progress: ${(progress * 100).toFixed(1)}%`);
        
        // Update center number
        const $number = $('#countdownNumber');
        if ($number.length) {
            $number.text(displaySeconds);
        } else {
            console.error('Countdown number element not found during update!');
        }
        
        // Update circular progress
        const $progressRing = $('#progressRing');
        if ($progressRing.length) {
            const circumference = 2 * Math.PI * 90; // radius = 90
            const offset = circumference * (1 - progress);
            $progressRing.css('stroke-dashoffset', offset);
        } else {
            console.error('Progress ring element not found during update!');
        }
        
        // Update status text based on remaining time
        updateStatusText(displaySeconds);
    }
    
    function updateStatusText(seconds) {
        const $statusText = $('#statusText');
        if (!$statusText.length) return;
        
        if (seconds > 7) {
            $statusText.text(__('make_your_wish_now', '✨ Make your wish now! ✨'));
        } else if (seconds > 3) {
            $statusText.text(__('time_running_out', '⏰ Time is running out! ⏰'));
        } else {
            $statusText.text(__('hurry_up', '🔥 Hurry up! 🔥'));
        }
    }
    

    

    
    function enterUrgentMode() {
        isUrgentMode = true;
        
        const $countdown = $('#sacredCountdown');
        if ($countdown.length) {
            $countdown.addClass('countdown-urgent');
        }
        
        // Update subtitle to be more urgent
        const $subtitle = $('.countdown-subtitle');
        if ($subtitle.length) {
            $subtitle.text(__('last_seconds', 'Only seconds left!'));
        }
        
        // Play urgent sound
        if (typeof playSound === 'function') {
            playSound('urgent');
        }
        
        // Make CTA button more prominent
        const $wishBtn = $('#makeWishBtn');
        if ($wishBtn.length) {
            $wishBtn.addClass('urgent-pulse');
        }
    }
    

    
    function handleCountdownEnd() {
        // Clear the interval
        if (countdownInterval) {
            clearInterval(countdownInterval);
        }
        
        // Sacred moment reached!
        const $countdown = $('#sacredCountdown');
        const $title = $('.countdown-title');
        const $subtitle = $('.countdown-subtitle');
        const $statusText = $('#statusText');
        const $number = $('#countdownNumber');
        
        if ($countdown.length) {
            $countdown.removeClass('countdown-urgent');
        }
        if ($title.length) {
            $title.text(__('time_up', 'Time\'s Up!'));
        }
        if ($subtitle.length) {
            $subtitle.text(__('cycle_complete', 'Cycle complete - restarting...'));
        }
        if ($statusText.length) {
            $statusText.text(__('new_chance_coming', '✨ New chance coming! ✨'));
        }
        if ($number.length) {
            $number.text('0');
        }
        
        // Play renewal sound
        if (typeof playSound === 'function') {
            playSound('renewal');
        }
        
        // Show celebration effect
        createSacredCelebration();
        
        // Reset button state
        const $wishBtn = $('#makeWishBtn');
        if ($wishBtn.length) {
            $wishBtn.removeClass('urgent-pulse');
        }
    }
    
    function createSacredCelebration() {
        // Create golden particles
        for (let i = 0; i < 20; i++) {
            setTimeout(() => {
                createSacredParticle();
            }, i * 100);
        }
    }
    
    function createSacredParticle() {
        const $container = $('#sacredCountdown');
        if (!$container.length) return;
        
        const particle = $('<div class="sacred-particle">✨</div>');
        
        particle.css({
            position: 'absolute',
            left: Math.random() * $container.width() + 'px',
            top: $container.height() + 'px',
            fontSize: '20px',
            color: '#ffd700',
            pointerEvents: 'none',
            zIndex: 1000
        });
        
        $container.append(particle);
        
        // Animate upward
        particle.animate({
            top: '-50px',
            opacity: 0
        }, 2000, function() {
            $(this).remove();
        });
    }
    

    
    // Add sacred sounds to playSound function
    const originalPlaySound2 = window.playSound;
    window.playSound = function(type) {
        try {
            switch(type) {
                case 'sacred':
                    // Peaceful sacred tone
                    playTone(528, 0.3, 0.1); // 528Hz - "Love frequency"
                    setTimeout(() => playTone(639, 0.3, 0.1), 200); // 639Hz - Harmony
                    break;
                case 'urgent':
                    // Urgent but still sacred
                    playTone(741, 0.2, 0.12); // 741Hz - Awakening
                    setTimeout(() => playTone(852, 0.2, 0.12), 150); // 852Hz - Intuition
                    break;
                case 'critical':
                    // Critical urgency
                    playTone(963, 0.15, 0.15); // 963Hz - Divine connection
                    setTimeout(() => playTone(1074, 0.15, 0.15), 100);
                    break;
                case 'renewal':
                    // Celebration of renewal
                    playTone(396, 0.2, 0.1); // 396Hz - Liberation
                    setTimeout(() => playTone(528, 0.2, 0.1), 200); // Love
                    setTimeout(() => playTone(741, 0.2, 0.1), 400); // Awakening
                    break;
                default:
                    if (originalPlaySound2) {
                        originalPlaySound2(type);
                    }
            }
        } catch (e) {
            console.log('Sacred sound failed:', e);
        }
    };
    
    // Expose functions globally
    window.trackEvent = trackEvent;
    window.createConfetti = createConfetti;
    window.initParticleSystem = initParticleSystem;
    window.initParallaxEffects = initParallaxEffects;
    window.initAdvancedInteractions = initAdvancedInteractions;
    window.openWishDetail = openWishDetail;
    window.closeWishDetail = closeWishDetail;
    window.openCelebrityDetail = openCelebrityDetail;
    window.closeCelebrityDetail = closeCelebrityDetail;
    window.initOptimizedForm = initOptimizedForm;
    window.showSubmitLoading = showSubmitLoading;
});
})(jQuery);
