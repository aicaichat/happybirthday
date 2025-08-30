<?php
/**
 * Guanyin Oracle Data - Database Version
 * 观音灵签数据管理 - 数据库版本
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class GuanyinOracleDataDB {
    
    public static function get_oracle_data() {
        // 这个方法保持兼容性，但现在使用数据库
        return OracleDatabase::get_stats();
    }
    
    public static function get_lot_by_number($lot_no) {
        return OracleDatabase::get_lot_by_number($lot_no);
    }
    
    public static function get_random_lot() {
        return OracleDatabase::get_random_lot();
    }
    
    public static function get_lot_category($lot_no) {
        if ($lot_no >= 1 && $lot_no <= 28) {
            return 'superior';
        } elseif ($lot_no >= 29 && $lot_no <= 72) {
            return 'medium';
        } else {
            return 'inferior';
        }
    }
    
    public static function get_grade_by_number($lot_no) {
        $category = self::get_lot_category($lot_no);
        
        switch ($category) {
            case 'superior':
                return '上签';
            case 'medium':
                return '中签';
            case 'inferior':
                return '下签';
            default:
                return '中签';
        }
    }
    
    // 为API提供的方法
    public static function draw_lot($seed = null) {
        // 使用种子确保可重复性（用于测试）
        if ($seed !== null) {
            mt_srand($seed);
        }
        
        $lot_no = mt_rand(1, 100);
        $lot_data = self::get_lot_by_number($lot_no);
        
        if (!$lot_data) {
            // 如果数据库中没有，使用fallback
            $lot_data = array(
                'lot_no' => $lot_no,
                'grade' => self::get_grade_by_number($lot_no),
                'category' => self::get_lot_category($lot_no),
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
        
        return $lot_data;
    }
    
    // 管理员工具：导入完整数据
    public static function admin_import_complete_data() {
        if (!current_user_can('manage_options')) {
            return array('success' => false, 'message' => 'Permission denied');
        }
        
        return OracleDatabase::import_complete_oracle_data();
    }
    
    // 检查数据库状态
    public static function get_database_status() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'guanyin_oracle_lots';
        
        // 检查表是否存在
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        
        if (!$table_exists) {
            return array(
                'table_exists' => false,
                'count' => 0,
                'status' => 'Table not created'
            );
        }
        
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        $stats = OracleDatabase::get_stats();
        
        return array(
            'table_exists' => true,
            'count' => $count,
            'stats' => $stats,
            'status' => $count > 0 ? 'Ready' : 'Empty table'
        );
    }
}

?>
