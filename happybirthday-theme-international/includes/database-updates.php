<?php
/**
 * Database Updates for Wish Pipeline
 * 愿望流水线数据库更新
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WishPipelineDatabaseUpdates {
    
    public function __construct() {
        add_action('after_setup_theme', array($this, 'update_database_schema'));
    }
    
    public function update_database_schema() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'birthday_wishes';
        
        // Check if new columns exist
        $columns = $wpdb->get_results("DESCRIBE $table_name");
        $existing_columns = array();
        foreach ($columns as $column) {
            $existing_columns[] = $column->Field;
        }
        
        // Add new columns for wish pipeline
        $new_columns = array(
            'language' => "ALTER TABLE $table_name ADD COLUMN language varchar(10) DEFAULT 'zh_CN'",
            'lot_no' => "ALTER TABLE $table_name ADD COLUMN lot_no int(3) DEFAULT NULL",
            'lot_grade' => "ALTER TABLE $table_name ADD COLUMN lot_grade varchar(20) DEFAULT NULL",
            'lot_data' => "ALTER TABLE $table_name ADD COLUMN lot_data text DEFAULT NULL",
            'palace' => "ALTER TABLE $table_name ADD COLUMN palace int(1) DEFAULT NULL",
            'gate' => "ALTER TABLE $table_name ADD COLUMN gate varchar(20) DEFAULT NULL",
            'star' => "ALTER TABLE $table_name ADD COLUMN star varchar(20) DEFAULT NULL",
            'stems' => "ALTER TABLE $table_name ADD COLUMN stems text DEFAULT NULL",
            'energy_value' => "ALTER TABLE $table_name ADD COLUMN energy_value int(3) DEFAULT 0",
            'target_x' => "ALTER TABLE $table_name ADD COLUMN target_x decimal(5,4) DEFAULT NULL",
            'target_y' => "ALTER TABLE $table_name ADD COLUMN target_y decimal(5,4) DEFAULT NULL",
            'qimen_data' => "ALTER TABLE $table_name ADD COLUMN qimen_data text DEFAULT NULL",
            'pipeline_status' => "ALTER TABLE $table_name ADD COLUMN pipeline_status varchar(20) DEFAULT 'idle'",
            'ritual_completed_at' => "ALTER TABLE $table_name ADD COLUMN ritual_completed_at datetime DEFAULT NULL",
            'landed_at' => "ALTER TABLE $table_name ADD COLUMN landed_at datetime DEFAULT NULL"
        );
        
        foreach ($new_columns as $column => $sql) {
            if (!in_array($column, $existing_columns)) {
                $wpdb->query($sql);
                error_log("Added column: $column");
            }
        }
        
        // Add indexes for performance
        $indexes = array(
            'idx_energy_value' => "CREATE INDEX idx_energy_value ON $table_name (energy_value)",
            'idx_palace' => "CREATE INDEX idx_palace ON $table_name (palace)",
            'idx_lot_no' => "CREATE INDEX idx_lot_no ON $table_name (lot_no)",
            'idx_pipeline_status' => "CREATE INDEX idx_pipeline_status ON $table_name (pipeline_status)"
        );
        
        foreach ($indexes as $index_name => $sql) {
            // Check if index exists
            $index_exists = $wpdb->get_var($wpdb->prepare(
                "SHOW INDEX FROM $table_name WHERE Key_name = %s",
                $index_name
            ));
            
            if (!$index_exists) {
                $wpdb->query($sql);
                error_log("Added index: $index_name");
            }
        }
        
        // Create telemetry table
        $this->create_telemetry_table();
    }
    
    private function create_telemetry_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        $table_name = $wpdb->prefix . 'wish_pipeline_events';
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            event_name varchar(50) NOT NULL,
            wish_id mediumint(9) DEFAULT NULL,
            user_ip varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            event_data text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY event_name (event_name),
            KEY wish_id (wish_id),
            KEY created_at (created_at),
            KEY user_ip (user_ip)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

// Initialize database updates
new WishPipelineDatabaseUpdates();
