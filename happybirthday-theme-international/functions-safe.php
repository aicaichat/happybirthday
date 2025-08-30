<?php
/**
 * Safe Functions.php - 最小化版本，避免致命错误
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Basic theme setup
function happybirthday_setup() {
    // Add theme support for title tag
    add_theme_support('title-tag');
    
    // Add theme support for post thumbnails
    add_theme_support('post-thumbnails');
    
    // Register navigation menu
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'happybirthday'),
    ));
    
    // Load text domain for translations
    load_theme_textdomain('happybirthday', get_template_directory() . '/languages');
}
add_action('after_setup_theme', 'happybirthday_setup');

// Enqueue scripts and styles - 最小化版本
function happybirthday_scripts() {
    // Styles
    wp_enqueue_style('google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap', array(), '1.0.0');
    wp_enqueue_style('tailwind-css', 'https://cdn.tailwindcss.com', array(), '3.3.0');
    wp_enqueue_style('happybirthday-style', get_stylesheet_uri(), array('google-fonts', 'tailwind-css'), '6.4.0');
    
    // Scripts
    wp_enqueue_script('jquery');
    wp_enqueue_script('happybirthday-main-safe', get_template_directory_uri() . '/js/main.js', array('jquery'), '6.4.0', true);
    
    // Localize script for AJAX
    wp_localize_script('happybirthday-main-safe', 'happybirthday_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('happybirthday_nonce'),
        'locale' => get_locale()
    ));
}
add_action('wp_enqueue_scripts', 'happybirthday_scripts');

// Basic database tables - 简化版本
function happybirthday_create_tables_safe() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Basic wishes table
    $table_name = $wpdb->prefix . 'birthday_wishes';
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(100) DEFAULT '',
        wish text NOT NULL,
        birthday date DEFAULT NULL,
        country varchar(50) DEFAULT '',
        ip_address varchar(45) DEFAULT '',
        user_agent text DEFAULT '',
        likes int DEFAULT 0,
        blessings int DEFAULT 0,
        views int DEFAULT 0,
        is_approved tinyint(1) DEFAULT 1,
        is_featured tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        language varchar(10) DEFAULT 'en_US',
        PRIMARY KEY (id),
        KEY created_at (created_at),
        KEY is_approved (is_approved)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('after_switch_theme', 'happybirthday_create_tables_safe');

// Basic AJAX handlers
function happybirthday_submit_wish_safe() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }
    
    global $wpdb;
    
    // Sanitize input
    $name = sanitize_text_field($_POST['name'] ?? '');
    $wish = sanitize_textarea_field($_POST['wish_text'] ?? $_POST['wish'] ?? '');
    
    // Validate
    if (empty($wish) || strlen($wish) < 2) {
        wp_send_json_error('Please enter your wish');
        return;
    }
    
    // Insert wish
    $result = $wpdb->insert(
        $wpdb->prefix . 'birthday_wishes',
        array(
            'name' => $name,
            'wish' => $wish,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql'),
            'language' => get_locale()
        ),
        array('%s', '%s', '%s', '%s', '%s', '%s')
    );
    
    if ($result === false) {
        wp_send_json_error('Failed to save wish');
        return;
    }
    
    wp_send_json_success(array(
        'id' => $wpdb->insert_id,
        'message' => 'Wish submitted successfully!'
    ));
}
add_action('wp_ajax_submit_wish', 'happybirthday_submit_wish_safe');
add_action('wp_ajax_nopriv_submit_wish', 'happybirthday_submit_wish_safe');

// Get wishes
function happybirthday_get_wishes_safe() {
    global $wpdb;
    
    $limit = intval($_POST['limit'] ?? 20);
    $offset = intval($_POST['offset'] ?? 0);
    
    $wishes = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}birthday_wishes 
         WHERE is_approved = 1 
         ORDER BY created_at DESC 
         LIMIT %d OFFSET %d",
        $limit, $offset
    ));
    
    wp_send_json_success($wishes);
}
add_action('wp_ajax_get_wishes', 'happybirthday_get_wishes_safe');
add_action('wp_ajax_nopriv_get_wishes', 'happybirthday_get_wishes_safe');

// Theme Customizer - 简化版本
function happybirthday_customize_register($wp_customize) {
    // Brand Section
    $wp_customize->add_section('happybirthday_brand', array(
        'title' => 'Brand Settings',
        'priority' => 30,
    ));

    // Main Slogan
    $wp_customize->add_setting('brand_slogan', array(
        'default' => 'Where Birthday Wishes Take Flight',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('brand_slogan', array(
        'label' => 'Main Slogan',
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));

    // Sub Slogan
    $wp_customize->add_setting('brand_sub_slogan', array(
        'default' => 'Blessed by Ancient Wisdom, Empowered by Global Love',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('brand_sub_slogan', array(
        'label' => 'Sub Slogan',
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));
}
add_action('customize_register', 'happybirthday_customize_register');

// 临时禁用复杂的组件以避免错误
// require_once get_template_directory() . '/includes/database-updates.php';
// require_once get_template_directory() . '/includes/guanyin-oracle-data.php';
// require_once get_template_directory() . '/includes/wish-pipeline-api.php';

?>
