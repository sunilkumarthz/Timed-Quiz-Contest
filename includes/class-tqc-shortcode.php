<?php

/**
 * Shortcode handling class
 */
class TQC_Shortcode
{

    /**
     * Initialize shortcode
     */
    public function init()
    {
        add_shortcode('timed_quiz', array($this, 'render_quiz'));
        add_shortcode('quiz_results', array($this, 'render_quiz_results'));
        add_shortcode('quiz_results_announcement', array($this, 'render_quiz_results_announcement'));
    }

    /**
     * Render quiz shortcode
     */
    public function render_quiz($atts)
    {
        $atts = shortcode_atts(array(
            'id' => 0
        ), $atts, 'timed_quiz');

        $database = new TQC_Database();

        // Get quiz by ID if provided, otherwise get active quiz
        if (!empty($atts['id']) && intval($atts['id']) > 0) {
            $quiz = $database->get_quiz_by_id(intval($atts['id']));
            if (!$quiz) {
                return '<div class="tqc-error">' . __('Quiz not found.', 'timed-quiz-contest') . '</div>';
            }
        } else {
            $quiz = $database->get_active_quiz();
            if (!$quiz) {
                return '<div class="tqc-error">' . __('No active quiz found.', 'timed-quiz-contest') . '</div>';
            }
        }

        // Check if user is already registered for this specific quiz
        $cookie_name = 'tqc_user_email_' . $quiz->id;
        $user_email = isset($_COOKIE[$cookie_name]) ? sanitize_email($_COOKIE[$cookie_name]) : '';
        $user = null;

        if ($user_email) {
            $user = $database->get_user_by_email($user_email);
        }

        ob_start();

        if (!$user) {
            // Show registration form
            $this->render_registration_form($quiz);
        } else {
            // Check if user has already taken the quiz
            $existing_result = $this->check_existing_result($user->id, $quiz->id);

            if ($existing_result) {
                $this->render_completed_message($existing_result);
            } else {
                // Show quiz
                $this->render_quiz_interface($quiz, $user);
            }
        }

        return ob_get_clean();
    }

