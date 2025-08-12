<?php

/**
 * Admin handling class
 */
class TQC_Admin
{

    /**
     * Initialize admin
     */
    public function init()
    {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_admin_actions'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        add_menu_page(
            __('Timed Quiz Contest', 'timed-quiz-contest'),
            __('Quiz Contest', 'timed-quiz-contest'),
            'manage_options',
            'timed-quiz-contest',
            array($this, 'admin_dashboard'),
            'dashicons-games',
            30
        );

        add_submenu_page(
            'timed-quiz-contest',
            __('Dashboard', 'timed-quiz-contest'),
            __('Dashboard', 'timed-quiz-contest'),
            'manage_options',
            'timed-quiz-contest',
            array($this, 'admin_dashboard')
        );

        add_submenu_page(
            'timed-quiz-contest',
            __('Manage Quizzes', 'timed-quiz-contest'),
            __('Manage Quizzes', 'timed-quiz-contest'),
            'manage_options',
            'tqc-quizzes',
            array($this, 'manage_quizzes')
        );

        // Hidden pages for editing
        add_submenu_page(
            null, // Hidden from menu
            __('Edit Quiz', 'timed-quiz-contest'),
            __('Edit Quiz', 'timed-quiz-contest'),
            'manage_options',
            'tqc-edit-quiz',
            array($this, 'edit_quiz_page')
        );

        add_submenu_page(
            null, // Hidden from menu
            __('Edit Question', 'timed-quiz-contest'),
            __('Edit Question', 'timed-quiz-contest'),
            'manage_options',
            'tqc-edit-question',
            array($this, 'edit_question_page')
        );

        add_submenu_page(
            'timed-quiz-contest',
            __('Manage Questions', 'timed-quiz-contest'),
            __('Manage Questions', 'timed-quiz-contest'),
            'manage_options',
            'tqc-questions',
            array($this, 'manage_questions')
        );

        add_submenu_page(
            'timed-quiz-contest',
            __('Results', 'timed-quiz-contest'),
            __('Results', 'timed-quiz-contest'),
            'manage_options',
            'tqc-results',
            array($this, 'view_results')
        );

