<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get data from controller
$detailed_answers = $controller->get_detailed_answers();
$quiz_id = $controller->get_quiz_id();

// Process data for display
$user_info = null;
$result_info = null;
$total_questions = count($detailed_answers);
$correct_answers = 0;
$skipped_questions = 0;
$total_time = 0;

foreach ($detailed_answers as $answer) {
    if (!$user_info) {
        $user_info = array(
            'full_name' => $answer->full_name,
            'email' => $answer->email,
            'college_company' => $answer->college_company
        );
    }
    if (!$result_info) {
        $result_info = array(
            'score' => $answer->score,
            'total_questions' => $answer->total_questions,
            'correct_answers' => $answer->correct_answers,
            'skipped_questions' => $answer->skipped_questions,
            'negative_points' => $answer->negative_points,
            'time_taken' => $answer->time_taken
        );
    }

    if ($answer->is_correct) $correct_answers++;
    if ($answer->is_skipped) $skipped_questions++;
    $total_time += $answer->time_spent;
}
?>

<div class="card">
    <h2><?php _e('Detailed Quiz Report', 'timed-quiz-contest'); ?></h2>

    <!-- User Information -->
    <div class="tqc-user-info">
        <h3><?php _e('Participant Information', 'timed-quiz-contest'); ?></h3>
        <table class="form-table">
            <tr>
                <th><?php _e('Name:', 'timed-quiz-contest'); ?></th>
                <td><?php echo esc_html($user_info['full_name']); ?></td>
            </tr>
            <tr>
                <th><?php _e('Email:', 'timed-quiz-contest'); ?></th>
                <td><?php echo esc_html($user_info['email']); ?></td>
            </tr>
            <tr>
                <th><?php _e('College/Company:', 'timed-quiz-contest'); ?></th>
                <td><?php echo esc_html($user_info['college_company']); ?></td>
            </tr>
        </table>
    </div>

    <!-- Quiz Summary -->
    <div class="tqc-quiz-summary">
        <h3><?php _e('Quiz Summary', 'timed-quiz-contest'); ?></h3>
        <div class="tqc-summary-stats">
            <div class="tqc-stat">
                <span class="tqc-stat-label"><?php _e('Final Score:', 'timed-quiz-contest'); ?></span>
                <span class="tqc-stat-value"><?php echo esc_html($result_info['score']); ?></span>
            </div>
            <div class="tqc-stat">
                <span class="tqc-stat-label"><?php _e('Correct Answers:', 'timed-quiz-contest'); ?></span>
                <span class="tqc-stat-value"><?php echo esc_html($result_info['correct_answers']); ?>/<?php echo esc_html($result_info['total_questions']); ?></span>
            </div>
            <div class="tqc-stat">
                <span class="tqc-stat-label"><?php _e('Skipped Questions:', 'timed-quiz-contest'); ?></span>
                <span class="tqc-stat-value"><?php echo esc_html($result_info['skipped_questions']); ?></span>
            </div>
            <div class="tqc-stat">
                <span class="tqc-stat-label"><?php _e('Negative Points:', 'timed-quiz-contest'); ?></span>
                <span class="tqc-stat-value">-<?php echo esc_html($result_info['negative_points']); ?></span>
            </div>
            <div class="tqc-stat">
                <span class="tqc-stat-label"><?php _e('Total Time:', 'timed-quiz-contest'); ?></span>
                <span class="tqc-stat-value"><?php echo esc_html(floor($result_info['time_taken'] / 60)); ?>:<?php echo esc_html(str_pad($result_info['time_taken'] % 60, 2, '0', STR_PAD_LEFT)); ?></span>
            </div>
        </div>
    </div>

    <!-- Detailed Answers -->
    <div class="tqc-detailed-answers">
        <h3><?php _e('Question-by-Question Analysis', 'timed-quiz-contest'); ?></h3>

        <?php foreach ($detailed_answers as $index => $answer): ?>
            <div class="tqc-question-report <?php echo $answer->is_correct ? 'correct' : ($answer->is_skipped ? 'skipped' : 'incorrect'); ?>">
                <div class="tqc-question-header">
                    <h4><?php _e('Question', 'timed-quiz-contest'); ?> <?php echo $index + 1; ?></h4>
                    <div class="tqc-question-status">
                        <?php if ($answer->is_correct): ?>
                            <span class="tqc-status-correct">✅ <?php _e('Correct', 'timed-quiz-contest'); ?></span>
                        <?php elseif ($answer->is_skipped): ?>
                            <span class="tqc-status-skipped">⏭️ <?php _e('Skipped', 'timed-quiz-contest'); ?></span>
                        <?php else: ?>
                            <span class="tqc-status-incorrect">❌ <?php _e('Incorrect', 'timed-quiz-contest'); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tqc-question-content">
                    <p class="tqc-question-text"><?php echo esc_html($answer->question_title); ?></p>

                    <div class="tqc-options-list">
                        <?php
                        $options = array(
                            '1' => $answer->option_1,
                            '2' => $answer->option_2,
                            '3' => $answer->option_3,
                            '4' => $answer->option_4
                        );
                        foreach ($options as $key => $option):
                            $is_correct = ($key == $answer->correct_answer);
                            $is_selected = ($key == $answer->user_answer);
                            $class = '';
                            if ($is_correct) $class .= ' correct-answer';
                            if ($is_selected) $class .= ' selected-answer';
                            if ($is_selected && !$is_correct) $class .= ' wrong-answer';
                        ?>
                            <div class="tqc-option-item<?php echo $class; ?>">
                                <span class="tqc-option-label"><?php echo esc_html($key); ?>.</span>
                                <span class="tqc-option-text"><?php echo esc_html($option); ?></span>
                                <?php if ($is_correct): ?>
                                    <span class="tqc-option-indicator">✓</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="tqc-question-stats">
                    <div class="tqc-stat-item">
                        <span class="tqc-stat-label"><?php _e('Time Spent:', 'timed-quiz-contest'); ?></span>
                        <span class="tqc-stat-value"><?php echo esc_html(floor($answer->time_spent / 1000)); ?>s</span>
                    </div>
                    <div class="tqc-stat-item">
                        <span class="tqc-stat-label"><?php _e('Points:', 'timed-quiz-contest'); ?></span>
                        <span class="tqc-stat-value">
                            <?php if ($answer->points_earned > 0): ?>
                                +<?php echo esc_html($answer->points_earned); ?>
                            <?php elseif ($answer->points_lost > 0): ?>
                                -<?php echo esc_html($answer->points_lost); ?>
                            <?php else: ?>
                                0
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Action Buttons -->
    <div class="tqc-print-section">
        <button type="button" class="button button-primary" onclick="window.print();">
            🖨️ <?php _e('Print Report', 'timed-quiz-contest'); ?>
        </button>
        <a href="<?php echo admin_url('admin.php?page=tqc-results&action=export_result_pdf&result_id=' . $detailed_answers[0]->result_id); ?>" class="button button-secondary">
            📄 <?php _e('Export PDF', 'timed-quiz-contest'); ?>
        </a>
        <a href="<?php echo admin_url('admin.php?page=tqc-results' . ($quiz_id ? '&quiz_id=' . $quiz_id : '')); ?>" class="button button-secondary">
            ← <?php _e('Back to Results', 'timed-quiz-contest'); ?>
        </a>
    </div>
</div>
