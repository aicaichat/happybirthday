<?php
/**
 * Optimized Functions.php - 使用数据库存储签文
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Basic theme setup
function happybirthday_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'happybirthday'),
    ));
    
    load_theme_textdomain('happybirthday', get_template_directory() . '/languages');
}
add_action('after_setup_theme', 'happybirthday_setup');

// Enqueue scripts and styles
function happybirthday_scripts() {
    // Styles
    wp_enqueue_style('google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap', array(), '1.0.0');
    wp_enqueue_style('tailwind-css', 'https://cdn.tailwindcss.com', array(), '3.3.0');
    wp_enqueue_style('happybirthday-style', get_stylesheet_uri(), array('google-fonts', 'tailwind-css'), '6.5.0');
    
    // Ensure jQuery is loaded
    if (!wp_script_is('jquery', 'enqueued')) {
        wp_enqueue_script('jquery');
    }
    
    // Scripts with proper dependencies
    wp_enqueue_script('happybirthday-i18n', get_template_directory_uri() . '/js/i18n.js', array('jquery'), '2.0.0', true);
    wp_enqueue_script('happybirthday-flight', get_template_directory_uri() . '/js/flight-system.js', array('jquery'), '2.0.0', true);
    wp_enqueue_script('happybirthday-slip-modal', get_template_directory_uri() . '/js/slip-modal.js', array('jquery', 'happybirthday-i18n'), '2.0.0', true);
    wp_enqueue_script('happybirthday-pipeline', get_template_directory_uri() . '/js/wish-pipeline.js', array('jquery', 'happybirthday-i18n', 'happybirthday-flight', 'happybirthday-slip-modal'), '2.0.0', true);
    wp_enqueue_script('happybirthday-main', get_template_directory_uri() . '/js/main.js', array('jquery', 'happybirthday-i18n', 'happybirthday-pipeline'), '2.1.0', true);
    
    // Localize script for AJAX
    wp_localize_script('happybirthday-main', 'happybirthday_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('happybirthday_nonce'),
        'locale' => get_locale(),
        'theme_url' => get_template_directory_uri()
    ));
}
add_action('wp_enqueue_scripts', 'happybirthday_scripts');

// Create database tables
function happybirthday_create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Wishes table
    $wishes_table = $wpdb->prefix . 'birthday_wishes';
    $wishes_sql = "CREATE TABLE $wishes_table (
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
        lot_no tinyint(3) DEFAULT NULL,
        grade varchar(20) DEFAULT NULL,
        palace tinyint(1) DEFAULT NULL,
        gate varchar(50) DEFAULT NULL,
        star varchar(50) DEFAULT NULL,
        stems text DEFAULT NULL,
        energy_value tinyint(3) DEFAULT NULL,
        target_x decimal(5,3) DEFAULT NULL,
        target_y decimal(5,3) DEFAULT NULL,
        share_card_url varchar(255) DEFAULT NULL,
        deterministic_seed varchar(32) DEFAULT NULL,
        qimen_data text DEFAULT NULL,
        PRIMARY KEY (id),
        KEY created_at (created_at),
        KEY is_approved (is_approved),
        KEY energy_value (energy_value),
        KEY lot_no (lot_no)
    ) $charset_collate;";
    
    // Oracle lots table
    $oracle_table = $wpdb->prefix . 'guanyin_oracle_lots';
    $oracle_sql = "CREATE TABLE $oracle_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        lot_no tinyint(3) NOT NULL,
        grade varchar(20) NOT NULL,
        category varchar(20) NOT NULL,
        title_zh varchar(100) NOT NULL,
        title_en varchar(100) NOT NULL,
        poem_zh text NOT NULL,
        poem_en text NOT NULL,
        interpretation_zh text NOT NULL,
        interpretation_en text NOT NULL,
        advice_zh text NOT NULL,
        advice_en text NOT NULL,
        energy_hint tinyint(3) DEFAULT 50,
        keywords_zh varchar(255) DEFAULT '',
        keywords_en varchar(255) DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY lot_no (lot_no),
        KEY grade (grade),
        KEY category (category)
    ) $charset_collate;";
    
    // Analytics table
    $analytics_table = $wpdb->prefix . 'birthday_analytics';
    $analytics_sql = "CREATE TABLE $analytics_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        event_type varchar(50) NOT NULL,
        event_data text DEFAULT '',
        user_id mediumint(9) DEFAULT NULL,
        session_id varchar(100) DEFAULT '',
        ip_address varchar(45) DEFAULT '',
        user_agent text DEFAULT '',
        referrer text DEFAULT '',
        page_url text DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY event_type (event_type),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($wishes_sql);
    dbDelta($oracle_sql);
    dbDelta($analytics_sql);
    
    // Initialize oracle data
    OracleDatabase::init();
}
add_action('after_switch_theme', 'happybirthday_create_tables');

// Include components
require_once get_template_directory() . '/includes/oracle-database.php';
require_once get_template_directory() . '/includes/guanyin-oracle-data-db.php';

// Simplified API handlers
function happybirthday_hba_submit_wish() {
    try {
        if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
            throw new Exception('Invalid nonce', 403);
        }
        
        global $wpdb;
        
        $wish_text = sanitize_textarea_field($_POST['wish_text']);
        $name = sanitize_text_field($_POST['name'] ?? '');
        $lang = sanitize_text_field($_POST['lang'] ?? 'zh_CN');
        
        if (empty($wish_text) || mb_strlen($wish_text) < 2) {
            throw new Exception('Wish text too short', 400);
        }
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'birthday_wishes',
            array(
                'name' => $name,
                'wish' => $wish_text,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'created_at' => current_time('mysql'),
                'language' => $lang,
                'is_approved' => 1
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%d')
        );
        
        if ($result === false) {
            throw new Exception('Database error: ' . $wpdb->last_error, 500);
        }
        
        wp_send_json_success(array(
            'id' => $wpdb->insert_id,
            'created_at' => current_time('mysql'),
            'message' => 'Wish submitted successfully'
        ));
        
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => $e->getMessage(),
            'code' => $e->getCode()
        ));
    }
}
add_action('wp_ajax_hba_submit_wish', 'happybirthday_hba_submit_wish');
add_action('wp_ajax_nopriv_hba_submit_wish', 'happybirthday_hba_submit_wish');

function happybirthday_hba_draw_lot() {
    try {
        if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
            throw new Exception('Invalid nonce', 403);
        }
        
        $wish_id = intval($_POST['wish_id']);
        if (!$wish_id) {
            throw new Exception('Invalid wish ID', 400);
        }
        
        // Draw random lot from database
        $lot_data = GuanyinOracleDataDB::draw_lot();
        
        if (!$lot_data) {
            throw new Exception('Failed to draw lot', 500);
        }
        
        // Update wish with lot data
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'birthday_wishes',
            array('lot_no' => $lot_data['lot_no'], 'grade' => $lot_data['grade']),
            array('id' => $wish_id),
            array('%d', '%s'),
            array('%d')
        );
        
        wp_send_json_success($lot_data);
        
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => $e->getMessage(),
            'code' => $e->getCode()
        ));
    }
}
add_action('wp_ajax_hba_draw_lot', 'happybirthday_hba_draw_lot');
add_action('wp_ajax_nopriv_hba_draw_lot', 'happybirthday_hba_draw_lot');

function happybirthday_hba_assign_energy() {
    try {
        if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
            throw new Exception('Invalid nonce', 403);
        }
        
        $wish_id = intval($_POST['wish_id']);
        $lot_no = intval($_POST['lot_no']);
        
        if (!$wish_id || !$lot_no) {
            throw new Exception('Invalid parameters', 400);
        }
        
        // Simple energy calculation
        $energy_value = 30 + rand(0, 40); // 30-70 range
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
                'x' => 0.2 + ($palace % 3) * 0.3 + rand(-50, 50) / 1000,
                'y' => 0.2 + floor(($palace - 1) / 3) * 0.3 + rand(-50, 50) / 1000
            )
        );
        
        // Update wish with energy data
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'birthday_wishes',
            array(
                'palace' => $palace,
                'energy_value' => $energy_value,
                'target_x' => $energy_data['target']['x'],
                'target_y' => $energy_data['target']['y']
            ),
            array('id' => $wish_id),
            array('%d', '%d', '%f', '%f'),
            array('%d')
        );
        
        wp_send_json_success($energy_data);
        
    } catch (Exception $e) {
        wp_send_json_error(array(
            'message' => $e->getMessage(),
            'code' => $e->getCode()
        ));
    }
}
add_action('wp_ajax_hba_assign_energy', 'happybirthday_hba_assign_energy');
add_action('wp_ajax_nopriv_hba_assign_energy', 'happybirthday_hba_assign_energy');

// Get wishes for wall
function happybirthday_get_wishes() {
    global $wpdb;
    
    $limit = intval($_POST['limit'] ?? 20);
    $offset = intval($_POST['offset'] ?? 0);
    
    $wishes = $wpdb->get_results($wpdb->prepare(
        "SELECT *, DATE_FORMAT(created_at, '%%M %%d') as formatted_date 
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

// Theme Customizer
function happybirthday_customize_register($wp_customize) {
    // Brand Section
    $wp_customize->add_section('happybirthday_brand', array(
        'title' => __('Brand Settings', 'happybirthday'),
        'priority' => 30,
        'description' => __('Customize your brand messages and slogans', 'happybirthday'),
    ));

    // Main Slogan
    $wp_customize->add_setting('brand_slogan', array(
        'default' => 'Where Birthday Wishes Take Flight',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('brand_slogan', array(
        'label' => __('Main Slogan', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
        'description' => __('The main brand slogan displayed prominently', 'happybirthday'),
    ));

    // Sub Slogan
    $wp_customize->add_setting('brand_sub_slogan', array(
        'default' => 'Blessed by Ancient Wisdom, Empowered by Global Love',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('brand_sub_slogan', array(
        'label' => __('Sub Slogan', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
        'description' => __('The supporting slogan that explains the empowerment', 'happybirthday'),
    ));

    // Hero Title
    $wp_customize->add_setting('hero_title', array(
        'default' => 'Make Your Birthday Wish',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('hero_title', array(
        'label' => __('Hero Title', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
        'description' => __('The main headline on the homepage', 'happybirthday'),
    ));

    // CTA Button Text
    $wp_customize->add_setting('cta_button_text', array(
        'default' => 'Make My Wish Now',
        'sanitize_callback' => 'sanitize_text_field',
    ));

    $wp_customize->add_control('cta_button_text', array(
        'label' => __('CTA Button Text', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
        'description' => __('The main call-to-action button text', 'happybirthday'),
    ));
}
add_action('customize_register', 'happybirthday_customize_register');

// Admin menu
function happybirthday_admin_menu() {
    add_menu_page(
        'Birthday Wishes',
        'Birthday Wishes',
        'manage_options',
        'birthday-wishes',
        'happybirthday_admin_page',
        'dashicons-star-filled',
        30
    );
    
    add_submenu_page(
        'birthday-wishes',
        'Oracle Management',
        'Oracle Management',
        'manage_options',
        'oracle-management',
        'happybirthday_oracle_admin'
    );
    
    add_submenu_page(
        'birthday-wishes',
        'Oracle Migration',
        'Oracle Migration',
        'manage_options',
        'oracle-migration',
        'happybirthday_oracle_migration'
    );
}
add_action('admin_menu', 'happybirthday_admin_menu');

function happybirthday_admin_page() {
    echo '<div class="wrap">';
    echo '<h1>Birthday Wishes Management</h1>';
    echo '<p>Basic admin interface - wishes management coming soon.</p>';
    echo '</div>';
}

function happybirthday_oracle_admin() {
    if (isset($_POST['import_oracle_data'])) {
        $result = GuanyinOracleDataDB::admin_import_complete_data();
        echo '<div class="notice notice-' . ($result['success'] ? 'success' : 'error') . '">';
        echo '<p>' . esc_html($result['message']) . '</p>';
        echo '</div>';
    }
    
    $status = GuanyinOracleDataDB::get_database_status();
    
    echo '<div class="wrap">';
    echo '<h1>Oracle Management</h1>';
    echo '<h2>Database Status</h2>';
    echo '<table class="widefat">';
    echo '<tr><td>Table Exists:</td><td>' . ($status['table_exists'] ? 'Yes' : 'No') . '</td></tr>';
    echo '<tr><td>Oracle Count:</td><td>' . $status['count'] . '</td></tr>';
    echo '<tr><td>Status:</td><td>' . $status['status'] . '</td></tr>';
    echo '</table>';
    
    if ($status['count'] < 100) {
        echo '<form method="post">';
        echo '<p><strong>Import Complete Oracle Data</strong></p>';
        echo '<p>This will import all 100 oracle lots from the data file to database.</p>';
        echo '<p><input type="submit" name="import_oracle_data" class="button-primary" value="Import Complete Oracle Data" /></p>';
        echo '</form>';
    }
    
    echo '</div>';
}

function happybirthday_oracle_migration() {
    include get_template_directory() . '/admin/oracle-migration.php';
}

?>
