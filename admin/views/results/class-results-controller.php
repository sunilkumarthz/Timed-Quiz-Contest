<?php
if (!defined('ABSPATH')) {
    exit;
}

class TQC_Results_Controller
{

    private $database;
    private $quiz_id;
    private $result_id;
    private $quiz;
    private $results;
    private $detailed_answers;
    private $prize_distribution;

    public function __construct()
    {
        global $wpdb;
        $this->database = new TQC_Database();

        // Get parameters from URL
        $this->quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
        $this->result_id = isset($_GET['result_id']) ? intval($_GET['result_id']) : 0;

        // Load data
        $this->load_data();
    }

    private function load_data()
    {
        // Get quiz details
        $this->quiz = $this->quiz_id ? $this->database->get_quiz_by_id($this->quiz_id) : null;

        // Get results
        $this->results = $this->quiz_id ? $this->database->get_quiz_results($this->quiz_id) : $this->database->get_results();

        // Get detailed answers if viewing a specific result
        $this->detailed_answers = null;
        if ($this->result_id) {
            $this->detailed_answers = $this->database->get_detailed_answers_with_user($this->result_id);
        }

        // Get prize distribution
        $this->prize_distribution = $this->quiz ? json_decode($this->quiz->prize_distribution, true) : $this->database->get_default_prize_distribution();
    }

    public function render()
    {
?>
        <div class="wrap">
            <h1><?php _e('Quiz Results', 'timed-quiz-contest'); ?></h1>

            <?php if ($this->quiz): ?>
                <?php $this->render_quiz_header(); ?>
            <?php endif; ?>

            <?php if ($this->detailed_answers): ?>
                <?php $this->render_detailed_report(); ?>
            <?php else: ?>
                <?php $this->render_results_list(); ?>
            <?php endif; ?>
        </div>

        <?php $this->render_spin_wheel_modal(); ?>
        <?php $this->render_styles(); ?>
    <?php
    }

    private function render_quiz_header()
    {
    ?>
        <div class="card">
            <h2><?php echo esc_html($this->quiz->title); ?></h2>
            <?php if ($this->quiz->description): ?>
                <p><?php echo esc_html($this->quiz->description); ?></p>
            <?php endif; ?>
            <p><strong><?php _e('Time Limit:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($this->quiz->time_limit); ?> <?php _e('minutes', 'timed-quiz-contest'); ?></p>
        </div>
    <?php
    }

    private function render_detailed_report()
    {
        $controller = $this;
        include_once plugin_dir_path(__FILE__) . 'detailed-report.php';
    }

    private function render_results_list()
    {
        $controller = $this;
        if ($this->quiz_id) {
            include_once plugin_dir_path(__FILE__) . 'quiz-results.php';
        } else {
            include_once plugin_dir_path(__FILE__) . 'all-results.php';
        }
    }

    private function render_spin_wheel_modal()
    {
    ?>
        <!-- Spin Wheel Modal -->
        <div id="tqc-wheel-container" class="tqc-modal" style="display: none;">
            <div class="tqc-modal-content">
                <span class="tqc-modal-close">&times;</span>
                <div class="tqc-wheel-section">
                    <h3>🎲 <?php _e('Spin the Wheel', 'timed-quiz-contest'); ?></h3>
                    <div class="tqc-wheel"></div>
                    <div class="tqc-winner-result" style="display: none;"></div>
                </div>
            </div>
        </div>
<?php
    }

    private function render_styles()
    {
        $controller = $this;
        include_once plugin_dir_path(__FILE__) . 'results-styles.php';
    }

    // Getter methods for view files
    public function get_database()
    {
        return $this->database;
    }

    public function get_quiz()
    {
        return $this->quiz;
    }

    public function get_results()
    {
        return $this->results;
    }

    public function get_detailed_answers()
    {
        return $this->detailed_answers;
    }

    public function get_prize_distribution()
    {
        return $this->prize_distribution;
    }

    public function get_quiz_id()
    {
        return $this->quiz_id;
    }

    public function get_result_id()
    {
        return $this->result_id;
    }
}
