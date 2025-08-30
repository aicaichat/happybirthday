<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover"/>
    
    <!-- 移动端样式修复 -->
    <style>
        /* 紧急移动端修复 */
        @media (max-width: 768px) {
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: 100% !important;
                overflow-x: hidden !important;
                background: #0a0a0f !important;
                -webkit-text-size-adjust: 100% !important;
            }
            
            #wpadminbar, .admin-bar {
                display: none !important;
                height: 0 !important;
            }
            
            .theme-container {
                position: relative !important;
                width: 100% !important;
                min-height: 100vh !important;
                background: linear-gradient(135deg, #0a0a0f 0%, #1a0f2e 50%, #0f0a1a 100%) !important;
            }
            
            .hero-masterpiece-v2 {
                padding: 20px 16px !important;
                min-height: 100vh !important;
                box-sizing: border-box !important;
            }
            
            .cta-button-epic {
                width: 100% !important;
                max-width: 320px !important;
                margin: 0 auto !important;
                padding: 20px 32px !important;
                font-size: 1.2rem !important;
                min-height: 60px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                box-sizing: border-box !important;
            }
        }
    </style>
    <meta name="description" content="<?php echo get_bloginfo('description'); ?>">
    
    <!-- Preconnect to external domains -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <?php wp_head(); ?>
    
    <!-- Additional meta tags for SEO -->
    <meta property="og:title" content="<?php wp_title('|', true, 'right'); ?>">
    <meta property="og:description" content="Where Birthday Wishes Come True - Make your birthday wish and join the global blessing wall.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo home_url(); ?>">
    <meta property="og:image" content="<?php echo get_template_directory_uri(); ?>/assets/og-image.jpg">
    
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php wp_title('|', true, 'right'); ?>">
    <meta name="twitter:description" content="Where Birthday Wishes Come True - Make your birthday wish and join the global blessing wall.">
    
    <!-- Schema.org markup -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": "<?php bloginfo('name'); ?>",
        "description": "<?php bloginfo('description'); ?>",
        "url": "<?php echo home_url(); ?>"
    }
    </script>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<!-- Analytics tracking - Deferred to ensure jQuery is loaded -->
<script>
// Track page load - wait for jQuery and AJAX object
document.addEventListener('DOMContentLoaded', function() {
    // Wait for jQuery and AJAX object to be available
    function initTracking() {
        if (typeof jQuery !== 'undefined' && typeof happybirthday_ajax !== 'undefined') {
            jQuery(document).ready(function($) {
                // Track page view
                $.post(happybirthday_ajax.ajax_url, {
                    action: 'track_event',
                    event_type: 'page_load',
                    event_data: JSON.stringify({
                        page: window.location.pathname,
                        referrer: document.referrer,
                        user_agent: navigator.userAgent,
                        screen_resolution: screen.width + 'x' + screen.height,
                        timestamp: new Date().toISOString()
                    }),
                    nonce: happybirthday_ajax.nonce
                });
            });
        } else {
            // Retry after 100ms if dependencies not ready
            setTimeout(initTracking, 100);
        }
    }
    initTracking();
});
</script>
