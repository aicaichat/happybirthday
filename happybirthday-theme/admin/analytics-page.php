<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Birthday Wishes Analytics', 'happybirthday'); ?></h1>
    
    <!-- Key Metrics -->
    <div class="hb-analytics-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0;">
        
        <div class="hb-metric-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Total Page Views', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #0073aa;"><?php echo number_format($total_views); ?></div>
            <div style="color: #666; font-size: 14px; margin-top: 5px;">
                <?php
                $yesterday_views = $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_analytics 
                     WHERE event_type = 'page_view' AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)"
                );
                $today_views = $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_analytics 
                     WHERE event_type = 'page_view' AND DATE(created_at) = CURDATE()"
                );
                
                if ($yesterday_views > 0) {
                    $change = (($today_views - $yesterday_views) / $yesterday_views) * 100;
                    $color = $change >= 0 ? '#46b450' : '#dc3232';
                    $arrow = $change >= 0 ? '↗' : '↘';
                    echo "<span style='color: {$color};'>{$arrow} " . abs(round($change, 1)) . "%</span> vs yesterday";
                }
                ?>
            </div>
        </div>
        
        <div class="hb-metric-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Conversion Rate', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #46b450;"><?php echo number_format($conversion_rate, 2); ?>%</div>
            <div style="color: #666; font-size: 14px; margin-top: 5px;">
                <?php echo number_format($total_wishes); ?> wishes / <?php echo number_format($total_views); ?> views
            </div>
        </div>
        
        <div class="hb-metric-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Avg. Time on Page', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #826eb4;">
                <?php
                $avg_time = $wpdb->get_var(
                    "SELECT AVG(CAST(JSON_EXTRACT(event_data, '$.seconds') AS UNSIGNED)) 
                     FROM {$wpdb->prefix}birthday_analytics 
                     WHERE event_type = 'time_on_page' AND JSON_EXTRACT(event_data, '$.seconds') IS NOT NULL"
                );
                echo $avg_time ? gmdate("i:s", $avg_time) : '0:00';
                ?>
            </div>
            <div style="color: #666; font-size: 14px; margin-top: 5px;">minutes:seconds</div>
        </div>
        
        <div class="hb-metric-card" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3 style="margin: 0 0 10px 0; color: #23282d;"><?php _e('Modal Open Rate', 'happybirthday'); ?></h3>
            <div style="font-size: 32px; font-weight: bold; color: #ffb900;">
                <?php
                $modal_opens = $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}birthday_analytics WHERE event_type = 'modal_opened'"
                );
                $modal_rate = $total_views > 0 ? ($modal_opens / $total_views) * 100 : 0;
                echo number_format($modal_rate, 1);
                ?>%
            </div>
            <div style="color: #666; font-size: 14px; margin-top: 5px;">
                <?php echo number_format($modal_opens); ?> modal opens
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0;">
        
        <!-- Daily Wishes Chart -->
        <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3><?php _e('Daily Wishes (Last 7 Days)', 'happybirthday'); ?></h3>
            <canvas id="dailyWishesChart" width="400" height="200"></canvas>
        </div>
        
        <!-- Event Types Chart -->
        <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <h3><?php _e('User Events (Last 24 Hours)', 'happybirthday'); ?></h3>
            <canvas id="eventsChart" width="400" height="200"></canvas>
        </div>
    </div>
    
    <!-- Recent Events Table -->
    <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin: 20px 0;">
        <h3><?php _e('Recent Events', 'happybirthday'); ?></h3>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Event Type', 'happybirthday'); ?></th>
                    <th><?php _e('Data', 'happybirthday'); ?></th>
                    <th><?php _e('IP Address', 'happybirthday'); ?></th>
                    <th><?php _e('Time', 'happybirthday'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_events as $event): ?>
                    <tr>
                        <td>
                            <span class="hb-event-badge hb-event-<?php echo esc_attr($event->event_type); ?>">
                                <?php echo esc_html(ucwords(str_replace('_', ' ', $event->event_type))); ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $data = json_decode($event->event_data, true);
                            if ($data) {
                                $display_data = array();
                                foreach ($data as $key => $value) {
                                    if ($key !== 'timestamp' && !empty($value)) {
                                        $display_data[] = ucwords(str_replace('_', ' ', $key)) . ': ' . (is_bool($value) ? ($value ? 'Yes' : 'No') : $value);
                                    }
                                }
                                echo esc_html(implode(', ', array_slice($display_data, 0, 3)));
                                if (count($display_data) > 3) {
                                    echo '...';
                                }
                            }
                            ?>
                        </td>
                        <td><?php echo esc_html($event->ip_address); ?></td>
                        <td><?php echo human_time_diff(strtotime($event->created_at), current_time('timestamp')) . ' ago'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Top Countries -->
    <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin: 20px 0;">
        <h3><?php _e('Top Countries (Wishes)', 'happybirthday'); ?></h3>
        <?php
        $top_countries = $wpdb->get_results(
            "SELECT country, COUNT(*) as count 
             FROM {$wpdb->prefix}birthday_wishes 
             WHERE country != '' AND is_approved = 1 
             GROUP BY country 
             ORDER BY count DESC 
             LIMIT 10"
        );
        ?>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <?php foreach ($top_countries as $country): ?>
                <div style="padding: 15px; border: 1px solid #ddd; border-radius: 6px; text-align: center;">
                    <div style="font-weight: bold; font-size: 18px; color: #0073aa;">
                        <?php echo number_format($country->count); ?>
                    </div>
                    <div style="color: #666; margin-top: 5px;">
                        <?php echo esc_html($country->country); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.hb-event-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.hb-event-page_view { background: #e3f2fd; color: #1976d2; }
.hb-event-wish_submitted { background: #e8f5e8; color: #2e7d32; }
.hb-event-modal_opened { background: #fff3e0; color: #f57c00; }
.hb-event-button_clicked { background: #f3e5f5; color: #7b1fa2; }
.hb-event-form_field_focused { background: #fce4ec; color: #c2185b; }

.hb-metric-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Daily Wishes Chart
<?php
$daily_data = $wpdb->get_results(
    "SELECT DATE(created_at) as date, COUNT(*) as count 
     FROM {$wpdb->prefix}birthday_wishes 
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
     GROUP BY DATE(created_at) 
     ORDER BY date"
);

$dates = array();
$counts = array();
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dates[] = date('M j', strtotime($date));
    
    $count = 0;
    foreach ($daily_data as $row) {
        if ($row->date === $date) {
            $count = $row->count;
            break;
        }
    }
    $counts[] = $count;
}
?>

const dailyCtx = document.getElementById('dailyWishesChart').getContext('2d');
new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($dates); ?>,
        datasets: [{
            label: 'Wishes',
            data: <?php echo json_encode($counts); ?>,
            borderColor: '#0073aa',
            backgroundColor: 'rgba(0, 115, 170, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Events Chart
<?php
$event_data = $wpdb->get_results(
    "SELECT event_type, COUNT(*) as count 
     FROM {$wpdb->prefix}birthday_analytics 
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY) 
     GROUP BY event_type 
     ORDER BY count DESC 
     LIMIT 5"
);

$event_labels = array();
$event_counts = array();
foreach ($event_data as $row) {
    $event_labels[] = ucwords(str_replace('_', ' ', $row->event_type));
    $event_counts[] = $row->count;
}
?>

const eventsCtx = document.getElementById('eventsChart').getContext('2d');
new Chart(eventsCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($event_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($event_counts); ?>,
            backgroundColor: [
                '#0073aa',
                '#46b450',
                '#ffb900',
                '#826eb4',
                '#dc3232'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>