    /**
     * Render registration form
     */
    private function render_registration_form($quiz)
    {
?>
        <div class="tqc-container">
            <?php if ($quiz && !empty($quiz->logo_url)): ?>
                <div class="tqc-logo">
                    <img src="<?php echo esc_url($quiz->logo_url); ?>" alt="<?php echo esc_attr($quiz->title); ?> Logo">
                </div>
            <?php endif; ?>

            <div class="tqc-registration">
                <h2><?php echo esc_html($quiz->title); ?></h2>
                <?php if ($quiz->description): ?>
                    <p><?php echo esc_html($quiz->description); ?></p>
                <?php endif; ?>
                <p><?php _e('Please fill in your details to participate in the quiz contest.', 'timed-quiz-contest'); ?></p>

                <?php if ($quiz && !empty($quiz->prize_distribution)): ?>
                    <div class="tqc-prize-info">
                        <h3><?php _e('🏆 Prize Distribution Settings', 'timed-quiz-contest'); ?></h3>

                        <?php
                        // Display enhanced prize distribution with sponsor information
                        $prize_distribution = json_decode($quiz->prize_distribution, true);
                        $sponsors = array();
                        if (!empty($quiz->sponsor_data)) {
                            $sponsors = json_decode($quiz->sponsor_data, true);
                        }
                        ?>
                        <div class="tqc-prize-distribution">
                            <div class="tqc-prizes">
                                <?php
                                foreach ($prize_distribution as $category => $prize):

                                    if (!empty($prize['title'])):

                                ?>
                                        <div class="tqc-prize-category">
                                            <div class="tqc-prize-header">
                                                <h5><?php echo esc_html($prize['title']); ?></h5>

                                                <!-- Prize Image -->
                                                <?php if (!empty($prize['prize_image_url'])): ?>
                                                    <div class="tqc-prize-image">
                                                        <img src="<?php echo esc_url($prize['prize_image_url']); ?>" alt="<?php echo esc_attr($prize['prize']); ?>" class="tqc-prize-image-display">
                                                    </div>
                                                <?php endif; ?>


                                                <p class="tqc-prize-description"><?php echo esc_html($prize['prize']); ?></p>

                                                <!-- Multiple Sponsors -->
                                                <?php if (!empty($prize['sponsor_ids']) && is_array($prize['sponsor_ids'])): ?>
                                                    <div class="tqc-prize-sponsors">
                                                        <span class="tqc-sponsor-label"><?php _e('Sponsored by:', 'timed-quiz-contest'); ?></span>
                                                        <div class="tqc-sponsor-list">
                                                            <?php foreach ($prize['sponsor_ids'] as $sponsor_id): ?>
                                                                <?php if (isset($sponsors[$sponsor_id])): ?>
                                                                    <div class="tqc-prize-sponsor">
                                                                        <span class="tqc-sponsor-name"><?php echo esc_html($sponsors[$sponsor_id]['name']); ?></span>
                                                                        <?php if (!empty($sponsors[$sponsor_id]['logo_url'])): ?>
                                                                            <img src="<?php echo esc_url($sponsors[$sponsor_id]['logo_url']); ?>" alt="<?php echo esc_attr($sponsors[$sponsor_id]['name']); ?>" class="tqc-sponsor-logo-small">
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                        </div>
                                <?php
                                    endif;
                                endforeach;
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form id="tqc-registration-form" class="tqc-form">
                    <?php wp_nonce_field('tqc_registration', 'tqc_registration_nonce'); ?>
                    <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">

                    <div class="tqc-form-group">
                        <label for="full_name"><?php _e('Full Name *', 'timed-quiz-contest'); ?></label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>

                    <div class="tqc-form-group">
                        <label for="email"><?php _e('Email *', 'timed-quiz-contest'); ?></label>
                        <input type="email" id="email" name="email" required>
                    </div>

                    <div class="tqc-form-group">
                        <label for="phone"><?php _e('Phone Number *', 'timed-quiz-contest'); ?></label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>

                    <div class="tqc-form-group">
                        <label for="college_company"><?php _e('College/Company Name *', 'timed-quiz-contest'); ?></label>
                        <input type="text" id="college_company" name="college_company" required>
                    </div>

                    <div class="tqc-form-group">
                        <label for="city"><?php _e('City *', 'timed-quiz-contest'); ?></label>
                        <input type="text" id="city" name="city" required>
                    </div>

                    <button type="submit" class="tqc-btn tqc-btn-primary">
                        <?php _e('Register & Start Quiz', 'timed-quiz-contest'); ?>
                    </button>
                </form>

                <div id="tqc-registration-message" class="tqc-message" style="display: none;"></div>
            </div>
        </div>
    <?php
    }

