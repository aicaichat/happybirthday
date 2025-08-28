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

        <!-- Main CTA -->
        <div class="space-y-4">
            <button id="makeWishBtn" class="magic-button px-8 py-4 rounded-2xl text-xl font-bold">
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

        <!-- Today's Celebrity Birthdays Section -->
        <section class="py-16 px-4">
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-bold mb-4">
                        <span class="hero-title glow-text"><?php _e('Today\'s Birthday Stars', 'happybirthday'); ?></span>
                    </h2>
                    <p class="text-muted"><?php _e('Celebrating the luminaries born on this magical day', 'happybirthday'); ?></p>
                    <div class="mt-4 text-sm text-gold">
                        🌟 <?php _e('Click any star to learn about them and send birthday blessings', 'happybirthday'); ?> 🌟
                    </div>
                </div>

                <!-- Celebrity Constellation -->
                <div class="celebrity-constellation" id="celebrityConstellation">
                    <div class="absolute inset-0 flex items-center justify-center text-muted" id="celebrityLoading">
                        <div class="text-center">
                            <div class="animate-spin text-4xl mb-4">⭐</div>
                            <div><?php _e('Loading today\'s birthday stars...', 'happybirthday'); ?></div>
                        </div>
                    </div>
                    <!-- Celebrity cards will be populated by JavaScript -->
                </div>

                <!-- Celebrity Stats -->
                <div class="text-center mt-8 mb-8">
                    <div class="flex justify-center gap-8 text-sm text-muted">
                        <div class="flex items-center gap-2">
                            <span class="text-gold">🌟</span>
                            <span id="totalCelebrities">0</span> <?php _e('birthday stars', 'happybirthday'); ?>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-pink-400">🙏</span>
                            <span id="totalCelebrityBlessings">0</span> <?php _e('blessings sent', 'happybirthday'); ?>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-purple-400">🎂</span>
                            <span><?php echo date('M j'); ?></span> <?php _e('today', 'happybirthday'); ?>
                        </div>
                    </div>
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

        <form id="wishForm" class="space-y-4">
            <?php wp_nonce_field('happybirthday_nonce', 'wish_nonce'); ?>
            
            <div>
                <input 
                    type="text" 
                    name="name" 
                    placeholder="<?php _e('Your name (or stay anonymous)', 'happybirthday'); ?>" 
                    class="form-input w-full px-4 py-3 rounded-xl"
                />
            </div>
            
            <div>
                <textarea 
                    name="wish" 
                    placeholder="<?php _e("What's your birthday wish? ✨", 'happybirthday'); ?>" 
                    required
                    class="form-input w-full px-4 py-3 rounded-xl min-h-[100px] resize-none"
                ></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <input 
                    type="text" 
                    name="birthday" 
                    placeholder="MM-DD" 
                    class="form-input px-4 py-3 rounded-xl"
                />
                <input 
                    type="text" 
                    name="country" 
                    placeholder="<?php _e('Country', 'happybirthday'); ?>" 
                    class="form-input px-4 py-3 rounded-xl"
                />
            </div>

            <button type="submit" class="magic-button w-full py-3 rounded-xl text-lg font-bold">
                🌟 <?php _e('Send My Wish to the World', 'happybirthday'); ?>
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
