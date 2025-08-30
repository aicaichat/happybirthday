<!-- Footer -->
<footer class="py-14 text-center text-white/60">
    <div class="text-white/85">
        <span class="gold font-extrabold"><?php bloginfo('name'); ?></span>
    </div>
    <div class="mt-2 text-sm">
        <?php echo get_theme_mod('footer_text', 'Where Birthday Wishes Come True ✨'); ?>
    </div>
    
    <!-- Footer Menu -->
    <?php if (has_nav_menu('footer')) : ?>
        <nav class="mt-4">
            <?php wp_nav_menu(array(
                'theme_location' => 'footer',
                'menu_class' => 'flex justify-center gap-6 text-sm',
                'container' => false,
            )); ?>
        </nav>
    <?php endif; ?>
    
    <!-- Copyright -->
    <div class="mt-4 text-xs text-white/40">
        © <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. <?php _e('All wishes welcome.', 'happybirthday'); ?>
    </div>
</footer>

<?php wp_footer(); ?>

<!-- Analytics: Track scroll depth - Safe jQuery loading -->
<script>
// Safe jQuery initialization for analytics
document.addEventListener('DOMContentLoaded', function() {
    function initAnalytics() {
        if (typeof jQuery !== 'undefined' && typeof happybirthday_ajax !== 'undefined') {
            jQuery(document).ready(function($) {
                let maxScroll = 0;
                let scrollTracked = false;
                
                $(window).scroll(function() {
                    const scrollPercent = Math.round(($(window).scrollTop() / ($(document).height() - $(window).height())) * 100);
                    
                    if (scrollPercent > maxScroll) {
                        maxScroll = scrollPercent;
                    }
                    
                    // Track when user scrolls past 50%
                    if (scrollPercent > 50 && !scrollTracked) {
                        scrollTracked = true;
                        $.post(happybirthday_ajax.ajax_url, {
                            action: 'track_event',
                            event_type: 'scroll_depth',
                            event_data: JSON.stringify({
                                depth: '50%',
                                timestamp: new Date().toISOString()
                            }),
                            nonce: happybirthday_ajax.nonce
                        });
                    }
                });
                
                // Track time on page when user leaves
                let startTime = new Date().getTime();
                
                $(window).on('beforeunload', function() {
                    const timeSpent = Math.round((new Date().getTime() - startTime) / 1000);
                    
                    navigator.sendBeacon(happybirthday_ajax.ajax_url, new URLSearchParams({
                        action: 'track_event',
                        event_type: 'time_on_page',
                        event_data: JSON.stringify({
                            seconds: timeSpent,
                            max_scroll: maxScroll,
                            timestamp: new Date().toISOString()
                        }),
                        nonce: happybirthday_ajax.nonce
                    }));
                });
            });
        } else {
            // Retry after 100ms if dependencies not ready
            setTimeout(initAnalytics, 100);
        }
    }
    initAnalytics();
});
</script>

</body>
</html>