    /**
     * Render quiz interface
     */
    private function render_quiz_interface($quiz, $user)
    {
        $database = new TQC_Database();
        $questions = $database->get_quiz_questions($quiz->id);

        if (empty($questions)) {
            echo '<div class="tqc-error">' . __('No questions found for this quiz.', 'timed-quiz-contest') . '</div>';
            return;
        }

        // Get quiz settings for skip functionality
        $skip_settings = $database->get_quiz_skip_settings($quiz->id);
        $single_question_mode = isset($quiz->single_question_mode) ? $quiz->single_question_mode : 0;
        $enable_skip = isset($quiz->enable_skip_questions) ? $quiz->enable_skip_questions : 0;
        $skip_negative_points = isset($quiz->skip_negative_points) ? $quiz->skip_negative_points : 0;
    ?>
        <div class="tqc-container">
            <?php if (!empty($quiz->logo_url)): ?>
                <div class="tqc-logo">
                    <img src="<?php echo esc_url($quiz->logo_url); ?>" alt="<?php echo esc_attr($quiz->title); ?> Logo">
                </div>
            <?php endif; ?>

            <div class="tqc-quiz-header">
                <h2><?php echo esc_html($quiz->title); ?></h2>
                <div class="tqc-timer">
                    <span><?php _e('Time Remaining:', 'timed-quiz-contest'); ?></span>
                    <span id="tqc-countdown" data-time-limit="<?php echo esc_attr($quiz->time_limit * 60); ?>">
                        <?php echo sprintf('%02d:%02d', $quiz->time_limit, 0); ?>
                    </span>
                </div>
            </div>

            <?php if ($single_question_mode): ?>
                <!-- Single Question Mode -->
                <div class="tqc-single-question-mode">
                    <div class="tqc-progress-bar">
                        <div class="tqc-progress-fill" style="width: 0%;"></div>
                        <span class="tqc-progress-text">Question <span id="tqc-current-question">1</span> of <?php echo count($questions); ?></span>
                    </div>

                    <form id="tqc-quiz-form" class="tqc-quiz-form" data-single-mode="1" data-auto-submit="1" data-enable-skip="<?php echo $enable_skip; ?>" data-skip-points="<?php echo $skip_negative_points; ?>">
                        <?php wp_nonce_field('tqc_quiz_submission', 'tqc_quiz_nonce'); ?>
                        <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">
                        <input type="hidden" name="user_id" value="<?php echo esc_attr($user->id); ?>">
                        <input type="hidden" name="single_question_mode" value="1">
                        <input type="hidden" name="enable_skip" value="<?php echo $enable_skip; ?>">
                        <input type="hidden" name="skip_negative_points" value="<?php echo $skip_negative_points; ?>">

                        <?php foreach ($questions as $index => $question): ?>
                            <div class="tqc-question-slide" data-question="<?php echo esc_attr($index + 1); ?>" data-question-id="<?php echo esc_attr($question->id); ?>" style="display: <?php echo $index === 0 ? 'block' : 'none'; ?>;">
                                <div class="tqc-question-content">
                                    <h3 class="tqc-question-title"><?php echo esc_html($question->question_title); ?></h3>

                                    <div class="tqc-options">
                                        <label class="tqc-option">
                                            <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="1">
                                            <span><?php echo esc_html($question->option_1); ?></span>
                                        </label>

                                        <label class="tqc-option">
                                            <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="2">
                                            <span><?php echo esc_html($question->option_2); ?></span>
                                        </label>

                                        <label class="tqc-option">
                                            <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="3">
                                            <span><?php echo esc_html($question->option_3); ?></span>
                                        </label>

                                        <label class="tqc-option">
                                            <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="4">
                                            <span><?php echo esc_html($question->option_4); ?></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="tqc-question-navigation">
                                    <?php if ($enable_skip): ?>
                                        <button type="button" class="tqc-btn tqc-btn-skip" data-question="<?php echo esc_attr($index + 1); ?>">
                                            <?php _e('Skip Question', 'timed-quiz-contest'); ?>
                                            <?php if ($skip_negative_points > 0): ?>
                                                <span class="tqc-skip-penalty">(-<?php echo $skip_negative_points; ?> points)</span>
                                            <?php endif; ?>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($index < count($questions) - 1): ?>
                                        <button type="button" class="tqc-btn tqc-btn-next" data-question="<?php echo esc_attr($index + 1); ?>">
                                            <?php _e('Next Question', 'timed-quiz-contest'); ?>
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="tqc-btn tqc-btn-primary" id="tqc-submit-quiz">
                                            <?php _e('Submit Quiz', 'timed-quiz-contest'); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </form>
                </div>
            <?php else: ?>
                <!-- Traditional All Questions Mode -->
                <form id="tqc-quiz-form" class="tqc-quiz-form" data-single-mode="0">
                    <?php wp_nonce_field('tqc_quiz_submission', 'tqc_quiz_nonce'); ?>
                    <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">
                    <input type="hidden" name="user_id" value="<?php echo esc_attr($user->id); ?>">

                    <?php foreach ($questions as $index => $question): ?>
                        <div class="tqc-question" data-question="<?php echo esc_attr($index + 1); ?>">
                            <h3><?php echo esc_html($question->question_title); ?></h3>

                            <div class="tqc-options">
                                <label class="tqc-option">
                                    <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="1">
                                    <span><?php echo esc_html($question->option_1); ?></span>
                                </label>

                                <label class="tqc-option">
                                    <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="2">
                                    <span><?php echo esc_html($question->option_2); ?></span>
                                </label>

                                <label class="tqc-option">
                                    <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="3">
                                    <span><?php echo esc_html($question->option_3); ?></span>
                                </label>

                                <label class="tqc-option">
                                    <input type="radio" name="question_<?php echo esc_attr($question->id); ?>" value="4">
                                    <span><?php echo esc_html($question->option_4); ?></span>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="tqc-quiz-actions">
                        <button type="submit" class="tqc-btn tqc-btn-primary" id="tqc-submit-quiz">
                            <?php _e('Submit Quiz', 'timed-quiz-contest'); ?>
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <div id="tqc-calculating" class="tqc-calculating" style="display: none;">
                <div class="tqc-spinner"></div>
                <p><?php _e('Calculating Score...', 'timed-quiz-contest'); ?></p>
            </div>

            <div id="tqc-result" class="tqc-result" style="display: none;"></div>

            <?php
            // Display sponsors with names and logos
            if (!empty($quiz->sponsor_data)):
                $sponsors = json_decode($quiz->sponsor_data, true);
                if (!empty($sponsors)):
            ?>
                    <div class="tqc-sponsor-logos">
                        <h3><?php _e('Sponsored by:', 'timed-quiz-contest'); ?></h3>
                        <div class="tqc-sponsor-grid">
                            <?php foreach ($sponsors as $sponsor): ?>
                                <?php if (!empty($sponsor['name'])): ?>
                                    <div class="tqc-sponsor-logo">
                                        <?php if (!empty($sponsor['logo_url'])): ?>
                                            <img src="<?php echo esc_url($sponsor['logo_url']); ?>" alt="<?php echo esc_attr($sponsor['name']); ?> Logo" title="<?php echo esc_attr($sponsor['name']); ?>">
                                        <?php endif; ?>
                                        <span class="tqc-sponsor-name"><?php echo esc_html($sponsor['name']); ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
            <?php
                endif;
            endif;
            ?>
        </div>
    <?php
    }

