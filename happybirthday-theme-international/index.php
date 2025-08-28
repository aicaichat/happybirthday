<?php
/**
 * The main template file
 */

get_header(); ?>

<!-- Particles Container -->
<div class="particles-container" id="particlesContainer"></div>

<!-- Hero Section -->
<section class="relative min-h-screen flex items-center justify-center px-4 overflow-hidden">
    <!-- Advanced Background Effects -->
    <div class="absolute inset-0">
        <div class="fluid-bg"></div>
        <div class="absolute top-20 left-10 w-3 h-3 bg-gold rounded-full breathing-glow"></div>
        <div class="absolute top-40 right-20 w-2 h-2 bg-purple rounded-full breathing-glow" style="animation-delay: 1s;"></div>
        <div class="absolute bottom-40 left-20 w-4 h-4 bg-gold rounded-full breathing-glow" style="animation-delay: 2s;"></div>
        <div class="absolute bottom-20 right-10 w-2 h-2 bg-purple rounded-full breathing-glow" style="animation-delay: 0.5s;"></div>
        <div class="absolute top-1/2 left-1/4 w-1 h-1 bg-gold rounded-full breathing-glow" style="animation-delay: 3s;"></div>
        <div class="absolute top-1/3 right-1/3 w-2 h-2 bg-purple rounded-full breathing-glow" style="animation-delay: 4s;"></div>
    </div>

    <div class="text-center z-10 max-w-4xl mx-auto">
        <!-- Floating Candle -->
        <div class="relative mx-auto mb-8 w-20 h-20">
            <div class="floating-candle mx-auto"></div>
            <div class="pulse-ring"></div>
            <div class="pulse-ring" style="animation-delay: 1s;"></div>
        </div>

        <!-- Main Headline -->
        <h1 class="hero-title text-5xl md:text-7xl font-bold mb-6 leading-tight glow-text">
            <?php echo get_theme_mod('hero_title', 'Your Birthday Wish'); ?><br>
            <span class="text-purple"><?php echo get_theme_mod('hero_subtitle', 'Comes True Here'); ?></span>
        </h1>
        
        <!-- Brand Slogan -->
        <div class="brand-slogan text-lg md:text-xl font-medium mb-4 opacity-90 parallax-element">
            <?php echo get_theme_mod('brand_slogan', 'Where Birthday Wishes Come True'); ?>
        </div>

        <!-- Subheadline -->
        <p class="text-xl md:text-2xl text-muted mb-8 max-w-2xl mx-auto leading-relaxed">
            Join <span class="stats-glow" id="wishCount">0</span> people who made their birthday wishes come true on our global celebration wall
        </p>

        <!-- Social Proof -->
        <div class="flex items-center justify-center gap-4 mb-8">
            <div class="live-indicator">
                <div class="live-dot"></div>
                <span><?php _e('Live wishes happening now', 'happybirthday'); ?></span>
            </div>
            <div class="text-sm text-muted">
                <span id="todayWishes">0</span> <?php _e('wishes made today', 'happybirthday'); ?>
            </div>
        </div>

        <!-- Sacred 10s Countdown Clock -->
        <div class="sacred-countdown-container mb-8" id="sacredCountdown">
            <div class="countdown-header">
                <div class="countdown-icon">⏰</div>
                <h3 class="countdown-title" data-i18n="make_wish_before_time_ends">
                    <?php _e('Make a Wish Before Time Ends', 'happybirthday'); ?>
                </h3>
                <p class="countdown-subtitle" data-i18n="ten_seconds_to_wish">
                    <?php _e('You have 10 seconds to make your wish...', 'happybirthday'); ?>
                </p>
            </div>
            
            <!-- Circular Clock Display -->
            <div class="circular-countdown" id="circularCountdown">
                <div class="clock-container">
                    <svg class="countdown-ring" width="200" height="200" viewBox="0 0 200 200">
                        <!-- Background circle -->
                        <circle cx="100" cy="100" r="90" 
                                fill="none" 
                                stroke="rgba(255, 255, 255, 0.1)" 
                                stroke-width="8"/>
                        <!-- Progress circle -->
                        <circle cx="100" cy="100" r="90" 
                                fill="none" 
                                stroke="#ffd700" 
                                stroke-width="8" 
                                stroke-linecap="round"
                                stroke-dasharray="565.48" 
                                stroke-dashoffset="0"
                                transform="rotate(-90 100 100)"
                                class="progress-ring"
                                id="progressRing"/>
                        <!-- Clock marks -->
                        <g class="clock-marks">
                            <!-- 12, 3, 6, 9 o'clock marks -->
                            <line x1="100" y1="20" x2="100" y2="35" stroke="#ffd700" stroke-width="3"/>
                            <line x1="180" y1="100" x2="165" y2="100" stroke="#ffd700" stroke-width="3"/>
                            <line x1="100" y1="180" x2="100" y2="165" stroke="#ffd700" stroke-width="3"/>
                            <line x1="20" y1="100" x2="35" y2="100" stroke="#ffd700" stroke-width="3"/>
                            <!-- Smaller marks -->
                            <line x1="150" y1="35" x2="143" y2="42" stroke="rgba(255, 215, 0, 0.6)" stroke-width="2"/>
                            <line x1="165" y1="150" x2="158" y2="143" stroke="rgba(255, 215, 0, 0.6)" stroke-width="2"/>
                            <line x1="50" y1="165" x2="57" y2="158" stroke="rgba(255, 215, 0, 0.6)" stroke-width="2"/>
                            <line x1="35" y1="50" x2="42" y2="57" stroke="rgba(255, 215, 0, 0.6)" stroke-width="2"/>
                        </g>
                    </svg>
                    
                    <!-- Center number display -->
                    <div class="countdown-center">
                        <div class="countdown-number" id="countdownNumber">10</div>
                        <div class="countdown-label" data-i18n="seconds"><?php _e('seconds', 'happybirthday'); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Status text -->
            <div class="countdown-status">
                <div class="status-text" id="statusText" data-i18n="make_your_wish_now">
                    <?php _e('✨ Make your wish now! ✨', 'happybirthday'); ?>
                </div>
            </div>
        </div>

        <!-- Main CTA -->
        <div class="space-y-4">
            <button id="makeWishBtn" class="magic-button px-8 py-4 rounded-2xl text-xl font-bold countdown-pulse">
                🎂 <?php _e('Make My Wish Come True', 'happybirthday'); ?>
            </button>
            <div class="text-sm text-muted">
                ✨ <?php _e('Takes 30 seconds • Join the global celebration', 'happybirthday'); ?>
            </div>
        </div>

        <!-- Scroll Indicator -->
        <div class="scroll-indicator">
            <div class="text-muted text-sm"><?php _e('See live wishes', 'happybirthday'); ?> ↓</div>
        </div>
    </div>
