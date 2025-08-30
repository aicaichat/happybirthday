<?php
/**
 * The main template file
 */

get_header(); ?>

<!-- Force full-screen layout -->
<style>
/* 强制重置所有可能的WordPress容器 */
body, html { margin: 0 !important; padding: 0 !important; }
#page, #content, .site-main, .entry-content, 
.wp-site-blocks, .wp-block-group, article, .post {
    margin: 0 !important; 
    padding: 0 !important; 
    width: 100% !important; 
    max-width: none !important;
    background: transparent !important;
}
.site-header, .site-footer, .site-navigation { display: none !important; }
</style>

<!-- Main Theme Container -->
<div class="theme-container" style="position: relative; width: 100%; min-height: 100vh; background: linear-gradient(135deg, #0a0a0f 0%, #1a0f2e 50%, #0f0a1a 100%);">

<!-- Particles Container -->
<div class="particles-container" id="particlesContainer"></div>

<!-- Hero Section - 大师级设计恢复 -->
<section class="relative min-h-screen flex items-center justify-center px-4 overflow-hidden hero-masterpiece-v2">
    
    <!-- 多层动态背景系统 -->
    <div class="hero-background-layers">
        <!-- 主渐变层 -->
        <div class="hero-bg-primary"></div>
        <!-- 动态光影层 -->
        <div class="hero-bg-dynamic"></div>
        <!-- 粒子场层 -->
        <div class="hero-bg-particles"></div>
    </div>
    
    <!-- 高级光影系统 -->
    <div class="advanced-lighting-system">
        <!-- 动态光束 -->
        <div class="light-beam"></div>
        <div class="light-beam"></div>
        <div class="light-beam"></div>
        <div class="light-beam"></div>
        <div class="light-beam"></div>
        
        <!-- 粒子风暴 -->
        <div class="particle-storm">
            <div class="storm-particle" style="left: 5%; animation-delay: 0s;"></div>
            <div class="storm-particle" style="left: 15%; animation-delay: 2s;"></div>
            <div class="storm-particle" style="left: 25%; animation-delay: 4s;"></div>
            <div class="storm-particle" style="left: 35%; animation-delay: 6s;"></div>
            <div class="storm-particle" style="left: 45%; animation-delay: 8s;"></div>
            <div class="storm-particle" style="left: 55%; animation-delay: 10s;"></div>
            <div class="storm-particle" style="left: 65%; animation-delay: 12s;"></div>
            <div class="storm-particle" style="left: 75%; animation-delay: 14s;"></div>
            <div class="storm-particle" style="left: 85%; animation-delay: 16s;"></div>
            <div class="storm-particle" style="left: 95%; animation-delay: 18s;"></div>
        </div>
        
        <!-- 粒子轨道 -->
        <div class="particle-orbit"></div>
        <div class="particle-orbit"></div>
        <div class="particle-orbit"></div>
    </div>
    
    <!-- 环境光效系统 -->
    <div class="hero-ambient-lights">
        <!-- 主光源 -->
        <div class="ambient-light ambient-light-main"></div>
        <!-- 辅助光源 -->
        <div class="ambient-light ambient-light-secondary"></div>
        <div class="ambient-light ambient-light-accent"></div>
        
        <!-- 浮动光球群 -->
        <div class="floating-orbs">
            <div class="hero-orb hero-orb-large" data-speed="slow"></div>
            <div class="hero-orb hero-orb-medium" data-speed="medium"></div>
            <div class="hero-orb hero-orb-small" data-speed="fast"></div>
            <div class="hero-orb hero-orb-tiny" data-speed="ultra"></div>
        </div>
        
        <!-- 星光粒子网络 -->
        <div class="star-network">
            <div class="network-node" style="--x: 15%; --y: 25%; --delay: 0s;"></div>
            <div class="network-node" style="--x: 85%; --y: 20%; --delay: 1s;"></div>
            <div class="network-node" style="--x: 20%; --y: 75%; --delay: 2s;"></div>
            <div class="network-node" style="--x: 80%; --y: 70%; --delay: 3s;"></div>
            <div class="network-node" style="--x: 50%; --y: 15%; --delay: 4s;"></div>
            <div class="network-node" style="--x: 70%; --y: 85%; --delay: 5s;"></div>
        </div>
    </div>

    <!-- 主内容区域 -->
    <div class="hero-content-container">
        <div class="text-center z-30 max-w-5xl mx-auto">
            
            <!-- 魔法许愿蜡烛 - 可点击 -->
            <div class="hero-icon-masterpiece mb-10 magical-wish-trigger" data-wish-trigger="candle">
                <div class="icon-sacred-container wish-candle-container">
                    <!-- 主蜡烛 -->
                    <div class="sacred-candle-enhanced magical-candle">
                        <div class="candle-body"></div>
                        <div class="candle-flame magical-flame"></div>
                        <div class="flame-aura"></div>
                        
                        <!-- 许愿提示 -->
                        <div class="wish-hint candle-hint">
                            <span class="hint-text"><?php _e('Click to make a wish', 'happybirthday'); ?></span>
                            <div class="hint-sparkles">✨</div>
                        </div>
                    </div>
                    
                    <!-- 环绕光环 -->
                    <div class="sacred-rings">
                        <div class="ring ring-inner"></div>
                        <div class="ring ring-middle"></div>
                        <div class="ring ring-outer"></div>
                    </div>
                    
                    <!-- 能量脉冲 -->
                    <div class="energy-pulses">
                        <div class="pulse pulse-1"></div>
                        <div class="pulse pulse-2"></div>
                        <div class="pulse pulse-3"></div>
                    </div>
                    
                    <!-- 交互光效 -->
                    <div class="interaction-glow"></div>
                </div>
            </div>

            <!-- 魔法标题 - 可点击许愿 -->
            <div class="hero-title-masterpiece mb-8 magical-wish-trigger" data-wish-trigger="title">
                <!-- 主标题 -->
                <h1 class="hero-title-epic magical-title">
                    <span class="title-word title-word-1 wish-word"><?php echo explode(' ', get_theme_mod('hero_title', __('Make Your Birthday Wish', 'happybirthday')))[0]; ?></span>
                    <span class="title-word title-word-2 wish-word"><?php echo explode(' ', get_theme_mod('hero_title', __('Make Your Birthday Wish', 'happybirthday')))[1]; ?></span>
                    <span class="title-word title-word-3 wish-word"><?php echo explode(' ', get_theme_mod('hero_title', __('Make Your Birthday Wish', 'happybirthday')))[2]; ?></span>
                    <span class="title-word title-word-4 wish-word"><?php echo explode(' ', get_theme_mod('hero_title', __('Make Your Birthday Wish', 'happybirthday')))[3]; ?></span>
                </h1>
                
                <!-- 标题许愿提示 -->
                <div class="wish-hint title-hint">
                    <span class="hint-text"><?php _e('Tap the magic words', 'happybirthday'); ?></span>
                    <div class="hint-sparkles">🌟</div>
                </div>
                
                <!-- 动态下划线 -->
                <div class="title-underline-system">
                    <div class="underline underline-main"></div>
                    <div class="underline underline-glow"></div>
                    <div class="underline underline-particles"></div>
                </div>
            </div>
            
            <!-- 价值主张系统 -->
            <div class="hero-value-system mb-10">
                <!-- 主slogan -->
                <div class="value-main">
                    <p class="slogan-epic">
                        <?php echo get_theme_mod('brand_slogan', 'Where Birthday Wishes Take Flight'); ?>
                    </p>
                    <div class="slogan-accent-line"></div>
                </div>
                
                <!-- 辅助slogan -->
                <div class="value-supporting">
                    <p class="sub-slogan-mystical">
                        <?php echo get_theme_mod('brand_sub_slogan', 'Blessed by Ancient Wisdom, Empowered by Global Love'); ?>
                    </p>
                </div>
            </div>

            <!-- 魔法引导系统 -->
            <div class="hero-cta-masterpiece mb-10">
                <!-- 魔法引导文案 -->
                <div class="magical-guidance">
                    <div class="guidance-main">
                        <span class="guidance-icon">✨</span>
                        <span class="guidance-text"><?php _e('Touch the candle flame or magic words above', 'happybirthday'); ?></span>
                        <span class="guidance-icon">✨</span>
                    </div>
                    
                    <!-- 呼吸提示 -->
                    <div class="breathing-hint">
                        <div class="breath-circle"></div>
                        <div class="breath-text"><?php _e('Feel the magic...', 'happybirthday'); ?></div>
                    </div>
                </div>
                
                <!-- 增强社会证明 -->
                <div class="social-proof-epic">
                    <div class="proof-container">
                        <div class="proof-main-stat">
                            <span class="proof-icon">✨</span>
                            <span class="proof-label"><?php _e('Join', 'happybirthday'); ?></span>
                            <span class="proof-count-epic" id="wishCountEpic">0</span>
                            <span class="proof-label"><?php _e('dreamers worldwide', 'happybirthday'); ?></span>
                        </div>
                        
                        <!-- 实时活动流 -->
                        <div class="live-activity-stream">
                            <div class="activity-indicator">
                                <div class="live-pulse"></div>
                                <span class="activity-text" id="liveActivityEpic"><?php _e('Magic happening now...', 'happybirthday'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 信任与保证系统 -->
            <div class="hero-trust-masterpiece mb-8">
                <div class="trust-grid">
                    <div class="trust-card trust-card-free">
                        <div class="trust-icon-container">
                            <span class="trust-icon">🎁</span>
                            <div class="icon-glow"></div>
                        </div>
                        <div class="trust-content">
                            <div class="trust-title"><?php _e('Forever Free', 'happybirthday'); ?></div>
                            <div class="trust-desc"><?php _e('No hidden costs', 'happybirthday'); ?></div>
                        </div>
                    </div>
                    
                    <div class="trust-card trust-card-instant">
                        <div class="trust-icon-container">
                            <span class="trust-icon">⚡</span>
                            <div class="icon-glow"></div>
                        </div>
                        <div class="trust-content">
                            <div class="trust-title"><?php _e('Instant Magic', 'happybirthday'); ?></div>
                            <div class="trust-desc"><?php _e('Immediate blessing', 'happybirthday'); ?></div>
                        </div>
                    </div>
                    
                    <div class="trust-card trust-card-global">
                        <div class="trust-icon-container">
                            <span class="trust-icon">🌍</span>
                            <div class="icon-glow"></div>
                        </div>
                        <div class="trust-content">
                            <div class="trust-title"><?php _e('Global Power', 'happybirthday'); ?></div>
                            <div class="trust-desc"><?php _e('Worldwide energy', 'happybirthday'); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 探索引导系统 -->
            <div class="hero-exploration-guide">
                <div class="exploration-container">
                    <div class="guide-text"><?php _e('Discover the Magic Below', 'happybirthday'); ?></div>
                    <div class="guide-arrow-system">
                        <div class="arrow-trail"></div>
                        <div class="arrow-main">↓</div>
                        <div class="arrow-glow"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 环境增强效果 -->
    <div class="hero-environment-effects">
        <!-- 边缘光带 -->
        <div class="edge-lights">
            <div class="edge-light edge-light-left"></div>
            <div class="edge-light edge-light-right"></div>
            <div class="edge-light edge-light-top"></div>
            <div class="edge-light edge-light-bottom"></div>
        </div>
        
        <!-- 角落装饰 -->
        <div class="corner-decorations">
            <div class="corner-deco corner-top-left"></div>
            <div class="corner-deco corner-top-right"></div>
            <div class="corner-deco corner-bottom-left"></div>
            <div class="corner-deco corner-bottom-right"></div>
        </div>
    </div>
</section>



<!-- Wish Wall Section - Simplified -->
<section class="py-12 px-4">
    <div class="max-w-6xl mx-auto">
        <!-- Clean Section Header -->
        <div class="text-center mb-8">
            <h2 class="text-2xl md:text-3xl font-bold mb-2 glow-text">
                <?php _e('Live Birthday Wishes', 'happybirthday'); ?>
            </h2>
            <p class="text-muted text-sm">
                <?php _e('Click any star to send blessings', 'happybirthday'); ?> ✨
            </p>
        </div>

        <!-- Starry Wish Wall -->
        <div class="starry-wish-wall" id="starryWishWall">
            <div class="divine-light" id="divineLight"></div>
            <!-- Stars will be populated by JavaScript -->
        </div>

        <!-- Simplified Stats -->
        <div class="text-center mt-6 mb-8">
            <div class="inline-flex items-center gap-6 text-sm text-muted bg-black bg-opacity-20 rounded-full px-6 py-2">
                <span><span class="text-gold">⭐</span> <span id="totalStars">0</span></span>
                <span><span class="text-pink-400">💖</span> <span id="totalLikes">0</span></span>
                <span><span class="text-gold">🙏</span> <span id="totalBlessings">0</span></span>
            </div>
        </div>

        <!-- Secondary CTA -->
        <div class="text-center">
            <button id="makeWishBtn2" class="magic-button-secondary px-6 py-3 rounded-xl text-base font-semibold opacity-90 hover:opacity-100 transition-opacity">
                🌟 <?php _e('Make Your Wish', 'happybirthday'); ?>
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

<!-- Wish Modal - 移动端优化 -->
<div id="wishModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="modal-backdrop absolute inset-0" onclick="closeWishModal()"></div>
    <div class="modal-content relative max-w-md w-full rounded-2xl p-6 mobile-modal-fix">
        
        <!-- 关闭按钮 - 固定在顶部 -->
        <button 
            onclick="closeWishModal()" 
            class="modal-close-btn absolute top-3 right-3 w-8 h-8 flex items-center justify-center rounded-full bg-black/20 hover:bg-black/40 text-white text-lg z-10"
        >
            ×
        </button>
        
        <div class="text-center mb-6">
            <div class="floating-candle mx-auto mb-4" style="width: 60px; height: 60px;"></div>
            <h3 class="hero-title text-2xl font-bold mb-2"><?php _e('Make Your Birthday Wish', 'happybirthday'); ?></h3>
            <p class="text-muted text-sm"><?php _e('Your wish will join thousands on our global wall', 'happybirthday'); ?></p>
        </div>

        <form id="wishForm" class="space-y-4">
            <?php wp_nonce_field('happybirthday_nonce', 'wish_nonce'); ?>
            
            <!-- 愿望内容 -->
            <div class="wish-input-container">
                <label class="block text-sm font-medium text-white/90 mb-2">
                    <?php _e('Your Birthday Wish', 'happybirthday'); ?> <span class="text-red-400">*</span>
                </label>
                <textarea 
                    name="wish" 
                    placeholder="<?php _e("What's your birthday wish? ✨", 'happybirthday'); ?>" 
                    required
                    class="wish-textarea w-full px-4 py-3 rounded-xl min-h-[100px] resize-none text-base bg-white/10 border border-white/20 text-white placeholder-white/60 focus:ring-2 focus:ring-gold focus:border-transparent"
                    maxlength="280"
                    data-i18n-placeholder="your_wish"
                ></textarea>
                <div class="char-counter text-xs text-white/60 text-right mt-1">
                    <span id="charCount">0</span>/280
                </div>
            </div>
            
            <!-- 姓名输入 - 直接显示，不折叠 -->
            <div class="name-input-container">
                <label class="block text-sm font-medium text-white/90 mb-2">
                    <?php _e('Your Name', 'happybirthday'); ?> <span class="text-white/50"><?php _e('(Optional)', 'happybirthday'); ?></span>
                </label>
                <input 
                    type="text" 
                    name="name" 
                    placeholder="<?php _e('Enter your name or stay anonymous', 'happybirthday'); ?>" 
                    class="form-input w-full px-4 py-3 rounded-xl text-base bg-white/10 border border-white/20 text-white placeholder-white/60 focus:ring-2 focus:ring-gold focus:border-transparent"
                    maxlength="50"
                    data-i18n-placeholder="your_name"
                />
            </div>

            <!-- 提交按钮 -->
            <button type="submit" class="wish-submit-btn w-full py-4 rounded-2xl text-lg font-bold bg-gradient-to-r from-yellow-400 to-yellow-600 text-yellow-900 hover:from-yellow-300 hover:to-yellow-500 transform hover:scale-105 transition-all duration-300">
                <span class="btn-text" data-i18n="submit_wish">🌟 <?php _e('Make My Wish', 'happybirthday'); ?></span>
                <span class="btn-loading hidden">
                    <span class="loading-spinner"></span>
                    <span data-i18n="submitting"><?php _e('Sending...', 'happybirthday'); ?></span>
                </span>
            </button>

            <!-- 隐私说明 -->
            <p class="text-xs text-white/60 text-center leading-relaxed">
                <?php _e('Your wish will be visible on our public wall. We respect your privacy.', 'happybirthday'); ?>
            </p>
        </form>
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

</div><!-- Close theme-container -->

<?php get_footer(); ?>
