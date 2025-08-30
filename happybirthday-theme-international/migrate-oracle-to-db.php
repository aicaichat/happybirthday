<?php
/**
 * Oracle Data Migration Script
 * 将签文数据从文件迁移到数据库
 */

// 这个脚本需要在WordPress环境中运行
require_once dirname(__FILE__) . '/../../../wp-config.php';

// 检查权限
if (!current_user_can('manage_options')) {
    die('Permission denied');
}

echo "=== Oracle Data Migration ===\n";

// 包含必要的文件
require_once get_template_directory() . '/includes/oracle-database.php';

// 初始化数据库
OracleDatabase::init();

echo "Database initialization completed.\n";

// 检查是否需要导入完整数据
$status = GuanyinOracleDataDB::get_database_status();
echo "Current oracle count: " . $status['count'] . "\n";

if ($status['count'] < 100) {
    echo "Importing complete oracle data...\n";
    
    // 尝试导入完整数据
    $result = OracleDatabase::import_complete_oracle_data();
    
    if ($result['success']) {
        echo "✅ Success: " . $result['message'] . "\n";
        echo "Imported " . $result['count'] . " oracle lots.\n";
    } else {
        echo "❌ Failed: " . $result['message'] . "\n";
        echo "Using basic oracle data instead.\n";
    }
} else {
    echo "Oracle data already exists in database.\n";
}

// 验证数据
$final_status = GuanyinOracleDataDB::get_database_status();
echo "\n=== Final Status ===\n";
echo "Total lots: " . $final_status['count'] . "\n";

if (isset($final_status['stats'])) {
    $stats = $final_status['stats'];
    echo "Superior lots: " . $stats['superior'] . "\n";
    echo "Medium lots: " . $stats['medium'] . "\n";
    echo "Inferior lots: " . $stats['inferior'] . "\n";
}

echo "\n=== Migration Completed ===\n";

// 测试随机抽签
echo "Testing random lot draw...\n";
$test_lot = GuanyinOracleDataDB::draw_lot();
echo "Test lot: " . $test_lot['lot_no'] . " - " . $test_lot['grade'] . " - " . $test_lot['title']['zh'] . "\n";

echo "Migration script completed successfully!\n";

?>