</section>



        <!-- Starry Wish Wall Section -->
        <section class="py-16 px-4">
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-bold mb-4">
                        <span class="hero-title glow-text"><?php _e('Celestial Wish Constellation', 'happybirthday'); ?></span>
                    </h2>
                    <p class="text-muted"><?php _e('Each star represents a birthday wish floating in the cosmic celebration', 'happybirthday'); ?></p>
                    <div class="mt-4 text-sm text-gold">
                        ✨ <?php _e('Click any star to read the wish and send blessings', 'happybirthday'); ?> ✨
                    </div>
                </div>

        <!-- Starry Wish Wall -->
        <div class="starry-wish-wall" id="starryWishWall">
            <div class="divine-light" id="divineLight"></div>
            <!-- Stars will be populated by JavaScript -->
        </div>

        <!-- Wall Stats -->
        <div class="text-center mt-8 mb-8">
            <div class="flex justify-center gap-8 text-sm text-muted">
                <div class="flex items-center gap-2">
                    <span class="text-gold">⭐</span>
                    <span id="totalStars">0</span> <?php _e('wishes', 'happybirthday'); ?>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-pink-400">💖</span>
                    <span id="totalLikes">0</span> <?php _e('likes', 'happybirthday'); ?>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-gold">🙏</span>
                    <span id="totalBlessings">0</span> <?php _e('blessings', 'happybirthday'); ?>
                </div>
            </div>
        </div>

        <!-- CTA in wishes section -->
        <div class="text-center">
            <button id="makeWishBtn2" class="magic-button px-6 py-3 rounded-xl text-lg font-bold">
                🌟 <?php _e('Add Your Star to the Sky', 'happybirthday'); ?>
            </button>
        </div>
    </div>
