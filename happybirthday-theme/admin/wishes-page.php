<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Birthday Wishes Management', 'happybirthday'); ?></h1>
    
    <?php if (isset($_POST['action'])): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php _e('Action completed successfully!', 'happybirthday'); ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="hb-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;">
        <?php
        global $wpdb;
        
        $total_wishes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes");
        $approved_wishes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE is_approved = 1");
        $pending_wishes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE is_approved = 0");
        $today_wishes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}birthday_wishes WHERE DATE(created_at) = CURDATE()");
        ?>
        
        <div class="hb-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Total Wishes', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #0073aa;"><?php echo number_format($total_wishes); ?></div>
        </div>
        
        <div class="hb-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Approved', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #46b450;"><?php echo number_format($approved_wishes); ?></div>
        </div>
        
        <div class="hb-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Pending Review', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #ffb900;"><?php echo number_format($pending_wishes); ?></div>
        </div>
        
        <div class="hb-stat-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Today', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #826eb4;"><?php echo number_format($today_wishes); ?></div>
        </div>
    </div>
    
    <!-- Filter Options -->
    <div class="tablenav top">
        <div class="alignleft actions">
            <select name="filter_status" id="filter_status">
                <option value=""><?php _e('All Wishes', 'happybirthday'); ?></option>
                <option value="1" <?php selected($_GET['status'] ?? '', '1'); ?>><?php _e('Approved', 'happybirthday'); ?></option>
                <option value="0" <?php selected($_GET['status'] ?? '', '0'); ?>><?php _e('Pending', 'happybirthday'); ?></option>
            </select>
            <button type="button" class="button" onclick="filterWishes()"><?php _e('Filter', 'happybirthday'); ?></button>
        </div>
    </div>
    
    <!-- Wishes Table -->
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col" style="width: 60px;"><?php _e('ID', 'happybirthday'); ?></th>
                <th scope="col"><?php _e('Name', 'happybirthday'); ?></th>
                <th scope="col"><?php _e('Wish', 'happybirthday'); ?></th>
                <th scope="col" style="width: 80px;"><?php _e('Birthday', 'happybirthday'); ?></th>
                <th scope="col" style="width: 100px;"><?php _e('Country', 'happybirthday'); ?></th>
                <th scope="col" style="width: 80px;"><?php _e('Status', 'happybirthday'); ?></th>
                <th scope="col" style="width: 120px;"><?php _e('Date', 'happybirthday'); ?></th>
                <th scope="col" style="width: 150px;"><?php _e('Actions', 'happybirthday'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($wishes as $wish): ?>
                <tr>
                    <td><?php echo $wish->id; ?></td>
                    <td>
                        <strong><?php echo esc_html($wish->name ?: 'Anonymous'); ?></strong>
                        <?php if ($wish->is_featured): ?>
                            <span class="dashicons dashicons-star-filled" style="color: #ffb900;" title="<?php _e('Featured', 'happybirthday'); ?>"></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                            <?php echo esc_html(wp_trim_words($wish->wish, 15)); ?>
                        </div>
                    </td>
                    <td><?php echo esc_html($wish->birthday); ?></td>
                    <td><?php echo esc_html($wish->country); ?></td>
                    <td>
                        <?php if ($wish->is_approved): ?>
                            <span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span> <?php _e('Approved', 'happybirthday'); ?>
                        <?php else: ?>
                            <span class="dashicons dashicons-clock" style="color: #ffb900;"></span> <?php _e('Pending', 'happybirthday'); ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($wish->created_at)); ?></td>
                    <td>
                        <div class="row-actions">
                            <?php if (!$wish->is_approved): ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="wish_id" value="<?php echo $wish->id; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="button button-small" style="color: #46b450;">
                                        <?php _e('Approve', 'happybirthday'); ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="wish_id" value="<?php echo $wish->id; ?>">
                                    <input type="hidden" name="action" value="disapprove">
                                    <button type="submit" class="button button-small">
                                        <?php _e('Unapprove', 'happybirthday'); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if (!$wish->is_featured): ?>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="wish_id" value="<?php echo $wish->id; ?>">
                                    <input type="hidden" name="action" value="feature">
                                    <button type="submit" class="button button-small" style="color: #ffb900;">
                                        <?php _e('Feature', 'happybirthday'); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="post" style="display: inline;" onsubmit="return confirm('<?php _e('Are you sure you want to delete this wish?', 'happybirthday'); ?>')">
                                <input type="hidden" name="wish_id" value="<?php echo $wish->id; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="button button-small" style="color: #dc3232;">
                                    <?php _e('Delete', 'happybirthday'); ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if (empty($wishes)): ?>
        <div class="notice notice-info">
            <p><?php _e('No wishes found. When users start making wishes, they will appear here.', 'happybirthday'); ?></p>
        </div>
    <?php endif; ?>
</div>

<script>
function filterWishes() {
    const status = document.getElementById('filter_status').value;
    const url = new URL(window.location);
    
    if (status) {
        url.searchParams.set('status', status);
    } else {
        url.searchParams.delete('status');
    }
    
    window.location.href = url.toString();
}
</script>

<style>
.hb-stats-grid .hb-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}

.row-actions form {
    margin-right: 5px;
}

.row-actions button {
    margin-right: 5px;
}
</style>
