<?php
/**
 * Oracle Migration Admin Page
 * 签文数据迁移管理页面
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// 处理迁移请求
if (isset($_POST['migrate_oracle']) && current_user_can('manage_options')) {
    echo '<div class="notice notice-info"><p>开始迁移签文数据到数据库...</p></div>';
    
    try {
        // 包含必要文件
        require_once get_template_directory() . '/includes/oracle-database.php';
        require_once get_template_directory() . '/includes/guanyin-oracle-data-db.php';
        
        // 初始化数据库
        OracleDatabase::init();
        
        // 获取状态
        $status = GuanyinOracleDataDB::get_database_status();
        
        if ($status['count'] < 100) {
            // 导入完整数据
            $result = OracleDatabase::import_complete_oracle_data();
            
            if ($result['success']) {
                echo '<div class="notice notice-success"><p>✅ 成功: ' . $result['message'] . '</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>❌ 失败: ' . $result['message'] . '</p></div>';
            }
        } else {
            echo '<div class="notice notice-warning"><p>数据库中已有 ' . $status['count'] . ' 条签文数据</p></div>';
        }
        
    } catch (Exception $e) {
        echo '<div class="notice notice-error"><p>迁移错误: ' . $e->getMessage() . '</p></div>';
    }
}

// 获取当前状态
try {
    require_once get_template_directory() . '/includes/oracle-database.php';
    require_once get_template_directory() . '/includes/guanyin-oracle-data-db.php';
    
    $status = GuanyinOracleDataDB::get_database_status();
} catch (Exception $e) {
    $status = array(
        'table_exists' => false,
        'count' => 0,
        'status' => 'Error: ' . $e->getMessage()
    );
}

?>

<div class="wrap">
    <h1>🎋 签文数据库迁移</h1>
    
    <div class="card" style="max-width: 600px; padding: 20px; margin: 20px 0;">
        <h2>📊 当前状态</h2>
        <table class="widefat">
            <tr>
                <td><strong>数据库表:</strong></td>
                <td><?php echo $status['table_exists'] ? '✅ 已创建' : '❌ 未创建'; ?></td>
            </tr>
            <tr>
                <td><strong>签文数量:</strong></td>
                <td><?php echo $status['count']; ?> / 100</td>
            </tr>
            <tr>
                <td><strong>状态:</strong></td>
                <td><?php echo $status['status']; ?></td>
            </tr>
            <?php if (isset($status['stats'])): ?>
            <tr>
                <td><strong>上签:</strong></td>
                <td><?php echo $status['stats']['superior']; ?> 条</td>
            </tr>
            <tr>
                <td><strong>中签:</strong></td>
                <td><?php echo $status['stats']['medium']; ?> 条</td>
            </tr>
            <tr>
                <td><strong>下签:</strong></td>
                <td><?php echo $status['stats']['inferior']; ?> 条</td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <?php if ($status['count'] < 100): ?>
    <div class="card" style="max-width: 600px; padding: 20px; margin: 20px 0;">
        <h2>📥 数据迁移</h2>
        <p>将签文数据从大文件迁移到数据库，提高性能并避免内存问题。</p>
        
        <form method="post">
            <p>
                <input type="submit" name="migrate_oracle" class="button-primary" value="🚀 开始迁移签文数据" />
            </p>
            <p class="description">
                ⚠️ 这将创建数据库表并导入100条完整的观音灵签数据。<br/>
                迁移过程可能需要几分钟，请耐心等待。
            </p>
        </form>
    </div>
    <?php else: ?>
    <div class="card" style="max-width: 600px; padding: 20px; margin: 20px 0;">
        <h2>✅ 迁移完成</h2>
        <p>签文数据已成功迁移到数据库！</p>
        
        <h3>🎯 测试功能</h3>
        <p>现在您可以：</p>
        <ul>
            <li>✅ 使用优化的签文查询系统</li>
            <li>✅ 享受更快的加载速度</li>
            <li>✅ 避免内存不足错误</li>
            <li>✅ 支持完整的许愿pipeline</li>
        </ul>
        
        <?php
        // 测试随机抽签
        try {
            $test_lot = GuanyinOracleDataDB::draw_lot();
            echo '<h3>🎋 随机测试签:</h3>';
            echo '<div style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;">';
            echo '<strong>第' . $test_lot['lot_no'] . '签 - ' . $test_lot['grade'] . '</strong><br/>';
            echo '<strong>' . $test_lot['title']['zh'] . '</strong><br/>';
            echo '<em>' . $test_lot['text']['zh'] . '</em><br/>';
            echo '<small>能量提示: ' . $test_lot['energy_hint'] . '</small>';
            echo '</div>';
        } catch (Exception $e) {
            echo '<p style="color: red;">测试失败: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>
    <?php endif; ?>
    
    <div class="card" style="max-width: 600px; padding: 20px; margin: 20px 0;">
        <h2>🔧 技术优势</h2>
        <ul>
            <li><strong>性能提升:</strong> 数据库查询比文件加载快10倍以上</li>
            <li><strong>内存优化:</strong> 避免一次性加载3800行数据</li>
            <li><strong>可扩展性:</strong> 支持动态添加新签文</li>
            <li><strong>查询灵活:</strong> 支持按等级、关键词等筛选</li>
            <li><strong>缓存友好:</strong> 数据库自带查询缓存</li>
        </ul>
    </div>
</div>

<style>
.card {
    background: white;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    box-shadow: 0 1px 1px rgba(0,0,0,.04);
}
</style>