    /**
     * Render completed message
     */
    private function render_completed_message($result)
    {
        $database = new TQC_Database();
        $quiz = $database->get_quiz_by_id($result->quiz_id);
        $winners = $database->get_quiz_winners($result->quiz_id);
        $is_quiz_completed = $database->is_quiz_completed($result->quiz_id);
    ?>
        <div class="tqc-container">
            <div class="tqc-completed">
                <h2><?php _e('Quiz Completed', 'timed-quiz-contest'); ?></h2>
                <p><?php _e('You have completed this quiz.', 'timed-quiz-contest'); ?></p>

                <div class="tqc-score-summary">
                    <h3><?php _e('Your Score:', 'timed-quiz-contest'); ?></h3>
                    <div class="tqc-score">
                        <span class="tqc-score-value"><?php echo esc_html($result->score); ?></span>
                        <span class="tqc-score-label"><?php _e('points', 'timed-quiz-contest'); ?></span>
                    </div>
                    <p><?php printf(__('Correct answers: %d out of %d', 'timed-quiz-contest'), $result->correct_answers, $result->total_questions); ?></p>
                    <p><?php printf(__('Time taken: %d minutes %d seconds', 'timed-quiz-contest'), floor($result->time_taken / 60), $result->time_taken % 60); ?></p>
                </div>

                <?php if ($is_quiz_completed && !empty($winners)): ?>
                    <div class="tqc-winner-section" style="display: none !important;">
                        <h3><?php _e('🏆 Winner Selection', 'timed-quiz-contest'); ?></h3>
                        <?php if (count($winners) > 1): ?>
                            <p><?php printf(__('There are %d participants with the same top score of %d points!', 'timed-quiz-contest'), count($winners), $winners[0]->score); ?></p>
                            <p><?php _e('Click the button below to spin the wheel and select the winner:', 'timed-quiz-contest'); ?></p>

                            <button id="tqc-spin-wheel" class="tqc-btn tqc-btn-primary">
                                <?php _e('🎯 Spin the Wheel', 'timed-quiz-contest'); ?>
                            </button>

                            <div id="tqc-wheel-container" class="tqc-wheel-container" style="display: none;">
                                <div id="tqc-wheel" class="tqc-wheel">
                                    <?php foreach ($winners as $winner): ?>
                                        <div class="tqc-wheel-segment" data-winner="<?php echo esc_attr($winner->id); ?>">
                                            <?php echo esc_html($winner->full_name); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div id="tqc-wheel-pointer"></div>
                            </div>

                            <div id="tqc-winner-result" class="tqc-winner-result" style="display: none;">
                                <h3><?php _e('🎉 Winner Selected!', 'timed-quiz-contest'); ?></h3>
                                <div id="tqc-winner-details"></div>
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
            </div>
        </div>
    <?php
    }

