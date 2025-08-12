<?php

/**
 * Database handling class
 */
class TQC_Database
{

    /**
     * Initialize database
     */
    public function init()
    {
        // Nothing to do here for now
    }

    /**
     * Create database tables
     */
    public function create_tables()
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Users table
        $users_table = $wpdb->prefix . 'tqc_users';
        $users_sql = "CREATE TABLE $users_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            full_name varchar(100) NOT NULL,
            email varchar(100) NOT NULL,
            phone varchar(20) NOT NULL,
            college_company varchar(100) NOT NULL,
            city varchar(50) NOT NULL,
            registration_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY email (email)
        ) $charset_collate;";

        // Quizzes table
        $quizzes_table = $wpdb->prefix . 'tqc_quizzes';
        $quizzes_sql = "CREATE TABLE $quizzes_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(200) NOT NULL,
            description text,
            time_limit int(3) NOT NULL DEFAULT 10,
            logo_url varchar(500),
            logo_attachment_id int(11) DEFAULT NULL,
            sponsor_logos text,
            sponsor_data longtext,
            is_active tinyint(1) DEFAULT 1,
            random_question_order tinyint(1) DEFAULT 0,
            auto_submit_on_timeout tinyint(1) DEFAULT 1,
            enable_skip_questions tinyint(1) DEFAULT 0,
            skip_negative_points int(3) DEFAULT 0,
            single_question_mode tinyint(1) DEFAULT 0,
            prize_distribution longtext,
            created_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        // Questions table
        $questions_table = $wpdb->prefix . 'tqc_questions';
        $questions_sql = "CREATE TABLE $questions_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            quiz_id mediumint(9) NOT NULL,
            question_title text NOT NULL,
            option_1 varchar(255) NOT NULL,
            option_2 varchar(255) NOT NULL,
            option_3 varchar(255) NOT NULL,
            option_4 varchar(255) NOT NULL,
            correct_answer tinyint(1) NOT NULL,
            weight int(3) DEFAULT 1,
            question_order int(3) DEFAULT 0,
            PRIMARY KEY (id),
            KEY quiz_id (quiz_id)
        ) $charset_collate;";

        // Results table
        $results_table = $wpdb->prefix . 'tqc_results';
        $results_sql = "CREATE TABLE $results_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id mediumint(9) NOT NULL,
            quiz_id mediumint(9) NOT NULL,
            score int(5) NOT NULL DEFAULT 0,
            total_questions int(3) NOT NULL DEFAULT 0,
            correct_answers int(3) NOT NULL DEFAULT 0,
            skipped_questions int(3) NOT NULL DEFAULT 0,
            negative_points int(5) NOT NULL DEFAULT 0,
            time_taken int(5) NOT NULL DEFAULT 0,
            answers_data longtext,
            is_winner tinyint(1) DEFAULT 0,
            winner_rank int(3) DEFAULT 0,
            tie_breaker_used tinyint(1) DEFAULT 0,
            completed_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY quiz_id (quiz_id),
            KEY score (score),
            KEY is_winner (is_winner),
            KEY winner_rank (winner_rank)
        ) $charset_collate;";

        // Detailed answers table for tracking individual question responses
        $detailed_answers_table = $wpdb->prefix . 'tqc_detailed_answers';
        $detailed_answers_sql = "CREATE TABLE $detailed_answers_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            result_id mediumint(9) NOT NULL,
            question_id mediumint(9) NOT NULL,
            user_answer tinyint(1) DEFAULT NULL,
            is_correct tinyint(1) DEFAULT 0,
            is_skipped tinyint(1) DEFAULT 0,
            points_earned int(3) DEFAULT 0,
            points_lost int(3) DEFAULT 0,
            time_spent int(5) DEFAULT 0,
            answered_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY result_id (result_id),
            KEY question_id (question_id),
            KEY is_correct (is_correct),
            KEY is_skipped (is_skipped)
        ) $charset_collate;";

        // Wheel spins table for tie-breaker tracking
        $wheel_spins_table = $wpdb->prefix . 'tqc_wheel_spins';
        $wheel_spins_sql = "CREATE TABLE $wheel_spins_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            quiz_id mediumint(9) NOT NULL,
            tied_users longtext NOT NULL,
            selected_winner_id mediumint(9) NOT NULL,
            spin_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY quiz_id (quiz_id),
            KEY selected_winner_id (selected_winner_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($users_sql);
        dbDelta($quizzes_sql);
        dbDelta($questions_sql);
        dbDelta($results_sql);
        dbDelta($detailed_answers_sql);
        dbDelta($wheel_spins_sql);
    }

    /**
     * Drop database tables
     */
    public function drop_tables()
    {
        global $wpdb;

        $tables = array(
            $wpdb->prefix . 'tqc_users',
            $wpdb->prefix . 'tqc_quizzes',
            $wpdb->prefix . 'tqc_questions',
            $wpdb->prefix . 'tqc_results',
            $wpdb->prefix . 'tqc_wheel_spins'
        );

        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
    }

    /**
     * Register a new user
     */
    public function register_user($data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_users';

        $result = $wpdb->insert(
            $table,
            array(
                'full_name' => sanitize_text_field($data['full_name']),
                'email' => sanitize_email($data['email']),
                'phone' => sanitize_text_field($data['phone']),
                'college_company' => sanitize_text_field($data['college_company']),
                'city' => sanitize_text_field($data['city'])
            ),
            array('%s', '%s', '%s', '%s', '%s')
        );

        if ($result) {
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Get user by email
     */
    public function get_user_by_email($email)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_users';

        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE email = %s", $email)
        );
    }

    /**
     * Get user by ID
     */
    public function get_user_by_id($user_id)
    {
        global $wpdb;

        $user_id = intval($user_id);
        if ($user_id <= 0) {
            return false;
        }

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}tqc_users WHERE id = %d",
                $user_id
            ),
            ARRAY_A
        );
    }

    /**
     * Create a new quiz
     */
    public function create_quiz($data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        $result = $wpdb->insert(
            $table,
            array(
                'title' => sanitize_text_field($data['title']),
                'description' => sanitize_textarea_field($data['description']),
                'time_limit' => intval($data['time_limit']),
                'logo_url' => isset($data['logo_url']) ? esc_url_raw($data['logo_url']) : '',
                'logo_attachment_id' => isset($data['logo_attachment_id']) ? intval($data['logo_attachment_id']) : null,
                'sponsor_data' => isset($data['sponsor_data']) ? $data['sponsor_data'] : '',
                'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
                'random_question_order' => isset($data['random_question_order']) ? intval($data['random_question_order']) : 0,
                'auto_submit_on_timeout' => isset($data['auto_submit_on_timeout']) ? intval($data['auto_submit_on_timeout']) : 1,
                'enable_skip_questions' => isset($data['enable_skip_questions']) ? intval($data['enable_skip_questions']) : 0,
                'skip_negative_points' => isset($data['skip_negative_points']) ? intval($data['skip_negative_points']) : 0,
                'single_question_mode' => isset($data['single_question_mode']) ? intval($data['single_question_mode']) : 0,
                'prize_distribution' => isset($data['prize_distribution']) ? $data['prize_distribution'] : '',
                'created_date' => current_time('mysql')
            ),
            array('%s', '%s', '%d', '%s', '%d', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s')
        );

        if ($result) {
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Get all quizzes
     */
    public function get_quizzes()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->get_results("SELECT * FROM $table ORDER BY created_date DESC");
    }

    /**
     * Get quiz by ID
     */
    public function get_quiz_by_id($quiz_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $quiz_id));
    }

    /**
     * Get active quiz
     */
    public function get_active_quiz()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->get_row("SELECT * FROM $table WHERE is_active = 1 ORDER BY created_date DESC LIMIT 1");
    }

    /**
     * Add question to quiz
     */
    public function add_question($data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_questions';

        $result = $wpdb->insert(
            $table,
            array(
                'quiz_id' => intval($data['quiz_id']),
                'question_title' => sanitize_textarea_field($data['question_title']),
                'option_1' => sanitize_text_field($data['option_1']),
                'option_2' => sanitize_text_field($data['option_2']),
                'option_3' => sanitize_text_field($data['option_3']),
                'option_4' => sanitize_text_field($data['option_4']),
                'correct_answer' => intval($data['correct_answer']),
                'weight' => intval($data['weight']),
                'question_order' => intval($data['question_order'])
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d')
        );

        if ($result) {
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Get questions for a quiz
     */
    public function get_quiz_questions($quiz_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_questions';

        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE quiz_id = %d ORDER BY question_order ASC", $quiz_id)
        );
    }

    /**
     * Get question by ID
     */
    public function get_question_by_id($question_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_questions';

        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $question_id));
    }

    /**
     * Update question
     */
    public function update_question($question_id, $data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_questions';

        $result = $wpdb->update(
            $table,
            array(
                'question_title' => sanitize_textarea_field($data['question_title']),
                'option_1' => sanitize_text_field($data['option_1']),
                'option_2' => sanitize_text_field($data['option_2']),
                'option_3' => sanitize_text_field($data['option_3']),
                'option_4' => sanitize_text_field($data['option_4']),
                'correct_answer' => intval($data['correct_answer']),
                'weight' => intval($data['weight']),
                'question_order' => intval($data['question_order'])
            ),
            array('id' => $question_id),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d'),
            array('%d')
        );

        return $result !== false;
    }

    /**
     * Delete question
     */
    public function delete_question($question_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_questions';

        return $wpdb->delete($table, array('id' => $question_id), array('%d'));
    }

    /**
     * Save quiz result
     */
    public function save_result($data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_results';

        $result = $wpdb->insert(
            $table,
            array(
                'user_id' => intval($data['user_id']),
                'quiz_id' => intval($data['quiz_id']),
                'score' => intval($data['score']),
                'total_questions' => intval($data['total_questions']),
                'correct_answers' => intval($data['correct_answers']),
                'time_taken' => intval($data['time_taken']),
                'answers_data' => wp_json_encode($data['answers_data'])
            ),
            array('%d', '%d', '%d', '%d', '%d', '%d', '%s')
        );

        if ($result) {
            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Get all results
     */
    public function get_results()
    {
        global $wpdb;

        $users_table = $wpdb->prefix . 'tqc_users';
        $results_table = $wpdb->prefix . 'tqc_results';
        $quizzes_table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->get_results("
            SELECT r.*, u.full_name, u.email, u.college_company, u.city, q.title as quiz_title
            FROM $results_table r
            JOIN $users_table u ON r.user_id = u.id
            JOIN $quizzes_table q ON r.quiz_id = q.id
            ORDER BY r.score DESC, r.completed_date ASC
        ");
    }

    /**
     * Get top scorers
     */
    public function get_top_scorers($limit = 10)
    {
        global $wpdb;

        $users_table = $wpdb->prefix . 'tqc_users';
        $results_table = $wpdb->prefix . 'tqc_results';
        $quizzes_table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->get_results($wpdb->prepare("
            SELECT r.*, u.full_name, u.email, u.college_company, u.city, q.title as quiz_title
            FROM $results_table r
            JOIN $users_table u ON r.user_id = u.id
            JOIN $quizzes_table q ON r.quiz_id = q.id
            ORDER BY r.score DESC, r.completed_date ASC
            LIMIT %d
        ", $limit));
    }

    /**
     * Get users with highest score
     */
    public function get_winners()
    {
        global $wpdb;

        $users_table = $wpdb->prefix . 'tqc_users';
        $results_table = $wpdb->prefix . 'tqc_results';
        $quizzes_table = $wpdb->prefix . 'tqc_quizzes';

        // Get the highest score
        $max_score = $wpdb->get_var("SELECT MAX(score) FROM $results_table");

        if (!$max_score) {
            return array();
        }

        // Get all users with the highest score
        return $wpdb->get_results($wpdb->prepare("
            SELECT r.*, u.full_name, u.email, u.college_company, u.city, q.title as quiz_title
            FROM $results_table r
            JOIN $users_table u ON r.user_id = u.id
            JOIN $quizzes_table q ON r.quiz_id = q.id
            WHERE r.score = %d
            ORDER BY r.completed_date ASC
        ", $max_score));
    }

    /**
     * Update quiz status
     */
    public function update_quiz_status($quiz_id, $is_active)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->update(
            $table,
            array('is_active' => $is_active ? 1 : 0),
            array('id' => $quiz_id),
            array('%d'),
            array('%d')
        );
    }

    /**
     * Update quiz
     */
    public function update_quiz($quiz_id, $data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';
        $update_data = array();

        if (isset($data['title'])) {
            $update_data['title'] = sanitize_text_field($data['title']);
        }
        if (isset($data['description'])) {
            $update_data['description'] = sanitize_textarea_field($data['description']);
        }
        if (isset($data['time_limit'])) {
            $update_data['time_limit'] = intval($data['time_limit']);
        }
        if (isset($data['logo_url'])) {
            $update_data['logo_url'] = esc_url_raw($data['logo_url']);
        }
        if (isset($data['logo_attachment_id'])) {
            $update_data['logo_attachment_id'] = intval($data['logo_attachment_id']);
        }
        if (isset($data['sponsor_data'])) {
            $update_data['sponsor_data'] = $data['sponsor_data'];
        }
        if (isset($data['is_active'])) {
            $update_data['is_active'] = intval($data['is_active']);
        }
        if (isset($data['random_question_order'])) {
            $update_data['random_question_order'] = intval($data['random_question_order']);
        }
        if (isset($data['auto_submit_on_timeout'])) {
            $update_data['auto_submit_on_timeout'] = intval($data['auto_submit_on_timeout']);
        }
        if (isset($data['enable_skip_questions'])) {
            $update_data['enable_skip_questions'] = intval($data['enable_skip_questions']);
        }
        if (isset($data['skip_negative_points'])) {
            $update_data['skip_negative_points'] = intval($data['skip_negative_points']);
        }
        if (isset($data['single_question_mode'])) {
            $update_data['single_question_mode'] = intval($data['single_question_mode']);
        }
        if (isset($data['prize_distribution'])) {
            $update_data['prize_distribution'] = $data['prize_distribution'];
        }

        if (empty($update_data)) {
            return false;
        }

        return $wpdb->update(
            $table,
            $update_data,
            array('id' => $quiz_id),
            null,
            array('%d')
        );
    }

    /**
     * Get quiz results for a specific quiz
     */
    public function get_quiz_results($quiz_id)
    {
        global $wpdb;

        $users_table = $wpdb->prefix . 'tqc_users';
        $results_table = $wpdb->prefix . 'tqc_results';
        $quizzes_table = $wpdb->prefix . 'tqc_quizzes';

        return $wpdb->get_results($wpdb->prepare("
            SELECT r.*, u.full_name, u.email, u.college_company, u.city, q.title as quiz_title
            FROM $results_table r
            JOIN $users_table u ON r.user_id = u.id
            JOIN $quizzes_table q ON r.quiz_id = q.id
            WHERE r.quiz_id = %d
            ORDER BY r.score DESC, r.completed_date ASC
        ", $quiz_id));
    }

    /**
     * Get winners for a specific quiz
     */
    public function get_quiz_winners($quiz_id)
    {
        global $wpdb;

        $users_table = $wpdb->prefix . 'tqc_users';
        $results_table = $wpdb->prefix . 'tqc_results';
        $quizzes_table = $wpdb->prefix . 'tqc_quizzes';

        // Get the highest score for this quiz
        $max_score = $wpdb->get_var($wpdb->prepare("SELECT MAX(score) FROM $results_table WHERE quiz_id = %d", $quiz_id));

        if (!$max_score) {
            return array();
        }

        // Get all users with the highest score for this quiz
        return $wpdb->get_results($wpdb->prepare("
            SELECT r.*, u.full_name, u.email, u.college_company, u.city, q.title as quiz_title
            FROM $results_table r
            JOIN $users_table u ON r.user_id = u.id
            JOIN $quizzes_table q ON r.quiz_id = q.id
            WHERE r.quiz_id = %d AND r.score = %d
            ORDER BY r.completed_date ASC
        ", $quiz_id, $max_score));
    }

    /**
     * Check if quiz is completed (has results)
     */
    public function is_quiz_completed($quiz_id)
    {
        global $wpdb;

        $results_table = $wpdb->prefix . 'tqc_results';
        $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $results_table WHERE quiz_id = %d", $quiz_id));

        return $count > 0;
    }

    /**
     * Check if user has taken a specific quiz
     */
    public function has_user_taken_quiz($user_id, $quiz_id)
    {
        global $wpdb;

        $results_table = $wpdb->prefix . 'tqc_results';
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $results_table WHERE user_id = %d AND quiz_id = %d",
            $user_id,
            $quiz_id
        ));

        return $result !== null;
    }

    /**
     * Insert dummy data for testing
     */
    public function insert_dummy_data()
    {
        global $wpdb;

        // Check if dummy data already exists
        $existing_quiz = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tqc_quizzes");
        if ($existing_quiz > 0) {
            return false; // Data already exists
        }

        return $this->create_sample_data();
    }

    /**
     * Create fresh sample data with tie scenarios (can be called to reset data)
     */
    public function create_sample_data()
    {
        global $wpdb;

        // Clear existing data first
        $wpdb->query("DELETE FROM {$wpdb->prefix}tqc_results");
        $wpdb->query("DELETE FROM {$wpdb->prefix}tqc_questions");
        $wpdb->query("DELETE FROM {$wpdb->prefix}tqc_quizzes");
        $wpdb->query("DELETE FROM {$wpdb->prefix}tqc_users");
        $wpdb->query("DELETE FROM {$wpdb->prefix}tqc_wheel_spins");

        // Sample quiz data
        $sample_quizzes = array(
            array(
                'title' => 'WordPress Basics Quiz',
                'description' => 'Test your knowledge of WordPress fundamentals, including installation, themes, plugins, and basic customization.',
                'time_limit' => 10,
                'prize_description' => '🏆 Grand Prize: $500 Amazon Gift Card + WordPress.org Swag\n🥈 Second Place: $200 Amazon Gift Card\n🥉 Third Place: $100 Amazon Gift Card',
                'logo_url' => 'https://via.placeholder.com/300x100/0073aa/ffffff?text=WordPress+Basics',
                'logo_attachment_id' => null,
                'sponsor_data' => json_encode(array(
                    array(
                        'name' => 'WordPress.org',
                        'logo_url' => 'https://via.placeholder.com/150x80/0073aa/ffffff?text=WordPress.org',
                        'attachment_id' => null
                    ),
                    array(
                        'name' => 'Learn WordPress',
                        'logo_url' => 'https://via.placeholder.com/150x80/464646/ffffff?text=Learn+WordPress',
                        'attachment_id' => null
                    )
                )),
                'prize_distribution' => json_encode(array(
                    'top_1' => array('title' => '🏆 1st Place', 'prize' => '$500 Amazon Gift Card + WordPress.org Swag', 'sponsor_id' => 0),
                    'top_2' => array('title' => '🥈 2nd Place', 'prize' => '$200 Amazon Gift Card', 'sponsor_id' => 1),
                    'top_10' => array('title' => '🥉 3rd-10th Place', 'prize' => '$100 Amazon Gift Card', 'sponsor_id' => ''),
                    'top_20' => array('title' => '🎖️ 11th-20th Place', 'prize' => 'Honorable Mention Certificate', 'sponsor_id' => '')
                ))
            ),
            array(
                'title' => 'WordPress Development Quiz',
                'description' => 'Advanced quiz covering WordPress development, coding standards, hooks, filters, and plugin/theme development.',
                'time_limit' => 15,
                'prize_description' => '🏆 Grand Prize: $750 Amazon Gift Card + Developer Resources\n🥈 Second Place: $300 Amazon Gift Card\n🥉 Third Place: $150 Amazon Gift Card',
                'logo_url' => 'https://via.placeholder.com/300x100/27ae60/ffffff?text=WordPress+Development',
                'logo_attachment_id' => null,
                'sponsor_data' => json_encode(array(
                    array(
                        'name' => 'Developer Resources',
                        'logo_url' => 'https://via.placeholder.com/150x80/27ae60/ffffff?text=Developer+Resources',
                        'attachment_id' => null
                    ),
                    array(
                        'name' => 'Code Reference',
                        'logo_url' => 'https://via.placeholder.com/150x80/464646/ffffff?text=Code+Reference',
                        'attachment_id' => null
                    )
                )),
                'prize_distribution' => json_encode(array(
                    'top_1' => array('title' => '🏆 1st Place', 'prize' => '$750 Amazon Gift Card + Developer Resources', 'sponsor_id' => 0),
                    'top_2' => array('title' => '🥈 2nd Place', 'prize' => '$300 Amazon Gift Card', 'sponsor_id' => 1),
                    'top_10' => array('title' => '🥉 3rd-10th Place', 'prize' => '$150 Amazon Gift Card', 'sponsor_id' => ''),
                    'top_20' => array('title' => '🎖️ 11th-20th Place', 'prize' => 'Developer Certificate', 'sponsor_id' => '')
                ))
            ),
            array(
                'title' => 'WordPress Community Quiz',
                'description' => 'Learn about the WordPress community, contributors, events, and how to get involved in the open-source project.',
                'time_limit' => 12,
                'prize_description' => '🏆 Grand Prize: $600 Amazon Gift Card + Community Swag\n🥈 Second Place: $250 Amazon Gift Card\n🥉 Third Place: $125 Amazon Gift Card',
                'logo_url' => 'https://via.placeholder.com/300x100/8e44ad/ffffff?text=WordPress+Community',
                'logo_attachment_id' => null,
                'sponsor_data' => json_encode(array(
                    array(
                        'name' => 'Make WordPress',
                        'logo_url' => 'https://via.placeholder.com/150x80/8e44ad/ffffff?text=Make+WordPress',
                        'attachment_id' => null
                    ),
                    array(
                        'name' => 'Five for Future',
                        'logo_url' => 'https://via.placeholder.com/150x80/464646/ffffff?text=Five+for+Future',
                        'attachment_id' => null
                    )
                )),
                'prize_distribution' => json_encode(array(
                    'top_1' => array('title' => '🏆 1st Place', 'prize' => '$600 Amazon Gift Card + Community Swag', 'sponsor_id' => 0),
                    'top_2' => array('title' => '🥈 2nd Place', 'prize' => '$250 Amazon Gift Card', 'sponsor_id' => 1),
                    'top_10' => array('title' => '🥉 3rd-10th Place', 'prize' => '$125 Amazon Gift Card', 'sponsor_id' => ''),
                    'top_20' => array('title' => '🎖️ 11th-20th Place', 'prize' => 'Community Contributor Certificate', 'sponsor_id' => '')
                ))
            ),
            array(
                'title' => 'Block Editor Quiz',
                'description' => 'Test your knowledge of the WordPress Block Editor (Gutenberg), including blocks, patterns, and modern editing features.',
                'time_limit' => 10,
                'prize_description' => '🏆 Grand Prize: $400 Amazon Gift Card + Block Editor Resources\n🥈 Second Place: $175 Amazon Gift Card\n🥉 Third Place: $100 Amazon Gift Card',
                'logo_url' => 'https://via.placeholder.com/300x100/e67e22/ffffff?text=Block+Editor',
                'logo_attachment_id' => null,
                'sponsor_data' => json_encode(array(
                    array(
                        'name' => 'Gutenberg',
                        'logo_url' => 'https://via.placeholder.com/150x80/e67e22/ffffff?text=Gutenberg',
                        'attachment_id' => null
                    ),
                    array(
                        'name' => 'Block Editor',
                        'logo_url' => 'https://via.placeholder.com/150x80/464646/ffffff?text=Block+Editor',
                        'attachment_id' => null
                    )
                )),
                'prize_distribution' => json_encode(array(
                    'top_1' => array('title' => '🏆 1st Place', 'prize' => '$400 Amazon Gift Card + Block Editor Resources', 'sponsor_id' => 0),
                    'top_2' => array('title' => '🥈 2nd Place', 'prize' => '$175 Amazon Gift Card', 'sponsor_id' => 1),
                    'top_10' => array('title' => '🥉 3rd-10th Place', 'prize' => '$100 Amazon Gift Card', 'sponsor_id' => ''),
                    'top_20' => array('title' => '🎖️ 11th-20th Place', 'prize' => 'Block Editor Expert Certificate', 'sponsor_id' => '')
                ))
            ),
            array(
                'title' => 'WordPress Security Quiz',
                'description' => 'Learn about WordPress security best practices, vulnerabilities, hardening techniques, and security plugins.',
                'time_limit' => 12,
                'prize_description' => '🏆 Grand Prize: $550 Amazon Gift Card + Security Tools\n🥈 Second Place: $225 Amazon Gift Card\n🥉 Third Place: $125 Amazon Gift Card',
                'logo_url' => 'https://via.placeholder.com/300x100/e91e63/ffffff?text=WordPress+Security',
                'logo_attachment_id' => null,
                'sponsor_data' => json_encode(array(
                    array(
                        'name' => 'Security Team',
                        'logo_url' => 'https://via.placeholder.com/150x80/e91e63/ffffff?text=Security+Team',
                        'attachment_id' => null
                    ),
                    array(
                        'name' => 'WordPress.org',
                        'logo_url' => 'https://via.placeholder.com/150x80/464646/ffffff?text=WordPress.org',
                        'attachment_id' => null
                    )
                )),
                'prize_distribution' => json_encode(array(
                    'top_1' => array('title' => '🏆 1st Place', 'prize' => '$550 Amazon Gift Card + Security Tools', 'sponsor_id' => 0),
                    'top_2' => array('title' => '🥈 2nd Place', 'prize' => '$225 Amazon Gift Card', 'sponsor_id' => 1),
                    'top_10' => array('title' => '🥉 3rd-10th Place', 'prize' => '$125 Amazon Gift Card', 'sponsor_id' => ''),
                    'top_20' => array('title' => '🎖️ 11th-20th Place', 'prize' => 'Security Expert Certificate', 'sponsor_id' => '')
                ))
            )
        );

        foreach ($sample_quizzes as $quiz_data) {
            $quiz_id = $this->create_quiz($quiz_data);
            if (!$quiz_id) {
                return false;
            }
        }

        // Get the created quiz IDs for adding questions
        $quizzes = $this->get_quizzes();
        if (count($quizzes) >= 5) {
            $quiz1_id = $quizzes[0]->id; // WordPress Basics
            $quiz2_id = $quizzes[1]->id; // WordPress Development
            $quiz3_id = $quizzes[2]->id; // WordPress Community
            $quiz4_id = $quizzes[3]->id; // Block Editor
            $quiz5_id = $quizzes[4]->id; // WordPress Security

            // Add questions for each quiz
            $this->add_quiz_questions($quiz1_id, 'wordpress_basics');
            $this->add_quiz_questions($quiz2_id, 'wordpress_development');
            $this->add_quiz_questions($quiz3_id, 'wordpress_community');
            $this->add_quiz_questions($quiz4_id, 'wordpress_blocks');
            $this->add_quiz_questions($quiz5_id, 'wordpress_security');
        }

        // Add sample users and results
        $this->add_sample_users_and_results();

        return true;
    }

    /**
     * Add questions for a specific quiz
     */
    private function add_quiz_questions($quiz_id, $type)
    {
        $questions = array();

        switch ($type) {
            case 'wordpress_basics':
                $questions = array(
                    array('What is WordPress?', 'A social media platform', 'An open-source content management system', 'A web hosting service', 'An email client', 2, 10),
                    array('What year was WordPress first released?', '2001', '2003', '2005', '2007', 2, 15),
                    array('What is the default WordPress admin URL?', '/admin', '/wp-admin', '/dashboard', '/login', 2, 12),
                    array('What is a WordPress theme?', 'A plugin for security', 'A collection of files that control the appearance', 'A database backup tool', 'An email template', 2, 10),
                    array('What is the WordPress loop?', 'A security feature', 'The main process that displays posts', 'A backup system', 'An email notification', 2, 8),
                    array('What is the WordPress Codex?', 'A security plugin', 'The official WordPress documentation', 'A theme marketplace', 'A hosting service', 2, 10),
                    array('What does "WordPress.org" primarily offer?', 'Hosting services', 'Free, open-source WordPress software', 'Premium themes only', 'Email services', 2, 12),
                    array('What is a WordPress page?', 'A social media post', 'Static content that doesn\'t change often', 'A security setting', 'An email template', 2, 8),
                    array('What is the WordPress dashboard?', 'A security tool', 'The main administration area', 'A backup system', 'An email client', 2, 15),
                    array('What is Learn WordPress?', 'A hosting service', 'Free educational resources for WordPress', 'A premium plugin', 'A security tool', 2, 10)
                );
                break;

            case 'wordpress_development':
                $questions = array(
                    array('What is a WordPress hook?', 'A security feature', 'A way to modify WordPress functionality', 'A backup system', 'An email template', 2, 15),
                    array('What is the difference between a theme and a plugin?', 'There is no difference', 'Themes control appearance, plugins add functionality', 'Plugins control appearance, themes add functionality', 'Both are the same thing', 2, 20),
                    array('What is the WordPress REST API?', 'A security protocol', 'An interface for accessing WordPress data', 'A backup system', 'An email service', 2, 12),
                    array('What is a WordPress action hook?', 'A security feature', 'A point where you can execute custom code', 'A backup system', 'An email template', 2, 15),
                    array('What is the WordPress coding standards document?', 'A security guide', 'Guidelines for writing WordPress code', 'A backup manual', 'An email template', 2, 10),
                    array('What is a WordPress filter hook?', 'A security feature', 'A way to modify data before it\'s displayed', 'A backup system', 'An email template', 2, 15),
                    array('What is the WordPress plugin API?', 'A security protocol', 'A set of functions for creating plugins', 'A backup system', 'An email service', 2, 12),
                    array('What is a WordPress shortcode?', 'A security feature', 'A way to add dynamic content to posts', 'A backup system', 'An email template', 2, 10),
                    array('What is the WordPress theme API?', 'A security protocol', 'A set of functions for theme development', 'A backup system', 'An email service', 2, 15),
                    array('What is the WordPress database prefix?', 'A security feature', 'A prefix added to table names', 'A backup system', 'An email template', 2, 10)
                );
                break;

            case 'wordpress_community':
                $questions = array(
                    array('What is "Five for the Future"?', 'A WordPress plugin', 'A WordPress initiative encouraging contribution', 'A security feature', 'A hosting service', 2, 15),
                    array('What is Make WordPress?', 'A plugin marketplace', 'The community hub for WordPress contributors', 'A security tool', 'A hosting service', 2, 12),
                    array('What is a WordPress Contributor Day?', 'A security event', 'A day dedicated to contributing to WordPress', 'A backup workshop', 'An email training', 2, 15),
                    array('What is the WordPress Community Team?', 'A security team', 'A team that organizes WordPress events', 'A backup team', 'An email team', 2, 10),
                    array('What is WordCamp?', 'A WordPress plugin', 'A WordPress conference', 'A security tool', 'A hosting service', 2, 12),
                    array('What is the WordPress Documentation Team?', 'A security team', 'A team that maintains WordPress documentation', 'A backup team', 'An email team', 2, 15),
                    array('What is the WordPress Support Team?', 'A security team', 'A team that helps users in forums', 'A backup team', 'An email team', 2, 10),
                    array('What is the WordPress Training Team?', 'A security team', 'A team that creates educational content', 'A backup team', 'An email team', 2, 12),
                    array('What is the WordPress Polyglots Team?', 'A security team', 'A team that translates WordPress', 'A backup team', 'An email team', 2, 15),
                    array('What is the WordPress Meta Team?', 'A security team', 'A team that maintains WordPress.org websites', 'A backup team', 'An email team', 2, 10)
                );
                break;

            case 'wordpress_blocks':
                $questions = array(
                    array('What is Gutenberg?', 'A security plugin', 'The WordPress block editor', 'A backup system', 'An email service', 2, 15),
                    array('What is a WordPress block?', 'A security feature', 'A content element in the block editor', 'A backup system', 'An email template', 2, 12),
                    array('What is a WordPress pattern?', 'A security protocol', 'A reusable block layout', 'A backup system', 'An email template', 2, 15),
                    array('What is the Block Editor API?', 'A security protocol', 'A set of functions for creating blocks', 'A backup system', 'An email service', 2, 10),
                    array('What is a block theme?', 'A security theme', 'A theme built for the block editor', 'A backup theme', 'An email theme', 2, 12),
                    array('What is the Block Directory?', 'A security directory', 'A repository for block plugins', 'A backup directory', 'An email directory', 2, 15),
                    array('What is Full Site Editing (FSE)?', 'A security feature', 'The ability to edit entire site with blocks', 'A backup system', 'An email service', 2, 10),
                    array('What is a block template?', 'A security template', 'A template file for block themes', 'A backup template', 'An email template', 2, 12),
                    array('What is the Block Editor Handbook?', 'A security guide', 'Documentation for block editor development', 'A backup manual', 'An email guide', 2, 15),
                    array('What is a block variation?', 'A security feature', 'A different version of a block', 'A backup system', 'An email template', 2, 10)
                );
                break;

            case 'wordpress_security':
                $questions = array(
                    array('What is the most important security practice for WordPress?', 'Using a premium theme', 'Keeping WordPress updated', 'Using many plugins', 'Changing colors', 2, 15),
                    array('What is a WordPress security plugin?', 'A theme', 'A plugin that adds security features', 'A backup system', 'An email service', 2, 12),
                    array('What is two-factor authentication?', 'A backup system', 'An additional security layer for login', 'An email service', 'A theme feature', 2, 15),
                    array('What is a WordPress backup?', 'A security feature', 'A copy of your website data', 'An email template', 'A theme file', 2, 10),
                    array('What is the WordPress security team?', 'A hosting service', 'A team that handles security issues', 'A backup service', 'An email service', 2, 12),
                    array('What is a strong password?', 'A short password', 'A long, complex password', 'A simple password', 'A common password', 2, 15),
                    array('What is SSL/HTTPS?', 'A backup system', 'A security protocol for websites', 'An email service', 'A theme feature', 2, 10),
                    array('What is a WordPress vulnerability?', 'A security feature', 'A weakness that can be exploited', 'A backup system', 'An email template', 2, 12),
                    array('What is the WordPress security white paper?', 'A theme', 'A document about WordPress security', 'A backup guide', 'An email template', 2, 15),
                    array('What is a security audit?', 'A backup check', 'A review of security measures', 'An email check', 'A theme review', 2, 10)
                );
                break;
        }

        foreach ($questions as $index => $question) {
            $question_data = array(
                'quiz_id' => $quiz_id,
                'question_title' => $question[0],
                'option_1' => $question[1],
                'option_2' => $question[2],
                'option_3' => $question[3],
                'option_4' => $question[4],
                'correct_answer' => $question[5],
                'weight' => $question[6],
                'question_order' => $index + 1
            );
            $this->add_question($question_data);
        }
    }

    /**
     * Add sample users and results with tie scenarios for testing spin the wheel
     */
    private function add_sample_users_and_results()
    {
        $sample_users = array(
            array('Alex Chen', 'alex.chen@wordpress.org', '555-0101', 'WordPress.org Contributor', 'San Francisco'),
            array('Sarah Johnson', 'sarah.j@wordpress.org', '555-0102', 'Learn WordPress Team', 'Austin'),
            array('Michael Rodriguez', 'mike.r@wordpress.org', '555-0103', 'Developer Resources Team', 'Seattle'),
            array('Emily Davis', 'emily.d@wordpress.org', '555-0104', 'Documentation Team', 'Portland'),
            array('David Wilson', 'david.w@wordpress.org', '555-0105', 'Make WordPress Team', 'New York'),
            array('Lisa Anderson', 'lisa.a@wordpress.org', '555-0106', 'Community Team', 'Chicago'),
            array('Robert Taylor', 'rob.t@wordpress.org', '555-0107', 'Core Development Team', 'Boston'),
            array('Jennifer Martinez', 'jen.m@wordpress.org', '555-0108', 'Training Team', 'Denver'),
            array('Christopher Garcia', 'chris.g@wordpress.org', '555-0109', 'Security Team', 'Miami'),
            array('Amanda Rodriguez', 'amanda.r@wordpress.org', '555-0110', 'Block Editor Team', 'Los Angeles'),
            array('Maria Gonzalez', 'maria.g@wordpress.org', '555-0111', 'Polyglots Team', 'Phoenix'),
            array('James Thompson', 'james.t@wordpress.org', '555-0112', 'Meta Team', 'Atlanta'),
            array('Rachel Lee', 'rachel.l@wordpress.org', '555-0113', 'Support Team', 'Dallas'),
            array('Daniel Brown', 'daniel.b@wordpress.org', '555-0114', 'Accessibility Team', 'Houston'),
            array('Jessica White', 'jessica.w@wordpress.org', '555-0115', 'Design Team', 'San Diego')
        );

        $user_ids = array();
        foreach ($sample_users as $user_data) {
            $user_data_array = array(
                'full_name' => $user_data[0],
                'email' => $user_data[1],
                'phone' => $user_data[2],
                'college_company' => $user_data[3],
                'city' => $user_data[4]
            );
            $user_id = $this->register_user($user_data_array);
            if ($user_id) {
                $user_ids[] = $user_id;
            }
        }

        // Add sample results for each quiz with specific tie scenarios
        $quiz_ids = array(1, 2, 3, 4, 5);

        foreach ($quiz_ids as $quiz_id) {
            // Create specific tie scenarios for testing spin the wheel
            $this->create_tie_scenarios($quiz_id, $user_ids);
        }
    }

    /**
     * Create specific tie scenarios for testing spin the wheel feature
     */
    private function create_tie_scenarios($quiz_id, $user_ids)
    {
        // Scenario 1: 3-way tie for 1st place (score: 95)
        $tie_users_1 = array_slice($user_ids, 0, 3); // Alex, Sarah, Michael
        foreach ($tie_users_1 as $user_id) {
            $result_data = array(
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
                'score' => 95,
                'total_questions' => 10,
                'correct_answers' => 9,
                'time_taken' => rand(300, 600),
                'answers_data' => array()
            );
            $this->save_result($result_data);
        }

        // Scenario 2: 2-way tie for 2nd place (score: 88)
        $tie_users_2 = array_slice($user_ids, 3, 2); // Emily, David
        foreach ($tie_users_2 as $user_id) {
            $result_data = array(
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
                'score' => 88,
                'total_questions' => 10,
                'correct_answers' => 8,
                'time_taken' => rand(400, 700),
                'answers_data' => array()
            );
            $this->save_result($result_data);
        }

        // Scenario 3: 4-way tie for 3rd place (score: 82)
        $tie_users_3 = array_slice($user_ids, 5, 4); // Lisa, Robert, Jennifer, Christopher
        foreach ($tie_users_3 as $user_id) {
            $result_data = array(
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
                'score' => 82,
                'total_questions' => 10,
                'correct_answers' => 7,
                'time_taken' => rand(500, 800),
                'answers_data' => array()
            );
            $this->save_result($result_data);
        }

        // Scenario 4: 2-way tie for 4th place (score: 75)
        $tie_users_4 = array_slice($user_ids, 9, 2); // Amanda, Maria
        foreach ($tie_users_4 as $user_id) {
            $result_data = array(
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
                'score' => 75,
                'total_questions' => 10,
                'correct_answers' => 6,
                'time_taken' => rand(600, 900),
                'answers_data' => array()
            );
            $this->save_result($result_data);
        }

        // Add some individual scores to fill out the results
        $remaining_users = array_slice($user_ids, 11, 4); // James, Rachel, Daniel, Jessica
        $scores = array(70, 68, 65, 62);

        foreach ($remaining_users as $index => $user_id) {
            $result_data = array(
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
                'score' => $scores[$index],
                'total_questions' => 10,
                'correct_answers' => rand(5, 7),
                'time_taken' => rand(700, 1000),
                'answers_data' => array()
            );
            $this->save_result($result_data);
        }
    }

    /**
     * Get quiz questions with optional randomization
     */
    public function get_quiz_questions_randomized($quiz_id, $randomize = false)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_questions';
        $order_by = $randomize ? 'RAND()' : 'question_order ASC';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE quiz_id = %d ORDER BY $order_by",
                $quiz_id
            )
        );
    }

    /**
     * Get tied users for a specific score
     */
    public function get_tied_users($quiz_id, $score)
    {
        global $wpdb;

        $results_table = $wpdb->prefix . 'tqc_results';
        $users_table = $wpdb->prefix . 'tqc_users';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT r.*, u.full_name, u.email
                FROM $results_table r
                JOIN $users_table u ON r.user_id = u.id
                WHERE r.quiz_id = %d AND r.score = %d
                ORDER BY r.completed_date ASC",
                $quiz_id,
                $score
            )
        );
    }

    /**
     * Save wheel spin result
     */
    public function save_wheel_spin($quiz_id, $tied_users, $selected_winner_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_wheel_spins';

        return $wpdb->insert(
            $table,
            array(
                'quiz_id' => $quiz_id,
                'tied_users' => json_encode($tied_users),
                'selected_winner_id' => $selected_winner_id
            ),
            array('%d', '%s', '%d')
        );
    }

    /**
     * Get wheel spin history for a quiz
     */
    public function get_wheel_spins($quiz_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_wheel_spins';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE quiz_id = %d ORDER BY spin_date DESC",
                $quiz_id
            )
        );
    }

    /**
     * Update result as winner
     */
    public function mark_as_winner($result_id, $rank)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_results';

        return $wpdb->update(
            $table,
            array(
                'is_winner' => 1,
                'winner_rank' => $rank,
                'tie_breaker_used' => 1
            ),
            array('id' => $result_id),
            array('%d', '%d', '%d'),
            array('%d')
        );
    }

    /**
     * Get real-time scoreboard for a quiz
     */
    public function get_real_time_scoreboard($quiz_id)
    {
        global $wpdb;

        $results_table = $wpdb->prefix . 'tqc_results';
        $users_table = $wpdb->prefix . 'tqc_users';

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT r.*, u.full_name, u.email
                FROM $results_table r
                JOIN $users_table u ON r.user_id = u.id
                WHERE r.quiz_id = %d
                ORDER BY r.score DESC, r.completed_date ASC",
                $quiz_id
            )
        );
    }

    /**
     * Get quiz settings with defaults
     */
    public function get_quiz_settings($quiz_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        $quiz = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table WHERE id = %d",
                $quiz_id
            )
        );

        if (!$quiz) {
            return false;
        }

        // Set defaults for new fields
        $quiz->random_question_order = isset($quiz->random_question_order) ? $quiz->random_question_order : 0;
        $quiz->auto_submit_on_timeout = isset($quiz->auto_submit_on_timeout) ? $quiz->auto_submit_on_timeout : 1;
        $quiz->prize_distribution = isset($quiz->prize_distribution) ? json_decode($quiz->prize_distribution, true) : $this->get_default_prize_distribution();

        return $quiz;
    }

    /**
     * Get default prize distribution
     */
    public function get_default_prize_distribution()
    {
        return array(
            'top_1' => array(
                'title' => '🏆 1st Place',
                'prize' => 'Grand Prize',
                'prize_image_url' => '',
                'prize_image_attachment_id' => '',
                'sponsor_ids' => array()
            ),
            'top_2' => array(
                'title' => '🥈 2nd Place',
                'prize' => 'Second Prize',
                'prize_image_url' => '',
                'prize_image_attachment_id' => '',
                'sponsor_ids' => array()
            ),
            'top_10' => array(
                'title' => '🥉 3rd-10th Place',
                'prize' => 'Third Prize',
                'prize_image_url' => '',
                'prize_image_attachment_id' => '',
                'sponsor_ids' => array()
            ),
            'top_20' => array(
                'title' => '🎖️ 11th-20th Place',
                'prize' => 'Honorable Mention',
                'prize_image_url' => '',
                'prize_image_attachment_id' => '',
                'sponsor_ids' => array()
            )
        );
    }

    /**
     * Update quiz with new settings
     */
    public function update_quiz_settings($quiz_id, $data)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        $update_data = array();

        if (isset($data['title'])) {
            $update_data['title'] = sanitize_text_field($data['title']);
        }

        if (isset($data['description'])) {
            $update_data['description'] = sanitize_textarea_field($data['description']);
        }

        if (isset($data['time_limit'])) {
            $update_data['time_limit'] = intval($data['time_limit']);
        }

        if (isset($data['logo_url'])) {
            $update_data['logo_url'] = esc_url_raw($data['logo_url']);
        }

        if (isset($data['sponsor_logos'])) {
            $update_data['sponsor_logos'] = sanitize_textarea_field($data['sponsor_logos']);
        }

        if (isset($data['is_active'])) {
            $update_data['is_active'] = intval($data['is_active']);
        }

        if (isset($data['random_question_order'])) {
            $update_data['random_question_order'] = intval($data['random_question_order']);
        }

        if (isset($data['auto_submit_on_timeout'])) {
            $update_data['auto_submit_on_timeout'] = intval($data['auto_submit_on_timeout']);
        }

        if (isset($data['enable_skip_questions'])) {
            $update_data['enable_skip_questions'] = intval($data['enable_skip_questions']);
        }

        if (isset($data['skip_negative_points'])) {
            $update_data['skip_negative_points'] = intval($data['skip_negative_points']);
        }

        if (isset($data['single_question_mode'])) {
            $update_data['single_question_mode'] = intval($data['single_question_mode']);
        }

        if (isset($data['prize_distribution'])) {
            $update_data['prize_distribution'] = json_encode($data['prize_distribution']);
        }

        if (empty($update_data)) {
            return false;
        }

        $result = $wpdb->update(
            $table,
            $update_data,
            array('id' => $quiz_id),
            null,
            array('%d')
        );

        return $result !== false;
    }

    /**
     * Save detailed answer for a question
     */
    public function save_detailed_answer($result_id, $question_id, $user_answer, $is_correct, $is_skipped, $points_earned, $points_lost, $time_spent)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_detailed_answers';

        $data = array(
            'result_id' => $result_id,
            'question_id' => $question_id,
            'user_answer' => $user_answer,
            'is_correct' => $is_correct ? 1 : 0,
            'is_skipped' => $is_skipped ? 1 : 0,
            'points_earned' => $points_earned,
            'points_lost' => $points_lost,
            'time_spent' => $time_spent,
            'answered_at' => current_time('mysql')
        );

        $result = $wpdb->insert($table, $data);

        return $result !== false ? $wpdb->insert_id : false;
    }

    /**
     * Get detailed answers for a result
     */
    public function get_detailed_answers($result_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_detailed_answers';
        $questions_table = $wpdb->prefix . 'tqc_questions';

        $sql = $wpdb->prepare(
            "SELECT da.*, q.question_title, q.option_1, q.option_2, q.option_3, q.option_4, q.correct_answer, q.weight
             FROM $table da
             LEFT JOIN $questions_table q ON da.question_id = q.id
             WHERE da.result_id = %d
             ORDER BY da.answered_at ASC",
            $result_id
        );

        return $wpdb->get_results($sql);
    }

    /**
     * Get detailed answers for a quiz result with user info
     */
    public function get_detailed_answers_with_user($result_id)
    {
        global $wpdb;

        $detailed_answers_table = $wpdb->prefix . 'tqc_detailed_answers';
        $questions_table = $wpdb->prefix . 'tqc_questions';
        $results_table = $wpdb->prefix . 'tqc_results';
        $users_table = $wpdb->prefix . 'tqc_users';

        $sql = $wpdb->prepare(
            "SELECT da.*, q.question_title, q.option_1, q.option_2, q.option_3, q.option_4, q.correct_answer, q.weight,
                    r.score, r.total_questions, r.correct_answers, r.skipped_questions, r.negative_points, r.time_taken,
                    u.full_name, u.email, u.college_company
             FROM $detailed_answers_table da
             LEFT JOIN $questions_table q ON da.question_id = q.id
             LEFT JOIN $results_table r ON da.result_id = r.id
             LEFT JOIN $users_table u ON r.user_id = u.id
             WHERE da.result_id = %d
             ORDER BY da.answered_at ASC",
            $result_id
        );

        return $wpdb->get_results($sql);
    }

    /**
     * Update result with skip and negative points information
     */
    public function update_result_with_skip_data($result_id, $skipped_questions, $negative_points)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_results';

        $result = $wpdb->update(
            $table,
            array(
                'skipped_questions' => $skipped_questions,
                'negative_points' => $negative_points
            ),
            array('id' => $result_id),
            array('%d', '%d'),
            array('%d')
        );

        return $result !== false;
    }

    /**
     * Get quiz settings including skip functionality
     */
    public function get_quiz_skip_settings($quiz_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_quizzes';

        $sql = $wpdb->prepare(
            "SELECT enable_skip_questions, skip_negative_points, single_question_mode
             FROM $table
             WHERE id = %d",
            $quiz_id
        );

        return $wpdb->get_row($sql);
    }
}
