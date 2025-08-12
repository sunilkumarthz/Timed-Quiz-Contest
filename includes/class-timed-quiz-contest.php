<?php

/**
 * Main plugin class
 */
class Timed_Quiz_Contest
{

    /**
     * Plugin instance
     */
    private static $instance = null;

    /**
     * Database instance
     */
    public $database;

    /**
     * Admin instance
     */
    public $admin;

    /**
     * Shortcode instance
     */
    public $shortcode;

    /**
     * AJAX instance
     */
    public $ajax;

    /**
     * Settings instance
     */
    public $settings;

    /**
     * Get plugin instance
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->database = new TQC_Database();
        $this->admin = new TQC_Admin();
        $this->shortcode = new TQC_Shortcode();
        $this->ajax = new TQC_AJAX();
        $this->settings = new TQC_Settings();
    }

    /**
     * Initialize the plugin
     */
    public function init()
    {
        // Load text domain
        add_action('init', array($this, 'load_textdomain'));

        // Initialize components
        $this->database->init();
        $this->admin->init();
        $this->shortcode->init();
        $this->ajax->init();
        $this->settings->init();

        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }

    /**
     * Load text domain for translations
     */
    public function load_textdomain()
    {
        load_plugin_textdomain(
            'timed-quiz-contest',
            false,
            dirname(TQC_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts()
    {
        wp_enqueue_style(
            'tqc-frontend',
            TQC_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            TQC_PLUGIN_VERSION
        );

        wp_enqueue_script(
            'tqc-frontend',
            TQC_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            TQC_PLUGIN_VERSION,
            true
        );

        wp_localize_script('tqc-frontend', 'tqc_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tqc_nonce'),
            'strings' => array(
                'time_up' => __('Time is up!', 'timed-quiz-contest'),
                'calculating' => __('Calculating Score...', 'timed-quiz-contest'),
                'error' => __('An error occurred. Please try again.', 'timed-quiz-contest')
            )
        ));
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook)
    {
        // Enqueue WordPress media uploader for quiz and sponsor logo selection
        wp_enqueue_media();

        wp_enqueue_style(
            'tqc-admin',
            TQC_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            TQC_PLUGIN_VERSION
        );

        wp_enqueue_script(
            'tqc-admin',
            TQC_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            TQC_PLUGIN_VERSION,
            true
        );

        wp_localize_script('tqc-admin', 'tqc_admin_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tqc_admin_nonce')
        ));
    }
}