        add_submenu_page(
            'timed-quiz-contest',
            __('Settings', 'timed-quiz-contest'),
            __('Settings', 'timed-quiz-contest'),
            'manage_options',
            'tqc-settings',
            array($this, 'settings_page')
        );
    }

    /**
     * Handle admin actions
     */
    public function handle_admin_actions()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Handle create quiz form
        if (isset($_POST['create_quiz']) && wp_verify_nonce($_POST['_wpnonce'], 'create_quiz')) {
            $this->handle_create_quiz();
        }

        // Handle edit quiz form
        if (isset($_POST['edit_quiz']) && wp_verify_nonce($_POST['_wpnonce'], 'edit_quiz')) {
            $this->handle_edit_quiz();
        }

        // Handle update quiz form (from edit page)
        if (isset($_POST['update_quiz']) && wp_verify_nonce($_POST['_wpnonce'], 'edit_quiz')) {
            $this->handle_edit_quiz();
        }

        // Handle question form (add or edit)
        if (isset($_POST['form_action']) && wp_verify_nonce($_POST['_wpnonce'], 'add_question')) {
            if ($_POST['form_action'] === 'add' && isset($_POST['add_question'])) {
                $this->handle_add_question();
            } elseif ($_POST['form_action'] === 'edit' && isset($_POST['edit_question'])) {
                $this->handle_edit_question();
            }
        }

        // Handle update question form (from edit page)
        if (isset($_POST['update_question']) && wp_verify_nonce($_POST['_wpnonce'], 'edit_question')) {
            $this->handle_edit_question();
        }

        // Handle delete quiz form
        if (isset($_POST['delete_quiz']) && wp_verify_nonce($_POST['_wpnonce'], 'delete_quiz')) {
            $this->handle_delete_quiz();
        }

        // Handle quiz status toggle
        if (isset($_POST['toggle_quiz_status']) && wp_verify_nonce($_POST['_wpnonce'], 'toggle_quiz_status')) {
            $this->handle_toggle_quiz_status();
        }

        // Handle insert dummy data
        if (isset($_POST['insert_dummy_data']) && wp_verify_nonce($_POST['_wpnonce'], 'insert_dummy_data')) {
            $this->handle_insert_dummy_data();
        }

        // Handle recreate sample data with tie scenarios
        if (isset($_POST['recreate_sample_data']) && wp_verify_nonce($_POST['_wpnonce'], 'recreate_sample_data')) {
            $this->handle_recreate_sample_data();
        }

        // Handle reset all data
        if (isset($_POST['reset_all_data']) && wp_verify_nonce($_POST['_wpnonce'], 'reset_all_data')) {
            $this->handle_reset_all_data();
        }

        // Handle delete question
        if (isset($_POST['delete_question']) && wp_verify_nonce($_POST['_wpnonce'], 'delete_question')) {
            $this->handle_delete_question();
        }

        // Handle legacy form structure for backward compatibility
        if (isset($_POST['tqc_action']) && wp_verify_nonce($_POST['tqc_nonce'], 'tqc_admin_action')) {
            switch ($_POST['tqc_action']) {
                case 'create_quiz':
                    $this->handle_create_quiz();
                    break;
                case 'add_question':
                    $this->handle_add_question();
                    break;
                case 'delete_quiz':
                    $this->handle_delete_quiz();
                    break;
            }
        }
    }

    /**
     * Admin dashboard
     */
    public function admin_dashboard()
    {
        global $wpdb;

        $database = new TQC_Database();

        // Get statistics
        $total_users = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tqc_users");
        $total_quizzes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tqc_quizzes");
        $total_results = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tqc_results");
        $active_quiz = $database->get_active_quiz();

        include TQC_PLUGIN_PATH . 'admin/views/dashboard.php';
    }

    /**
     * Manage quizzes
     */
    public function manage_quizzes()
    {
        $database = new TQC_Database();
        $quizzes = $database->get_quizzes();

        include TQC_PLUGIN_PATH . 'admin/views/manage-quizzes.php';
    }

    /**
     * Manage questions
     */
    public function manage_questions()
    {
        $database = new TQC_Database();
        $quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;

        if ($quiz_id > 0) {
            $quiz = $database->get_quiz_by_id($quiz_id);
            $questions = $database->get_quiz_questions($quiz_id);
        } else {
            $quiz = null;
            $questions = array();
        }

        include TQC_PLUGIN_PATH . 'admin/views/manage-questions.php';
    }

    /**
     * View results
     */
    public function view_results()
    {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
        $quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
        $result_id = isset($_GET['result_id']) ? intval($_GET['result_id']) : 0;

        // Handle PDF export
        if ($action === 'export_pdf' && $quiz_id > 0) {
            $this->export_quiz_pdf($quiz_id);
            return;
        }

        // Handle CSV export
        if ($action === 'export_csv' && $quiz_id > 0) {
            $this->export_quiz_csv($quiz_id);
            return;
        }

        // Handle individual result PDF export
        if ($action === 'export_result_pdf' && $result_id > 0) {
            $this->export_result_pdf($result_id);
            return;
        }

        // If no quiz_id is provided, show quiz selection page
        if ($quiz_id === 0) {
            include TQC_PLUGIN_PATH . 'admin/views/results.php';
            return;
        }

        // Use the Results Controller for all other cases
        require_once TQC_PLUGIN_PATH . 'admin/views/results/class-results-controller.php';
        $controller = new TQC_Results_Controller();
        $controller->render();
    }

    /**
     * Settings page
     */
    public function settings_page()
    {
        include TQC_PLUGIN_PATH . 'admin/views/settings.php';
    }

    /**
     * Edit quiz page
     */
    public function edit_quiz_page()
    {
        if (!isset($_GET['quiz_id']) || !is_numeric($_GET['quiz_id'])) {
            wp_die(__('Invalid quiz ID.', 'timed-quiz-contest'));
        }

        $quiz_id = intval($_GET['quiz_id']);
        $database = new TQC_Database();
        $quiz = $database->get_quiz_by_id($quiz_id);

        if (!$quiz) {
            wp_die(__('Quiz not found.', 'timed-quiz-contest'));
        }

        // Handle form submission
        if (isset($_POST['update_quiz']) && wp_verify_nonce($_POST['_wpnonce'], 'edit_quiz')) {
            $this->handle_edit_quiz();
        }

        include TQC_PLUGIN_PATH . 'admin/views/edit-quiz.php';
    }

    /**
     * Edit question page
     */
    public function edit_question_page()
    {
        if (!isset($_GET['question_id']) || !is_numeric($_GET['question_id'])) {
            wp_die(__('Invalid question ID.', 'timed-quiz-contest'));
        }

        $question_id = intval($_GET['question_id']);
        $database = new TQC_Database();
        $question = $database->get_question_by_id($question_id);

        if (!$question) {
            wp_die(__('Question not found.', 'timed-quiz-contest'));
        }

        // Get quiz info
        $quiz = $database->get_quiz_by_id($question->quiz_id);

        // Handle form submission
        if (isset($_POST['update_question']) && wp_verify_nonce($_POST['_wpnonce'], 'edit_question')) {
            $this->handle_edit_question();
        }

        include TQC_PLUGIN_PATH . 'admin/views/edit-question.php';
    }

    /**
     * Handle create quiz
     */
    private function handle_create_quiz()
    {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'create_quiz')) {
            wp_die(__('Security check failed.', 'timed-quiz-contest'));
        }

        $quiz_data = array(
            'title' => sanitize_text_field($_POST['quiz_title']),
            'description' => sanitize_textarea_field($_POST['quiz_description']),
            'time_limit' => intval($_POST['time_limit']),
            'logo_url' => esc_url_raw($_POST['logo_url']),
            'logo_attachment_id' => intval($_POST['logo_attachment_id']),
            'is_active' => 1
        );

        // Handle custom time limit
        if ($quiz_data['time_limit'] === 'custom' && isset($_POST['custom_time_limit'])) {
            $quiz_data['time_limit'] = intval($_POST['custom_time_limit']);
        }

        // Process sponsor data
        $sponsors = array();
        if (isset($_POST['sponsors']) && is_array($_POST['sponsors'])) {
            foreach ($_POST['sponsors'] as $sponsor) {
                if (!empty($sponsor['name'])) {
                    $sponsors[] = array(
                        'name' => sanitize_text_field($sponsor['name']),
                        'logo_url' => esc_url_raw($sponsor['logo_url']),
                        'attachment_id' => intval($sponsor['attachment_id'])
                    );
                }
            }
        }
        $quiz_data['sponsor_data'] = json_encode($sponsors);

        // Process prize distribution
        if (isset($_POST['prize_distribution']) && is_array($_POST['prize_distribution'])) {
            $prize_distribution = array();
            foreach ($_POST['prize_distribution'] as $key => $prize) {
                $prize_distribution[$key] = array(
                    'title' => sanitize_text_field($prize['title']),
                    'prize' => sanitize_text_field($prize['prize']),
                    'prize_image_url' => isset($prize['prize_image_url']) ? esc_url_raw($prize['prize_image_url']) : '',
                    'prize_image_attachment_id' => isset($prize['prize_image_attachment_id']) ? intval($prize['prize_image_attachment_id']) : '',
                    'sponsor_ids' => isset($prize['sponsor_ids']) && is_array($prize['sponsor_ids']) ? array_map('intval', $prize['sponsor_ids']) : array()
                );
            }
            $quiz_data['prize_distribution'] = json_encode($prize_distribution);
        }

        // Add additional settings
        $quiz_data['random_question_order'] = isset($_POST['random_question_order']) ? 1 : 0;
        $quiz_data['auto_submit_on_timeout'] = isset($_POST['auto_submit_on_timeout']) ? 1 : 1;
        $quiz_data['single_question_mode'] = isset($_POST['single_question_mode']) ? 1 : 0;
        $quiz_data['enable_skip_questions'] = isset($_POST['enable_skip_questions']) ? 1 : 0;
        $quiz_data['skip_negative_points'] = intval($_POST['skip_negative_points']);

        $database = new TQC_Database();
        $quiz_id = $database->create_quiz($quiz_data);

        if ($quiz_id) {
            wp_redirect(admin_url('admin.php?page=tqc-quizzes&message=created'));
            exit;
        } else {
            wp_redirect(admin_url('admin.php?page=tqc-quizzes&error=create_failed'));
            exit;
        }
    }

    /**
     * Handle edit quiz
     */
    private function handle_edit_quiz()
    {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'edit_quiz')) {
            wp_die(__('Security check failed.', 'timed-quiz-contest'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        if ($quiz_id <= 0) {
            wp_die(__('Invalid quiz ID.', 'timed-quiz-contest'));
        }

        $quiz_data = array(
            'title' => sanitize_text_field($_POST['quiz_title']),
            'description' => sanitize_textarea_field($_POST['quiz_description']),
            'time_limit' => intval($_POST['time_limit']),
            'logo_url' => esc_url_raw($_POST['logo_url']),
            'logo_attachment_id' => intval($_POST['logo_attachment_id']),
            'is_active' => intval($_POST['is_active'])
        );

        // Handle custom time limit
        if ($quiz_data['time_limit'] === 'custom' && isset($_POST['custom_time_limit'])) {
            $quiz_data['time_limit'] = intval($_POST['custom_time_limit']);
        }

        // Process sponsor data
        $sponsors = array();
        if (isset($_POST['sponsors']) && is_array($_POST['sponsors'])) {
            foreach ($_POST['sponsors'] as $sponsor) {
                if (!empty($sponsor['name'])) {
                    $sponsors[] = array(
                        'name' => sanitize_text_field($sponsor['name']),
                        'logo_url' => esc_url_raw($sponsor['logo_url']),
                        'attachment_id' => intval($sponsor['attachment_id'])
                    );
                }
            }
        }
        $quiz_data['sponsor_data'] = json_encode($sponsors);

        // Process prize distribution
        if (isset($_POST['prize_distribution']) && is_array($_POST['prize_distribution'])) {
            $prize_distribution = array();
            foreach ($_POST['prize_distribution'] as $key => $prize) {
                $prize_distribution[$key] = array(
                    'title' => sanitize_text_field($prize['title']),
                    'prize' => sanitize_text_field($prize['prize']),
                    'prize_image_url' => isset($prize['prize_image_url']) ? esc_url_raw($prize['prize_image_url']) : '',
                    'prize_image_attachment_id' => isset($prize['prize_image_attachment_id']) ? intval($prize['prize_image_attachment_id']) : '',
                    'sponsor_ids' => isset($prize['sponsor_ids']) && is_array($prize['sponsor_ids']) ? array_map('intval', $prize['sponsor_ids']) : array()
                );
            }
            $quiz_data['prize_distribution'] = json_encode($prize_distribution);
        }

        // Add additional settings
        $quiz_data['random_question_order'] = isset($_POST['random_question_order']) ? 1 : 0;
        $quiz_data['auto_submit_on_timeout'] = isset($_POST['auto_submit_on_timeout']) ? 1 : 0;
        $quiz_data['single_question_mode'] = isset($_POST['single_question_mode']) ? 1 : 0;
        $quiz_data['enable_skip_questions'] = isset($_POST['enable_skip_questions']) ? 1 : 0;
        $quiz_data['skip_negative_points'] = intval($_POST['skip_negative_points']);

        $database = new TQC_Database();
        $result = $database->update_quiz($quiz_id, $quiz_data);

        if ($result) {
            wp_redirect(admin_url('admin.php?page=tqc-edit-quiz&quiz_id=' . $quiz_id . '&message=updated'));
            exit;
        } else {
            wp_redirect(admin_url('admin.php?page=tqc-edit-quiz&quiz_id=' . $quiz_id . '&error=update_failed'));
            exit;
        }
    }

    /**
     * Handle add question
     */
    private function handle_add_question()
    {
        // Verify nonce
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'add_question')) {
            wp_die(__('Security check failed.', 'timed-quiz-contest'));
        }

        // Check if user has permission
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        // Validate required fields
        if (!isset($_POST['question_title']) || empty($_POST['question_title'])) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Question title is required.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        $database = new TQC_Database();

        $question_data = array(
            'quiz_id' => isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : 0,
            'question_title' => sanitize_textarea_field($_POST['question_title']),
            'option_1' => isset($_POST['option_1']) ? sanitize_text_field($_POST['option_1']) : '',
            'option_2' => isset($_POST['option_2']) ? sanitize_text_field($_POST['option_2']) : '',
            'option_3' => isset($_POST['option_3']) ? sanitize_text_field($_POST['option_3']) : '',
            'option_4' => isset($_POST['option_4']) ? sanitize_text_field($_POST['option_4']) : '',
            'correct_answer' => isset($_POST['correct_answer']) ? intval($_POST['correct_answer']) : 1,
            'weight' => isset($_POST['weight']) ? intval($_POST['weight']) : 1,
            'question_order' => isset($_POST['question_order']) ? intval($_POST['question_order']) : 1
        );

        $question_id = $database->add_question($question_data);

        if ($question_id) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-success"><p>' . __('Question added successfully!', 'timed-quiz-contest') . '</p></div>';
            });
        } else {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Error adding question.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Handle delete quiz
     */
    private function handle_delete_quiz()
    {
        // Verify nonce
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'delete_quiz')) {
            wp_die(__('Security check failed.', 'timed-quiz-contest'));
        }

        // Check if user has permission
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        // Validate quiz ID
        if (!isset($_POST['quiz_id']) || empty($_POST['quiz_id'])) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Quiz ID is required.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        global $wpdb;

        $quiz_id = intval($_POST['quiz_id']);

        // Verify quiz exists
        $quiz_exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}tqc_quizzes WHERE id = %d", $quiz_id));
        if (!$quiz_exists) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Quiz not found.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        // Delete questions first
        $wpdb->delete($wpdb->prefix . 'tqc_questions', array('quiz_id' => $quiz_id));

        // Delete results
        $wpdb->delete($wpdb->prefix . 'tqc_results', array('quiz_id' => $quiz_id));

        // Delete quiz
        $wpdb->delete($wpdb->prefix . 'tqc_quizzes', array('id' => $quiz_id));

        add_action('admin_notices', function () {
            echo '<div class="notice notice-success"><p>' . __('Quiz deleted successfully!', 'timed-quiz-contest') . '</p></div>';
        });
    }

    /**
     * Handle toggle quiz status
     */
    private function handle_toggle_quiz_status()
    {
        // Check if user has permission
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        // Validate quiz ID
        if (!isset($_POST['quiz_id']) || empty($_POST['quiz_id'])) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Quiz ID is required.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        $quiz_id = intval($_POST['quiz_id']);
        $new_status = isset($_POST['is_active']) ? intval($_POST['is_active']) : 0;

        $database = new TQC_Database();
        $result = $database->update_quiz_status($quiz_id, $new_status);

        if ($result) {
            $status_text = $new_status ? __('activated', 'timed-quiz-contest') : __('deactivated', 'timed-quiz-contest');
            add_action('admin_notices', function () use ($status_text) {
                echo '<div class="notice notice-success"><p>' . sprintf(__('Quiz %s successfully!', 'timed-quiz-contest'), $status_text) . '</p></div>';
            });
        } else {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Error updating quiz status.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Handle insert dummy data
     */
    private function handle_insert_dummy_data()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $result = $database->insert_dummy_data();

        if ($result) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-success"><p>' . __('Dummy data inserted successfully! You now have a sample quiz with questions and user results.', 'timed-quiz-contest') . '</p></div>';
            });
        } else {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-warning"><p>' . __('Dummy data already exists or could not be inserted.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Handle reset all data
     */
    private function handle_reset_all_data()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $database->drop_tables();
        $database->create_tables();

        add_action('admin_notices', function () {
            echo '<div class="notice notice-success"><p>' . __('All data has been reset successfully!', 'timed-quiz-contest') . '</p></div>';
        });
    }

    /**
     * Handle recreate sample data with tie scenarios
     */
    private function handle_recreate_sample_data()
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $result = $database->create_sample_data();

        if ($result) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-success"><p>' . __('Sample data with tie scenarios recreated successfully! You now have multiple users with the same scores to test the spin the wheel feature.', 'timed-quiz-contest') . '</p></div>';
            });
        } else {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Error recreating sample data.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Handle edit question
     */
    private function handle_edit_question()
    {
        // Verify nonce - using add_question nonce since form uses that
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'add_question')) {
            wp_die(__('Security check failed.', 'timed-quiz-contest'));
        }

        // Check if user has permission
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        // Validate required fields
        if (!isset($_POST['question_id']) || empty($_POST['question_id'])) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Question ID is required.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        if (!isset($_POST['question_title']) || empty($_POST['question_title'])) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Question title is required.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        $database = new TQC_Database();

        $question_data = array(
            'question_title' => sanitize_textarea_field($_POST['question_title']),
            'option_1' => isset($_POST['option_1']) ? sanitize_text_field($_POST['option_1']) : '',
            'option_2' => isset($_POST['option_2']) ? sanitize_text_field($_POST['option_2']) : '',
            'option_3' => isset($_POST['option_3']) ? sanitize_text_field($_POST['option_3']) : '',
            'option_4' => isset($_POST['option_4']) ? sanitize_text_field($_POST['option_4']) : '',
            'correct_answer' => isset($_POST['correct_answer']) ? intval($_POST['correct_answer']) : 1,
            'weight' => isset($_POST['weight']) ? intval($_POST['weight']) : 1,
            'question_order' => isset($_POST['question_order']) ? intval($_POST['question_order']) : 1
        );

        $question_id = intval($_POST['question_id']);
        $result = $database->update_question($question_id, $question_data);

        if ($result) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-success"><p>' . __('Question updated successfully!', 'timed-quiz-contest') . '</p></div>';
            });
        } else {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Error updating question.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Handle delete question
     */
    private function handle_delete_question()
    {
        // Verify nonce
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'delete_question')) {
            wp_die(__('Security check failed.', 'timed-quiz-contest'));
        }

        // Check if user has permission
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        // Validate question ID
        if (!isset($_POST['question_id']) || empty($_POST['question_id'])) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Question ID is required.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        $database = new TQC_Database();
        $question_id = intval($_POST['question_id']);

        // Verify question exists
        $question = $database->get_question_by_id($question_id);
        if (!$question) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Question not found.', 'timed-quiz-contest') . '</p></div>';
            });
            return;
        }

        $result = $database->delete_question($question_id);

        if ($result) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-success"><p>' . __('Question deleted successfully!', 'timed-quiz-contest') . '</p></div>';
            });
        } else {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p>' . __('Error deleting question.', 'timed-quiz-contest') . '</p></div>';
            });
        }
    }

    /**
     * Export quiz results as PDF
     */
    private function export_quiz_pdf($quiz_id)
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $quiz = $database->get_quiz_by_id($quiz_id);

        if (!$quiz) {
            wp_die(__('Quiz not found.', 'timed-quiz-contest'));
        }

        $results = $database->get_quiz_results($quiz_id);

        if (empty($results)) {
            wp_die(__('No results found for this quiz.', 'timed-quiz-contest'));
        }

        // Include PDF generator
        require_once TQC_PLUGIN_PATH . 'includes/class-tqc-pdf-generator.php';

        try {
            // Generate PDF content
            $pdf_content = TQC_PDF_Generator::generate_quiz_results_pdf($quiz, $results);

            // Generate and output PDF
            TQC_PDF_Generator::generate_pdf($pdf_content, 'quiz-results-' . sanitize_title($quiz->title) . '-' . date('Y-m-d') . '.pdf');
        } catch (Exception $e) {
            error_log('PDF export failed: ' . $e->getMessage());
            wp_die(__('PDF export failed. Please try the CSV export option instead.', 'timed-quiz-contest'));
        }
    }

    /**
     * Export quiz results as CSV
     */
    private function export_quiz_csv($quiz_id)
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $quiz = $database->get_quiz_by_id($quiz_id);

        if (!$quiz) {
            wp_die(__('Quiz not found.', 'timed-quiz-contest'));
        }

        $results = $database->get_quiz_results($quiz_id);

        if (empty($results)) {
            wp_die(__('No results found for this quiz.', 'timed-quiz-contest'));
        }

        try {
            // Set headers for CSV download
            $filename = 'quiz-results-' . sanitize_title($quiz->title) . '-' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            // Create CSV content
            $csv_data = array();
            
            // Add header row
            $csv_data[] = array(
                'Rank',
                'Name',
                'Email',
                'College/Company',
                'City',
                'Score',
                'Correct Answers',
                'Total Questions',
                'Time Taken (minutes)',
                'Completed Date'
            );

            // Add data rows
            $rank = 1;
            foreach ($results as $result) {
                $user = $database->get_user_by_id($result->user_id);
                if (!$user) continue;

                $csv_data[] = array(
                    $rank,
                    $user->full_name,
                    $user->email,
                    $user->college_company,
                    $user->city,
                    $result->score,
                    $result->correct_answers,
                    $result->total_questions,
                    floor($result->time_taken / 60) . ':' . str_pad($result->time_taken % 60, 2, '0', STR_PAD_LEFT),
                    date('Y-m-d H:i:s', strtotime($result->completed_date))
                );
                $rank++;
            }

            // Output CSV
            $output = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            foreach ($csv_data as $row) {
                fputcsv($output, $row);
            }
            
            fclose($output);
            exit;

        } catch (Exception $e) {
            error_log('CSV export failed: ' . $e->getMessage());
            wp_die(__('CSV export failed. Please try again.', 'timed-quiz-contest'));
        }
    }

    /**
     * Export individual result as PDF
     */
    private function export_result_pdf($result_id)
    {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $detailed_answers = $database->get_detailed_answers_with_user($result_id);

        if (!$detailed_answers) {
            wp_die(__('Result not found.', 'timed-quiz-contest'));
        }

        // Get quiz and user info
        $quiz = $database->get_quiz_by_id($detailed_answers[0]->quiz_id);
        $user_info = array(
            'full_name' => $detailed_answers[0]->full_name,
            'email' => $detailed_answers[0]->email,
            'college_company' => $detailed_answers[0]->college_company
        );

        // Include PDF generator
        require_once TQC_PLUGIN_PATH . 'includes/class-tqc-pdf-generator.php';

        // Generate PDF content
        $pdf_content = TQC_PDF_Generator::generate_individual_result_pdf($quiz, $user_info, $detailed_answers);

        // Generate and output PDF
        TQC_PDF_Generator::generate_pdf($pdf_content, 'quiz-report-' . sanitize_title($user_info['full_name']) . '-' . date('Y-m-d') . '.pdf');
    }
}
