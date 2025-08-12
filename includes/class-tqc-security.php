<?php

/**
 * Enhanced Security Class for Timed Quiz Contest Plugin
 * Implements additional security hardening measures
 */
class TQC_Security
{

    /**
     * Initialize security measures
     */
    public static function init()
    {
        // Add security headers
        add_action('init', array(__CLASS__, 'add_security_headers'));

        // Add content security policy
        add_action('wp_head', array(__CLASS__, 'add_csp_headers'));

        // Validate AJAX requests
        add_action('wp_ajax_tqc_register_user', array(__CLASS__, 'validate_ajax_request'), 1);
        add_action('wp_ajax_nopriv_tqc_register_user', array(__CLASS__, 'validate_ajax_request'), 1);
        add_action('wp_ajax_tqc_submit_quiz', array(__CLASS__, 'validate_ajax_request'), 1);
        add_action('wp_ajax_nopriv_tqc_submit_quiz', array(__CLASS__, 'validate_ajax_request'), 1);

        // Add brute force protection
        add_action('wp_login_failed', array(__CLASS__, 'log_failed_login'));
        add_action('wp_login', array(__CLASS__, 'log_successful_login'));

        // Add file upload security
        add_filter('upload_mimes', array(__CLASS__, 'restrict_upload_types'));
        add_filter('wp_handle_upload_prefilter', array(__CLASS__, 'validate_upload'));

        // Add session security
        add_action('init', array(__CLASS__, 'secure_session'));

        // Add IP blocking for suspicious activity
        add_action('init', array(__CLASS__, 'check_ip_blacklist'));
    }

    /**
     * Add security headers
     */
    public static function add_security_headers()
    {
        if (!headers_sent()) {
            // Prevent clickjacking
            header('X-Frame-Options: DENY');

            // Prevent MIME type sniffing
            header('X-Content-Type-Options: nosniff');

            // Enable XSS protection
            header('X-XSS-Protection: 1; mode=block');

            // Referrer policy
            header('Referrer-Policy: strict-origin-when-cross-origin');

            // Permissions policy
            header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        }
    }

    /**
     * Add Content Security Policy headers
     */
    public static function add_csp_headers()
    {
        if (!headers_sent()) {
            $csp = "default-src 'self'; ";
            $csp .= "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://ajax.googleapis.com; ";
            $csp .= "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; ";
            $csp .= "font-src 'self' https://fonts.gstatic.com; ";
            $csp .= "img-src 'self' data: https:; ";
            $csp .= "connect-src 'self'; ";
            $csp .= "frame-ancestors 'none';";

            header("Content-Security-Policy: $csp");
        }
    }

    /**
     * Validate AJAX requests
     */
    public static function validate_ajax_request()
    {
        // Check if request is AJAX
        if (!wp_doing_ajax()) {
            wp_die('Invalid request method');
        }

        // Check request method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            wp_die('Invalid request method');
        }

        // Check content type
        if (!isset($_SERVER['CONTENT_TYPE']) || strpos($_SERVER['CONTENT_TYPE'], 'application/x-www-form-urlencoded') === false) {
            wp_die('Invalid content type');
        }

        // Rate limiting for AJAX requests
        $client_ip = self::get_client_ip();
        if (self::is_rate_limited($client_ip, 'ajax')) {
            wp_die('Rate limit exceeded');
        }

