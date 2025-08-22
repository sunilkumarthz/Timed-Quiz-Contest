<?php

/**
 * AJAX handling class - Fixed
 */
class TQC_AJAX
{

    /**
     * Initialize AJAX
     */
    public function init()
    {
        // Frontend AJAX actions
        add_action('wp_ajax_tqc_register_user', array($this, 'register_user'));
        add_action('wp_ajax_nopriv_tqc_register_user', array($this, 'register_user'));

        add_action('wp_ajax_tqc_submit_quiz', array($this, 'submit_quiz'));
        add_action('wp_ajax_nopriv_tqc_submit_quiz', array($this, 'submit_quiz'));

        // Admin AJAX actions
        add_action('wp_ajax_tqc_admin_get_winners', array($this, 'get_winners'));
        add_action('wp_ajax_tqc_admin_spin_wheel', array($this, 'spin_wheel'));

        // Frontend AJAX actions for wheel
        add_action('wp_ajax_tqc_get_quiz_winners', array($this, 'get_quiz_winners'));
        add_action('wp_ajax_nopriv_tqc_get_quiz_winners', array($this, 'get_quiz_winners'));

        // Enhanced features AJAX actions
        add_action('wp_ajax_tqc_get_tied_users', array($this, 'get_tied_users'));
        add_action('wp_ajax_nopriv_tqc_get_tied_users', array($this, 'get_tied_users'));

        add_action('wp_ajax_tqc_save_wheel_spin', array($this, 'save_wheel_spin'));
        add_action('wp_ajax_nopriv_tqc_save_wheel_spin', array($this, 'save_wheel_spin'));

        add_action('wp_ajax_tqc_get_real_time_scoreboard', array($this, 'get_real_time_scoreboard'));
        add_action('wp_ajax_nopriv_tqc_get_real_time_scoreboard', array($this, 'get_real_time_scoreboard'));

        add_action('wp_ajax_tqc_mark_winner', array($this, 'mark_winner'));
        add_action('wp_ajax_nopriv_tqc_mark_winner', array($this, 'mark_winner'));

        add_action('wp_ajax_tqc_auto_submit_quiz', array($this, 'auto_submit_quiz'));
        add_action('wp_ajax_nopriv_tqc_auto_submit_quiz', array($this, 'auto_submit_quiz'));

        // Results announcement AJAX action
        add_action('wp_ajax_tqc_get_quiz_results_announcement', array($this, 'get_quiz_results_announcement'));
        add_action('wp_ajax_nopriv_tqc_get_quiz_results_announcement', array($this, 'get_quiz_results_announcement'));
    }

