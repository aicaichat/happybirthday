<?php
/**
 * Mobile-Optimized Functions.php - 移动端优化版本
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
    wp_enqueue_style('happybirthday-style', get_stylesheet_uri(), array(), '9.0.0');
    
    wp_enqueue_script('jquery');
    wp_enqueue_script('happybirthday-i18n', get_template_directory_uri() . '/js/i18n.js', array('jquery'), '7.7.0', true);
    wp_enqueue_script('happybirthday-flight', get_template_directory_uri() . '/js/flight-system.js', array('jquery'), '7.7.0', true);
    wp_enqueue_script('happybirthday-slip-modal', get_template_directory_uri() . '/js/slip-modal.js', array('jquery', 'happybirthday-i18n'), '7.7.0', true);
    wp_enqueue_script('happybirthday-pipeline', get_template_directory_uri() . '/js/wish-pipeline.js', array('jquery', 'happybirthday-i18n', 'happybirthday-flight', 'happybirthday-slip-modal'), '7.7.0', true);
    wp_enqueue_script('happybirthday-main', get_template_directory_uri() . '/js/main.js', array('jquery', 'happybirthday-i18n', 'happybirthday-pipeline'), '9.1.0', true);
    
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

// Pipeline API 端点
function happybirthday_hba_submit_wish() {
    // 调试信息
    error_log('AJAX Request received: ' . print_r($_POST, true));
    
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        error_log('Nonce verification failed. Nonce: ' . ($_POST['nonce'] ?? 'missing'));
        wp_send_json_error(array('message' => 'Security check failed', 'debug' => 'nonce_failed'));
        return;
    }
    
    global $wpdb;
    
    $wish_text = sanitize_textarea_field($_POST['wish_text']);
    $name = sanitize_text_field($_POST['name'] ?? '');
    
    if (empty($wish_text) || mb_strlen($wish_text) < 2) {
        wp_send_json_error(array('message' => 'Wish text too short'));
        return;
    }
    
    $result = $wpdb->insert(
        $wpdb->prefix . 'birthday_wishes',
        array(
            'name' => $name,
            'wish' => $wish_text,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql'),
            'language' => get_locale(),
            'is_approved' => 1
        ),
        array('%s', '%s', '%s', '%s', '%s', '%s', '%d')
    );
    
    if ($result === false) {
        wp_send_json_error(array('message' => 'Database error'));
        return;
    }
    
    wp_send_json_success(array(
        'id' => $wpdb->insert_id,
        'created_at' => current_time('mysql'),
        'message' => 'Wish submitted successfully'
    ));
}
add_action('wp_ajax_hba_submit_wish', 'happybirthday_hba_submit_wish');
add_action('wp_ajax_nopriv_hba_submit_wish', 'happybirthday_hba_submit_wish');

// 抽签API
function happybirthday_hba_draw_lot() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
        return;
    }
    
    $wish_id = intval($_POST['wish_id']);
    if (!$wish_id) {
        wp_send_json_error(array('message' => 'Invalid wish ID'));
        return;
    }
    
    $lot_no = rand(1, 100);
    
    if ($lot_no <= 28) {
        $grade = '上签';
        $category = 'superior';
    } elseif ($lot_no <= 72) {
        $grade = '中签';
        $category = 'medium';
    } else {
        $grade = '下签';
        $category = 'inferior';
    }
    
    $lot_data = array(
        'lot_no' => $lot_no,
        'grade' => $grade,
        'category' => $category,
        'title' => array(
            'zh' => "第{$lot_no}签 - 大吉",
            'en' => "Lot {$lot_no} - Great Fortune"
        ),
        'text' => array(
            'zh' => '心诚则灵，愿望成真。',
            'en' => 'Sincere heart brings spirit, wishes come true.'
        ),
        'interpretation' => array(
            'zh' => '诚心祈愿，必有回应。此签吉利，凡事如意。',
            'en' => 'Sincere prayers will be answered. This oracle is auspicious, all matters go as wished.'
        ),
        'solution' => array(
            'zh' => array('保持信心', '坚持努力', '心存善念', '感恩生活'),
            'en' => array('Keep faith', 'Persist in effort', 'Maintain kindness', 'Be grateful')
        ),
        'energy_hint' => $grade === '上签' ? rand(70, 90) : ($grade === '中签' ? rand(40, 70) : rand(20, 50))
    );
    
    wp_send_json_success($lot_data);
}
add_action('wp_ajax_hba_draw_lot', 'happybirthday_hba_draw_lot');
add_action('wp_ajax_nopriv_hba_draw_lot', 'happybirthday_hba_draw_lot');

// 能量分配API
function happybirthday_hba_assign_energy() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
        return;
    }
    
    $wish_id = intval($_POST['wish_id']);
    $lot_no = intval($_POST['lot_no']);
    
    if (!$wish_id || !$lot_no) {
        wp_send_json_error(array('message' => 'Invalid parameters'));
        return;
    }
    
    $energy_value = ($lot_no <= 28) ? rand(70, 90) : (($lot_no <= 72) ? rand(40, 70) : rand(20, 50));
    $palace = rand(1, 9);
    
    $energy_data = array(
        'wish_id' => $wish_id,
        'palace' => $palace,
        'palace_name' => "第{$palace}宫",
        'gate' => '开门',
        'star' => '天辅星',
        'stems' => array('甲', '乙'),
        'energy_value' => $energy_value,
        'target' => array(
            'x' => 0.1 + ($palace % 3) * 0.4 + rand(-30, 30) / 1000,
            'y' => 0.1 + floor(($palace - 1) / 3) * 0.4 + rand(-30, 30) / 1000
        )
    );
    
    wp_send_json_success($energy_data);
}
add_action('wp_ajax_hba_assign_energy', 'happybirthday_hba_assign_energy');
add_action('wp_ajax_nopriv_hba_assign_energy', 'happybirthday_hba_assign_energy');

// 事件追踪API
function happybirthday_track_event() {
    // 简化版本，只记录到错误日志
    $event_type = sanitize_text_field($_POST['event_type'] ?? 'unknown');
    $event_data = sanitize_textarea_field($_POST['event_data'] ?? '');
    
    error_log("HappyBirthday Event: {$event_type} - {$event_data}");
    
    wp_send_json_success('Event tracked');
}
add_action('wp_ajax_track_event', 'happybirthday_track_event');
add_action('wp_ajax_nopriv_track_event', 'happybirthday_track_event');

// Slip modal blessing API
function happybirthday_bless_wish() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
        return;
    }
    
        $wish_id = intval($_POST['wish_id']);
    if (!$wish_id) {
        wp_send_json_error(array('message' => 'Invalid wish ID'));
        return;
    }
    
    global $wpdb;
    
    // 增加祝福计数
    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->prefix}birthday_wishes SET blessings = blessings + 1 WHERE id = %d",
        $wish_id
    ));
    
    // 获取更新后的数据
    $wish = $wpdb->get_row($wpdb->prepare(
        "SELECT blessings FROM {$wpdb->prefix}birthday_wishes WHERE id = %d",
        $wish_id
    ), ARRAY_A);
    
    wp_send_json_success(array(
        'new_blessings' => intval($wish['blessings']),
        'message' => 'Blessing added successfully'
    ));
}
add_action('wp_ajax_bless_wish', 'happybirthday_bless_wish');
add_action('wp_ajax_nopriv_bless_wish', 'happybirthday_bless_wish');

// 简单的测试端点
function happybirthday_test_ajax() {
    wp_send_json_success(array(
        'message' => 'AJAX connection working',
        'timestamp' => current_time('mysql'),
        'nonce_valid' => wp_verify_nonce($_POST['nonce'] ?? '', 'happybirthday_nonce')
    ));
}
add_action('wp_ajax_test_ajax', 'happybirthday_test_ajax');
add_action('wp_ajax_nopriv_test_ajax', 'happybirthday_test_ajax');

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