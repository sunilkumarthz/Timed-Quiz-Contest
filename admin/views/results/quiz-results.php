<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get data from controller
$results = $controller->get_results();
$prize_distribution = $controller->get_prize_distribution();
$database = $controller->get_database();
?>

<div class="card">
    <h2><?php _e('Quiz Results', 'timed-quiz-contest'); ?></h2>

    <?php if (!empty($results)): ?>
        <!-- Export Options -->
        <div class="tqc-export-section">
            <h3><?php _e('Export Results', 'timed-quiz-contest'); ?></h3>
            <p><?php _e('Download the quiz results in your preferred format:', 'timed-quiz-contest'); ?></p>
            <div class="tqc-export-buttons">
                <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $controller->get_quiz_id() . '&action=export_pdf'); ?>" class="button button-primary">
                    📄 <?php _e('Export as PDF', 'timed-quiz-contest'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $controller->get_quiz_id() . '&action=export_csv'); ?>" class="button button-secondary">
                    📊 <?php _e('Export as CSV', 'timed-quiz-contest'); ?>
                </a>
            </div>
        </div>

        <!-- Prize Distribution Display -->
        <?php
        $controller = $controller; // Ensure $controller is available in included file
        include_once plugin_dir_path(__FILE__) . 'prize-distribution.php';
        ?>

        <!-- Results Table -->
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e('Rank', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Name', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Email', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Score', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Correct', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Skipped', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Negative Points', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Time', 'timed-quiz-contest'); ?></th>
                    <th><?php _e('Actions', 'timed-quiz-contest'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $rank = 1;
                $current_score = null;
                $tie_groups = array();

                // First pass: group results by score
                foreach ($results as $result) {
                    $score = $result->score;
                    if (!isset($tie_groups[$score])) {
                        $tie_groups[$score] = array();
                    }
                    $tie_groups[$score][] = $result;
                }

                // Second pass: display results with proper ranking
                foreach ($results as $result):
                    $user = $database->get_user_by_id($result->user_id);
                    if (!$user) continue;
                ?>
                    <tr class="<?php echo $rank <= 3 ? 'tqc-winner-row tqc-rank-' . $rank : ''; ?>">
                        <td class="tqc-rank">
                            <?php if ($rank <= 3): ?>
                                <span class="tqc-rank-badge tqc-rank-<?php echo $rank; ?>"><?php echo $rank; ?></span>
                            <?php else: ?>
                                <?php echo $rank; ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($user->full_name); ?></td>
                        <td><?php echo esc_html($user->email); ?></td>
                        <td><strong><?php echo esc_html($result->score); ?></strong></td>
                        <td><?php echo esc_html($result->correct_answers); ?>/<?php echo esc_html($result->total_questions); ?></td>
                        <td><?php echo esc_html($result->skipped_questions); ?></td>
                        <td>-<?php echo esc_html($result->negative_points); ?></td>
                        <td><?php echo esc_html(floor($result->time_taken / 60)); ?>:<?php echo esc_html(str_pad($result->time_taken % 60, 2, '0', STR_PAD_LEFT)); ?></td>
                        <td>
                            <a href="<?php echo admin_url('admin.php?page=tqc-results&result_id=' . $result->id); ?>" class="button button-small">
                                📊 <?php _e('View Report', 'timed-quiz-contest'); ?>
                            </a>
                            <a href="<?php echo admin_url('admin.php?page=tqc-results&action=export_result_pdf&result_id=' . $result->id); ?>" class="button button-small button-secondary">
                                📄 <?php _e('Export PDF', 'timed-quiz-contest'); ?>
                            </a>
                        </td>
                    </tr>
                <?php
                    $rank++;
                endforeach;
                ?>
            </tbody>
        </table>

        <!-- Tie Scenarios -->
        <?php if (!empty($tie_groups)): ?>
            <?php
            $controller = $controller; // Ensure $controller is available in included file
            include_once plugin_dir_path(__FILE__) . 'tie-scenarios.php';
            ?>
        <?php endif; ?>

        <!-- Winner Announcement -->
        <div class="tqc-winner-section">
            <h3>🏆 <?php _e('Announce Winners', 'timed-quiz-contest'); ?></h3>
            <button class="button button-primary" id="announce-winners">
                📢 <?php _e('Announce Results', 'timed-quiz-contest'); ?>
            </button>
        </div>

    <?php else: ?>
        <p><?php _e('No results found for this quiz.', 'timed-quiz-contest'); ?></p>
    <?php endif; ?>
</div>
