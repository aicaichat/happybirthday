<?php
/**
 * Wish Pipeline API Endpoints
 * 愿望流水线后端API实现
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WishPipelineAPI {
    
    private $guanyin_lots;
    private $qimen_system;
    
    public function __construct() {
        $this->init_lots_system();
        $this->init_qimen_system();
        $this->register_hooks();
    }
    
    private function register_hooks() {
        // AJAX endpoints for logged in and non-logged in users
        add_action('wp_ajax_hba_submit_wish', array($this, 'submit_wish'));
        add_action('wp_ajax_nopriv_hba_submit_wish', array($this, 'submit_wish'));
        
        add_action('wp_ajax_hba_draw_lot', array($this, 'draw_lot'));
        add_action('wp_ajax_nopriv_hba_draw_lot', array($this, 'draw_lot'));
        
        add_action('wp_ajax_hba_assign_energy', array($this, 'assign_energy'));
        add_action('wp_ajax_nopriv_hba_assign_energy', array($this, 'assign_energy'));
        
        add_action('wp_ajax_hba_get_wall', array($this, 'get_wall'));
        add_action('wp_ajax_nopriv_hba_get_wall', array($this, 'get_wall'));
        
        add_action('wp_ajax_hba_get_wish', array($this, 'get_wish'));
        add_action('wp_ajax_nopriv_hba_get_wish', array($this, 'get_wish'));
    }
    
    /**
     * POST /hba/v1/wish
     * Submit a new wish
     */
    public function submit_wish() {
        try {
            // Verify nonce
            if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
                throw new Exception('Invalid nonce', 403);
            }
            
            // Rate limiting
            $this->check_rate_limit();
            
            // Validate input
            $wish_text = sanitize_textarea_field($_POST['wish_text']);
            $lang = sanitize_text_field($_POST['lang'] ?? 'zh_CN');
            $name = sanitize_text_field($_POST['name'] ?? '');
            $birthday = sanitize_text_field($_POST['birthday'] ?? '');
            $country = sanitize_text_field($_POST['country'] ?? '');
            
            // Validation
            if (empty($wish_text) || mb_strlen($wish_text) < 2 || mb_strlen($wish_text) > 140) {
                throw new Exception('Wish text must be between 2-140 characters', 400);
            }
            
            // Profanity filter
            if ($this->contains_profanity($wish_text)) {
                throw new Exception('Wish contains inappropriate content', 400);
            }
            
            // Insert into database
            global $wpdb;
            $table_name = $wpdb->prefix . 'birthday_wishes';
            
            $result = $wpdb->insert(
                $table_name,
                array(
                    'name' => $name,
                    'wish' => $wish_text,
                    'birthday' => $birthday,
                    'country' => $country,
                    'ip_address' => $this->get_client_ip(),
                    'user_agent' => sanitize_text_field($_SERVER['HTTP_USER_AGENT'] ?? ''),
                    'created_at' => current_time('mysql'),
                    'is_approved' => 1,
                    'language' => $lang
                ),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s')
            );
            
            if ($result === false) {
                throw new Exception('Database error: ' . $wpdb->last_error, 500);
            }
            
            $wish_id = $wpdb->insert_id;
            
            // Return success response
            wp_send_json_success(array(
                'id' => $wish_id,
                'created_at' => current_time('mysql'),
                'lang' => $lang,
                'message' => __('Wish submitted successfully', 'happybirthday')
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage(),
                'code' => $e->getCode()
            ));
        }
    }
    
    /**
     * POST /hba/v1/lot/draw
     * Draw Guanyin lot for wish
     */
    public function draw_lot() {
        try {
            // Verify nonce
            if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
                throw new Exception('Invalid nonce', 403);
            }
            
            $wish_id = intval($_POST['wish_id']);
            if (!$wish_id) {
                throw new Exception('Invalid wish ID', 400);
            }
            
            // Check if wish exists
            global $wpdb;
            $wish = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}birthday_wishes WHERE id = %d",
                $wish_id
            ));
            
            if (!$wish) {
                throw new Exception('Wish not found', 404);
            }
            
            // Generate deterministic seed
            $seed = $this->generate_deterministic_seed($wish);
            
            // Draw lot number (1-100)
            mt_srand($seed);
            $lot_no = mt_rand(1, 100);
            
            // Get lot data
            $lot_data = $this->get_lot_data($lot_no);
            
            // Update wish with lot info
            $wpdb->update(
                $wpdb->prefix . 'birthday_wishes',
                array(
                    'lot_no' => $lot_no,
                    'lot_grade' => $lot_data['grade'],
                    'lot_data' => json_encode($lot_data)
                ),
                array('id' => $wish_id),
                array('%d', '%s', '%s'),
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
    
    /**
     * POST /hba/v1/energy/assign
     * Assign energy and palace position
     */
    public function assign_energy() {
        try {
            // Verify nonce
            if (!wp_verify_nonce($_POST['nonce'], 'happybirthday_nonce')) {
                throw new Exception('Invalid nonce', 403);
            }
            
            $wish_id = intval($_POST['wish_id']);
            $lot_no = intval($_POST['lot_no']);
            $energy_hint = sanitize_text_field($_POST['energy_hint'] ?? '');
            
            if (!$wish_id || !$lot_no) {
                throw new Exception('Invalid parameters', 400);
            }
            
            // Get wish data
            global $wpdb;
            $wish = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}birthday_wishes WHERE id = %d",
                $wish_id
            ));
            
            if (!$wish) {
                throw new Exception('Wish not found', 404);
            }
            
            // Calculate energy using Qimen system
            $energy_data = $this->calculate_energy($wish, $lot_no, $energy_hint);
            
            // Update wish with energy data
            $wpdb->update(
                $wpdb->prefix . 'birthday_wishes',
                array(
                    'palace' => $energy_data['palace'],
                    'gate' => $energy_data['gate'],
                    'star' => $energy_data['star'],
                    'stems' => json_encode($energy_data['stems']),
                    'energy_value' => $energy_data['energy_value'],
                    'target_x' => $energy_data['target']['x'],
                    'target_y' => $energy_data['target']['y'],
                    'qimen_data' => json_encode($energy_data)
                ),
                array('id' => $wish_id),
                array('%d', '%s', '%s', '%s', '%d', '%f', '%f', '%s'),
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
    
    /**
     * GET /hba/v1/wall
     * Get wall stars data
     */
    public function get_wall() {
        try {
            $cursor = sanitize_text_field($_GET['cursor'] ?? '');
            $limit = min(intval($_GET['limit'] ?? 50), 100);
            
            global $wpdb;
            $table_name = $wpdb->prefix . 'birthday_wishes';
            
            $where_clause = "WHERE is_approved = 1 AND energy_value > 0";
            $params = array();
            
            if ($cursor) {
                $where_clause .= " AND id < %d";
                $params[] = intval($cursor);
            }
            
            $query = $wpdb->prepare(
                "SELECT id, palace, energy_value, target_x, target_y, created_at, 
                        likes_count, blessings_count, lot_no, lot_grade
                 FROM $table_name 
                 $where_clause 
                 ORDER BY energy_value DESC, id DESC 
                 LIMIT %d",
                array_merge($params, array($limit))
            );
            
            $stars = $wpdb->get_results($query, ARRAY_A);
            
            // Group by palace for efficient rendering
            $palaces = array();
            foreach ($stars as $star) {
                $palace = $star['palace'] ?: 5; // Default to center palace
                if (!isset($palaces[$palace])) {
                    $palaces[$palace] = array();
                }
                $palaces[$palace][] = $star;
            }
            
            wp_send_json_success(array(
                'palaces' => $palaces,
                'total_stars' => count($stars),
                'next_cursor' => !empty($stars) ? end($stars)['id'] : null
            ));
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage(),
                'code' => $e->getCode()
            ));
        }
    }
    
    /**
     * GET /hba/v1/wish/{id}
     * Get specific wish with full data
     */
    public function get_wish() {
        try {
            $wish_id = intval($_GET['wish_id'] ?? 0);
            
            if (!$wish_id) {
                throw new Exception('Invalid wish ID', 400);
            }
            
            global $wpdb;
            $wish = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}birthday_wishes WHERE id = %d",
                $wish_id
            ), ARRAY_A);
            
            if (!$wish) {
                throw new Exception('Wish not found', 404);
            }
            
            // Parse JSON fields
            if ($wish['lot_data']) {
                $wish['lot_data'] = json_decode($wish['lot_data'], true);
            }
            if ($wish['qimen_data']) {
                $wish['qimen_data'] = json_decode($wish['qimen_data'], true);
            }
            if ($wish['stems']) {
                $wish['stems'] = json_decode($wish['stems'], true);
            }
            
            wp_send_json_success($wish);
            
        } catch (Exception $e) {
            wp_send_json_error(array(
                'message' => $e->getMessage(),
                'code' => $e->getCode()
            ));
        }
    }
    
    // Private helper methods
    
    private function init_lots_system() {
        $this->guanyin_lots = array(
            // 上签 (1-28) - Superior lots
            'superior' => array(
                'range' => array(1, 28),
                'grade' => '上签',
                'grade_en' => 'Superior',
                'energy_base' => array(80, 100),
                'categories' => array('上吉', '大吉', '中吉')
            ),
            // 中签 (29-72) - Medium lots  
            'medium' => array(
                'range' => array(29, 72),
                'grade' => '中签',
                'grade_en' => 'Medium',
                'energy_base' => array(40, 79),
                'categories' => array('中平', '小吉', '平')
            ),
            // 下签 (73-100) - Inferior lots
            'inferior' => array(
                'range' => array(73, 100),
                'grade' => '下签',
                'grade_en' => 'Inferior',
                'energy_base' => array(1, 39),
                'categories' => array('下凶', '凶', '大凶')
            )
        );
    }
    
    private function init_qimen_system() {
        $this->qimen_system = array(
            'palaces' => array(
                1 => array('name' => '坎宫', 'name_en' => 'Kan Palace', 'modifier' => array(0, 5), 'element' => 'water'),
                2 => array('name' => '坤宫', 'name_en' => 'Kun Palace', 'modifier' => array(-5, 0), 'element' => 'earth'),
                3 => array('name' => '震宫', 'name_en' => 'Zhen Palace', 'modifier' => array(5, 10), 'element' => 'wood'),
                4 => array('name' => '巽宫', 'name_en' => 'Xun Palace', 'modifier' => array(0, 8), 'element' => 'wood'),
                5 => array('name' => '中宫', 'name_en' => 'Center Palace', 'modifier' => array(10, 15), 'element' => 'earth'),
                6 => array('name' => '乾宫', 'name_en' => 'Qian Palace', 'modifier' => array(8, 12), 'element' => 'metal'),
                7 => array('name' => '兑宫', 'name_en' => 'Dui Palace', 'modifier' => array(-3, 5), 'element' => 'metal'),
                8 => array('name' => '艮宫', 'name_en' => 'Gen Palace', 'modifier' => array(0, 8), 'element' => 'earth'),
                9 => array('name' => '离宫', 'name_en' => 'Li Palace', 'modifier' => array(5, 15), 'element' => 'fire')
            ),
            'gates' => array(
                '休门' => array('modifier' => 0, 'type' => 'neutral', 'name_en' => 'Rest Gate'),
                '生门' => array('modifier' => 10, 'type' => 'auspicious', 'name_en' => 'Life Gate'),
                '伤门' => array('modifier' => -8, 'type' => 'inauspicious', 'name_en' => 'Injury Gate'),
                '杜门' => array('modifier' => -3, 'type' => 'neutral', 'name_en' => 'Block Gate'),
                '景门' => array('modifier' => 8, 'type' => 'auspicious', 'name_en' => 'View Gate'),
                '死门' => array('modifier' => -15, 'type' => 'inauspicious', 'name_en' => 'Death Gate'),
                '惊门' => array('modifier' => -5, 'type' => 'inauspicious', 'name_en' => 'Shock Gate'),
                '开门' => array('modifier' => 12, 'type' => 'auspicious', 'name_en' => 'Open Gate')
            ),
            'stars' => array(
                '天蓬' => array('modifier' => -5, 'type' => 'negative', 'name_en' => 'Canopy'),
                '天芮' => array('modifier' => -8, 'type' => 'negative', 'name_en' => 'Soft'),
                '天冲' => array('modifier' => 3, 'type' => 'neutral', 'name_en' => 'Impulse'),
                '天辅' => array('modifier' => 8, 'type' => 'positive', 'name_en' => 'Auxiliary'),
                '天禽' => array('modifier' => 5, 'type' => 'neutral', 'name_en' => 'Bird'),
                '天心' => array('modifier' => 10, 'type' => 'positive', 'name_en' => 'Heart'),
                '天柱' => array('modifier' => 0, 'type' => 'neutral', 'name_en' => 'Pillar'),
                '天任' => array('modifier' => 6, 'type' => 'positive', 'name_en' => 'Duty'),
                '天英' => array('modifier' => 12, 'type' => 'positive', 'name_en' => 'Hero')
            )
        );
    }
    
    private function generate_deterministic_seed($wish) {
        // Create deterministic seed from wish data
        $seed_string = $wish->id . $wish->created_at . $wish->ip_address . substr($wish->user_agent, 0, 50);
        return crc32($seed_string) & 0x7FFFFFFF; // Ensure positive integer
    }
    
    private function get_lot_data($lot_no) {
        // Use complete Guanyin Oracle data
        require_once get_template_directory() . '/includes/guanyin-oracle-data.php';
        
        $lot_data = GuanyinOracleData::get_lot_for_api($lot_no, get_locale());
        
        if ($lot_data) {
            return $lot_data;
        }
        
        // Fallback to simplified data if complete data not available
        $category = 'medium';
        if ($lot_no <= 28) {
            $category = 'superior';
        } elseif ($lot_no >= 73) {
            $category = 'inferior';
        }
        
        $lot_info = $this->guanyin_lots[$category];
        
        return array(
            'lot_no' => $lot_no,
            'grade' => $lot_info['grade'],
            'grade_en' => $lot_info['grade_en'],
            'title' => "第{$lot_no}签",
            'poem' => '此签待解，请耐心等待。',
            'exegesis' => "第{$lot_no}签解读：{$lot_info['grade']}",
            'summary' => "第{$lot_no}签",
            'actions' => array('耐心等待', '保持平和', '积极向上'),
            'tags' => array($category, $lot_info['grade']),
            'energy_hint' => $category,
            'category' => $category
        );
    }
    
    private function calculate_energy($wish, $lot_no, $energy_hint) {
        // Get lot category for base energy
        $lot_data = $this->get_lot_data($lot_no);
        $category = $lot_data['category'];
        $base_energy = $this->guanyin_lots[$category]['energy_base'];
        
        // Start with random energy in base range
        mt_srand($this->generate_deterministic_seed($wish));
        $energy = mt_rand($base_energy[0], $base_energy[1]);
        
        // Select palace (deterministic based on wish content)
        $palace_seed = crc32($wish->wish . $lot_no) % 9 + 1;
        $palace = $palace_seed;
        $palace_info = $this->qimen_system['palaces'][$palace];
        
        // Apply palace modifier
        $palace_modifier = mt_rand($palace_info['modifier'][0], $palace_info['modifier'][1]);
        $energy += $palace_modifier;
        
        // Select gate and star
        $gates = array_keys($this->qimen_system['gates']);
        $stars = array_keys($this->qimen_system['stars']);
        
        $gate = $gates[mt_rand(0, count($gates) - 1)];
        $star = $stars[mt_rand(0, count($stars) - 1)];
        
        // Apply gate and star modifiers
        $energy += $this->qimen_system['gates'][$gate]['modifier'];
        $energy += $this->qimen_system['stars'][$star]['modifier'];
        
        // Generate stems (三奇六仪)
        $stems = array(
            'sanqi' => array('乙', '丙', '丁')[mt_rand(0, 2)], // 三奇
            'liuyi' => array('戊', '己', '庚', '辛', '壬', '癸')[mt_rand(0, 5)] // 六仪
        );
        
        // Clamp energy to valid range
        $energy = max(1, min(100, $energy));
        
        // Calculate target position on wall (palace-based)
        $target = $this->calculate_palace_position($palace);
        
        return array(
            'palace' => $palace,
            'palace_name' => $palace_info['name'],
            'palace_name_en' => $palace_info['name_en'],
            'gate' => $gate,
            'gate_en' => $this->qimen_system['gates'][$gate]['name_en'],
            'star' => $star,
            'star_en' => $this->qimen_system['stars'][$star]['name_en'],
            'stems' => $stems,
            'energy_value' => $energy,
            'target' => $target,
            'modifiers' => array(
                'palace' => $palace_modifier,
                'gate' => $this->qimen_system['gates'][$gate]['modifier'],
                'star' => $this->qimen_system['stars'][$star]['modifier']
            )
        );
    }
    
    private function calculate_palace_position($palace) {
        // Nine Palace grid positions (Luoshu square)
        $positions = array(
            1 => array('x' => 0.2, 'y' => 0.8),   // 坎宫 (bottom-left)
            2 => array('x' => 0.5, 'y' => 0.8),   // 坤宫 (bottom-center)  
            3 => array('x' => 0.8, 'y' => 0.8),   // 震宫 (bottom-right)
            4 => array('x' => 0.2, 'y' => 0.5),   // 巽宫 (middle-left)
            5 => array('x' => 0.5, 'y' => 0.5),   // 中宫 (center)
            6 => array('x' => 0.8, 'y' => 0.5),   // 乾宫 (middle-right)
            7 => array('x' => 0.2, 'y' => 0.2),   // 兑宫 (top-left)
            8 => array('x' => 0.5, 'y' => 0.2),   // 艮宫 (top-center)
            9 => array('x' => 0.8, 'y' => 0.2)    // 离宫 (top-right)
        );
        
        $base_pos = $positions[$palace];
        
        // Add some randomness within the palace area
        return array(
            'x' => $base_pos['x'] + (mt_rand(-50, 50) / 1000), // ±5% variation
            'y' => $base_pos['y'] + (mt_rand(-50, 50) / 1000)
        );
    }
    
    private function check_rate_limit() {
        $ip = $this->get_client_ip();
        $cache_key = 'wish_rate_limit_' . md5($ip);
        
        $attempts = get_transient($cache_key);
        if ($attempts === false) {
            $attempts = 0;
        }
        
        if ($attempts >= 5) { // Max 5 wishes per hour
            throw new Exception('Rate limit exceeded. Please try again later.', 429);
        }
        
        set_transient($cache_key, $attempts + 1, HOUR_IN_SECONDS);
    }
    
    private function contains_profanity($text) {
        // Simple profanity filter - in production, use more sophisticated filtering
        $bad_words = array('spam', 'test', '测试');
        $text_lower = mb_strtolower($text);
        
        foreach ($bad_words as $word) {
            if (strpos($text_lower, $word) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    private function get_client_ip() {
        $ip_keys = array('HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}

// Initialize the API
new WishPipelineAPI();
