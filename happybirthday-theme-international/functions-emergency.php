<?php
/**
 * Emergency Functions.php - 紧急修复版本
 */

if (!defined('ABSPATH')) {
    exit;
}

// Basic theme setup
function happybirthday_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    register_nav_menus(array('primary' => 'Primary Menu'));
    load_theme_textdomain('happybirthday', get_template_directory() . '/languages');
}
add_action('after_setup_theme', 'happybirthday_setup');

// Enqueue scripts and styles
function happybirthday_scripts() {
    wp_enqueue_style('google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap');
    wp_enqueue_style('tailwind-css', 'https://cdn.tailwindcss.com');
    wp_enqueue_style('happybirthday-style', get_stylesheet_uri(), array(), '7.5.0');
    
    wp_enqueue_script('jquery');
    wp_enqueue_script('happybirthday-main', get_template_directory_uri() . '/js/main.js', array('jquery'), '7.5.0', true);
    
    wp_localize_script('happybirthday-main', 'happybirthday_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('happybirthday_nonce'),
        'locale' => get_locale()
    ));
}
add_action('wp_enqueue_scripts', 'happybirthday_scripts');

// 创建基础数据表
function happybirthday_create_table() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    $table_name = $wpdb->prefix . 'birthday_wishes';
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(100) DEFAULT '',
        wish text NOT NULL,
        ip_address varchar(45) DEFAULT '',
        user_agent text DEFAULT '',
        likes int DEFAULT 0,
        blessings int DEFAULT 0,
        views int DEFAULT 0,
        is_approved tinyint(1) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        language varchar(10) DEFAULT 'en_US',
        PRIMARY KEY (id),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
add_action('after_switch_theme', 'happybirthday_create_table');

// 基础愿望提交 - 匹配main.js的调用
function happybirthday_submit_wish() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }
    
    global $wpdb;
    
    $name = sanitize_text_field($_POST['name'] ?? '');
    $wish = sanitize_textarea_field($_POST['wish'] ?? '');
    
    if (empty($wish) || strlen($wish) < 2) {
        wp_send_json_error('Please enter your wish');
        return;
    }
    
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
        'wish_id' => $wpdb->insert_id,
        'message' => 'Wish submitted successfully!'
    ));
}
add_action('wp_ajax_submit_wish', 'happybirthday_submit_wish');
add_action('wp_ajax_nopriv_submit_wish', 'happybirthday_submit_wish');

// 获取愿望列表
function happybirthday_get_wishes() {
    global $wpdb;
    
    $limit = intval($_POST['limit'] ?? 20);
    $offset = intval($_POST['offset'] ?? 0);
    
    $wishes = $wpdb->get_results($wpdb->prepare(
        "SELECT *, DATE_FORMAT(created_at, '%%M %%d') as time 
         FROM {$wpdb->prefix}birthday_wishes 
         WHERE is_approved = 1 
         ORDER BY created_at DESC 
         LIMIT %d OFFSET %d",
        $limit, $offset
    ), ARRAY_A);
    
    wp_send_json_success($wishes);
}
add_action('wp_ajax_get_wishes', 'happybirthday_get_wishes');
add_action('wp_ajax_nopriv_get_wishes', 'happybirthday_get_wishes');

// 获取统计
function happybirthday_get_stats() {
    global $wpdb;
    
    $total = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE is_approved = 1");
    $today = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE DATE(created_at) = %s AND is_approved = 1",
        current_time('Y-m-d')
    ));
    
    wp_send_json_success(array(
        'total' => intval($total),
        'today' => intval($today)
    ));
}
add_action('wp_ajax_get_stats', 'happybirthday_get_stats');
add_action('wp_ajax_nopriv_get_stats', 'happybirthday_get_stats');

// Theme Customizer
function happybirthday_customize_register($wp_customize) {
    $wp_customize->add_section('happybirthday_brand', array(
        'title' => 'Brand Settings',
        'priority' => 30,
    ));

    $wp_customize->add_setting('brand_slogan', array(
        'default' => 'Where Birthday Wishes Take Flight',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('brand_slogan', array(
        'label' => 'Main Slogan',
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));

    $wp_customize->add_setting('brand_sub_slogan', array(
        'default' => 'Blessed by Ancient Wisdom, Empowered by Global Love',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('brand_sub_slogan', array(
        'label' => 'Sub Slogan',
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));

    $wp_customize->add_setting('hero_title', array(
        'default' => 'Make Your Birthday Wish',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('hero_title', array(
        'label' => 'Hero Title',
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));

    $wp_customize->add_setting('cta_button_text', array(
        'default' => 'Make My Wish Now',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('cta_button_text', array(
        'label' => 'CTA Button Text',
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));
}
add_action('customize_register', 'happybirthday_customize_register');

?>
