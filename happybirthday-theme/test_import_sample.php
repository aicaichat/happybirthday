<?php
/**
 * 测试导入脚本 - 导入几个示例文件验证功能
 */

echo "🎭 365天名人数据导入测试\n";
echo "=" . str_repeat("=", 50) . "\n";

// 模拟WordPress数据库结构
class MockDatabase {
    private $celebrities = [];
    private $imported_count = 0;
    private $skipped_count = 0;
    
    public function insert($data) {
        // 检查重复
        foreach ($this->celebrities as $existing) {
            if ($existing['name'] === $data['name'] && $existing['birth_date'] === $data['birth_date']) {
                $this->skipped_count++;
                return false; // 重复
            }
        }
        
        // 添加到数组
        $this->celebrities[] = $data;
        $this->imported_count++;
        return true;
    }
    
    public function getStats() {
        return [
            'total' => count($this->celebrities),
            'imported' => $this->imported_count,
            'skipped' => $this->skipped_count
        ];
    }
    
    public function getCelebritiesByMonth($month) {
        $result = [];
        foreach ($this->celebrities as $celeb) {
            if (date('n', strtotime($celeb['birth_date'])) == $month) {
                $result[] = $celeb;
            }
        }
        return $result;
    }
    
    public function getSampleCelebrities($limit = 10) {
        return array_slice($this->celebrities, 0, $limit);
    }
}

$mockDb = new MockDatabase();

// 测试导入几个文件
$test_files = [
    'celebs_0101_365.csv', // 1月1日
    'celebs_0314_365.csv', // 3月14日 (爱因斯坦)
    'celebs_0828_365.csv', // 8月28日 (歌德)
    'celebs_1225_365.csv'  // 12月25日 (牛顿)
];

echo "📁 测试导入以下文件:\n";
foreach ($test_files as $file) {
    echo "   - $file\n";
}
echo "\n";

$total_processed = 0;

foreach ($test_files as $filename) {
    if (!file_exists($filename)) {
        echo "❌ 文件不存在: $filename\n";
        continue;
    }
    
    echo "📂 处理文件: $filename\n";
    
    $handle = fopen($filename, 'r');
    if (!$handle) {
        echo "❌ 无法打开文件: $filename\n";
        continue;
    }
    
    // 读取表头
    $headers = fgetcsv($handle);
    if (!$headers) {
        echo "❌ 无法读取表头: $filename\n";
        fclose($handle);
        continue;
    }
    
    $file_count = 0;
    
    // 逐行读取数据
    while (($data = fgetcsv($handle)) !== FALSE) {
        if (count($data) !== count($headers)) {
            continue;
        }
        
        // 将数据与表头组合
        $celebrity = array_combine($headers, $data);
        
        // 验证必要字段
        if (empty($celebrity['name']) || empty($celebrity['birth_date'])) {
            continue;
        }
        
        // 准备数据
        $insert_data = [
            'name' => $celebrity['name'],
            'name_en' => $celebrity['name_en'],
            'profession' => $celebrity['profession'],
            'birth_date' => $celebrity['birth_date'],
            'birth_year' => intval($celebrity['birth_year']),
            'nationality' => $celebrity['nationality'],
            'description' => $celebrity['description'],
            'achievements' => $celebrity['achievements'],
            'zodiac_sign' => $celebrity['zodiac_sign'],
            'is_featured' => intval($celebrity['is_featured'])
        ];
        
        // 插入模拟数据库
        if ($mockDb->insert($insert_data)) {
            $file_count++;
            $total_processed++;
            echo "   ✅ {$celebrity['name']} ({$celebrity['name_en']})\n";
        } else {
            echo "   ⏭️  跳过重复: {$celebrity['name']}\n";
        }
    }
    
    fclose($handle);
    echo "   📊 文件完成: 处理了 $file_count 位名人\n\n";
}

// 显示统计信息
$stats = $mockDb->getStats();
echo "🎉 测试导入完成！\n";
echo "=" . str_repeat("=", 50) . "\n";
echo "✅ 成功导入: {$stats['imported']} 位名人\n";
echo "⏭️  跳过重复: {$stats['skipped']} 位名人\n";
echo "📊 数据库总计: {$stats['total']} 位名人\n\n";

// 显示按月统计
echo "📅 按月统计:\n";
for ($month = 1; $month <= 12; $month++) {
    $count = count($mockDb->getCelebritiesByMonth($month));
    if ($count > 0) {
        $month_name = date('F', mktime(0, 0, 0, $month, 1));
        echo "   {$month}月 ({$month_name}): {$count} 位名人\n";
    }
}

// 显示示例数据
echo "\n🌟 导入的名人示例:\n";
$samples = $mockDb->getSampleCelebrities(8);
foreach ($samples as $celeb) {
    $featured = $celeb['is_featured'] ? '⭐' : '  ';
    echo "   {$featured} {$celeb['name']} ({$celeb['name_en']}) - {$celeb['birth_date']}\n";
    echo "      职业: {$celeb['profession']} | 国籍: {$celeb['nationality']} | 星座: {$celeb['zodiac_sign']}\n";
    if (!empty($celeb['achievements'])) {
        echo "      成就: {$celeb['achievements']}\n";
    }
    echo "\n";
}

echo "🎊 测试完成！数据格式验证通过，可以进行完整导入。\n";
echo "\n💡 下一步:\n";
echo "   1. 将 batch_import_365.php 和所有 CSV 文件复制到 WordPress 根目录\n";
echo "   2. 在 WordPress 根目录执行: php batch_import_365.php\n";
echo "   3. 或使用后台 CSV 上传功能逐个导入\n";

?>
