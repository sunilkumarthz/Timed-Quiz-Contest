<?php

/**
 * Settings Management Class
 *
 * @package Timed_Quiz_Contest
 */

if (!defined('ABSPATH')) {
    exit;
}

class TQC_Settings
{

    /**
     * Initialize settings
     */
    public function init()
    {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_reset_data'));
    }

    /**
     * Register plugin settings
     */
    public function register_settings()
    {
        register_setting('tqc_settings', 'tqc_default_time_limit', array(
            'type' => 'integer',
            'default' => 10,
            'sanitize_callback' => array($this, 'sanitize_time_limit')
        ));

        register_setting('tqc_settings', 'tqc_show_timer', array(
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => array($this, 'sanitize_boolean')
        ));

        register_setting('tqc_settings', 'tqc_auto_submit', array(
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => array($this, 'sanitize_boolean')
        ));

        register_setting('tqc_settings', 'tqc_allow_retake', array(
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => array($this, 'sanitize_boolean')
        ));

        register_setting('tqc_settings', 'tqc_email_notifications', array(
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => array($this, 'sanitize_boolean')
        ));

        register_setting('tqc_settings', 'tqc_cookie_duration', array(
            'type' => 'integer',
            'default' => 30,
            'sanitize_callback' => array($this, 'sanitize_cookie_duration')
        ));

        register_setting('tqc_settings', 'tqc_max_attempts', array(
            'type' => 'integer',
            'default' => 1,
            'sanitize_callback' => array($this, 'sanitize_max_attempts')
        ));

        register_setting('tqc_settings', 'tqc_enable_captcha', array(
            'type' => 'boolean',
            'default' => false,
            'sanitize_callback' => array($this, 'sanitize_boolean')
        ));

        register_setting('tqc_settings', 'tqc_rate_limiting', array(
            'type' => 'boolean',
            'default' => true,
            'sanitize_callback' => array($this, 'sanitize_boolean')
        ));

        register_setting('tqc_settings', 'tqc_rate_limit_attempts', array(
            'type' => 'integer',
            'default' => 5,
            'sanitize_callback' => array($this, 'sanitize_rate_limit')
        ));

        register_setting('tqc_settings', 'tqc_rate_limit_window', array(
            'type' => 'integer',
            'default' => 3600,
            'sanitize_callback' => array($this, 'sanitize_rate_window')
        ));
    }