</section>

<!-- Wish Detail Modal -->
<div id="wishDetailModal" class="wish-detail-modal">
    <div class="wish-detail-header">
        <div class="wish-detail-star" id="modalStar">⭐</div>
        <h3 class="text-2xl font-bold text-gold mb-2" id="modalTitle"><?php _e('Birthday Wish', 'happybirthday'); ?></h3>
    </div>
    
    <div class="wish-detail-content">
        <div class="wish-detail-text" id="modalWishText">
            <!-- Wish text will be populated by JavaScript -->
        </div>
        
        <div class="wish-detail-meta">
            <span id="modalWisher"><?php _e('Anonymous', 'happybirthday'); ?></span>
            <span id="modalLocation"></span>
            <span id="modalTime"></span>
        </div>
        
        <div class="wish-stats">
            <div class="stat-item">
                <span>💖</span>
                <span id="modalLikes">0</span>
            </div>
            <div class="stat-item">
                <span>🙏</span>
                <span id="modalBlessings">0</span>
            </div>
            <div class="stat-item">
                <span>👁️</span>
                <span id="modalViews">0</span>
            </div>
        </div>
    </div>
    
    <div class="wish-actions">
        <button class="action-btn like-btn" id="likeBtn">
            <span>💖</span>
            <span><?php _e('Like', 'happybirthday'); ?></span>
        </button>
        <button class="action-btn bless-btn" id="blessBtn">
            <span>🙏</span>
            <span><?php _e('Bless', 'happybirthday'); ?></span>
        </button>
    </div>
    
    <div class="text-center">
        <button onclick="closeWishDetail()" class="text-white/60 hover:text-white text-sm">
            <?php _e('Close', 'happybirthday'); ?> ✕
        </button>
    </div>
</div>

        <!-- Modal Backdrop -->
        <div id="wishModalBackdrop" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden" onclick="closeWishDetail()"></div>

        <!-- Celebrity Detail Modal -->
        <div id="celebrityDetailModal" class="celebrity-detail-modal">
            <div class="celebrity-detail-header">
                <div class="celebrity-detail-avatar" id="modalCelebrityAvatar">
                    🌟
                </div>
                <h3 class="celebrity-detail-name" id="modalCelebrityName"><?php _e('Celebrity Name', 'happybirthday'); ?></h3>
                <div class="celebrity-detail-profession" id="modalCelebrityProfession"><?php _e('Profession', 'happybirthday'); ?></div>
                
                <div class="celebrity-detail-info">
                    <div class="celebrity-info-item">
                        <span id="modalCelebrityZodiac">⭐</span>
                        <span id="modalCelebrityAge">0</span> <?php _e('years old', 'happybirthday'); ?>
                    </div>
                    <div class="celebrity-info-item">
                        <span>🌍</span>
                        <span id="modalCelebrityNationality"><?php _e('Nationality', 'happybirthday'); ?></span>
                    </div>
                    <div class="celebrity-info-item">
                        <span>🎂</span>
                        <span id="modalCelebrityBirthYear">1900</span>
                    </div>
                </div>
            </div>

            <div class="celebrity-detail-description">
                <h4 class="text-gold font-bold mb-2"><?php _e('About', 'happybirthday'); ?></h4>
                <p id="modalCelebrityDescription"><?php _e('Celebrity description...', 'happybirthday'); ?></p>
            </div>

            <div class="celebrity-detail-achievements">
                <h4 class="text-gold font-bold mb-2"><?php _e('Major Achievements', 'happybirthday'); ?></h4>
                <p id="modalCelebrityAchievements"><?php _e('Celebrity achievements...', 'happybirthday'); ?></p>
            </div>

            <div class="celebrity-bless-section">
                <button class="celebrity-bless-btn" id="celebrityBlessBtn">
                    <span>🙏</span>
                    <span><?php _e('Send Birthday Blessing', 'happybirthday'); ?></span>
                </button>
                <div class="celebrity-blessing-count">
                    <span id="modalCelebrityBlessings">0</span> <?php _e('people have sent blessings', 'happybirthday'); ?>
                </div>
            </div>

            <div class="text-center mt-6">
                <button onclick="closeCelebrityDetail()" class="text-white/60 hover:text-white text-sm">
                    <?php _e('Close', 'happybirthday'); ?> ✕
                </button>
            </div>
        </div>

        <!-- Celebrity Modal Backdrop -->
        <div id="celebrityModalBackdrop" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden" onclick="closeCelebrityDetail()"></div>