    /**
     * Check if user has already taken the quiz
     */
    private function check_existing_result($user_id, $quiz_id)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'tqc_results';

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d AND quiz_id = %d",
            $user_id,
            $quiz_id
        ));
    }

    /**
     * Render quiz results shortcode
     */
    public function render_quiz_results($atts)
    {
        $atts = shortcode_atts(array(
            'id' => 0
        ), $atts, 'quiz_results');

        $database = new TQC_Database();

        // Get quiz by ID if provided, otherwise get active quiz
        if (!empty($atts['id']) && intval($atts['id']) > 0) {
            $quiz = $database->get_quiz_by_id(intval($atts['id']));
            if (!$quiz) {
                return '<div class="tqc-error">' . __('Quiz not found.', 'timed-quiz-contest') . '</div>';
            }
        } else {
            $quiz = $database->get_active_quiz();
            if (!$quiz) {
                return '<div class="tqc-error">' . __('No active quiz found.', 'timed-quiz-contest') . '</div>';
            }
        }

        // Check if quiz is completed
        $is_quiz_completed = $database->is_quiz_completed($quiz->id);
        if (!$is_quiz_completed) {
            return '<div class="tqc-info">' . __('Quiz is not yet completed. Please wait for results.', 'timed-quiz-contest') . '</div>';
        }

        // Get quiz results
        $results = $database->get_quiz_results($quiz->id);
        if (empty($results)) {
            return '<div class="tqc-info">' . __('No results found for this quiz.', 'timed-quiz-contest') . '</div>';
        }

        // Get winners
        $winners = $database->get_quiz_winners($quiz->id);

        ob_start();
    ?>
        <div class="tqc-container">
            <div class="tqc-results-header">
                <h2><?php echo esc_html($quiz->title); ?> - <?php _e('Results', 'timed-quiz-contest'); ?></h2>
                <?php if ($quiz->description): ?>
                    <p><?php echo esc_html($quiz->description); ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($winners)): ?>
                <div class="tqc-winners-section">
                    <h3><?php _e('🏆 Quiz Winners', 'timed-quiz-contest'); ?></h3>
                    <?php if (count($winners) > 1): ?>
                        <p><?php printf(__('There are %d participants with the same top score of %d points!', 'timed-quiz-contest'), count($winners), $winners[0]->score); ?></p>
                        <p><?php _e('Click the button below to spin the wheel and select the winner:', 'timed-quiz-contest'); ?></p>

                        <button id="tqc-spin-wheel-results" class="tqc-btn tqc-btn-primary" data-quiz-id="<?php echo esc_attr($quiz->id); ?>">
                            <?php _e('🎯 Spin the Wheel', 'timed-quiz-contest'); ?>
                        </button>

                        <button class="tqc-tie-break-button tqc-btn tqc-btn-secondary" data-quiz-id="<?php echo esc_attr($quiz->id); ?>" data-score="<?php echo esc_attr($winners[0]->score); ?>">
                            <?php _e('_resolve Tie with Countdown', 'timed-quiz-contest'); ?>
                        </button>

                        <div id="tqc-wheel-container-results" class="tqc-wheel-container" style="display: none;">
                            <div id="tqc-wheel-results" class="tqc-wheel">
                                <?php foreach ($winners as $winner): ?>
                                    <div class="tqc-wheel-segment" data-winner="<?php echo esc_attr($winner->id); ?>">
                                        <?php echo esc_html($winner->full_name); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div id="tqc-wheel-pointer-results"></div>
                        </div>

                        <div id="tqc-winner-result-results" class="tqc-winner-result" style="display: none;">
                            <h3><?php _e('🎉 Winner Selected!', 'timed-quiz-contest'); ?></h3>
                            <div id="tqc-winner-details-results"></div>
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

            <?php
            // Display sponsors with names and logos
            if (!empty($quiz->sponsor_data)):
                $sponsors = json_decode($quiz->sponsor_data, true);
                if (!empty($sponsors)):
            ?>
                    <div class="tqc-sponsor-logos">
                        <h3><?php _e('Sponsored by:', 'timed-quiz-contest'); ?></h3>
                        <div class="tqc-sponsor-grid">
                            <?php foreach ($sponsors as $sponsor): ?>
                                <?php if (!empty($sponsor['name'])): ?>
                                    <div class="tqc-sponsor-logo">
                                        <?php if (!empty($sponsor['logo_url'])): ?>
                                            <img src="<?php echo esc_url($sponsor['logo_url']); ?>" alt="<?php echo esc_attr($sponsor['name']); ?> Logo" title="<?php echo esc_attr($sponsor['name']); ?>">
                                        <?php endif; ?>
                                        <span class="tqc-sponsor-name"><?php echo esc_html($sponsor['name']); ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
            <?php
                endif;
            endif;
            ?>
        </div>
    <?php
        return ob_get_clean();
    }

    /**
     * Render quiz results announcement shortcode
     */
    public function render_quiz_results_announcement($atts)
    {
        $atts = shortcode_atts(array(
            'id' => 0
        ), $atts, 'quiz_results_announcement');

        $database = new TQC_Database();

        // Get quiz by ID if provided, otherwise get active quiz
        if (!empty($atts['id']) && intval($atts['id']) > 0) {
            $quiz = $database->get_quiz_by_id(intval($atts['id']));
            if (!$quiz) {
                return '<div class="tqc-error">' . __('Quiz not found.', 'timed-quiz-contest') . '</div>';
            }
        } else {
            $quiz = $database->get_active_quiz();
            if (!$quiz) {
                return '<div class="tqc-error">' . __('No active quiz found.', 'timed-quiz-contest') . '</div>';
            }
        }

        // Check if quiz is completed
        $is_quiz_completed = $database->is_quiz_completed($quiz->id);
        if (!$is_quiz_completed) {
            return '<div class="tqc-info">' . __('Quiz is not yet completed. Please wait for results.', 'timed-quiz-contest') . '</div>';
        }

        ob_start();
    ?>
        <div class="tqc-container">
            <div class="tqc-results-announcement-header">
                <h2><?php echo esc_html($quiz->title); ?> - <?php _e('Results Announcement', 'timed-quiz-contest'); ?></h2>
                <?php if ($quiz->description): ?>
                    <p><?php echo esc_html($quiz->description); ?></p>
                <?php endif; ?>

                <div class="tqc-results-announcement-content" id="tqc-results-announcement-content-<?php echo esc_attr($quiz->id); ?>">
                    <div class="tqc-spinner"></div>
                    <p><?php _e('Loading results...', 'timed-quiz-contest'); ?></p>
                </div>

                <button class="tqc-btn tqc-btn-primary tqc-load-results-button" data-quiz-id="<?php echo esc_attr($quiz->id); ?>">
                    <?php _e('Show Results', 'timed-quiz-contest'); ?>
                </button>
            </div>
        </div>
<?php
        return ob_get_clean();
    }
}
