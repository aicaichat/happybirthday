<?php
/**
 * HappyBirthday Theme Functions
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Theme setup
function happybirthday_setup() {
    // Add theme support
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption'));
    
    // Add internationalization support
    load_theme_textdomain('happybirthday', get_template_directory() . '/languages');
    
    // Register menus
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'happybirthday'),
    ));
}
add_action('after_setup_theme', 'happybirthday_setup');

// Enqueue scripts and styles
function happybirthday_scripts() {
    // Styles - 确保正确的加载顺序
    wp_enqueue_style('google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap', array(), '1.0.0');
    wp_enqueue_style('tailwind-css', 'https://cdn.tailwindcss.com', array(), '3.3.0');
    wp_enqueue_style('happybirthday-style', get_stylesheet_uri(), array('google-fonts', 'tailwind-css'), '6.3.0');
    
    // 确保jQuery正确加载
    if (!wp_script_is('jquery', 'enqueued')) {
        wp_enqueue_script('jquery');
    }
    
    // Scripts - 明确依赖jQuery
    wp_enqueue_script('happybirthday-i18n', get_template_directory_uri() . '/js/i18n.js', array('jquery'), '1.0.1', true);
            wp_enqueue_script('happybirthday-flight', get_template_directory_uri() . '/js/flight-system.js', array('jquery'), '1.1.0', true);
    wp_enqueue_script('happybirthday-slip-modal', get_template_directory_uri() . '/js/slip-modal.js', array('jquery', 'happybirthday-i18n'), '1.0.1', true);
    wp_enqueue_script('happybirthday-pipeline', get_template_directory_uri() . '/js/wish-pipeline.js', array('jquery', 'happybirthday-i18n', 'happybirthday-flight', 'happybirthday-slip-modal'), '1.3.0', true);
    wp_enqueue_script('happybirthday-main', get_template_directory_uri() . '/js/main.js', array('jquery', 'happybirthday-i18n', 'happybirthday-pipeline'), '2.1.0', true);
    
    // Localize script for AJAX
    wp_localize_script('happybirthday-main', 'happybirthday_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('happybirthday_nonce'),
        'locale' => get_locale(),
        'is_english' => strpos(get_locale(), 'en') === 0,
    ));
}
add_action('wp_enqueue_scripts', 'happybirthday_scripts');

// Create database tables on theme activation
function happybirthday_create_tables() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    
    // Wishes table
    $wishes_table = $wpdb->prefix . 'birthday_wishes';
    $wishes_sql = "CREATE TABLE $wishes_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(100) DEFAULT '',
        wish text NOT NULL,
        birthday varchar(10) DEFAULT '',
        country varchar(100) DEFAULT '',
        ip_address varchar(45) DEFAULT '',
        user_agent text DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        is_approved tinyint(1) DEFAULT 1,
        is_featured tinyint(1) DEFAULT 0,
        likes_count int(11) DEFAULT 0,
        blessings_count int(11) DEFAULT 0,
        views_count int(11) DEFAULT 0,
        PRIMARY KEY (id),
        KEY created_at (created_at),
        KEY is_approved (is_approved),
        KEY likes_count (likes_count),
        KEY blessings_count (blessings_count)
    ) $charset_collate;";
    
    // Wish interactions table
    $interactions_table = $wpdb->prefix . 'wish_interactions';
    $interactions_sql = "CREATE TABLE $interactions_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        wish_id mediumint(9) NOT NULL,
        user_ip varchar(45) NOT NULL,
        interaction_type enum('like', 'bless', 'view') NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY unique_interaction (wish_id, user_ip, interaction_type),
        KEY wish_id (wish_id),
        KEY interaction_type (interaction_type),
        KEY created_at (created_at)
    ) $charset_collate;";

    // Celebrity birthdays table
    $celebrities_table = $wpdb->prefix . 'celebrity_birthdays';
    $celebrities_sql = "CREATE TABLE $celebrities_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(100) NOT NULL,
        name_en varchar(100),
        profession varchar(100),
        birth_date date NOT NULL,
        birth_year int,
        death_year int DEFAULT NULL,
        nationality varchar(50),
        avatar_url varchar(255),
        description text,
        achievements text,
        famous_works text,
        zodiac_sign varchar(20),
        is_featured tinyint(1) DEFAULT 0,
        blessing_count int DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY birth_date (birth_date),
        KEY is_featured (is_featured),
        KEY nationality (nationality)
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
        KEY created_at (created_at),
        KEY session_id (session_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($wishes_sql);
    dbDelta($interactions_sql);
    dbDelta($celebrities_sql);
    dbDelta($analytics_sql);
    
    // Initialize celebrity data if table is empty
    $celebrity_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}celebrity_birthdays");
    if ($celebrity_count == 0) {
        happybirthday_init_celebrity_data();
    }
}
add_action('after_switch_theme', 'happybirthday_create_tables');

// Initialize celebrity birthday data
function happybirthday_init_celebrity_data() {
    global $wpdb;
    
    $celebrities = [
        // 1月名人
        ['name' => '马丁·路德·金', 'name_en' => 'Martin Luther King Jr.', 'profession' => '民权领袖', 'birth_date' => '1929-01-15', 'birth_year' => 1929, 'death_year' => 1968, 'nationality' => '美国', 'description' => '美国民权运动领袖，诺贝尔和平奖获得者', 'achievements' => '领导美国民权运动，发表著名演讲《我有一个梦想》', 'zodiac_sign' => 'Capricorn', 'is_featured' => 1],
        ['name' => '本杰明·富兰克林', 'name_en' => 'Benjamin Franklin', 'profession' => '政治家、科学家', 'birth_date' => '1706-01-17', 'birth_year' => 1706, 'death_year' => 1790, 'nationality' => '美国', 'description' => '美国开国元勋之一，著名的政治家、外交家、科学家', 'achievements' => '参与起草《独立宣言》，发明避雷针', 'zodiac_sign' => 'Capricorn', 'is_featured' => 1],
        
        // 2月名人  
        ['name' => '史蒂夫·乔布斯', 'name_en' => 'Steve Jobs', 'profession' => '企业家', 'birth_date' => '1955-02-24', 'birth_year' => 1955, 'death_year' => 2011, 'nationality' => '美国', 'description' => '苹果公司联合创始人，改变了个人电脑、音乐和移动通信行业', 'achievements' => '创立苹果公司，推出iPhone、iPad等革命性产品', 'zodiac_sign' => 'Pisces', 'is_featured' => 1],
        ['name' => '爱因斯坦', 'name_en' => 'Albert Einstein', 'profession' => '物理学家', 'birth_date' => '1879-03-14', 'birth_year' => 1879, 'death_year' => 1955, 'nationality' => '德国', 'description' => '20世纪最伟大的物理学家，相对论的提出者', 'achievements' => '提出相对论，获得诺贝尔物理学奖', 'zodiac_sign' => 'Pisces', 'is_featured' => 1],
        
        // 3月名人
        ['name' => '梵高', 'name_en' => 'Vincent van Gogh', 'profession' => '画家', 'birth_date' => '1853-03-30', 'birth_year' => 1853, 'death_year' => 1890, 'nationality' => '荷兰', 'description' => '后印象派画家，作品充满独特的艺术风格', 'achievements' => '创作《星夜》《向日葵》等传世名作', 'zodiac_sign' => 'Aries', 'is_featured' => 1],
        
        // 4月名人
        ['name' => '莎士比亚', 'name_en' => 'William Shakespeare', 'profession' => '剧作家、诗人', 'birth_date' => '1564-04-23', 'birth_year' => 1564, 'death_year' => 1616, 'nationality' => '英国', 'description' => '英国文学史上最杰出的戏剧家和诗人', 'achievements' => '创作《哈姆雷特》《罗密欧与朱丽叶》等经典作品', 'zodiac_sign' => 'Taurus', 'is_featured' => 1],
        
        // 5月名人
        ['name' => '可可·香奈儿', 'name_en' => 'Coco Chanel', 'profession' => '时装设计师', 'birth_date' => '1883-08-19', 'birth_year' => 1883, 'death_year' => 1971, 'nationality' => '法国', 'description' => '革命性的时装设计师，香奈儿品牌创始人', 'achievements' => '创立香奈儿品牌，推出经典的小黑裙和香奈儿5号香水', 'zodiac_sign' => 'Leo', 'is_featured' => 1],
        
        // 6月名人
        ['name' => '玛丽莲·梦露', 'name_en' => 'Marilyn Monroe', 'profession' => '演员', 'birth_date' => '1926-06-01', 'birth_year' => 1926, 'death_year' => 1962, 'nationality' => '美国', 'description' => '20世纪最著名的电影明星和性感偶像', 'achievements' => '主演《七年之痒》等经典电影', 'zodiac_sign' => 'Gemini', 'is_featured' => 1],
        
        // 7月名人
        ['name' => '尼尔森·曼德拉', 'name_en' => 'Nelson Mandela', 'profession' => '政治家', 'birth_date' => '1918-07-18', 'birth_year' => 1918, 'death_year' => 2013, 'nationality' => '南非', 'description' => '南非反种族隔离革命家，首位黑人总统', 'achievements' => '领导反种族隔离斗争，获得诺贝尔和平奖', 'zodiac_sign' => 'Cancer', 'is_featured' => 1],
        
        // 8月名人
        ['name' => '迈克尔·杰克逊', 'name_en' => 'Michael Jackson', 'profession' => '歌手', 'birth_date' => '1958-08-29', 'birth_year' => 1958, 'death_year' => 2009, 'nationality' => '美国', 'description' => '流行音乐之王，世界上最成功的艺人之一', 'achievements' => '创作《Thriller》等经典专辑，革新了音乐录影带', 'zodiac_sign' => 'Virgo', 'is_featured' => 1],
        
        // 9月名人
        ['name' => '特蕾莎修女', 'name_en' => 'Mother Teresa', 'profession' => '慈善家', 'birth_date' => '1910-08-26', 'birth_year' => 1910, 'death_year' => 1997, 'nationality' => '阿尔巴尼亚', 'description' => '诺贝尔和平奖获得者，致力于帮助贫困人群', 'achievements' => '在印度加尔各答服务贫民，获得诺贝尔和平奖', 'zodiac_sign' => 'Virgo', 'is_featured' => 1],
        
        // 10月名人
        ['name' => '约翰·列侬', 'name_en' => 'John Lennon', 'profession' => '音乐家', 'birth_date' => '1940-10-09', 'birth_year' => 1940, 'death_year' => 1980, 'nationality' => '英国', 'description' => '披头士乐队成员，和平主义者', 'achievements' => '创作《Imagine》等经典歌曲，推动和平运动', 'zodiac_sign' => 'Libra', 'is_featured' => 1],
        
        // 11月名人
        ['name' => '玛丽·居里', 'name_en' => 'Marie Curie', 'profession' => '物理学家、化学家', 'birth_date' => '1867-11-07', 'birth_year' => 1867, 'death_year' => 1934, 'nationality' => '波兰', 'description' => '首位获得诺贝尔奖的女性，唯一获得两个不同学科诺贝尔奖的人', 'achievements' => '发现镭和钋元素，获得物理学和化学诺贝尔奖', 'zodiac_sign' => 'Scorpio', 'is_featured' => 1],
        
        // 12月名人
        ['name' => '沃尔特·迪士尼', 'name_en' => 'Walt Disney', 'profession' => '动画师、企业家', 'birth_date' => '1901-12-05', 'birth_year' => 1901, 'death_year' => 1966, 'nationality' => '美国', 'description' => '迪士尼公司创始人，动画电影先驱', 'achievements' => '创造米老鼠，制作首部长篇动画电影《白雪公主》', 'zodiac_sign' => 'Sagittarius', 'is_featured' => 1],
        
        // 今天的测试数据（使用今天的日期）
        ['name' => '测试名人', 'name_en' => 'Test Celebrity', 'profession' => '测试职业', 'birth_date' => date('Y-m-d'), 'birth_year' => 1990, 'death_year' => null, 'nationality' => '测试国家', 'description' => '这是一个测试名人，用于展示今日生日功能', 'achievements' => '测试成就', 'zodiac_sign' => 'Aquarius', 'is_featured' => 0]
    ];
    
    foreach ($celebrities as $celebrity) {
        $wpdb->insert(
            $wpdb->prefix . 'celebrity_birthdays',
            $celebrity,
            ['%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d']
        );
    }
}

// AJAX handler for submitting wishes
function happybirthday_submit_wish() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    
    // Sanitize input
    $name = sanitize_text_field($_POST['name']);
    $wish = sanitize_textarea_field($_POST['wish']);
    $birthday = sanitize_text_field($_POST['birthday']);
    $country = sanitize_text_field($_POST['country']);
    
    // Validate required fields
    if (empty($wish)) {
        wp_send_json_error('Wish is required');
        return;
    }
    
    // Get user info
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    // Insert wish
    $result = $wpdb->insert(
        $wpdb->prefix . 'birthday_wishes',
        array(
            'name' => $name,
            'wish' => $wish,
            'birthday' => $birthday,
            'country' => $country,
            'ip_address' => $ip_address,
            'user_agent' => $user_agent,
        ),
        array('%s', '%s', '%s', '%s', '%s', '%s')
    );
    
    if ($result) {
        // Track analytics
        happybirthday_track_event('wish_submitted', array(
            'wish_id' => $wpdb->insert_id,
            'has_name' => !empty($name),
            'has_birthday' => !empty($birthday),
            'has_country' => !empty($country),
        ));
        
        wp_send_json_success(array(
            'message' => 'Wish submitted successfully!',
            'wish_id' => $wpdb->insert_id
        ));
    } else {
        wp_send_json_error('Failed to submit wish');
    }
}
add_action('wp_ajax_submit_wish', 'happybirthday_submit_wish');
add_action('wp_ajax_nopriv_submit_wish', 'happybirthday_submit_wish');

// AJAX handler for getting wishes
function happybirthday_get_wishes() {
    global $wpdb;
    
    $limit = intval($_POST['limit']) ?: 6;
    $offset = intval($_POST['offset']) ?: 0;
    $user_ip = $_SERVER['REMOTE_ADDR'];
    
    $wishes = $wpdb->get_results($wpdb->prepare(
        "SELECT w.*, 
                (SELECT COUNT(*) FROM {$wpdb->prefix}wish_interactions 
                 WHERE wish_id = w.id AND user_ip = %s AND interaction_type = 'like') as user_liked,
                (SELECT COUNT(*) FROM {$wpdb->prefix}wish_interactions 
                 WHERE wish_id = w.id AND user_ip = %s AND interaction_type = 'bless') as user_blessed
         FROM {$wpdb->prefix}birthday_wishes w
         WHERE w.is_approved = 1 
         ORDER BY w.created_at DESC 
         LIMIT %d OFFSET %d",
        $user_ip, $user_ip, $limit, $offset
    ));
    
    // Format wishes for display
    $formatted_wishes = array();
    foreach ($wishes as $wish) {
        $time_ago = human_time_diff(strtotime($wish->created_at), current_time('timestamp')) . ' ago';
        
        $formatted_wishes[] = array(
            'id' => $wish->id,
            'name' => $wish->name ?: 'Anonymous',
            'wish' => $wish->wish,
            'birthday' => $wish->birthday,
            'country' => $wish->country,
            'time' => $time_ago,
            'likes' => intval($wish->likes_count),
            'blessings' => intval($wish->blessings_count),
            'views' => intval($wish->views_count),
            'liked' => intval($wish->user_liked) > 0,
            'blessed' => intval($wish->user_blessed) > 0
        );
    }
    
    wp_send_json_success($formatted_wishes);
}
add_action('wp_ajax_get_wishes', 'happybirthday_get_wishes');
add_action('wp_ajax_nopriv_get_wishes', 'happybirthday_get_wishes');

// AJAX handler for wish interactions (like/bless)
function happybirthday_wish_interaction() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    
    $wish_id = intval($_POST['wish_id']);
    $action = sanitize_text_field($_POST['action']); // 'like', 'unlike', 'bless', 'unbless'
    $user_ip = $_SERVER['REMOTE_ADDR'];
    
    if (!$wish_id || !in_array($action, ['like', 'unlike', 'bless', 'unbless'])) {
        wp_send_json_error('Invalid parameters');
        return;
    }
    
    // Check if wish exists
    $wish_exists = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE id = %d AND is_approved = 1",
        $wish_id
    ));
    
    if (!$wish_exists) {
        wp_send_json_error('Wish not found');
        return;
    }
    
    $interaction_type = (strpos($action, 'like') !== false) ? 'like' : 'bless';
    $is_adding = !in_array($action, ['unlike', 'unbless']);
    
    if ($is_adding) {
        // Add interaction
        $result = $wpdb->replace(
            $wpdb->prefix . 'wish_interactions',
            array(
                'wish_id' => $wish_id,
                'user_ip' => $user_ip,
                'interaction_type' => $interaction_type
            ),
            array('%d', '%s', '%s')
        );
        
        if ($result) {
            // Update counter
            $counter_field = $interaction_type === 'like' ? 'likes_count' : 'blessings_count';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->prefix}birthday_wishes 
                 SET {$counter_field} = (
                     SELECT COUNT(*) FROM {$wpdb->prefix}wish_interactions 
                     WHERE wish_id = %d AND interaction_type = %s
                 ) 
                 WHERE id = %d",
                $wish_id, $interaction_type, $wish_id
            ));
        }
    } else {
        // Remove interaction
        $result = $wpdb->delete(
            $wpdb->prefix . 'wish_interactions',
            array(
                'wish_id' => $wish_id,
                'user_ip' => $user_ip,
                'interaction_type' => $interaction_type
            ),
            array('%d', '%s', '%s')
        );
        
        if ($result) {
            // Update counter
            $counter_field = $interaction_type === 'like' ? 'likes_count' : 'blessings_count';
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->prefix}birthday_wishes 
                 SET {$counter_field} = (
                     SELECT COUNT(*) FROM {$wpdb->prefix}wish_interactions 
                     WHERE wish_id = %d AND interaction_type = %s
                 ) 
                 WHERE id = %d",
                $wish_id, $interaction_type, $wish_id
            ));
        }
    }
    
    // Get updated counts
    $wish_data = $wpdb->get_row($wpdb->prepare(
        "SELECT likes_count, blessings_count, views_count FROM {$wpdb->prefix}birthday_wishes WHERE id = %d",
        $wish_id
    ));
    
    // Track analytics
    happybirthday_track_event('wish_interaction', array(
        'wish_id' => $wish_id,
        'action' => $action,
        'interaction_type' => $interaction_type,
        'is_adding' => $is_adding
    ));
    
    wp_send_json_success(array(
        'likes' => intval($wish_data->likes_count),
        'blessings' => intval($wish_data->blessings_count),
        'views' => intval($wish_data->views_count)
    ));
}
add_action('wp_ajax_wish_interaction', 'happybirthday_wish_interaction');
add_action('wp_ajax_nopriv_wish_interaction', 'happybirthday_wish_interaction');

// AJAX handler for tracking wish views
function happybirthday_track_wish_view() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    
    $wish_id = intval($_POST['wish_id']);
    $user_ip = $_SERVER['REMOTE_ADDR'];
    
    if (!$wish_id) {
        wp_send_json_error('Invalid wish ID');
        return;
    }
    
    // Add view interaction (replace to avoid duplicates)
    $wpdb->replace(
        $wpdb->prefix . 'wish_interactions',
        array(
            'wish_id' => $wish_id,
            'user_ip' => $user_ip,
            'interaction_type' => 'view'
        ),
        array('%d', '%s', '%s')
    );
    
    // Update view counter
    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->prefix}birthday_wishes 
         SET views_count = (
             SELECT COUNT(*) FROM {$wpdb->prefix}wish_interactions 
             WHERE wish_id = %d AND interaction_type = 'view'
         ) 
         WHERE id = %d",
        $wish_id, $wish_id
    ));
    
    wp_send_json_success('View tracked');
}
add_action('wp_ajax_track_wish_view', 'happybirthday_track_wish_view');
add_action('wp_ajax_nopriv_track_wish_view', 'happybirthday_track_wish_view');

// AJAX handler for getting today's celebrity birthdays
function happybirthday_get_today_celebrities() {
    global $wpdb;
    
    $today = date('m-d');
    
    $celebrities = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}celebrity_birthdays 
         WHERE DATE_FORMAT(birth_date, '%%m-%%d') = %s 
         ORDER BY is_featured DESC, blessing_count DESC, birth_year ASC
         LIMIT 20",
        $today
    ));
    
    // Calculate ages for living celebrities
    $current_year = date('Y');
    foreach ($celebrities as &$celebrity) {
        if (!$celebrity->death_year) {
            $celebrity->age = $current_year - $celebrity->birth_year;
            $celebrity->is_alive = true;
        } else {
            $celebrity->age = $celebrity->death_year - $celebrity->birth_year;
            $celebrity->is_alive = false;
        }
        
        // Add zodiac emoji
        $zodiac_emojis = [
            'Aries' => '♈', 'Taurus' => '♉', 'Gemini' => '♊', 'Cancer' => '♋',
            'Leo' => '♌', 'Virgo' => '♍', 'Libra' => '♎', 'Scorpio' => '♏',
            'Sagittarius' => '♐', 'Capricorn' => '♑', 'Aquarius' => '♒', 'Pisces' => '♓'
        ];
        $celebrity->zodiac_emoji = $zodiac_emojis[$celebrity->zodiac_sign] ?? '⭐';
    }
    
    wp_send_json_success($celebrities);
}
add_action('wp_ajax_get_today_celebrities', 'happybirthday_get_today_celebrities');
add_action('wp_ajax_nopriv_get_today_celebrities', 'happybirthday_get_today_celebrities');

// AJAX handler for blessing a celebrity
function happybirthday_bless_celebrity() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    
    $celebrity_id = intval($_POST['celebrity_id']);
    $user_ip = $_SERVER['REMOTE_ADDR'];
    
    if (!$celebrity_id) {
        wp_send_json_error('Invalid celebrity ID');
        return;
    }
    
    // Check if user already blessed this celebrity today
    $today = date('Y-m-d');
    $existing_blessing = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_analytics 
         WHERE event_type = 'celebrity_blessing' 
         AND user_ip = %s 
         AND JSON_EXTRACT(event_data, '$.celebrity_id') = %d
         AND DATE(created_at) = %s",
        $user_ip, $celebrity_id, $today
    ));
    
    if ($existing_blessing > 0) {
        wp_send_json_error('Already blessed today');
        return;
    }
    
    // Add blessing
    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->prefix}celebrity_birthdays 
         SET blessing_count = blessing_count + 1 
         WHERE id = %d",
        $celebrity_id
    ));
    
    // Track analytics
    happybirthday_track_event('celebrity_blessing', array(
        'celebrity_id' => $celebrity_id
    ));
    
    // Get updated count
    $new_count = $wpdb->get_var($wpdb->prepare(
        "SELECT blessing_count FROM {$wpdb->prefix}celebrity_birthdays WHERE id = %d",
        $celebrity_id
    ));
    
    wp_send_json_success(array(
        'blessing_count' => intval($new_count)
    ));
}
add_action('wp_ajax_bless_celebrity', 'happybirthday_bless_celebrity');
add_action('wp_ajax_nopriv_bless_celebrity', 'happybirthday_bless_celebrity');

// ================================
// Celebrity Importer (Wikidata)
// ================================

// Schedule daily import on theme activation
function happybirthday_schedule_celebrity_import() {
    if (!wp_next_scheduled('happybirthday_import_celebrities_daily')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'happybirthday_import_celebrities_daily');
    }
}
add_action('after_switch_theme', 'happybirthday_schedule_celebrity_import');

add_action('happybirthday_import_celebrities_daily', 'happybirthday_import_today_celebrities');

// Manual admin trigger
function happybirthday_import_celebrities_ajax() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized');
    }
    check_admin_referer('happybirthday_nonce', 'nonce');
    $result = happybirthday_import_today_celebrities();
    if ($result['success']) {
        wp_send_json_success($result);
    }
    wp_send_json_error($result);
}
add_action('wp_ajax_import_today_celebrities', 'happybirthday_import_celebrities_ajax');

// Import celebrities by specific month/day (admin only)
function happybirthday_import_celebrities_by_mmdd_ajax() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized');
    }
    check_admin_referer('happybirthday_nonce', 'nonce');
    $mm = isset($_POST['mm']) ? intval($_POST['mm']) : 0;
    $dd = isset($_POST['dd']) ? intval($_POST['dd']) : 0;
    if ($mm < 1 || $mm > 12 || $dd < 1 || $dd > 31) {
        wp_send_json_error('Invalid date');
    }
    $result = happybirthday_import_celebrities_by_mmdd($mm, $dd);
    if ($result['success']) {
        wp_send_json_success($result);
    }
    wp_send_json_error($result);
}
add_action('wp_ajax_import_celebrities_by_mmdd', 'happybirthday_import_celebrities_by_mmdd_ajax');

function happybirthday_import_celebrities_by_mmdd($mm, $dd) {
    $fetched = happybirthday_fetch_celebrities_by_mmdd_from_wikidata($mm, $dd);
    if (!$fetched['success']) {
        return $fetched;
    }
    global $wpdb;
    $table = $wpdb->prefix . 'celebrity_birthdays';
    $inserted = 0;
    foreach ($fetched['data'] as $c) {
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE name = %s AND DATE_FORMAT(birth_date, '%%m-%%d') = DATE_FORMAT(%s, '%%m-%%d')",
            $c['name'], $c['birth_date']
        ));
        if ($exists) { continue; }
        $wpdb->insert(
            $table,
            array(
                'name' => $c['name'],
                'name_en' => $c['name_en'],
                'profession' => $c['profession'],
                'birth_date' => $c['birth_date'],
                'birth_year' => $c['birth_year'],
                'death_year' => $c['death_year'],
                'nationality' => $c['nationality'],
                'avatar_url' => $c['avatar_url'],
                'description' => $c['description'],
                'achievements' => $c['achievements'],
                'famous_works' => '',
                'zodiac_sign' => $c['zodiac_sign'],
                'is_featured' => 0,
                'blessing_count' => 0,
            ),
            array('%s','%s','%s','%s','%d','%d','%s','%s','%s','%s','%s','%d','%d')
        );
        if ($wpdb->insert_id) { $inserted++; }
    }
    return array('success' => true, 'inserted' => $inserted, 'total' => count($fetched['data']));
}

function happybirthday_fetch_celebrities_by_mmdd_from_wikidata($mm, $dd) {
    $endpoint = 'https://query.wikidata.org/sparql';
    $sparql = "
SELECT ?person ?personLabel ?birthDate ?countryLabel ?image ?occupationLabel ?enLabel WHERE {
  ?person wdt:P31 wd:Q5; wdt:P569 ?birthDate.
  FILTER (MONTH(?birthDate) = " . intval($mm) . " && DAY(?birthDate) = " . intval($dd) . ")
  OPTIONAL { ?person wdt:P27 ?country. }
  OPTIONAL { ?person wdt:P18 ?image. }
  OPTIONAL { ?person wdt:P106 ?occupation. }
  SERVICE wikibase:label { bd:serviceParam wikibase:language \"zh,en\". ?person rdfs:label ?enLabel filter (lang(?enLabel) = \"en\"). }
}
LIMIT 50";

    $response = wp_remote_post($endpoint, array(
        'headers' => array(
            'Accept' => 'application/sparql-results+json',
            'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
            'User-Agent' => 'HappyBirthdayTheme/1.0 (+https://happybirthday.art)'
        ),
        'body' => array('query' => $sparql, 'format' => 'json'),
        'timeout' => 30
    ));
    if (is_wp_error($response)) {
        return array('success' => false, 'error' => $response->get_error_message());
    }
    $body = wp_remote_retrieve_body($response);
    $json = json_decode($body, true);
    if (!$json || !isset($json['results']['bindings'])) {
        return array('success' => false, 'error' => 'Invalid response');
    }
    $records = array();
    foreach ($json['results']['bindings'] as $row) {
        $labelZh = isset($row['personLabel']['value']) ? $row['personLabel']['value'] : '';
        $labelEn = isset($row['enLabel']['value']) ? $row['enLabel']['value'] : '';
        $name = $labelZh ?: $labelEn;
        if (!$name) continue;
        $birthDateIso = substr($row['birthDate']['value'], 0, 10);
        $birthYear = intval(substr($birthDateIso, 0, 4));
        $zodiac = happybirthday_compute_zodiac(intval(substr($birthDateIso,5,2)), intval(substr($birthDateIso,8,2)));
        $avatarUrl = '';
        if (!empty($row['image']['value'])) {
            $imageValue = $row['image']['value'];
            $fileName = rawurlencode(basename($imageValue));
            $avatarUrl = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . $fileName;
        }
        $profession = isset($row['occupationLabel']['value']) ? $row['occupationLabel']['value'] : '';
        $nationality = isset($row['countryLabel']['value']) ? $row['countryLabel']['value'] : '';
        $records[] = array(
            'name' => $name,
            'name_en' => $labelEn,
            'profession' => $profession,
            'birth_date' => $birthDateIso,
            'birth_year' => $birthYear,
            'death_year' => null,
            'nationality' => $nationality,
            'avatar_url' => $avatarUrl,
            'description' => '',
            'achievements' => '',
            'zodiac_sign' => $zodiac,
        );
    }
    return array('success' => true, 'data' => $records);
}

// Compute Western zodiac sign from month/day
function happybirthday_compute_zodiac($month, $day) {
    $md = intval(sprintf('%02d%02d', $month, $day));
    if (($md >= 321 && $md <= 419)) return 'Aries';
    if (($md >= 420 && $md <= 520)) return 'Taurus';
    if (($md >= 521 && $md <= 620)) return 'Gemini';
    if (($md >= 621 && $md <= 722)) return 'Cancer';
    if (($md >= 723 && $md <= 822)) return 'Leo';
    if (($md >= 823 && $md <= 922)) return 'Virgo';
    if (($md >= 923 && $md <= 1022)) return 'Libra';
    if (($md >= 1023 && $md <= 1121)) return 'Scorpio';
    if (($md >= 1122 && $md <= 1221)) return 'Sagittarius';
    if (($md >= 1222 || $md <= 119)) return 'Capricorn';
    if (($md >= 120 && $md <= 218)) return 'Aquarius';
    return 'Pisces';
}

// Core importer
function happybirthday_import_today_celebrities() {
    $fetched = happybirthday_fetch_today_celebrities_from_wikidata();
    if (!$fetched['success']) {
        return $fetched;
    }
    global $wpdb;
    $table = $wpdb->prefix . 'celebrity_birthdays';
    $inserted = 0;
    foreach ($fetched['data'] as $c) {
        // Skip if record with same name and same month-day already exists
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE name = %s AND DATE_FORMAT(birth_date, '%%m-%%d') = DATE_FORMAT(%s, '%%m-%%d')",
            $c['name'], $c['birth_date']
        ));
        if ($exists) {
            continue;
        }
        $wpdb->insert(
            $table,
            array(
                'name' => $c['name'],
                'name_en' => $c['name_en'],
                'profession' => $c['profession'],
                'birth_date' => $c['birth_date'],
                'birth_year' => $c['birth_year'],
                'death_year' => $c['death_year'],
                'nationality' => $c['nationality'],
                'avatar_url' => $c['avatar_url'],
                'description' => $c['description'],
                'achievements' => $c['achievements'],
                'famous_works' => '',
                'zodiac_sign' => $c['zodiac_sign'],
                'is_featured' => 0,
                'blessing_count' => 0,
            ),
            array('%s','%s','%s','%s','%d','%d','%s','%s','%s','%s','%s','%d','%d')
        );
        if ($wpdb->insert_id) {
            $inserted++;
        }
    }
    return array('success' => true, 'inserted' => $inserted, 'total' => count($fetched['data']));
}

// Fetch from Wikidata SPARQL
function happybirthday_fetch_today_celebrities_from_wikidata() {
    $endpoint = 'https://query.wikidata.org/sparql';
    $sparql = "
SELECT ?person ?personLabel ?birthDate ?countryLabel ?image ?occupationLabel ?enLabel WHERE {
  ?person wdt:P31 wd:Q5; wdt:P569 ?birthDate.
  FILTER (MONTH(?birthDate) = MONTH(NOW()) && DAY(?birthDate) = DAY(NOW()))
  OPTIONAL { ?person wdt:P27 ?country. }
  OPTIONAL { ?person wdt:P18 ?image. }
  OPTIONAL { ?person wdt:P106 ?occupation. }
  SERVICE wikibase:label { bd:serviceParam wikibase:language \"zh,en\". ?person rdfs:label ?enLabel filter (lang(?enLabel) = \"en\"). }
}
LIMIT 50";

    // Use POST with retries for better reliability
    $args = array(
        'headers' => array(
            'Accept' => 'application/sparql-results+json',
            'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
            'User-Agent' => 'HappyBirthdayTheme/1.0 (+https://happybirthday.art)'
        ),
        'body' => array('query' => $sparql, 'format' => 'json'),
        'timeout' => 30
    );
    $response = null;
    for ($i = 0; $i < 3; $i++) {
        $response = wp_remote_post($endpoint, $args);
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            break;
        }
        usleep(300000);
    }
    if (is_wp_error($response)) {
        return array('success' => false, 'error' => $response->get_error_message());
    }
    $body = wp_remote_retrieve_body($response);
    $json = json_decode($body, true);
    if (!$json || !isset($json['results']['bindings'])) {
        return array('success' => false, 'error' => 'Invalid response');
    }

    $records = array();
    foreach ($json['results']['bindings'] as $row) {
        $labelZh = isset($row['personLabel']['value']) ? $row['personLabel']['value'] : '';
        $labelEn = isset($row['enLabel']['value']) ? $row['enLabel']['value'] : '';
        $name = $labelZh ?: $labelEn;
        if (!$name) continue;

        $birthDateIso = substr($row['birthDate']['value'], 0, 10);
        $birthYear = intval(substr($birthDateIso, 0, 4));
        $month = intval(substr($birthDateIso, 5, 2));
        $day = intval(substr($birthDateIso, 8, 2));
        $zodiac = happybirthday_compute_zodiac($month, $day);

        // Resolve image to a direct URL if present
        $avatarUrl = '';
        if (!empty($row['image']['value'])) {
            // Commons filename like: http(s)://commons.wikimedia.org/wiki/Special:FilePath/FileName.jpg is more robust
            $imageValue = $row['image']['value'];
            $fileName = rawurlencode(basename($imageValue));
            $avatarUrl = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . $fileName;
        }

        $profession = isset($row['occupationLabel']['value']) ? $row['occupationLabel']['value'] : '';
        $nationality = isset($row['countryLabel']['value']) ? $row['countryLabel']['value'] : '';

        $records[] = array(
            'name' => $name,
            'name_en' => $labelEn,
            'profession' => $profession,
            'birth_date' => $birthDateIso,
            'birth_year' => $birthYear,
            'death_year' => null,
            'nationality' => $nationality,
            'avatar_url' => $avatarUrl,
            'description' => '',
            'achievements' => '',
            'zodiac_sign' => $zodiac,
        );
    }

    return array('success' => true, 'data' => $records);
}

// Get wish statistics
function happybirthday_get_stats() {
    global $wpdb;
    
    // Total wishes
    $total_wishes = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE is_approved = 1"
    );
    
    // Today's wishes
    $today_wishes = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes 
         WHERE is_approved = 1 AND DATE(created_at) = CURDATE()"
    );
    
    // This week's wishes
    $week_wishes = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes 
         WHERE is_approved = 1 AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    );
    
    wp_send_json_success(array(
        'total' => intval($total_wishes),
        'today' => intval($today_wishes),
        'week' => intval($week_wishes)
    ));
}
add_action('wp_ajax_get_stats', 'happybirthday_get_stats');
add_action('wp_ajax_nopriv_get_stats', 'happybirthday_get_stats');

// Pipeline API - 简化版本
function happybirthday_hba_submit_wish() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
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

// 简化的抽签功能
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
    
    // 简化的随机抽签
    $lot_no = rand(1, 100);
    
    // 根据签号确定等级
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
    
    // 更新wish记录
    global $wpdb;
    $wpdb->update(
        $wpdb->prefix . 'birthday_wishes',
        array('likes' => $lot_no), // 临时存储lot_no
        array('id' => $wish_id),
        array('%d'),
        array('%d')
    );
    
    wp_send_json_success($lot_data);
}
add_action('wp_ajax_hba_draw_lot', 'happybirthday_hba_draw_lot');
add_action('wp_ajax_nopriv_hba_draw_lot', 'happybirthday_hba_draw_lot');

// 简化的能量分配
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
    
    // 简化的能量计算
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

// 创建analytics表
function happybirthday_create_analytics_table() {
    global $wpdb;
    
    $charset_collate = $wpdb->get_charset_collate();
    $table_name = $wpdb->prefix . 'birthday_analytics';
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        event_type varchar(50) NOT NULL,
        event_data text DEFAULT '',
        ip_address varchar(45) DEFAULT '',
        user_agent text DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY event_type (event_type),
        KEY created_at (created_at)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Analytics tracking function
function happybirthday_track_event() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }
    
    global $wpdb;
    
    $event_type = sanitize_text_field($_POST['event_type']);
    $event_data = sanitize_textarea_field($_POST['event_data'] ?? '');
    
    if (empty($event_type)) {
        wp_send_json_error('Event type required');
        return;
    }
    
    $result = $wpdb->insert(
        $wpdb->prefix . 'birthday_analytics',
        array(
            'event_type' => $event_type,
            'event_data' => $event_data,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        ),
        array('%s', '%s', '%s', '%s', '%s')
    );
    
    wp_send_json_success('Event tracked');
}
add_action('wp_ajax_track_event', 'happybirthday_track_event');
add_action('wp_ajax_nopriv_track_event', 'happybirthday_track_event');

// 添加愿望交互功能
function happybirthday_wish_interaction() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }
    
    global $wpdb;
    
    $wish_id = intval($_POST['wish_id']);
    $action = sanitize_text_field($_POST['action']);
    
    if (!$wish_id || !in_array($action, array('like', 'unlike', 'bless', 'unbless', 'view'))) {
        wp_send_json_error('Invalid parameters');
        return;
    }
    
    // 简化的交互处理
    if ($action === 'like') {
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}birthday_wishes SET likes = likes + 1 WHERE id = %d",
            $wish_id
        ));
    } elseif ($action === 'bless') {
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}birthday_wishes SET blessings = blessings + 1 WHERE id = %d",
            $wish_id
        ));
    } elseif ($action === 'view') {
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}birthday_wishes SET views = views + 1 WHERE id = %d",
            $wish_id
        ));
    }
    
    // 获取更新后的数据
    $wish = $wpdb->get_row($wpdb->prepare(
        "SELECT likes, blessings, views FROM {$wpdb->prefix}birthday_wishes WHERE id = %d",
        $wish_id
    ), ARRAY_A);
    
    wp_send_json_success($wish);
}
add_action('wp_ajax_wish_interaction', 'happybirthday_wish_interaction');
add_action('wp_ajax_nopriv_wish_interaction', 'happybirthday_wish_interaction');

// 调用analytics表创建
add_action('after_switch_theme', 'happybirthday_create_analytics_table');

?>

// AJAX handler for tracking events
function happybirthday_track_ajax_event() {
    if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
        wp_die('Security check failed');
    }
    
    $event_type = sanitize_text_field($_POST['event_type']);
    $event_data = $_POST['event_data'] ? json_decode(stripslashes($_POST['event_data']), true) : array();
    
    happybirthday_track_event($event_type, $event_data);
    
    wp_send_json_success('Event tracked');
}
add_action('wp_ajax_track_event', 'happybirthday_track_ajax_event');
add_action('wp_ajax_nopriv_track_event', 'happybirthday_track_ajax_event');

// Admin menu
function happybirthday_admin_menu() {
    add_menu_page(
        'Birthday Wishes',
        'Birthday Wishes',
        'manage_options',
        'birthday-wishes',
        'happybirthday_admin_page',
        'dashicons-heart',
        30
    );
    
    add_submenu_page(
        'birthday-wishes',
        'Analytics',
        'Analytics',
        'manage_options',
        'birthday-analytics',
        'happybirthday_analytics_page'
    );
	
	// Celebrity import page
	add_submenu_page(
		'birthday-wishes',
		'Celebrity Import',
		'Celebrity Import',
		'manage_options',
		'celebrity-import',
		'happybirthday_celebrities_page'
	);
}
add_action('admin_menu', 'happybirthday_admin_menu');

// Admin page for managing wishes
function happybirthday_admin_page() {
    global $wpdb;
    
    // Handle actions
    if (isset($_POST['action'])) {
        $wish_id = intval($_POST['wish_id']);
        
        switch ($_POST['action']) {
            case 'approve':
                $wpdb->update(
                    $wpdb->prefix . 'birthday_wishes',
                    array('is_approved' => 1),
                    array('id' => $wish_id),
                    array('%d'),
                    array('%d')
                );
                break;
            case 'disapprove':
                $wpdb->update(
                    $wpdb->prefix . 'birthday_wishes',
                    array('is_approved' => 0),
                    array('id' => $wish_id),
                    array('%d'),
                    array('%d')
                );
                break;
            case 'feature':
                $wpdb->update(
                    $wpdb->prefix . 'birthday_wishes',
                    array('is_featured' => 1),
                    array('id' => $wish_id),
                    array('%d'),
                    array('%d')
                );
                break;
            case 'delete':
                $wpdb->delete(
                    $wpdb->prefix . 'birthday_wishes',
                    array('id' => $wish_id),
                    array('%d')
                );
                break;
        }
    }
    
    // Get wishes
    $wishes = $wpdb->get_results(
        "SELECT * FROM {$wpdb->prefix}birthday_wishes ORDER BY created_at DESC LIMIT 50"
    );
    
    include get_template_directory() . '/admin/wishes-page.php';
}

// Analytics admin page
function happybirthday_analytics_page() {
    global $wpdb;
    
    // Get analytics data
    $total_wishes = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes"
    );
    
    $total_views = $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_analytics WHERE event_type = 'page_view'"
    );
    
    $conversion_rate = $total_views > 0 ? ($total_wishes / $total_views) * 100 : 0;
    
    // Recent events
    $recent_events = $wpdb->get_results(
        "SELECT * FROM {$wpdb->prefix}birthday_analytics ORDER BY created_at DESC LIMIT 100"
    );
    
    include get_template_directory() . '/admin/analytics-page.php';
}

// Celebrity import admin page
function happybirthday_celebrities_page() {
	global $wpdb;
	$messages = array();
	$errors = array();
	$import_stats = null;
	
	if (isset($_POST['action']) && $_POST['action'] === 'import_celebrities') {
		check_admin_referer('happybirthday_import_celebrities', 'nonce');
		if (!current_user_can('manage_options')) {
			$errors[] = 'Unauthorized.';
		} else if (!isset($_FILES['csv_file'])) {
			$errors[] = 'No file uploaded.';
		} else {
			$uploaded = wp_handle_upload($_FILES['csv_file'], array('test_form' => false));
			if (isset($uploaded['error'])) {
				$errors[] = $uploaded['error'];
			} else {
				$path = $uploaded['file'];
				$fp = fopen($path, 'r');
				if ($fp === false) {
					$errors[] = 'Failed to open uploaded file.';
				} else {
					$header = fgetcsv($fp);
					$expected = array('name','name_en','profession','birth_date','birth_year','death_year','nationality','avatar_url','description','achievements','zodiac_sign','is_featured');
					$map = array();
					if ($header) {
						foreach ($header as $i => $col) { $map[strtolower(trim($col))] = $i; }
					}
					$inserted = 0; $skipped = 0; $rows = 0;
					while (($row = fgetcsv($fp)) !== false) {
						$rows++;
						$name = isset($map['name']) ? sanitize_text_field($row[$map['name']]) : '';
						if ($name === '') { $skipped++; continue; }
						$birth_date = isset($map['birth_date']) ? sanitize_text_field($row[$map['birth_date']]) : '';
						if ($birth_date === '') { $skipped++; continue; }
						$birth_year = isset($map['birth_year']) ? intval($row[$map['birth_year']]) : (int)substr($birth_date, 0, 4);
						$death_year = isset($map['death_year']) && $row[$map['death_year']] !== '' ? intval($row[$map['death_year']]) : null;
						$name_en = isset($map['name_en']) ? sanitize_text_field($row[$map['name_en']]) : '';
						$profession = isset($map['profession']) ? sanitize_text_field($row[$map['profession']]) : '';
						$nationality = isset($map['nationality']) ? sanitize_text_field($row[$map['nationality']]) : '';
						$avatar_url = isset($map['avatar_url']) ? esc_url_raw($row[$map['avatar_url']]) : '';
						$description = isset($map['description']) ? sanitize_textarea_field($row[$map['description']]) : '';
						$achievements = isset($map['achievements']) ? sanitize_textarea_field($row[$map['achievements']]) : '';
						$zodiac_sign = isset($map['zodiac_sign']) && $row[$map['zodiac_sign']] !== '' ? sanitize_text_field($row[$map['zodiac_sign']]) : happybirthday_compute_zodiac((int)substr($birth_date,5,2),(int)substr($birth_date,8,2));
						$is_featured = isset($map['is_featured']) ? (int)!!$row[$map['is_featured']] : 0;
						
						// Dedupe: name + month-day
						$table = $wpdb->prefix . 'celebrity_birthdays';
						$exists = $wpdb->get_var($wpdb->prepare(
							"SELECT COUNT(*) FROM {$table} WHERE name = %s AND DATE_FORMAT(birth_date, '%%m-%%d') = DATE_FORMAT(%s, '%%m-%%d')",
							$name, $birth_date
						));
						if ($exists) { $skipped++; continue; }
						
						$wpdb->insert(
							$table,
							array(
								'name' => $name,
								'name_en' => $name_en,
								'profession' => $profession,
								'birth_date' => $birth_date,
								'birth_year' => $birth_year,
								'death_year' => $death_year,
								'nationality' => $nationality,
								'avatar_url' => $avatar_url,
								'description' => $description,
								'achievements' => $achievements,
								'famous_works' => '',
								'zodiac_sign' => $zodiac_sign,
								'is_featured' => $is_featured,
								'blessing_count' => 0,
							),
							array('%s','%s','%s','%s','%d','%d','%s','%s','%s','%s','%s','%d','%d')
						);
						if ($wpdb->insert_id) { $inserted++; } else { $skipped++; }
					}
					fclose($fp);
					$import_stats = array('rows' => $rows, 'inserted' => $inserted, 'skipped' => $skipped);
					$messages[] = sprintf('Processed %d rows. Inserted %d. Skipped %d.', $rows, $inserted, $skipped);
				}
			}
		}
	}
	
	include get_template_directory() . '/admin/celebrities-import.php';
}

// Theme Customizer
function happybirthday_customize_register($wp_customize) {
    // Brand Section
    $wp_customize->add_section('happybirthday_brand', array(
        'title' => __('Brand Settings', 'happybirthday'),
        'priority' => 30,
    ));
    
    // Brand Slogan
    $wp_customize->add_setting('brand_slogan', array(
        'default' => 'Where Birthday Wishes Come True',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    
    $wp_customize->add_control('brand_slogan', array(
        'label' => __('Brand Slogan', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
        'description' => __('The main brand slogan displayed on the homepage', 'happybirthday'),
    ));
    
    // Hero Title
    $wp_customize->add_setting('hero_title', array(
        'default' => 'Your Birthday Wish',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    
    $wp_customize->add_control('hero_title', array(
        'label' => __('Hero Title', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));
    
    // Hero Subtitle
    $wp_customize->add_setting('hero_subtitle', array(
        'default' => 'Comes True Here',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    
    $wp_customize->add_control('hero_subtitle', array(
        'label' => __('Hero Subtitle', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));
    
    // Footer Text
    $wp_customize->add_setting('footer_text', array(
        'default' => 'Where Birthday Wishes Come True ✨',
        'sanitize_callback' => 'sanitize_text_field',
    ));
    
    $wp_customize->add_control('footer_text', array(
        'label' => __('Footer Text', 'happybirthday'),
        'section' => 'happybirthday_brand',
        'type' => 'text',
    ));
}
add_action('customize_register', 'happybirthday_customize_register');

// Custom post type for featured wishes (optional)
function happybirthday_register_post_types() {
    register_post_type('featured_wish', array(
        'labels' => array(
            'name' => 'Featured Wishes',
            'singular_name' => 'Featured Wish',
        ),
        'public' => true,
        'supports' => array('title', 'editor', 'thumbnail'),
        'menu_icon' => 'dashicons-star-filled',
    ));
}
add_action('init', 'happybirthday_register_post_types');

// Security: Rate limiting
function happybirthday_check_rate_limit() {
    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_key = 'wish_limit_' . md5($ip);
    
    $attempts = get_transient($transient_key);
    if ($attempts >= 5) {
        wp_send_json_error('Rate limit exceeded. Please try again later.');
        return false;
    }
    
    set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);
    return true;
}

// Add rate limiting to wish submission
add_action('wp_ajax_submit_wish', function() {
    if (!happybirthday_check_rate_limit()) {
        return;
    }
}, 5);

add_action('wp_ajax_nopriv_submit_wish', function() {
    if (!happybirthday_check_rate_limit()) {
        return;
    }
}, 5);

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

// Include wish pipeline components
require_once get_template_directory() . '/includes/database-updates.php';
require_once get_template_directory() . '/includes/guanyin-oracle-data.php';
require_once get_template_directory() . '/includes/wish-pipeline-api.php';
?>
