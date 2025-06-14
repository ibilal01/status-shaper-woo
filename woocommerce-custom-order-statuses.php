
<?php
/**
 * Plugin Name: WooCommerce Custom Order Statuses
 * Plugin URI: https://yourwebsite.com
 * Description: Create and manage custom order statuses for WooCommerce orders
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: wc-custom-statuses
 * Requires at least: 5.0
 * Tested up to: 6.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

class WC_Custom_Order_Statuses {
    
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'wc_custom_order_statuses';
        
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_save_custom_status', array($this, 'save_custom_status'));
        add_action('wp_ajax_delete_custom_status', array($this, 'delete_custom_status'));
        
        register_activation_hook(__FILE__, array($this, 'create_tables'));
    }
    
    public function init() {
        // Register custom order statuses
        $this->register_custom_statuses();
        
        // Add custom statuses to WooCommerce
        add_filter('wc_order_statuses', array($this, 'add_custom_statuses_to_wc'));
        add_filter('woocommerce_reports_order_statuses', array($this, 'add_custom_statuses_to_reports'));
    }
    
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $this->table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            status_key varchar(20) NOT NULL,
            status_label varchar(100) NOT NULL,
            status_color varchar(7) DEFAULT '#999999',
            status_description text,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY status_key (status_key)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Insert default custom statuses
        $this->insert_default_statuses();
    }
    
    private function insert_default_statuses() {
        global $wpdb;
        
        $default_statuses = array(
            array(
                'status_key' => 'wc-awaiting-shipment',
                'status_label' => 'Awaiting Shipment',
                'status_color' => '#f39c12',
                'status_description' => 'Order is ready to be shipped'
            ),
            array(
                'status_key' => 'wc-partially-shipped',
                'status_label' => 'Partially Shipped',
                'status_color' => '#3498db',
                'status_description' => 'Some items have been shipped'
            ),
            array(
                'status_key' => 'wc-backordered',
                'status_label' => 'Backordered',
                'status_color' => '#e74c3c',
                'status_description' => 'Items are on backorder'
            )
        );
        
        foreach ($default_statuses as $status) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $this->table_name WHERE status_key = %s",
                $status['status_key']
            ));
            
            if (!$existing) {
                $wpdb->insert($this->table_name, $status);
            }
        }
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            'Custom Order Statuses',
            'Custom Statuses',
            'manage_woocommerce',
            'wc-custom-statuses',
            array($this, 'admin_page')
        );
    }
    
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'woocommerce_page_wc-custom-statuses') {
            return;
        }
        
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('jquery');
    }
    
    public function admin_page() {
        global $wpdb;
        
        $statuses = $wpdb->get_results("SELECT * FROM $this->table_name ORDER BY created_at DESC");
        ?>
        <div class="wrap">
            <h1>Custom Order Statuses</h1>
            
            <div class="wc-custom-statuses-container">
                <div class="add-status-form">
                    <h2>Add New Status</h2>
                    <form id="add-status-form">
                        <table class="form-table">
                            <tr>
                                <th scope="row">Status Key</th>
                                <td>
                                    <input type="text" id="status_key" name="status_key" class="regular-text" placeholder="e.g., custom-status" required>
                                    <p class="description">Unique identifier (will be prefixed with 'wc-')</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Status Label</th>
                                <td>
                                    <input type="text" id="status_label" name="status_label" class="regular-text" placeholder="e.g., Custom Status" required>
                                    <p class="description">Display name for the status</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Status Color</th>
                                <td>
                                    <input type="text" id="status_color" name="status_color" class="color-picker" value="#999999">
                                    <p class="description">Color for the status badge</p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Description</th>
                                <td>
                                    <textarea id="status_description" name="status_description" class="large-text" rows="3" placeholder="Optional description"></textarea>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <button type="submit" class="button button-primary">Add Status</button>
                        </p>
                    </form>
                </div>
                
                <div class="existing-statuses">
                    <h2>Existing Custom Statuses</h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th scope="col">Status</th>
                                <th scope="col">Label</th>
                                <th scope="col">Color</th>
                                <th scope="col">Description</th>
                                <th scope="col">Active</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($statuses)): ?>
                                <tr>
                                    <td colspan="6">No custom statuses found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($statuses as $status): ?>
                                    <tr>
                                        <td><code><?php echo esc_html($status->status_key); ?></code></td>
                                        <td>
                                            <span class="status-badge" style="background-color: <?php echo esc_attr($status->status_color); ?>;">
                                                <?php echo esc_html($status->status_label); ?>
                                            </span>
                                        </td>
                                        <td><?php echo esc_html($status->status_color); ?></td>
                                        <td><?php echo esc_html($status->status_description ?: 'No description'); ?></td>
                                        <td><?php echo $status->is_active ? 'Yes' : 'No'; ?></td>
                                        <td>
                                            <button class="button button-small delete-status" data-id="<?php echo $status->id; ?>">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <style>
        .wc-custom-statuses-container {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 20px;
            margin-top: 20px;
        }
        
        .add-status-form,
        .existing-statuses {
            background: white;
            padding: 20px;
            border: 1px solid #ccd0d4;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        
        .status-badge {
            color: white;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .color-picker {
            width: 100px !important;
        }
        
        #add-status-form .form-table th {
            width: 150px;
        }
        
        .delete-status {
            color: #a00;
        }
        
        .delete-status:hover {
            color: #dc3232;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Initialize color picker
            $('.color-picker').wpColorPicker();
            
            // Handle form submission
            $('#add-status-form').on('submit', function(e) {
                e.preventDefault();
                
                var formData = {
                    action: 'save_custom_status',
                    status_key: $('#status_key').val(),
                    status_label: $('#status_label').val(),
                    status_color: $('#status_color').val(),
                    status_description: $('#status_description').val(),
                    nonce: '<?php echo wp_create_nonce('wc_custom_status_nonce'); ?>'
                };
                
                $.post(ajaxurl, formData, function(response) {
                    if (response.success) {
                        alert('Status added successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + response.data);
                    }
                });
            });
            
            // Handle status deletion
            $('.delete-status').on('click', function() {
                if (!confirm('Are you sure you want to delete this status?')) {
                    return;
                }
                
                var statusId = $(this).data('id');
                var row = $(this).closest('tr');
                
                $.post(ajaxurl, {
                    action: 'delete_custom_status',
                    status_id: statusId,
                    nonce: '<?php echo wp_create_nonce('wc_custom_status_nonce'); ?>'
                }, function(response) {
                    if (response.success) {
                        row.fadeOut();
                    } else {
                        alert('Error: ' + response.data);
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    public function save_custom_status() {
        global $wpdb;
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wc_custom_status_nonce')) {
            wp_die('Security check failed');
        }
        
        $status_key = sanitize_text_field($_POST['status_key']);
        $status_label = sanitize_text_field($_POST['status_label']);
        $status_color = sanitize_hex_color($_POST['status_color']);
        $status_description = sanitize_textarea_field($_POST['status_description']);
        
        // Add wc- prefix if not present
        if (strpos($status_key, 'wc-') !== 0) {
            $status_key = 'wc-' . $status_key;
        }
        
        // Validate inputs
        if (empty($status_key) || empty($status_label)) {
            wp_send_json_error('Status key and label are required.');
        }
        
        // Check if status key already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $this->table_name WHERE status_key = %s",
            $status_key
        ));
        
        if ($existing) {
            wp_send_json_error('Status key already exists.');
        }
        
        $result = $wpdb->insert(
            $this->table_name,
            array(
                'status_key' => $status_key,
                'status_label' => $status_label,
                'status_color' => $status_color,
                'status_description' => $status_description,
                'is_active' => 1
            )
        );
        
        if ($result) {
            wp_send_json_success();
        } else {
            wp_send_json_error('Failed to save status.');
        }
    }
    
    public function delete_custom_status() {
        global $wpdb;
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wc_custom_status_nonce')) {
            wp_die('Security check failed');
        }
        
        $status_id = intval($_POST['status_id']);
        
        $result = $wpdb->delete(
            $this->table_name,
            array('id' => $status_id),
            array('%d')
        );
        
        if ($result) {
            wp_send_json_success();
        } else {
            wp_send_json_error('Failed to delete status.');
        }
    }
    
    public function register_custom_statuses() {
        global $wpdb;
        
        $statuses = $wpdb->get_results(
            "SELECT * FROM $this->table_name WHERE is_active = 1"
        );
        
        foreach ($statuses as $status) {
            register_post_status($status->status_key, array(
                'label' => $status->status_label,
                'public' => true,
                'exclude_from_search' => false,
                'show_in_admin_all_list' => true,
                'show_in_admin_status_list' => true,
                'label_count' => _n_noop(
                    $status->status_label . ' <span class="count">(%s)</span>',
                    $status->status_label . ' <span class="count">(%s)</span>'
                ),
            ));
        }
    }
    
    public function add_custom_statuses_to_wc($order_statuses) {
        global $wpdb;
        
        $custom_statuses = $wpdb->get_results(
            "SELECT status_key, status_label FROM $this->table_name WHERE is_active = 1"
        );
        
        foreach ($custom_statuses as $status) {
            $order_statuses[$status->status_key] = $status->status_label;
        }
        
        return $order_statuses;
    }
    
    public function add_custom_statuses_to_reports($statuses) {
        global $wpdb;
        
        $custom_statuses = $wpdb->get_results(
            "SELECT status_key FROM $this->table_name WHERE is_active = 1"
        );
        
        foreach ($custom_statuses as $status) {
            $statuses[] = $status->status_key;
        }
        
        return $statuses;
    }
}

// Initialize the plugin
new WC_Custom_Order_Statuses();

// Add custom CSS for order status colors in admin
add_action('admin_head', function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wc_custom_order_statuses';
    
    $statuses = $wpdb->get_results(
        "SELECT status_key, status_color FROM $table_name WHERE is_active = 1"
    );
    
    echo '<style>';
    foreach ($statuses as $status) {
        $status_class = str_replace('wc-', '', $status->status_key);
        echo ".order-status.status-{$status_class} { background: {$status->status_color} !important; color: white; }";
    }
    echo '</style>';
});
?>
