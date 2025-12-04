
# WooCommerce Custom Order Statuses Plugin

A powerful WordPress plugin that allows you to create and manage custom order statuses for WooCommerce.

## Features

- **Easy Status Creation**: Add new custom order statuses through an intuitive admin interface
- **Color Customization**: Assign custom colors to each status for better visual organization
- **WooCommerce Integration**: Seamlessly integrates with WooCommerce's order management system
- **Database Management**: Efficiently stores custom statuses in a dedicated database table
- **Admin Interface**: Clean, user-friendly interface for managing all custom statuses
- **Default Statuses**: Comes with pre-configured useful statuses like "Awaiting Shipment", "Partially Shipped", and "Backordered"

## Installation

1. Upload the plugin file `woocommerce-custom-order-statuses.php` to your `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to WooCommerce > Custom Statuses to start creating your custom order statuses

## Usage

### Adding a New Status

1. Go to WooCommerce > Custom Statuses in your WordPress admin
2. Fill in the form with:
   - **Status Key**: A unique identifier (e.g., "awaiting-payment")
   - **Status Label**: The display name (e.g., "Awaiting Payment")
   - **Status Color**: Choose a color for the status badge
   - **Description**: Optional description of what this status means
3. Click "Add Status"

### Managing Existing Statuses

- View all your custom statuses in the table
- Delete statuses you no longer need
- See which statuses are active

### Using Custom Statuses

Once created, your custom statuses will appear:
- In the order status dropdown when editing orders
- In order lists with their custom colors
- In WooCommerce reports and analytics

## Technical Details

- **Database Table**: Creates `wp_wc_custom_order_statuses` table to store custom statuses
- **WordPress Integration**: Uses WordPress hooks and filters for seamless integration
- **Security**: Includes nonce verification and data sanitization
- **AJAX**: Uses AJAX for smooth admin interactions

## Default Statuses Included

The plugin comes with three useful default statuses:
- **Awaiting Shipment** (Orange) - Order is ready to be shipped
- **Partially Shipped** (Blue) - Some items have been shipped
- **Backordered** (Red) - Items are on backorder

## Requirements

- WordPress 5.0 or higher
- WooCommerce 5.0 or higher
- PHP 7.0 or higher

## Support

For support and feature requests, please contact the plugin developer.

## License

This plugin is licensed under GPL v2 or later...
