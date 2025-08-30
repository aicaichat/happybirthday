<?php
/**
 * Simplified Guanyin Oracle Data (观音灵签简化数据)
 * Fallback version for debugging
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class GuanyinOracleDataSimple {
    
    private static $oracle_data = null;
    
    public static function get_oracle_data() {
        if (self::$oracle_data === null) {
            self::$oracle_data = self::load_oracle_data();
        }
        return self::$oracle_data;
    }
    
    public static function get_lot_by_number($lot_no) {
        $data = self::get_oracle_data();
        return isset($data[$lot_no]) ? $data[$lot_no] : null;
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
    
    private static function load_oracle_data() {
        // Simplified data for testing
        return array(
            1 => array(
                'number' => array('zh' => '第一签', 'en' => '1st Oracle'),
                'level' => array('zh' => '上上，子宫', 'en' => 'Very Auspicious, Zi Palace'),
                'title' => array('zh' => '钟离成道', 'en' => "Zhongli's Enlightenment"),
                'text' => array(
                    'zh' => '开天辟地作良缘，吉日良时万物全。若得此签非小可，人行忠正帝王宣。',
                    'en' => 'A perfect match created since the beginning of time, auspicious day and good timing complete all things.'
                ),
                'interpretation' => array(
                    'zh' => '急速非速，年来直时，佛神择笔，先报君知。此签万事求谋具吉利也。',
                    'en' => 'Haste is not speed, the time has come, the Buddha and gods have chosen the pen, to inform you first.'
                ),
                'categories' => array(),
                'solution' => array(
                    'zh' => array('保持忠正品格，广结善缘', '把握当前良机，积极进取'),
                    'en' => array('Maintain loyal and righteous character', 'Seize the current opportunity')
                )
            )
        );
    }
    
    /**
     * Get simplified lot data for API response
     */
    public static function get_lot_for_api($lot_no, $lang = 'zh') {
        $lot = self::get_lot_by_number($lot_no);
        if (!$lot) {
            // Generate basic fallback data
            $category = self::get_lot_category($lot_no);
            $grades = array(
                'superior' => array('zh' => '上签', 'en' => 'Superior'),
                'medium' => array('zh' => '中签', 'en' => 'Medium'),
                'inferior' => array('zh' => '下签', 'en' => 'Inferior')
            );
            
            return array(
                'lot_no' => $lot_no,
                'grade' => $grades[$category]['zh'],
                'grade_en' => $grades[$category]['en'],
                'title' => "第{$lot_no}签",
                'poem' => '此签待解，请耐心等待。',
                'exegesis' => "第{$lot_no}签解读",
                'summary' => "第{$lot_no}签",
                'actions' => array('耐心等待', '保持平和', '积极向上'),
                'tags' => array($category, $grades[$category]['zh']),
                'energy_hint' => $category,
                'category' => $category
            );
        }
        
        $is_english = ($lang === 'en' || strpos($lang, 'en') === 0);
        $lang_key = $is_english ? 'en' : 'zh';
        
        // Determine grade based on level
        $level = $lot['level'][$lang_key];
        $grade = '中签';
        $grade_en = 'Medium';
        
        if (strpos($level, '上上') !== false || strpos($level, 'Very Auspicious') !== false) {
            $grade = '上签';
            $grade_en = 'Superior';
        } elseif (strpos($level, '下下') !== false || strpos($level, 'Very Inauspicious') !== false) {
            $grade = '下签';
            $grade_en = 'Inferior';
        }
        
        return array(
            'lot_no' => $lot_no,
            'grade' => $grade,
            'grade_en' => $grade_en,
            'title' => $lot['title'][$lang_key],
            'poem' => $lot['text'][$lang_key],
            'exegesis' => $lot['interpretation'][$lang_key],
            'summary' => $lot['title'][$lang_key],
            'actions' => isset($lot['solution'][$lang_key]) ? $lot['solution'][$lang_key] : array('耐心等待'),
            'tags' => array(self::get_lot_category($lot_no), $grade),
            'energy_hint' => self::get_lot_category($lot_no),
            'category' => self::get_lot_category($lot_no)
        );
    }
}