    /**
     * Handle reset data action
     */
    public function handle_reset_data()
    {
        if (isset($_POST['tqc_reset_data']) && wp_verify_nonce($_POST['tqc_reset_nonce'], 'tqc_reset_data')) {
            if (!current_user_can('manage_options')) {
                wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
            }

            $database = new TQC_Database();
            $database->drop_tables();
            $database->create_tables();

            // Clear all plugin options
            delete_option('tqc_default_time_limit');
            delete_option('tqc_show_timer');
            delete_option('tqc_auto_submit');
            delete_option('tqc_allow_retake');
            delete_option('tqc_email_notifications');
            delete_option('tqc_cookie_duration');
            delete_option('tqc_max_attempts');
            delete_option('tqc_enable_captcha');
            delete_option('tqc_rate_limiting');
            delete_option('tqc_rate_limit_attempts');
            delete_option('tqc_rate_limit_window');

            add_action('admin_notices', function () {
                echo '<div class="notice notice-success"><p>' . __('All plugin data has been reset successfully.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Sanitize time limit
     */
    public function sanitize_time_limit($value)
    {
        $value = intval($value);
        return in_array($value, array(5, 10, 15, 20, 30)) ? $value : 10;
    }

    /**
     * Sanitize boolean
     */
    public function sanitize_boolean($value)
    {
        return (bool) $value;
    }

    /**
     * Sanitize cookie duration
     */
    public function sanitize_cookie_duration($value)
    {
        $value = intval($value);
        return ($value >= 1 && $value <= 365) ? $value : 30;
    }

    /**
     * Sanitize max attempts
     */
    public function sanitize_max_attempts($value)
    {
        $value = intval($value);
        return ($value >= 1 && $value <= 10) ? $value : 1;
    }

    /**
     * Sanitize rate limit attempts
     */
    public function sanitize_rate_limit($value)
    {
        $value = intval($value);
        return ($value >= 1 && $value <= 100) ? $value : 5;
    }

    /**
     * Sanitize rate limit window
     */
    public function sanitize_rate_window($value)
    {
        $value = intval($value);
        return ($value >= 60 && $value <= 86400) ? $value : 3600;
    }

    /**
     * Get setting value
     */
    public static function get_setting($key, $default = null)
    {
        return get_option('tqc_' . $key, $default);
    }

    /**
     * Check if rate limiting is enabled and user is within limits
     */
    public static function check_rate_limit($ip_address)
    {
        if (!self::get_setting('rate_limiting', true)) {
            return true;
        }

        $attempts = self::get_setting('rate_limit_attempts', 5);
        $window = self::get_setting('rate_limit_window', 3600);

        $transient_key = 'tqc_rate_limit_' . md5($ip_address);
        $current_attempts = get_transient($transient_key);

        if ($current_attempts === false) {
            set_transient($transient_key, 1, $window);
            return true;
        }

        if ($current_attempts >= $attempts) {
            return false;
        }

        set_transient($transient_key, $current_attempts + 1, $window);
        return true;
    }

    /**
     * Validate email format
     */
    public static function validate_email($email)
    {
        return is_email($email) && !empty($email);
    }

    /**
     * Validate phone number
     */
    public static function validate_phone($phone)
    {
        return preg_match('/^[\d\s\-\+\(\)]+$/', $phone) && strlen($phone) >= 7;
    }

    /**
     * Validate required fields
     */
    public static function validate_required_fields($data, $required_fields)
    {
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                return false;
            }
        }
        return true;
    }

    /**
     * Sanitize user input
     */
    public static function sanitize_user_input($data)
    {
        $sanitized = array();

        foreach ($data as $key => $value) {
            switch ($key) {
                case 'email':
                    $sanitized[$key] = sanitize_email($value);
                    break;
                case 'description':
    
                case 'sponsor_logos':
                    $sanitized[$key] = sanitize_textarea_field($value);
                    break;
                case 'logo_url':
                    $sanitized[$key] = esc_url_raw($value);
                    break;
                default:
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
            }
        }

        return $sanitized;
    }

    /**
     * Log security event
     */
    public static function log_security_event($event, $user_ip = null, $user_id = null)
    {
        if (!$user_ip) {
            $user_ip = self::get_client_ip();
        }

        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'event' => $event,
            'ip_address' => $user_ip,
            'user_id' => $user_id,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''
        );

        $security_log = get_option('tqc_security_log', array());
        $security_log[] = $log_entry;

        // Keep only last 1000 entries
        if (count($security_log) > 1000) {
            $security_log = array_slice($security_log, -1000);
        }

        update_option('tqc_security_log', $security_log);
    }

    /**
     * Get client IP address
     */
    public static function get_client_ip()
    {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');

        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }

        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }

    /**
     * Generate secure nonce
     */
    public static function generate_nonce($action)
    {
        return wp_create_nonce('tqc_' . $action);
    }

    /**
     * Verify nonce
     */
    public static function verify_nonce($nonce, $action)
    {
        return wp_verify_nonce($nonce, 'tqc_' . $action);
    }

    /**
     * Check if user can retake quiz
     */
    public static function can_retake_quiz($user_id, $quiz_id)
    {
        if (!self::get_setting('allow_retake', false)) {
            return false;
        }

        $max_attempts = self::get_setting('max_attempts', 1);
        global $wpdb;

        $attempts = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_results WHERE user_id = %d AND quiz_id = %d",
            $user_id,
            $quiz_id
        ));

        return intval($attempts) < $max_attempts;
    }
}