    /**
     * Register user
     */
    public function register_user()
    {
        // Check for the correct nonce field
        $nonce_field = 'nonce';
        if (isset($_POST['tqc_registration_nonce'])) {
            $nonce_field = 'tqc_registration_nonce';
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        check_ajax_referer('tqc_registration', $nonce_field);

        // Check rate limiting
        $client_ip = TQC_Settings::get_client_ip();
        if (!TQC_Settings::check_rate_limit($client_ip)) {
            TQC_Settings::log_security_event('rate_limit_exceeded', $client_ip);
            wp_send_json_error(__('Too many registration attempts. Please try again later.', 'timed-quiz-contest'));
        }

        // Validate required fields
        $required_fields = array('full_name', 'email', 'phone', 'college_company', 'city', 'quiz_id');
        if (!TQC_Settings::validate_required_fields($_POST, $required_fields)) {
            wp_send_json_error(__('All fields are required.', 'timed-quiz-contest'));
        }

        // Sanitize and validate data
        $data = TQC_Settings::sanitize_user_input($_POST);

        // Validate email format
        if (!TQC_Settings::validate_email($data['email'])) {
            wp_send_json_error(__('Please enter a valid email address.', 'timed-quiz-contest'));
        }

        // Validate phone number
        if (!TQC_Settings::validate_phone($data['phone'])) {
            wp_send_json_error(__('Please enter a valid phone number.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();

        // Check if user already exists for this specific quiz
        $existing_user = $database->get_user_by_email($data['email']);
        if ($existing_user) {
            // Check if user has already taken this specific quiz
            if ($database->has_user_taken_quiz($existing_user->id, $data['quiz_id'])) {
                // Check if retake is allowed
                if (!TQC_Settings::get_setting('allow_retake', false)) {
                    wp_send_json_error(__('You have already participated in this quiz.', 'timed-quiz-contest'));
                }
                // Check if user has reached max attempts
                if (!TQC_Settings::can_retake_quiz($existing_user->id, $data['quiz_id'])) {
                    wp_send_json_error(__('You have reached the maximum number of attempts for this quiz.', 'timed-quiz-contest'));
                }
            }

            // Check if user is already taking another quiz (has an active session)
            $active_quiz_id = $this->get_user_active_quiz($data['email']);
            if ($active_quiz_id && $active_quiz_id != $data['quiz_id']) {
                wp_send_json_error(__('You are already participating in another quiz. Please complete that quiz first.', 'timed-quiz-contest'));
            }

            // User exists but hasn't taken this quiz, allow them to proceed
            $user_id = $existing_user->id;
        } else {
            // Check if user is already taking another quiz (has an active session)
            $active_quiz_id = $this->get_user_active_quiz($data['email']);
            if ($active_quiz_id) {
                wp_send_json_error(__('You are already participating in another quiz. Please complete that quiz first.', 'timed-quiz-contest'));
            }

            // Register new user
            $user_id = $database->register_user($data);
        }

        if ($user_id) {
            // Set secure cookie to remember user for this quiz
            $cookie_duration = TQC_Settings::get_setting('cookie_duration', 30);
            $secure = is_ssl();
            $httponly = true;
            $cookie_name = 'tqc_user_email_' . $data['quiz_id'];
            setcookie($cookie_name, $data['email'], time() + (86400 * $cookie_duration), '/', '', $secure, $httponly);

            // Log successful registration
            TQC_Settings::log_security_event('user_registered', $client_ip, $user_id);

            wp_send_json_success(array(
                'message' => __('Registration successful! Starting quiz...', 'timed-quiz-contest'),
                'user_id' => $user_id
            ));
        } else {
            wp_send_json_error(__('Registration failed. Please try again.', 'timed-quiz-contest'));
        }
    }

    /**
     * Submit quiz - Fixed version
     */
    public function submit_quiz()
    {
        // Add debugging
        error_log('TQC Submit Quiz - POST data: ' . print_r($_POST, true));

        // Verify nonce - handle both regular and FormData submissions
        $nonce_value = '';
        if (isset($_POST['tqc_quiz_nonce'])) {
            $nonce_value = sanitize_text_field($_POST['tqc_quiz_nonce']);
        }

        if (empty($nonce_value)) {
            error_log('TQC Submit Quiz - Missing nonce');
            wp_send_json_error(array('message' => 'Security check failed - missing nonce.'));
        }

        if (!wp_verify_nonce($nonce_value, 'tqc_quiz_submission')) {
            error_log('TQC Submit Quiz - Invalid nonce: ' . $nonce_value);
            wp_send_json_error(array('message' => 'Security check failed - invalid nonce.'));
        }

        // Validate required fields
        if (!isset($_POST['quiz_id']) || !isset($_POST['user_id'])) {
            error_log('TQC Submit Quiz - Missing required fields');
            wp_send_json_error(array('message' => 'Missing required fields.'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $user_id = intval($_POST['user_id']);
        $single_question_mode = isset($_POST['single_question_mode']) ? intval($_POST['single_question_mode']) : 0;
        $time_taken = isset($_POST['time_taken']) ? intval($_POST['time_taken']) : 0;

        error_log("TQC Submit Quiz - Quiz ID: $quiz_id, User ID: $user_id, Single Mode: $single_question_mode");

        // Get quiz and user data
        $database = new TQC_Database();
        $quiz = $database->get_quiz_by_id($quiz_id);
        $user = $database->get_user_by_id($user_id);

        if (!$quiz || !$user) {
            error_log('TQC Submit Quiz - Invalid quiz or user');
            wp_send_json_error(array('message' => 'Invalid quiz or user.'));
        }

        // Check if user has already taken this quiz
        if ($database->has_user_taken_quiz($user_id, $quiz_id)) {
            // Check if retake is allowed
            if (!TQC_Settings::get_setting('allow_retake', false)) {
                wp_send_json_error(array('message' => 'You have already taken this quiz.'));
            }
            // Check if user has reached max attempts
            if (!TQC_Settings::can_retake_quiz($user_id, $quiz_id)) {
                wp_send_json_error(array('message' => 'You have reached the maximum number of attempts for this quiz.'));
            }
        }

        // Get questions
        $questions = $database->get_quiz_questions($quiz_id);
        if (empty($questions)) {
            error_log('TQC Submit Quiz - No questions found');
            wp_send_json_error(array('message' => 'No questions found for this quiz.'));
        }

        $score = 0;
        $correct_answers = 0;
        $skipped_questions = 0;
        $negative_points = 0;
        $total_questions = count($questions);
        $answers_data = array();

        if ($single_question_mode) {
            // Handle single question mode with detailed tracking
            $answers_json = isset($_POST['answers_data']) ? wp_unslash($_POST['answers_data']) : '{}';
            $skipped_json = isset($_POST['skipped_questions']) ? wp_unslash($_POST['skipped_questions']) : '[]';

            error_log('TQC Submit Quiz - Answers JSON: ' . $answers_json);
            error_log('TQC Submit Quiz - Skipped JSON: ' . $skipped_json);

            $detailed_answers = json_decode($answers_json, true);
            $skipped_question_ids = json_decode($skipped_json, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log('TQC Submit Quiz - JSON decode error: ' . json_last_error_msg());
                wp_send_json_error(array('message' => 'Invalid answer data format.'));
            }

            foreach ($questions as $question) {
                $question_id = $question->id;
                $user_answer = null;
                $is_correct = false;
                $is_skipped = false;
                $points_earned = 0;
                $points_lost = 0;
                $time_spent = 0;

                if (isset($detailed_answers[$question_id])) {
                    $answer_data = $detailed_answers[$question_id];
                    $user_answer = isset($answer_data['answer']) ? intval($answer_data['answer']) : null;
                    $time_spent = isset($answer_data['timeSpent']) ? intval($answer_data['timeSpent']) : 0;

                    if (isset($answer_data['skipped']) && $answer_data['skipped']) {
                        $is_skipped = true;
                        $skipped_questions++;
                        $points_lost = isset($quiz->skip_negative_points) ? intval($quiz->skip_negative_points) : 0;
                        $negative_points += $points_lost;
                    } elseif ($user_answer !== null) {
                        $is_correct = ($user_answer == intval($question->correct_answer));
                        if ($is_correct) {
                            $correct_answers++;
                            $points_earned = intval($question->weight);
                            $score += $points_earned;
                        }
                    }
                }

                // Store answer data
                $answers_data[$question_id] = array(
                    'question' => $question->question_title,
                    'user_answer' => $user_answer,
                    'correct_answer' => intval($question->correct_answer),
                    'is_correct' => $is_correct,
                    'is_skipped' => $is_skipped,
                    'points_earned' => $points_earned,
                    'points_lost' => $points_lost,
                    'time_spent' => $time_spent,
                    'options' => array(
                        '1' => $question->option_1,
                        '2' => $question->option_2,
                        '3' => $question->option_3,
                        '4' => $question->option_4
                    )
                );
            }
        } else {
            // Handle traditional mode
            foreach ($questions as $question) {
                $question_id = $question->id;
                $user_answer = isset($_POST["question_{$question_id}"]) ? intval($_POST["question_{$question_id}"]) : null;

                $is_correct = ($user_answer == intval($question->correct_answer));
                if ($is_correct) {
                    $correct_answers++;
                    $score += intval($question->weight);
                }

                $answers_data[$question_id] = array(
                    'question' => $question->question_title,
                    'user_answer' => $user_answer,
                    'correct_answer' => intval($question->correct_answer),
                    'is_correct' => $is_correct,
                    'options' => array(
                        '1' => $question->option_1,
                        '2' => $question->option_2,
                        '3' => $question->option_3,
                        '4' => $question->option_4
                    )
                );
            }
        }

        // Calculate final score (subtract negative points)
        $final_score = max(0, $score - $negative_points);

        error_log("TQC Submit Quiz - Final Score: $final_score, Correct: $correct_answers, Skipped: $skipped_questions");

        // Save result
        $result_data = array(
            'user_id' => $user_id,
            'quiz_id' => $quiz_id,
            'score' => $final_score,
            'total_questions' => $total_questions,
            'correct_answers' => $correct_answers,
            'skipped_questions' => $skipped_questions,
            'negative_points' => $negative_points,
            'time_taken' => $time_taken,
            'answers_data' => json_encode($answers_data)
        );

        $result_id = $database->save_result($result_data);

        if (!$result_id) {
            error_log('TQC Submit Quiz - Failed to save result');
            wp_send_json_error(array('message' => 'Failed to save quiz result.'));
        }

        // Save detailed answers if in single question mode
        if ($single_question_mode && $result_id) {
            foreach ($answers_data as $question_id => $answer_info) {
                $database->save_detailed_answer(
                    $result_id,
                    $question_id,
                    $answer_info['user_answer'],
                    $answer_info['is_correct'],
                    $answer_info['is_skipped'],
                    $answer_info['points_earned'],
                    $answer_info['points_lost'],
                    $answer_info['time_spent']
                );
            }
        }

        // Get updated results and check for winners
        $results = $database->get_quiz_results($quiz_id);
        $winners = $database->get_quiz_winners($quiz_id);

        // Prepare response data
        $response_data = array(
            'result_id' => $result_id,
            'score' => $final_score,
            'total_questions' => $total_questions,
            'correct_answers' => $correct_answers,
            'skipped_questions' => $skipped_questions,
            'negative_points' => $negative_points,
            'answers_data' => $answers_data,
            'winners' => $winners,
            'user_rank' => $this->get_user_rank($results, $user_id),
            'quiz_title' => $quiz->title,
        );

        error_log('TQC Submit Quiz - Success! Result ID: ' . $result_id);
        wp_send_json_success($response_data);
    }

    /**
     * Get winners (admin)
     */
    public function get_winners()
    {
        check_ajax_referer('tqc_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $winners = $database->get_winners();

        wp_send_json_success($winners);
    }

    /**
     * Spin wheel to select winner (admin)
     */
    public function spin_wheel()
    {
        check_ajax_referer('tqc_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'timed-quiz-contest'));
        }

        $database = new TQC_Database();
        $winners = $database->get_winners();

        if (empty($winners)) {
            wp_send_json_error(__('No winners found.', 'timed-quiz-contest'));
        }

        // Randomly select one winner
        $selected_winner = $winners[array_rand($winners)];

        wp_send_json_success($selected_winner);
    }

    /**
     * Get quiz winners (frontend)
     */
    public function get_quiz_winners()
    {
        check_ajax_referer('tqc_nonce', 'nonce');

        if (!isset($_POST['quiz_id'])) {
            wp_send_json_error(__('Quiz ID is required.', 'timed-quiz-contest'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $database = new TQC_Database();
        $winners = $database->get_quiz_winners($quiz_id);

        wp_send_json_success($winners);
    }

    /**
     * Get tied users for a specific score
     */
    public function get_tied_users()
    {
        check_ajax_referer('tqc_nonce', 'nonce');

        if (!isset($_POST['quiz_id']) || !isset($_POST['score'])) {
            wp_send_json_error(__('Quiz ID and score are required.', 'timed-quiz-contest'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $score = intval($_POST['score']);

        $database = new TQC_Database();
        $tied_users = $database->get_tied_users($quiz_id, $score);

        wp_send_json_success($tied_users);
    }

    /**
     * Save wheel spin result
     */
    public function save_wheel_spin()
    {
        check_ajax_referer('tqc_nonce', 'nonce');

        if (!isset($_POST['quiz_id']) || !isset($_POST['tied_users']) || !isset($_POST['selected_winner_id'])) {
            wp_send_json_error(__('Quiz ID, tied users, and selected winner are required.', 'timed-quiz-contest'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $tied_users = json_decode(stripslashes($_POST['tied_users']), true);
        $selected_winner_id = intval($_POST['selected_winner_id']);

        $database = new TQC_Database();
        $result = $database->save_wheel_spin($quiz_id, $tied_users, $selected_winner_id);

        if ($result) {
            wp_send_json_success(__('Wheel spin result saved successfully.', 'timed-quiz-contest'));
        } else {
            wp_send_json_error(__('Error saving wheel spin result.', 'timed-quiz-contest'));
        }
    }

    /**
     * Get real-time scoreboard
     */
    public function get_real_time_scoreboard()
    {
        check_ajax_referer('tqc_nonce', 'nonce');

        if (!isset($_POST['quiz_id'])) {
            wp_send_json_error(__('Quiz ID is required.', 'timed-quiz-contest'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $database = new TQC_Database();
        $scoreboard = $database->get_real_time_scoreboard($quiz_id);

        wp_send_json_success($scoreboard);
    }

    /**
     * Mark result as winner
     */
    public function mark_winner()
    {
        check_ajax_referer('tqc_nonce', 'nonce');

        if (!isset($_POST['result_id']) || !isset($_POST['rank'])) {
            wp_send_json_error(__('Result ID and rank are required.', 'timed-quiz-contest'));
        }

        $result_id = intval($_POST['result_id']);
        $rank = intval($_POST['rank']);

        $database = new TQC_Database();
        $result = $database->mark_as_winner($result_id, $rank);

        if ($result) {
            wp_send_json_success(__('Winner marked successfully.', 'timed-quiz-contest'));
        } else {
            wp_send_json_error(__('Error marking winner.', 'timed-quiz-contest'));
        }
    }

    /**
     * Auto submit quiz on timeout - Fixed version
     */
    // public function auto_submit_quiz()
    // {
    //     check_ajax_referer('tqc_nonce', 'nonce');

    //     if (!isset($_POST['quiz_id']) || !isset($_POST['user_id']) || !isset($_POST['answers'])) {
    //         wp_send_json_error(array('message' => 'Quiz ID, user ID, and answers are required.'));
    //     }

    //     $quiz_id = intval($_POST['quiz_id']);
    //     $user_id = intval($_POST['user_id']);
    //     $answers = json_decode(stripslashes($_POST['answers']), true);
    //     $time_taken = isset($_POST['time_taken']) ? intval($_POST['time_taken']) : 0;

    //     if (json_last_error() !== JSON_ERROR_NONE) {
    //         wp_send_json_error(array('message' => 'Invalid answers data format.'));
    //     }

    //     $database = new TQC_Database();

    //     // Get quiz settings
    //     $quiz = $database->get_quiz_by_id($quiz_id);
    //     if (!$quiz) {
    //         wp_send_json_error(array('message' => 'Quiz not found.'));
    //     }

    //     // Check if user has already taken this quiz
    //     if ($database->has_user_taken_quiz($user_id, $quiz_id)) {
    //         // Check if retake is allowed
    //         if (!TQC_Settings::get_setting('allow_retake', false)) {
    //             wp_send_json_error(array('message' => 'You have already taken this quiz.'));
    //         }
    //         // Check if user has reached max attempts
    //         if (!TQC_Settings::can_retake_quiz($user_id, $quiz_id)) {
    //             wp_send_json_error(array('message' => 'You have reached the maximum number of attempts for this quiz.'));
    //         }
    //     }

    //     // Calculate score
    //     $questions = $database->get_quiz_questions($quiz_id);
    //     $score = 0;
    //     $correct_answers = 0;
    //     $total_questions = count($questions);
    //     $answers_data = array();

    //     foreach ($questions as $question) {
    //         $user_answer = isset($answers[$question->id]) ? intval($answers[$question->id]) : 0;
    //         $is_correct = ($user_answer === intval($question->correct_answer));

    //         $answers_data[$question->id] = array(
    //             'question' => $question->question_title,
    //             'user_answer' => $user_answer,
    //             'correct_answer' => intval($question->correct_answer),
    //             'is_correct' => $is_correct,
    //             'weight' => intval($question->weight),
    //             'options' => array(
    //                 '1' => $question->option_1,
    //                 '2' => $question->option_2,
    //                 '3' => $question->option_3,
    //                 '4' => $question->option_4
    //             )
    //         );

    //         if ($is_correct) {
    //             $score += intval($question->weight);
    //             $correct_answers++;
    //         }
    //     }

    //     // Save result
    //     $result_data = array(
    //         'user_id' => $user_id,
    //         'quiz_id' => $quiz_id,
    //         'score' => $score,
    //         'total_questions' => $total_questions,
    //         'correct_answers' => $correct_answers,
    //         'skipped_questions' => 0,
    //         'negative_points' => 0,
    //         'time_taken' => $time_taken,
    //         'answers_data' => json_encode($answers_data)
    //     );

    //     $result_id = $database->save_result($result_data);

    //     if ($result_id) {
    //         // Get updated results and check for winners
    //         $results = $database->get_quiz_results($quiz_id);
    //         $winners = $database->get_quiz_winners($quiz_id);

    //         wp_send_json_success(array(
    //             'result_id' => $result_id,
    //             'score' => $score,
    //             'total_questions' => $total_questions,
    //             'correct_answers' => $correct_answers,
    //             'skipped_questions' => 0,
    //             'negative_points' => 0,
    //             'time_taken' => $time_taken,
    //             'winners' => $winners,
    //             'user_rank' => $this->get_user_rank($results, $user_id),
    //             'message' => __('Quiz auto-submitted due to timeout.', 'timed-quiz-contest')
    //         ));
    //     } else {
    //         wp_send_json_error(array('message' => 'Error auto-submitting quiz.'));
    //     }
    // }

    /**
     * Auto submit quiz on timeout - Fixed version to match tqc_submit_quiz
     */
    public function auto_submit_quiz()
    {
        // Add debugging
        error_log('TQC Auto Submit Quiz - POST data: ' . print_r($_POST, true));

        check_ajax_referer('tqc_nonce', 'nonce');

        if (!isset($_POST['quiz_id']) || !isset($_POST['user_id']) || !isset($_POST['answers'])) {
            wp_send_json_error(array('message' => 'Quiz ID, user ID, and answers are required.'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $user_id = intval($_POST['user_id']);
        $answers_json = wp_unslash($_POST['answers']);
        $time_taken = isset($_POST['time_taken']) ? intval($_POST['time_taken']) : 0;

        error_log('TQC Auto Submit Quiz - Answers JSON: ' . $answers_json);

        $detailed_answers = json_decode($answers_json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('TQC Auto Submit Quiz - JSON decode error: ' . json_last_error_msg());
            wp_send_json_error(array('message' => 'Invalid answers data format.'));
        }

        $database = new TQC_Database();

        // Get quiz and user data
        $quiz = $database->get_quiz_by_id($quiz_id);
        $user = $database->get_user_by_id($user_id);

        if (!$quiz || !$user) {
            error_log('TQC Auto Submit Quiz - Invalid quiz or user');
            wp_send_json_error(array('message' => 'Invalid quiz or user.'));
        }

        // Check if user has already taken this quiz
        if ($database->has_user_taken_quiz($user_id, $quiz_id)) {
            // Check if retake is allowed
            if (!TQC_Settings::get_setting('allow_retake', false)) {
                wp_send_json_error(array('message' => 'You have already taken this quiz.'));
            }
            // Check if user has reached max attempts
            if (!TQC_Settings::can_retake_quiz($user_id, $quiz_id)) {
                wp_send_json_error(array('message' => 'You have reached the maximum number of attempts for this quiz.'));
            }
        }

        // Get questions
        $questions = $database->get_quiz_questions($quiz_id);
        if (empty($questions)) {
            error_log('TQC Auto Submit Quiz - No questions found');
            wp_send_json_error(array('message' => 'No questions found for this quiz.'));
        }

        $score = 0;
        $correct_answers = 0;
        $skipped_questions = 0;
        $negative_points = 0;
        $total_questions = count($questions);
        $answers_data = array();

        foreach ($questions as $question) {
            $question_id = $question->id;
            $user_answer = null;
            $is_correct = false;
            $is_skipped = false;
            $points_earned = 0;
            $points_lost = 0;
            $time_spent = 0;

            if (isset($detailed_answers[$question_id])) {
                $answer_data = $detailed_answers[$question_id];

                // Handle both answer formats (direct answer or nested answer object)
                if (isset($answer_data['answer'])) {
                    $user_answer = intval($answer_data['answer']);
                } else {
                    // Fallback to direct answer value
                    $user_answer = intval($answer_data);
                }

                $time_spent = isset($answer_data['timeSpent']) ? intval($answer_data['timeSpent']) : 0;

                // Check if question was skipped (no answer provided or answer is 0)
                if ($user_answer === null || $user_answer === 0) {
                    $is_skipped = true;
                    $skipped_questions++;
                    $points_lost = isset($quiz->skip_negative_points) ? intval($quiz->skip_negative_points) : 0;
                    $negative_points += $points_lost;
                } else {
                    $is_correct = ($user_answer == intval($question->correct_answer));
                    if ($is_correct) {
                        $correct_answers++;
                        $points_earned = intval($question->weight);
                        $score += $points_earned;
                    }
                }
            } else {
                // Question not answered - mark as skipped
                $is_skipped = true;
                $skipped_questions++;
                $points_lost = isset($quiz->skip_negative_points) ? intval($quiz->skip_negative_points) : 0;
                $negative_points += $points_lost;
            }

            // Store answer data (same format as tqc_submit_quiz)
            $answers_data[$question_id] = array(
                'question' => $question->question_title,
                'user_answer' => $user_answer,
                'correct_answer' => intval($question->correct_answer),
                'is_correct' => $is_correct,
                'is_skipped' => $is_skipped,
                'points_earned' => $points_earned,
                'points_lost' => $points_lost,
                'time_spent' => $time_spent,
                'options' => array(
                    '1' => $question->option_1,
                    '2' => $question->option_2,
                    '3' => $question->option_3,
                    '4' => $question->option_4
                )
            );
        }

        // Calculate final score (subtract negative points)
        $final_score = max(0, $score - $negative_points);

        error_log("TQC Auto Submit Quiz - Final Score: $final_score, Correct: $correct_answers, Skipped: $skipped_questions");

        // Save result (same format as tqc_submit_quiz)
        $result_data = array(
            'user_id' => $user_id,
            'quiz_id' => $quiz_id,
            'score' => $final_score,
            'total_questions' => $total_questions,
            'correct_answers' => $correct_answers,
            'skipped_questions' => $skipped_questions,
            'negative_points' => $negative_points,
            'time_taken' => $time_taken,
            'answers_data' => json_encode($answers_data)
        );

        $result_id = $database->save_result($result_data);

        if (!$result_id) {
            error_log('TQC Auto Submit Quiz - Failed to save result');
            wp_send_json_error(array('message' => 'Failed to save quiz result.'));
        }

        // Save detailed answers (same as tqc_submit_quiz)
        if ($result_id) {
            foreach ($answers_data as $question_id => $answer_info) {
                $database->save_detailed_answer(
                    $result_id,
                    $question_id,
                    $answer_info['user_answer'],
                    $answer_info['is_correct'],
                    $answer_info['is_skipped'],
                    $answer_info['points_earned'],
                    $answer_info['points_lost'],
                    $answer_info['time_spent']
                );
            }
        }

        // Get updated results and check for winners (same as tqc_submit_quiz)
        $results = $database->get_quiz_results($quiz_id);
        $winners = $database->get_quiz_winners($quiz_id);

        // Prepare response data (same format as tqc_submit_quiz)
        $response_data = array(
            'result_id' => $result_id,
            'score' => $final_score,
            'total_questions' => $total_questions,
            'correct_answers' => $correct_answers,
            'skipped_questions' => $skipped_questions,
            'negative_points' => $negative_points,
            'answers_data' => $answers_data,
            'winners' => $winners,
            'user_rank' => $this->get_user_rank($results, $user_id),
            'quiz_title' => $quiz->title,
            'message' => __('Quiz auto-submitted due to timeout.', 'timed-quiz-contest')
        );

        error_log('TQC Auto Submit Quiz - Success! Result ID: ' . $result_id);
        wp_send_json_success($response_data);
    }

    /**
     * Get user rank from results
     */
    private function get_user_rank($results, $user_id)
    {
        if (empty($results)) {
            return 0;
        }

        // Sort results by score (descending)
        usort($results, function ($a, $b) {
            return $b->score - $a->score;
        });

        // Find user's position
        foreach ($results as $index => $result) {
            if ($result->user_id == $user_id) {
                return $index + 1; // Return 1-based rank
            }
        }

        return 0; // User not found
    }

    /**
     * Get user's active quiz ID from cookies
     *
     * @param string $email User email
     * @return int|null Active quiz ID or null if none found
     */
    private function get_user_active_quiz($email)
    {
        // Check all quiz cookies to find an active session
        foreach ($_COOKIE as $key => $value) {
            if (strpos($key, 'tqc_user_email_') === 0 && $value === $email) {
                $quiz_id = intval(str_replace('tqc_user_email_', '', $key));
                if ($quiz_id > 0) {
                    // Check if user has completed this quiz
                    $database = new TQC_Database();
                    // Get user ID by email
                    $user = $database->get_user_by_email($email);
                    if ($user && !$database->has_user_taken_quiz($user->id, $quiz_id)) {
                        return $quiz_id;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Get quiz results for announcement
     */
    public function get_quiz_results_announcement()
    {
        // Verify nonce
        check_ajax_referer('tqc_nonce', 'nonce');

        // Validate required fields
        if (!isset($_POST['quiz_id'])) {
            wp_send_json_error(array('message' => 'Quiz ID is required.'));
        }

        $quiz_id = intval($_POST['quiz_id']);
        $database = new TQC_Database();

        // Get quiz
        $quiz = $database->get_quiz_by_id($quiz_id);
        if (!$quiz) {
            wp_send_json_error(array('message' => 'Quiz not found.'));
        }

        // Check if quiz is completed
        $is_quiz_completed = $database->is_quiz_completed($quiz_id);
        if (!$is_quiz_completed) {
            wp_send_json_error(array('message' => 'Quiz is not yet completed.'));
        }

        // Get quiz results
        $results = $database->get_quiz_results($quiz_id);
        if (empty($results)) {
            wp_send_json_error(array('message' => 'No results found for this quiz.'));
        }

        // Get winners
        $winners = $database->get_quiz_winners($quiz_id);

        // Generate HTML for results
        ob_start();
?>
        <div class="tqc-results-content">
            <?php if (!empty($winners)): ?>
                <div class="tqc-winners-section">
                    <h3><?php _e('🏆 Quiz Winners', 'timed-quiz-contest'); ?></h3>
                    <?php if (count($winners) > 1): ?>
                        <p><?php printf(__('There are %d participants with the same top score of %d points!', 'timed-quiz-contest'), count($winners), $winners[0]->score); ?></p>
                        <p><?php _e('Click the button below to spin the wheel and select the winner:', 'timed-quiz-contest'); ?></p>

                        <button id="tqc-spin-wheel-announcement-<?php echo esc_attr($quiz_id); ?>" class="tqc-btn tqc-btn-primary" data-quiz-id="<?php echo esc_attr($quiz_id); ?>">
                            <?php _e('🎯 Spin the Wheel', 'timed-quiz-contest'); ?>
                        </button>

                        <button class="tqc-tie-break-button tqc-btn tqc-btn-secondary" data-quiz-id="<?php echo esc_attr($quiz_id); ?>" data-score="<?php echo esc_attr($winners[0]->score); ?>">
                            <?php _e('⏰ Resolve Tie with Countdown', 'timed-quiz-contest'); ?>
                        </button>

                        <div id="tqc-wheel-container-announcement-<?php echo esc_attr($quiz_id); ?>" class="tqc-wheel-container" style="display: none;">
                            <div id="tqc-wheel-announcement-<?php echo esc_attr($quiz_id); ?>" class="tqc-wheel">
                                <?php foreach ($winners as $winner): ?>
                                    <div class="tqc-wheel-segment" data-winner="<?php echo esc_attr($winner->id); ?>">
                                        <?php echo esc_html($winner->full_name); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div id="tqc-wheel-pointer-announcement-<?php echo esc_attr($quiz_id); ?>"></div>
                        </div>

                        <div id="tqc-winner-result-announcement-<?php echo esc_attr($quiz_id); ?>" class="tqc-winner-result" style="display: none;">
                            <h3><?php _e('🎉 Winner Selected!', 'timed-quiz-contest'); ?></h3>
                            <div id="tqc-winner-details-announcement-<?php echo esc_attr($quiz_id); ?>"></div>
                        </div>
                    <?php else: ?>
                        <div class="tqc-single-winner">
                            <div class="tqc-winner-reveal">
                                <div class="tqc-winner-crown">👑</div>
                                <h3 class="tqc-winner-name"><?php echo esc_html($winners[0]->full_name); ?></h3>
                                <div class="tqc-winner-celebration">
                                    <span>🎉</span>
                                    <span>🏆</span>
                                    <span>🎊</span>
                                </div>
                                <div class="tqc-winner-details">
                                    <p><strong><?php _e('Email:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($winners[0]->email); ?></p>
                                    <p><strong><?php _e('College/Company:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($winners[0]->college_company); ?></p>
                                    <p><strong><?php _e('City:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($winners[0]->city); ?></p>
                                    <p><strong><?php _e('Score:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($winners[0]->score); ?> <?php _e('points', 'timed-quiz-contest'); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="tqc-results-section">
                <h3><?php _e('📊 All Results', 'timed-quiz-contest'); ?></h3>
                <div class="tqc-results-table-container">
                    <table class="tqc-results-table">
                        <thead>
                            <tr>
                                <th><?php _e('Rank', 'timed-quiz-contest'); ?></th>
                                <th><?php _e('Name', 'timed-quiz-contest'); ?></th>
                                <th><?php _e('Email', 'timed-quiz-contest'); ?></th>
                                <th><?php _e('Score', 'timed-quiz-contest'); ?></th>
                                <th><?php _e('Correct Answers', 'timed-quiz-contest'); ?></th>
                                <th><?php _e('Time Taken', 'timed-quiz-contest'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            foreach ($results as $result):
                                $user = $database->get_user_by_id($result->user_id);
                                if (!$user) continue;
                            ?>
                                <tr>
                                    <td><?php echo esc_html($rank); ?></td>
                                    <td><?php echo esc_html($user->full_name); ?></td>
                                    <td><?php echo esc_html($user->email); ?></td>
                                    <td><?php echo esc_html($result->score); ?></td>
                                    <td><?php echo esc_html($result->correct_answers); ?>/<?php echo esc_html($result->total_questions); ?></td>
                                    <td><?php echo esc_html(gmdate('i:s', $result->time_taken)); ?></td>
                                </tr>
                            <?php
                                $rank++;
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
<?php
        $html = ob_get_clean();

        wp_send_json_success(array('html' => $html));
    }
}