<!-- Wish Modal -->
<div id="wishModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="modal-backdrop absolute inset-0" onclick="closeWishModal()"></div>
    <div class="modal-content relative max-w-md w-full rounded-2xl p-6">
        <div class="text-center mb-6">
            <div class="floating-candle mx-auto mb-4" style="width: 60px; height: 60px;"></div>
            <h3 class="hero-title text-2xl font-bold mb-2"><?php _e('Make Your Birthday Wish', 'happybirthday'); ?></h3>
            <p class="text-muted text-sm"><?php _e('Your wish will join thousands on our global wall', 'happybirthday'); ?></p>
        </div>

        <form id="wishForm" class="space-y-5">
            <?php wp_nonce_field('happybirthday_nonce', 'wish_nonce'); ?>
            
            <!-- 最简化：只需要愿望内容，其他都可选 -->
            <div class="wish-input-container">
                <textarea 
                    name="wish" 
                    placeholder="<?php _e("What's your birthday wish? ✨", 'happybirthday'); ?>" 
                    required
                    class="wish-textarea w-full px-5 py-4 rounded-2xl min-h-[120px] resize-none text-base"
                    maxlength="280"
                    data-i18n-placeholder="your_wish"
                ></textarea>
                <div class="char-counter">
                    <span id="charCount">0</span>/280
                </div>
            </div>
            
            <!-- 可选信息 - 折叠式 -->
            <div class="optional-fields">
                <button type="button" class="optional-toggle" id="optionalToggle">
                    <span class="toggle-text" data-i18n="add_optional_info"><?php _e('Add name (optional)', 'happybirthday'); ?></span>
                    <span class="toggle-icon">▼</span>
                </button>
                
                <div class="optional-content hidden" id="optionalContent">
                    <div class="space-y-3 mt-3">
                        <input 
                            type="text" 
                            name="name" 
                            placeholder="<?php _e('Your name', 'happybirthday'); ?>" 
                            class="form-input w-full px-4 py-3 rounded-xl text-base"
                            maxlength="50"
                            data-i18n-placeholder="your_name"
                        />
                    </div>
                </div>
            </div>

            <button type="submit" class="wish-submit-btn w-full py-4 rounded-2xl text-lg font-bold">
                <span class="btn-text" data-i18n="submit_wish">🌟 <?php _e('Make My Wish', 'happybirthday'); ?></span>
                <span class="btn-loading hidden">
                    <span class="loading-spinner"></span>
                    <span data-i18n="submitting"><?php _e('Sending...', 'happybirthday'); ?></span>
                </span>
            </button>

            <p class="text-xs text-muted text-center">
                <?php _e('Your wish will be visible on our public wall. We respect your privacy.', 'happybirthday'); ?>
            </p>
        </form>

        <button 
            onclick="closeWishModal()" 
            class="absolute top-4 right-4 text-muted hover:text-white text-xl"
        >
            ×
        </button>
    </div>
</div>

<!-- Success Modal -->
<div id="successModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="modal-backdrop absolute inset-0" onclick="closeSuccessModal()"></div>
    <div class="modal-content relative max-w-md w-full rounded-2xl p-8 text-center">
        <div class="success-checkmark mx-auto mb-4"></div>
        <h3 class="hero-title text-2xl font-bold mb-2"><?php _e('Wish Sent!', 'happybirthday'); ?> 🎉</h3>
        <p class="text-muted mb-6"><?php _e('Your wish is now part of our global celebration wall. May it come true!', 'happybirthday'); ?></p>
        <button onclick="closeSuccessModal()" class="magic-button px-6 py-2 rounded-xl">
            <?php _e('See My Wish on the Wall', 'happybirthday'); ?>
        </button>
    </div>
</div>

<!-- Confetti Container -->
<div id="confetti" class="fixed inset-0 pointer-events-none z-40"></div>

<?php get_footer(); ?>