        // Log AJAX request
        self::log_security_event('ajax_request', $client_ip);
    }

    /**
     * Enhanced rate limiting
     */
    public static function is_rate_limited($ip, $action = 'general')
    {
        $rate_limits = array(
            'ajax' => array('requests' => 100, 'window' => 3600), // 100 requests per hour
            'registration' => array('requests' => 5, 'window' => 3600), // 5 registrations per hour
            'login' => array('requests' => 10, 'window' => 3600), // 10 login attempts per hour
            'quiz_submission' => array('requests' => 20, 'window' => 3600) // 20 submissions per hour
        );

        if (!isset($rate_limits[$action])) {
            return false;
        }

        $limit = $rate_limits[$action];
        $key = "tqc_rate_limit_{$action}_{$ip}";
        $current_requests = get_transient($key);

        if ($current_requests === false) {
            set_transient($key, 1, $limit['window']);
            return false;
        }

        if ($current_requests >= $limit['requests']) {
            return true;
        }

        set_transient($key, $current_requests + 1, $limit['window']);
        return false;
    }

    /**
     * Log failed login attempts
     */
    public static function log_failed_login($username)
    {
        $client_ip = self::get_client_ip();

        // Log the failed attempt
        self::log_security_event('failed_login', $client_ip, null, array('username' => $username));

        // Check for brute force attempts
        $failed_attempts = self::get_failed_login_attempts($client_ip);

        if ($failed_attempts >= 5) {
            // Block IP for 1 hour
            set_transient("tqc_ip_blocked_{$client_ip}", true, 3600);
            self::log_security_event('ip_blocked', $client_ip, null, array('reason' => 'brute_force'));
        }
    }

    /**
     * Log successful login
     */
    public static function log_successful_login($username)
    {
        $client_ip = self::get_client_ip();

        // Clear failed attempts for this IP
        delete_transient("tqc_failed_logins_{$client_ip}");

        // Log successful login
        self::log_security_event('successful_login', $client_ip, get_current_user_id(), array('username' => $username));
    }

    /**
     * Get failed login attempts for IP
     */
    public static function get_failed_login_attempts($ip)
    {
        $key = "tqc_failed_logins_{$ip}";
        $attempts = get_transient($key);

        if ($attempts === false) {
            set_transient($key, 1, 3600); // 1 hour window
            return 1;
        }

        set_transient($key, $attempts + 1, 3600);
        return $attempts + 1;
    }

    /**
     * Restrict upload file types
     */
    public static function restrict_upload_types($mimes)
    {
        // Only allow image types for logo uploads
        $allowed_mimes = array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'gif' => 'image/gif',
            'png' => 'image/png',
            'webp' => 'image/webp'
        );

        return $allowed_mimes;
    }

    /**
     * Validate file uploads
     */
    public static function validate_upload($file)
    {
        // Check file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            $file['error'] = 'File too large. Maximum size is 2MB.';
            return $file;
        }

        // Check file type
        $allowed_types = array('image/jpeg', 'image/gif', 'image/png', 'image/webp');
        if (!in_array($file['type'], $allowed_types)) {
            $file['error'] = 'Invalid file type. Only images are allowed.';
            return $file;
        }

        // Validate image dimensions
        $image_info = getimagesize($file['tmp_name']);
        if ($image_info === false) {
            $file['error'] = 'Invalid image file.';
            return $file;
        }

        // Check for maximum dimensions (2000x2000)
        if ($image_info[0] > 2000 || $image_info[1] > 2000) {
            $file['error'] = 'Image dimensions too large. Maximum is 2000x2000 pixels.';
            return $file;
        }

        return $file;
    }

    /**
     * Secure session handling
     */
    public static function secure_session()
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Set secure session parameters
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', is_ssl() ? 1 : 0);
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Strict');

            session_start();
        }
    }

    /**
     * Check IP blacklist
     */
    public static function check_ip_blacklist()
    {
        $client_ip = self::get_client_ip();

        // Check if IP is blocked
        if (get_transient("tqc_ip_blocked_{$client_ip}")) {
            wp_die('Access denied. Your IP has been temporarily blocked due to suspicious activity.');
        }
    }

    /**
     * Enhanced client IP detection
     */
    public static function get_client_ip()
    {
        $ip_keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR');

        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);

                    // Validate IP address
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }

        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }

    /**
     * Enhanced security event logging
     */
    public static function log_security_event($event, $ip = null, $user_id = null, $additional_data = array())
    {
        if (!$ip) {
            $ip = self::get_client_ip();
        }

        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'event' => sanitize_text_field($event),
            'ip_address' => $ip,
            'user_id' => $user_id,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '',
            'request_uri' => isset($_SERVER['REQUEST_URI']) ? sanitize_text_field($_SERVER['REQUEST_URI']) : '',
            'request_method' => isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field($_SERVER['REQUEST_METHOD']) : '',
            'additional_data' => $additional_data
        );

        $security_log = get_option('tqc_enhanced_security_log', array());
        $security_log[] = $log_entry;

        // Keep only last 2000 entries
        if (count($security_log) > 2000) {
            $security_log = array_slice($security_log, -2000);
        }

        update_option('tqc_enhanced_security_log', $security_log);
    }

    /**
     * Sanitize and validate quiz data
     */
    public static function sanitize_quiz_data($data)
    {
        $sanitized = array();

        $allowed_fields = array(
            'title',
            'description',
            'time_limit',

            'logo_url',
            'sponsor_logos',
            'random_question_order',
            'auto_submit_on_timeout',
            'prize_distribution'
        );

        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                switch ($field) {
                    case 'title':
                        $sanitized[$field] = sanitize_text_field($data[$field]);
                        break;
                    case 'description':

                        $sanitized[$field] = wp_kses_post($data[$field]);
                        break;
                    case 'time_limit':
                        $sanitized[$field] = intval($data[$field]);
                        if ($sanitized[$field] < 1 || $sanitized[$field] > 120) {
                            $sanitized[$field] = 10; // Default value
                        }
                        break;
                    case 'logo_url':
                        $sanitized[$field] = esc_url_raw($data[$field]);
                        break;
                    case 'sponsor_logos':
                        if (is_array($data[$field])) {
                            $sanitized[$field] = array_map('esc_url_raw', $data[$field]);
                        } else {
                            $sanitized[$field] = esc_url_raw($data[$field]);
                        }
                        break;
                    case 'random_question_order':
                    case 'auto_submit_on_timeout':
                        $sanitized[$field] = intval($data[$field]) ? 1 : 0;
                        break;
                    case 'prize_distribution':
                        if (is_array($data[$field])) {
                            $sanitized[$field] = self::sanitize_prize_distribution($data[$field]);
                        }
                        break;
                }
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize prize distribution data
     */
    public static function sanitize_prize_distribution($data)
    {
        $sanitized = array();

        $allowed_categories = array('top_1', 'top_2', 'top_10', 'top_20');

        foreach ($allowed_categories as $category) {
            if (isset($data[$category]) && is_array($data[$category])) {
                $sanitized[$category] = array(
                    'title' => sanitize_text_field($data[$category]['title'] ?? ''),
                    'prize' => sanitize_text_field($data[$category]['prize'] ?? ''),
                    'count' => intval($data[$category]['count'] ?? 1)
                );
            }
        }

        return $sanitized;
    }

    /**
     * Validate user registration data
     */
    public static function validate_registration_data($data)
    {
        $errors = array();

        // Required fields
        $required_fields = array('full_name', 'email', 'phone', 'college_company', 'city');
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $errors[] = sprintf(__('%s is required.', 'timed-quiz-contest'), ucfirst(str_replace('_', ' ', $field)));
            }
        }

        // Email validation
        if (!empty($data['email']) && !is_email($data['email'])) {
            $errors[] = __('Please enter a valid email address.', 'timed-quiz-contest');
        }

        // Phone validation
        if (!empty($data['phone'])) {
            $phone_pattern = '/^[\d\s\-\+\(\)]+$/';
            if (!preg_match($phone_pattern, $data['phone'])) {
                $errors[] = __('Please enter a valid phone number.', 'timed-quiz-contest');
            }
        }

        // Length validation
        if (strlen($data['full_name']) > 100) {
            $errors[] = __('Full name must be less than 100 characters.', 'timed-quiz-contest');
        }

        if (strlen($data['college_company']) > 100) {
            $errors[] = __('College/Company name must be less than 100 characters.', 'timed-quiz-contest');
        }

        if (strlen($data['city']) > 50) {
            $errors[] = __('City name must be less than 50 characters.', 'timed-quiz-contest');
        }

        return $errors;
    }

    /**
     * Get security statistics
     */
    public static function get_security_stats()
    {
        $security_log = get_option('tqc_enhanced_security_log', array());

        $stats = array(
            'total_events' => count($security_log),
            'failed_logins' => 0,
            'blocked_ips' => 0,
            'ajax_requests' => 0,
            'suspicious_activity' => 0
        );

        foreach ($security_log as $entry) {
            switch ($entry['event']) {
                case 'failed_login':
                    $stats['failed_logins']++;
                    break;
                case 'ip_blocked':
                    $stats['blocked_ips']++;
                    break;
                case 'ajax_request':
                    $stats['ajax_requests']++;
                    break;
                case 'suspicious_activity':
                    $stats['suspicious_activity']++;
                    break;
            }
        }

        return $stats;
    }

    /**
     * Clean up old security logs
     */
    public static function cleanup_old_logs()
    {
        $security_log = get_option('tqc_enhanced_security_log', array());
        $cutoff_time = strtotime('-30 days');

        $filtered_log = array_filter($security_log, function ($entry) use ($cutoff_time) {
            return strtotime($entry['timestamp']) > $cutoff_time;
        });

        update_option('tqc_enhanced_security_log', array_values($filtered_log));
    }
}
