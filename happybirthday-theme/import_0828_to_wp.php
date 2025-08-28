<?php
/**
 * 快速导入8月28日名人数据到WordPress数据库
 * 使用方法: 将此文件放在WordPress根目录，通过浏览器访问或命令行执行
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

// 8月28日名人数据
$celebrities = [
    [
        'name' => '歌德',
        'name_en' => 'Johann Wolfgang von Goethe',
        'profession' => '作家/诗人',
        'birth_date' => '1749-08-28',
        'birth_year' => 1749,
        'death_year' => 1832,
        'nationality' => '德国',
        'description' => '德国著名作家、诗人、哲学家',
        'achievements' => '《浮士德》《少年维特的烦恼》等经典作品',
        'zodiac_sign' => '处女座',
        'is_featured' => 1
    ],
    [
        'name' => '大卫·芬奇',
        'name_en' => 'David Fincher',
        'profession' => '导演',
        'birth_date' => '1962-08-28',
        'birth_year' => 1962,
        'nationality' => '美国',
        'description' => '好莱坞知名导演',
        'achievements' => '《搏击俱乐部》《社交网络》《七宗罪》',
        'zodiac_sign' => '处女座',
        'is_featured' => 1
    ],
    [
        'name' => '仙妮亚·唐恩',
        'name_en' => 'Shania Twain',
        'profession' => '歌手',
        'birth_date' => '1965-08-28',
        'birth_year' => 1965,
        'nationality' => '加拿大',
        'description' => '乡村音乐天后',
        'achievements' => '5次格莱美奖得主',
        'zodiac_sign' => '处女座',
        'is_featured' => 1
    ],
    [
        'name' => '杰克·布莱克',
        'name_en' => 'Jack Black',
        'profession' => '演员/音乐人',
        'birth_date' => '1969-08-28',
        'birth_year' => 1969,
        'nationality' => '美国',
        'description' => '喜剧演员和摇滚音乐人',
        'achievements' => '《摇滚学校》《功夫熊猫》配音',
        'zodiac_sign' => '处女座',
        'is_featured' => 1
    ],
    [
        'name' => '勒安·莱姆斯',
        'name_en' => 'LeAnn Rimes',
        'profession' => '歌手',
        'birth_date' => '1982-08-28',
        'birth_year' => 1982,
        'nationality' => '美国',
        'description' => '乡村流行歌手',
        'achievements' => '最年轻的格莱美奖得主之一',
        'zodiac_sign' => '处女座',
        'is_featured' => 0
    ],
    [
        'name' => '杰克·科比',
        'name_en' => 'Jack Kirby',
        'profession' => '漫画家',
        'birth_date' => '1917-08-28',
        'birth_year' => 1917,
        'death_year' => 1994,
        'nationality' => '美国',
        'description' => '漫威漫画传奇创作者',
        'achievements' => '创造了众多超级英雄角色',
        'zodiac_sign' => '处女座',
        'is_featured' => 1
    ]
];

echo "开始导入8月28日名人数据...\n";
echo "目标表: $table_name\n";
echo "准备导入 " . count($celebrities) . " 条记录\n\n";

$inserted = 0;
$skipped = 0;

foreach ($celebrities as $celebrity) {
    // 检查是否已存在
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM $table_name WHERE name = %s AND birth_date = %s",
        $celebrity['name'],
        $celebrity['birth_date']
    ));
    
    if ($existing) {
        echo "跳过已存在: {$celebrity['name']}\n";
        $skipped++;
        continue;
    }
    
    // 插入新记录
    $result = $wpdb->insert(
        $table_name,
        $celebrity,
        [
            '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d'
        ]
    );
    
    if ($result !== false) {
        echo "✅ 插入成功: {$celebrity['name']} ({$celebrity['name_en']})\n";
        $inserted++;
    } else {
        echo "❌ 插入失败: {$celebrity['name']} - " . $wpdb->last_error . "\n";
    }
}

echo "\n导入完成!\n";
echo "成功插入: $inserted 条\n";
echo "跳过重复: $skipped 条\n";

// 验证导入结果
$total_0828 = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE birth_date LIKE '%-08-28'");
echo "数据库中8月28日名人总数: $total_0828\n";

if (php_sapi_name() !== 'cli') {
    echo "<br><a href='javascript:history.back()'>返回</a>";
}
?>
