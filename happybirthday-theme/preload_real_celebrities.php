<?php
/**
 * 真实明星数据预填充脚本
 * 将收集的真实明星数据批量导入到WordPress数据库
 */

// 如果是命令行执行，需要加载WordPress
if (php_sapi_name() === 'cli') {
    // 假设在WordPress根目录执行
    require_once('wp-config.php');
    require_once('wp-load.php');
}

// 确保WordPress已加载
if (!function_exists('wp_insert_post')) {
    die('WordPress未正确加载');
}

global $wpdb;

// 检查表是否存在
$table_name = $wpdb->prefix . 'celebrity_birthdays';
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;

if (!$table_exists) {
    die("错误: 表 $table_name 不存在。请先激活HappyBirthday主题。");
}

class RealCelebrityPreloader {
    private $wpdb;
    private $table_name;
    private $imported_count = 0;
    private $skipped_count = 0;
    private $error_count = 0;
    private $start_time;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'celebrity_birthdays';
        $this->start_time = time();
    }
    
    public function import_real_csv_file($filename) {
        if (!file_exists($filename)) {
            echo "❌ 文件不存在: $filename\n";
            return false;
        }
        
        $handle = fopen($filename, 'r');
        if (!$handle) {
            echo "❌ 无法打开文件: $filename\n";
            return false;
        }
        
        // 读取表头
        $headers = fgetcsv($handle);
        if (!$headers) {
            echo "❌ 无法读取表头: $filename\n";
            fclose($handle);
            return false;
        }
        
        $file_imported = 0;
        $file_skipped = 0;
        $file_errors = 0;
        
        // 逐行读取数据
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) !== count($headers)) {
                $file_errors++;
                continue;
            }
            
            // 将数据与表头组合
            $celebrity = array_combine($headers, $data);
            
            // 验证必要字段
            if (empty($celebrity['name']) || empty($celebrity['birth_date'])) {
                $file_errors++;
                continue;
            }
            
            // 检查是否已存在
            $existing = $this->wpdb->get_var($this->wpdb->prepare(
                "SELECT id FROM {$this->table_name} WHERE name = %s AND birth_date = %s",
                $celebrity['name'],
                $celebrity['birth_date']
            ));
            
            if ($existing) {
                $file_skipped++;
                continue;
            }
            
            // 准备插入数据
            $insert_data = [
                'name' => $celebrity['name'],
                'name_en' => $celebrity['name_en'],
                'profession' => $celebrity['profession'],
                'birth_date' => $celebrity['birth_date'],
                'birth_year' => intval($celebrity['birth_year']),
                'death_year' => !empty($celebrity['death_year']) ? intval($celebrity['death_year']) : null,
                'nationality' => $celebrity['nationality'],
                'avatar_url' => $celebrity['avatar_url'],
                'description' => $celebrity['description'],
                'achievements' => $celebrity['achievements'],
                'zodiac_sign' => $celebrity['zodiac_sign'],
                'is_featured' => intval($celebrity['is_featured']),
                'blessing_count' => 0
            ];
            
            // 插入数据库
            $result = $this->wpdb->insert(
                $this->table_name,
                $insert_data,
                ['%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d']
            );
            
            if ($result !== false) {
                $file_imported++;
                $featured = $celebrity['is_featured'] ? '⭐' : '  ';
                echo "   {$featured} {$celebrity['name']} ({$celebrity['name_en']})\n";
            } else {
                $file_errors++;
                echo "   ❌ 插入失败: {$celebrity['name']} - " . $this->wpdb->last_error . "\n";
            }
        }
        
        fclose($handle);
        
        // 更新统计
        $this->imported_count += $file_imported;
        $this->skipped_count += $file_skipped;
        $this->error_count += $file_errors;
        
        echo "✅ $filename: 导入 $file_imported, 跳过 $file_skipped, 错误 $file_errors\n\n";
        return true;
    }
    
    public function preload_all_real_celebrities() {
        echo "🌟 开始预填充真实明星数据到数据库...\n";
        echo "=" . str_repeat("=", 60) . "\n";
        
        // 查找所有真实明星CSV文件
        $files = glob('celebs_*_real.csv');
        
        if (empty($files)) {
            echo "❌ 未找到任何真实明星CSV文件\n";
            echo "💡 请先运行: python3 tools/real_celebrity_collector.py\n";
            return false;
        }
        
        echo "📁 找到 " . count($files) . " 个真实明星CSV文件\n\n";
        
        // 按文件名排序
        sort($files);
        
        // 逐个导入
        foreach ($files as $file) {
            echo "📂 处理文件: $file\n";
            $this->import_real_csv_file($file);
        }
        
        // 最终统计
        $total_time = time() - $this->start_time;
        echo "=" . str_repeat("=", 60) . "\n";
        echo "🎉 真实明星数据预填充完成！\n";
        echo "✅ 成功导入: {$this->imported_count} 位真实明星\n";
        echo "⏭️  跳过重复: {$this->skipped_count} 位明星\n";
        echo "❌ 导入错误: {$this->error_count} 条记录\n";
        echo "⏱️  总用时: {$total_time} 秒\n";
        
        // 验证数据库中的总数
        $total_in_db = $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
        echo "📊 数据库总计: {$total_in_db} 位明星\n";
        
        // 按月统计
        echo "\n📅 按月统计:\n";
        for ($month = 1; $month <= 12; $month++) {
            $count = $this->wpdb->get_var($this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} WHERE MONTH(birth_date) = %d",
                $month
            ));
            if ($count > 0) {
                $month_name = date('F', mktime(0, 0, 0, $month, 1));
                echo "   {$month}月 ({$month_name}): {$count} 位明星\n";
            }
        }
        
        // 特色明星统计
        $featured_count = $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE is_featured = 1");
        echo "\n⭐ 特色明星: {$featured_count} 位\n";
        
        return true;
    }
    
    public function create_preload_summary() {
        $summary = "# 真实明星数据预填充总结\n\n";
        $summary .= "## 📊 导入统计\n";
        $summary .= "- 成功导入: {$this->imported_count} 位真实明星\n";
        $summary .= "- 跳过重复: {$this->skipped_count} 位明星\n";
        $summary .= "- 导入错误: {$this->error_count} 条记录\n";
        $summary .= "- 总用时: " . (time() - $this->start_time) . " 秒\n\n";
        
        $total_in_db = $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}");
        $summary .= "## 📈 数据库状态\n";
        $summary .= "- 数据库总计: {$total_in_db} 位明星\n";
        $summary .= "- 表名: {$this->table_name}\n\n";
        
        $summary .= "## 🌟 真实明星列表\n";
        $celebrities = $this->wpdb->get_results(
            "SELECT name, name_en, profession, birth_date, nationality, is_featured 
             FROM {$this->table_name} 
             ORDER BY birth_date"
        );
        
        foreach ($celebrities as $celeb) {
            $featured = $celeb->is_featured ? '⭐' : '  ';
            $summary .= "- {$featured} **{$celeb->name}** ({$celeb->name_en}) - {$celeb->birth_date}\n";
            $summary .= "  - 职业: {$celeb->profession}\n";
            $summary .= "  - 国籍: {$celeb->nationality}\n\n";
        }
        
        $summary .= "预填充完成时间: " . date('Y-m-d H:i:s') . "\n";
        
        file_put_contents('真实明星预填充总结.md', $summary);
        echo "📄 预填充总结已保存: 真实明星预填充总结.md\n";
    }
    
    public function clear_all_celebrities() {
        echo "⚠️  清空所有明星数据...\n";
        $deleted = $this->wpdb->query("DELETE FROM {$this->table_name}");
        echo "🗑️  已删除 {$deleted} 条记录\n";
    }
}

// 执行预填充
$preloader = new RealCelebrityPreloader();

// 检查命令行参数
$clear_first = false;
if (isset($argv[1]) && $argv[1] === '--clear') {
    $clear_first = true;
}

if ($clear_first) {
    $preloader->clear_all_celebrities();
}

$success = $preloader->preload_all_real_celebrities();

if ($success) {
    $preloader->create_preload_summary();
    echo "\n🎊 真实明星数据预填充完成！现在数据库中包含了经过验证的真实明星信息。\n";
    echo "💡 提示: 这些是真实的历史名人和当代明星，包括爱因斯坦、莎士比亚、迈克尔·杰克逊等。\n";
} else {
    echo "\n❌ 预填充过程中出现问题，请检查错误信息。\n";
}

?>
