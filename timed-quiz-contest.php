<?php

/**
 * Plugin Name: Timed Quiz Contest
 * Plugin URI: https://example.com/timed-quiz-contest
 * Description: A comprehensive quiz contest plugin with user registration, timed quizzes, scoring, and winner selection.
 * Version: 1.0.0
 * Author: Sunil Kumar Sharma
 * Author URI: https://wpsimplified.in
 * Text Domain: timed-quiz-contest
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TQC_PLUGIN_VERSION', '1.0.0');
define('TQC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TQC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('TQC_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include required files
require_once TQC_PLUGIN_PATH . 'includes/class-timed-quiz-contest.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-database.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-admin.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-shortcode.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-ajax.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-settings.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-security.php';
require_once TQC_PLUGIN_PATH . 'includes/class-tqc-pdf-generator.php';

// Initialize the plugin
function tqc_init()
{
    // Initialize security measures
    TQC_Security::init();

    $plugin = new Timed_Quiz_Contest();
    $plugin->init();
}
add_action('plugins_loaded', 'tqc_init');

// Activation hook
register_activation_hook(__FILE__, 'tqc_activate');
function tqc_activate()
{
    $database = new TQC_Database();
    $database->create_tables();

    // Set default options
    add_option('tqc_version', TQC_PLUGIN_VERSION);
    add_option('tqc_db_version', '1.0');

    // Check if this is the first activation and insert dummy data
    $first_activation = get_option('tqc_first_activation', true);
    if ($first_activation) {
        // Insert dummy data for demonstration
        $database->insert_dummy_data();
        update_option('tqc_first_activation', false);
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'tqc_deactivate');
function tqc_deactivate()
{
    // Clean up if needed
}

// Uninstall hook
register_uninstall_hook(__FILE__, 'tqc_uninstall');
function tqc_uninstall()
{
    // Remove all data and tables
    $database = new TQC_Database();
    $database->drop_tables();

    // Remove options
    delete_option('tqc_version');
    delete_option('tqc_db_version');
}
