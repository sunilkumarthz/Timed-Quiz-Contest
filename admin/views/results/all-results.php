<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get data from controller
$results = $controller->get_results();
$database = $controller->get_database();
?>

<div class="card">
    <h2><?php _e('All Quiz Results', 'timed-quiz-contest'); ?></h2>

    <?php if (!empty($results)): ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Quiz', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Participant', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Score', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Correct', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Skipped', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Time', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Date', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Actions', 'timed-quiz-contest'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $result):
                    $quiz = $database->get_quiz_by_id($result->quiz_id);
                    $user = $database->get_user_by_id($result->user_id);
                    if (!$quiz || !$user) continue;
                ?>
                    <tr>
                        <td><?php echo esc_html($quiz->title); ?></td>
                        <td><?php echo esc_html($user->full_name); ?></td>
                        <td><strong><?php echo esc_html($result->score); ?></strong></td>
                        <td><?php echo esc_html($result->correct_answers); ?>/<?php echo esc_html($result->total_questions); ?></td>
                        <td><?php echo esc_html($result->skipped_questions); ?></td>
                        <td><?php echo esc_html(floor($result->time_taken / 60)); ?>:<?php echo esc_html(str_pad($result->time_taken % 60, 2, '0', STR_PAD_LEFT)); ?></td>
                        <td><?php echo esc_html(date('M j, Y g:i A', strtotime($result->completed_date))); ?></td>
                        <td>
                            <a href="<?php echo admin_url('admin.php?page=tqc-results&result_id=' . $result->id); ?>" class="button button-small">
                                📊 <?php _e('View Report', 'timed-quiz-contest'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p><?php _e('No quiz results found.', 'timed-quiz-contest'); ?></p>
    <?php endif; ?>
</div>
