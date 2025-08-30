<?php
/**
 * Oracle Database Management
 * 灵签数据库管理 - 将签文存储到数据库中
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class OracleDatabase {
    
    private static $table_name = null;
    
    public static function init() {
        global $wpdb;
        self::$table_name = $wpdb->prefix . 'guanyin_oracle_lots';
        
        // Create table if not exists
        self::create_table();
        
        // Import data if table is empty
        if (self::is_table_empty()) {
            self::import_oracle_data();
        }
    }
    
    private static function create_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE " . self::$table_name . " (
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
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        echo "Oracle table created: " . self::$table_name . "\n";
    }
    
    private static function is_table_empty() {
        global $wpdb;
        $count = $wpdb->get_var("SELECT COUNT(*) FROM " . self::$table_name);
        return $count == 0;
    }
    
    public static function get_lot_by_number($lot_no) {
        global $wpdb;
        
        $lot = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM " . self::$table_name . " WHERE lot_no = %d",
            $lot_no
        ), ARRAY_A);
        
        if (!$lot) {
            // Fallback to default lot
            return self::get_fallback_lot($lot_no);
        }
        
        return array(
            'lot_no' => $lot['lot_no'],
            'grade' => $lot['grade'],
            'category' => $lot['category'],
            'title' => array(
                'zh' => $lot['title_zh'],
                'en' => $lot['title_en']
            ),
            'text' => array(
                'zh' => $lot['poem_zh'],
                'en' => $lot['poem_en']
            ),
            'interpretation' => array(
                'zh' => $lot['interpretation_zh'],
                'en' => $lot['interpretation_en']
            ),
            'solution' => array(
                'zh' => explode('|', $lot['advice_zh']),
                'en' => explode('|', $lot['advice_en'])
            ),
            'energy_hint' => $lot['energy_hint']
        );
    }
    
    public static function get_random_lot() {
        global $wpdb;
        
        $lot = $wpdb->get_row(
            "SELECT * FROM " . self::$table_name . " ORDER BY RAND() LIMIT 1",
            ARRAY_A
        );
        
        if (!$lot) {
            return self::get_fallback_lot(rand(1, 100));
        }
        
        return self::format_lot_data($lot);
    }
    
    public static function get_lots_by_grade($grade) {
        global $wpdb;
        
        $lots = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM " . self::$table_name . " WHERE grade = %s ORDER BY lot_no",
            $grade
        ), ARRAY_A);
        
        return array_map([self::class, 'format_lot_data'], $lots);
    }
    
    private static function format_lot_data($lot) {
        return array(
            'lot_no' => $lot['lot_no'],
            'grade' => $lot['grade'],
            'category' => $lot['category'],
            'title' => array(
                'zh' => $lot['title_zh'],
                'en' => $lot['title_en']
            ),
            'text' => array(
                'zh' => $lot['poem_zh'],
                'en' => $lot['poem_en']
            ),
            'interpretation' => array(
                'zh' => $lot['interpretation_zh'],
                'en' => $lot['interpretation_en']
            ),
            'solution' => array(
                'zh' => explode('|', $lot['advice_zh']),
                'en' => explode('|', $lot['advice_en'])
            ),
            'energy_hint' => $lot['energy_hint']
        );
    }
    
    private static function import_oracle_data() {
        global $wpdb;
        
        echo "Importing oracle data to database...\n";
        
        // 简化的灵签数据 - 先导入基础数据
        $basic_lots = self::get_basic_oracle_data();
        
        foreach ($basic_lots as $lot_no => $lot_data) {
            $result = $wpdb->insert(
                self::$table_name,
                array(
                    'lot_no' => $lot_no,
                    'grade' => $lot_data['grade'],
                    'category' => $lot_data['category'],
                    'title_zh' => $lot_data['title']['zh'],
                    'title_en' => $lot_data['title']['en'],
                    'poem_zh' => $lot_data['text']['zh'],
                    'poem_en' => $lot_data['text']['en'],
                    'interpretation_zh' => $lot_data['interpretation']['zh'],
                    'interpretation_en' => $lot_data['interpretation']['en'],
                    'advice_zh' => implode('|', $lot_data['solution']['zh']),
                    'advice_en' => implode('|', $lot_data['solution']['en']),
                    'energy_hint' => $lot_data['energy_hint'] ?? 50,
                    'keywords_zh' => implode(',', $lot_data['keywords']['zh'] ?? []),
                    'keywords_en' => implode(',', $lot_data['keywords']['en'] ?? [])
                ),
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
            );
            
            if ($result === false) {
                echo "Failed to import lot $lot_no: " . $wpdb->last_error . "\n";
            }
        }
        
        echo "Oracle data import completed!\n";
    }
    
    private static function get_basic_oracle_data() {
        // 基础的100签数据 - 精简版本
        $lots = array();
        
        // 上签 1-28
        for ($i = 1; $i <= 28; $i++) {
            $lots[$i] = array(
                'grade' => '上签',
                'category' => 'superior',
                'title' => array(
                    'zh' => "第{$i}签 大吉",
                    'en' => "Lot {$i} - Great Fortune"
                ),
                'text' => array(
                    'zh' => '春风得意马蹄疾，一日看尽长安花。',
                    'en' => 'Spring breeze brings success, swift horse gallops. In one day, see all the flowers of prosperity.'
                ),
                'interpretation' => array(
                    'zh' => '此签大吉，凡事如意，求什么得什么。',
                    'en' => 'This is a very auspicious oracle. Everything goes as wished, whatever you seek shall be obtained.'
                ),
                'solution' => array(
                    'zh' => array('把握时机', '积极进取', '保持信心', '感恩惜福'),
                    'en' => array('Seize opportunities', 'Be proactive', 'Maintain confidence', 'Be grateful')
                ),
                'energy_hint' => 80 + rand(0, 15)
            );
        }
        
        // 中签 29-72  
        for ($i = 29; $i <= 72; $i++) {
            $lots[$i] = array(
                'grade' => '中签',
                'category' => 'medium',
                'title' => array(
                    'zh' => "第{$i}签 中平",
                    'en' => "Lot {$i} - Moderate"
                ),
                'text' => array(
                    'zh' => '平平淡淡总是真，知足常乐度光阴。',
                    'en' => 'Plain and simple is always true, contentment brings happiness through time.'
                ),
                'interpretation' => array(
                    'zh' => '此签中平，需要耐心等待，稳中求进。',
                    'en' => 'This oracle is moderate. Patience is needed, seek progress through stability.'
                ),
                'solution' => array(
                    'zh' => array('保持耐心', '稳步前进', '修身养性', '等待时机'),
                    'en' => array('Be patient', 'Steady progress', 'Cultivate yourself', 'Wait for timing')
                ),
                'energy_hint' => 40 + rand(0, 20)
            );
        }
        
        // 下签 73-100
        for ($i = 73; $i <= 100; $i++) {
            $lots[$i] = array(
                'grade' => '下签',
                'category' => 'inferior',
                'title' => array(
                    'zh' => "第{$i}签 需谨慎",
                    'en' => "Lot {$i} - Be Cautious"
                ),
                'text' => array(
                    'zh' => '山重水复疑无路，柳暗花明又一村。',
                    'en' => 'When mountains and rivers seem to block the way, willows and flowers reveal another village.'
                ),
                'interpretation' => array(
                    'zh' => '此签提醒需要谨慎，困难是暂时的，坚持就有转机。',
                    'en' => 'This oracle reminds to be cautious. Difficulties are temporary, persistence brings opportunities.'
                ),
                'solution' => array(
                    'zh' => array('保持冷静', '谨慎行事', '积累实力', '等待转机'),
                    'en' => array('Stay calm', 'Act cautiously', 'Build strength', 'Wait for opportunities')
                ),
                'energy_hint' => 20 + rand(0, 25)
            );
        }
        
        return $lots;
    }
    
    private static function get_fallback_lot($lot_no) {
        return array(
            'lot_no' => $lot_no,
            'grade' => '中签',
            'category' => 'medium',
            'title' => array(
                'zh' => "第{$lot_no}签",
                'en' => "Lot {$lot_no}"
            ),
            'text' => array(
                'zh' => '心诚则灵，愿望成真。',
                'en' => 'Sincere heart brings spirit, wishes come true.'
            ),
            'interpretation' => array(
                'zh' => '诚心祈愿，必有回应。',
                'en' => 'Sincere prayers will be answered.'
            ),
            'solution' => array(
                'zh' => array('保持信心', '坚持努力', '心存善念', '感恩生活'),
                'en' => array('Keep faith', 'Persist in effort', 'Maintain kindness', 'Be grateful')
            ),
            'energy_hint' => 50
        );
    }
    
    // 管理员功能：批量导入完整签文数据
    public static function import_complete_oracle_data() {
        // 这个方法可以用来导入完整的3800行数据
        // 分批处理以避免内存问题
        
        $oracle_file = get_template_directory() . '/includes/oracle_data_complete.php';
        
        if (!file_exists($oracle_file)) {
            return array('success' => false, 'message' => 'Oracle data file not found');
        }
        
        // 使用内存限制和分批处理
        ini_set('memory_limit', '256M');
        
        try {
            include_once $oracle_file;
            
            if (!isset($oracle_data_complete) || !is_array($oracle_data_complete)) {
                return array('success' => false, 'message' => 'Oracle data not properly formatted');
            }
            
            global $wpdb;
            
            // 清空现有数据
            $wpdb->query("TRUNCATE TABLE " . self::$table_name);
            
            $imported = 0;
            $batch_size = 10; // 每批处理10条
            
            foreach ($oracle_data_complete as $lot_no => $lot_data) {
                $result = $wpdb->insert(
                    self::$table_name,
                    array(
                        'lot_no' => $lot_no,
                        'grade' => $lot_data['grade'],
                        'category' => $lot_data['category'],
                        'title_zh' => $lot_data['title']['zh'],
                        'title_en' => $lot_data['title']['en'],
                        'poem_zh' => $lot_data['text']['zh'],
                        'poem_en' => $lot_data['text']['en'],
                        'interpretation_zh' => $lot_data['interpretation']['zh'],
                        'interpretation_en' => $lot_data['interpretation']['en'],
                        'advice_zh' => implode('|', $lot_data['solution']['zh']),
                        'advice_en' => implode('|', $lot_data['solution']['en']),
                        'energy_hint' => $lot_data['energy_hint'] ?? 50,
                        'keywords_zh' => implode(',', $lot_data['keywords']['zh'] ?? []),
                        'keywords_en' => implode(',', $lot_data['keywords']['en'] ?? [])
                    ),
                    array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
                );
                
                if ($result !== false) {
                    $imported++;
                }
                
                // 每批处理后清理内存
                if ($imported % $batch_size == 0) {
                    if (function_exists('gc_collect_cycles')) {
                        gc_collect_cycles();
                    }
                }
            }
            
            return array(
                'success' => true, 
                'message' => "Successfully imported $imported oracle lots",
                'count' => $imported
            );
            
        } catch (Exception $e) {
            return array(
                'success' => false, 
                'message' => 'Import failed: ' . $e->getMessage()
            );
        }
    }
    
    // 获取指定等级的签数
    public static function get_lots_by_grade($grade) {
        global $wpdb;
        
        $lots = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM " . self::$table_name . " WHERE grade = %s ORDER BY lot_no",
            $grade
        ), ARRAY_A);
        
        return array_map([self::class, 'format_lot_for_api'], $lots);
    }
    
    // 获取随机签
    public static function get_random_lot() {
        global $wpdb;
        
        $lot = $wpdb->get_row(
            "SELECT * FROM " . self::$table_name . " ORDER BY RAND() LIMIT 1",
            ARRAY_A
        );
        
        if (!$lot) {
            return self::get_fallback_lot(rand(1, 100));
        }
        
        return self::format_lot_for_api($lot);
    }
    
    private static function format_lot_for_api($lot) {
        return array(
            'lot_no' => $lot['lot_no'],
            'grade' => $lot['grade'],
            'category' => $lot['category'],
            'title' => array(
                'zh' => $lot['title_zh'],
                'en' => $lot['title_en']
            ),
            'text' => array(
                'zh' => $lot['poem_zh'],
                'en' => $lot['poem_en']
            ),
            'interpretation' => array(
                'zh' => $lot['interpretation_zh'],
                'en' => $lot['interpretation_en']
            ),
            'solution' => array(
                'zh' => explode('|', $lot['advice_zh']),
                'en' => explode('|', $lot['advice_en'])
            ),
            'energy_hint' => $lot['energy_hint']
        );
    }
    
    // 统计信息
    public static function get_stats() {
        global $wpdb;
        
        $total = $wpdb->get_var("SELECT COUNT(*) FROM " . self::$table_name);
        $superior = $wpdb->get_var("SELECT COUNT(*) FROM " . self::$table_name . " WHERE grade = '上签'");
        $medium = $wpdb->get_var("SELECT COUNT(*) FROM " . self::$table_name . " WHERE grade = '中签'");
        $inferior = $wpdb->get_var("SELECT COUNT(*) FROM " . self::$table_name . " WHERE grade = '下签'");
        
        return array(
            'total' => $total,
            'superior' => $superior,
            'medium' => $medium,
            'inferior' => $inferior
        );
    }
}

// 初始化
add_action('after_switch_theme', array('OracleDatabase', 'init'));

?>
