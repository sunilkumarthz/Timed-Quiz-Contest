<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$database = new TQC_Database();

// Check if we have any data
$has_quizzes = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tqc_quizzes") > 0;
?>

<div class="wrap">
    <h1><?php _e('Timed Quiz Contest Dashboard', 'timed-quiz-contest'); ?></h1>

    <?php if (!$has_quizzes): ?>
        <div class="card">
            <h2>🚀 Quick Start - Insert WordPress Sample Data</h2>
            <p>Get started quickly by inserting sample WordPress-focused quiz data including:</p>
            <ul>
                <li>✅ 5 WordPress-themed quizzes (Basics, Development, Community, Block Editor, Security)</li>
                <li>✅ 10 sample WordPress contributors with different scores</li>
                <li>✅ WordPress.org themed prizes and sponsor logos</li>
                <li>✅ Ready to test all features with relevant content</li>
            </ul>
            <form method="post" style="margin-top: 15px;">
                <?php wp_nonce_field('insert_dummy_data'); ?>
                <input type="submit" name="insert_dummy_data" class="button button-primary" value="Insert WordPress Sample Data">
            </form>
        </div>
    <?php endif; ?>

    <div class="tqc-dashboard-stats">
        <div class="tqc-stat-card">
            <h3><?php _e('Total Users', 'timed-quiz-contest'); ?></h3>
            <div class="tqc-stat-number"><?php echo esc_html($total_users); ?></div>
        </div>

        <div class="tqc-stat-card">
            <h3><?php _e('Total Quizzes', 'timed-quiz-contest'); ?></h3>
            <div class="tqc-stat-number"><?php echo esc_html($total_quizzes); ?></div>
        </div>

        <div class="tqc-stat-card">
            <h3><?php _e('Total Results', 'timed-quiz-contest'); ?></h3>
            <div class="tqc-stat-number"><?php echo esc_html($total_results); ?></div>
        </div>
    </div>

    <div class="tqc-dashboard-actions">
        <h2><?php _e('Quick Actions', 'timed-quiz-contest'); ?></h2>

        <div class="tqc-action-buttons">
            <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-primary">
                <?php _e('Manage Quizzes', 'timed-quiz-contest'); ?>
            </a>

            <a href="<?php echo admin_url('admin.php?page=tqc-results'); ?>" class="button button-secondary">
                <?php _e('View Results', 'timed-quiz-contest'); ?>
            </a>

            <a href="<?php echo admin_url('admin.php?page=tqc-questions'); ?>" class="button button-secondary">
                <?php _e('Manage Questions', 'timed-quiz-contest'); ?>
            </a>
        </div>
    </div>

    <?php if ($active_quiz): ?>
        <div class="tqc-active-quiz">
            <h2><?php _e('Active Quiz', 'timed-quiz-contest'); ?></h2>
            <div class="tqc-quiz-info">
                <h3><?php echo esc_html($active_quiz->title); ?></h3>
                <p><?php echo esc_html($active_quiz->description); ?></p>
                <p><strong><?php _e('Time Limit:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($active_quiz->time_limit); ?> <?php _e('minutes', 'timed-quiz-contest'); ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="tqc-no-active-quiz">
            <h2><?php _e('No Active Quiz', 'timed-quiz-contest'); ?></h2>
            <p><?php _e('Create a new quiz to get started.', 'timed-quiz-contest'); ?></p>
            <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-primary">
                <?php _e('Create Quiz', 'timed-quiz-contest'); ?>
            </a>
        </div>
    <?php endif; ?>

    <div class="tqc-shortcode-info">
        <h2><?php _e('How to Use', 'timed-quiz-contest'); ?></h2>
        <p><?php _e('Use the shortcodes below to display quizzes on any page or post:', 'timed-quiz-contest'); ?></p>

        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 15px 0;">
            <h3><?php _e('📋 Shortcode Examples:', 'timed-quiz-contest'); ?></h3>

            <div style="margin: 15px 0;">
                <strong><?php _e('Active Quiz (Default):', 'timed-quiz-contest'); ?></strong>
                <code style="display: block; padding: 10px; margin: 5px 0; border-radius: 4px; border: 1px solid #ddd;">[timed_quiz]</code>
                <small><?php _e('Displays the currently active quiz', 'timed-quiz-contest'); ?></small>
            </div>

            <div style="margin: 15px 0;">
                <strong><?php _e('Specific Quiz by ID:', 'timed-quiz-contest'); ?></strong>
                <code style="display: block; padding: 10px; margin: 5px 0; border-radius: 4px; border: 1px solid #ddd;">[timed_quiz id="1"]</code>
                <small><?php _e('Displays a specific quiz by its ID', 'timed-quiz-contest'); ?></small>
            </div>

            <div style="margin: 15px 0;">
                <strong><?php _e('Available Quiz IDs:', 'timed-quiz-contest'); ?></strong>
                <?php
                $quizzes = $database->get_quizzes();
                if (!empty($quizzes)):
                    echo '<div style="margin: 10px 0;">';
                    foreach ($quizzes as $quiz_item):
                        echo '<code style="display: inline-block; padding: 5px 10px; margin: 2px; border-radius: 3px; border: 1px solid #ddd;">ID ' . esc_html($quiz_item->id) . ': ' . esc_html($quiz_item->title) . '</code>';
                    endforeach;
                    echo '</div>';
                else:
                    echo '<p style="color: #666; font-style: italic;">' . __('No quizzes available yet.', 'timed-quiz-contest') . '</p>';
                endif;
                ?>
            </div>
        </div>

        <p><strong><?php _e('💡 Tip:', 'timed-quiz-contest'); ?></strong> <?php _e('You can find the shortcode for each quiz in the "Manage Quizzes" page. Click on any shortcode to copy it to your clipboard.', 'timed-quiz-contest'); ?></p>
    </div>

    <!-- Data Management Section -->
    <div class="card">
        <h2><?php _e('Data Management', 'timed-quiz-contest'); ?></h2>
        <p><?php _e('Use these options to manage your quiz data:', 'timed-quiz-contest'); ?></p>

        <div style="background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #0073aa;">
            <h4 style="margin-top: 0; color: #0073aa;">🎯 Tie Scenarios for Testing Spin the Wheel</h4>
            <p style="margin-bottom: 10px;">The "Recreate Sample Data with Tie Scenarios" button creates the following test scenarios:</p>
            <ul style="margin: 0; padding-left: 20px;">
                <li><strong>3-way tie for 1st place</strong> (Score: 95) - Alex Chen, Sarah Johnson, Michael Rodriguez</li>
                <li><strong>2-way tie for 2nd place</strong> (Score: 88) - Emily Davis, David Wilson</li>
                <li><strong>4-way tie for 3rd place</strong> (Score: 82) - Lisa Anderson, Robert Taylor, Jennifer Martinez, Christopher Garcia</li>
                <li><strong>2-way tie for 4th place</strong> (Score: 75) - Amanda Rodriguez, Maria Gonzalez</li>
            </ul>
            <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">These scenarios will trigger the spin the wheel tie-breaker feature when viewing quiz results.</p>
        </div>

        <div style="display: flex; gap: 15px; margin-top: 15px; flex-wrap: wrap;">
            <form method="post" style="display: inline;">
                <?php wp_nonce_field('insert_dummy_data'); ?>
                <input type="submit" name="insert_dummy_data" class="button button-secondary" value="📊 Insert Sample Data">
            </form>

            <form method="post" style="display: inline;">
                <?php wp_nonce_field('recreate_sample_data'); ?>
                <input type="submit" name="recreate_sample_data" class="button button-primary" value="🎯 Recreate Sample Data with Tie Scenarios"
                    title="Creates fresh sample data with multiple users having the same scores to test the spin the wheel tie-breaker feature">
            </form>

            <form method="post" style="display: inline;" onsubmit="return confirm('⚠️ This will delete ALL quiz data including users, quizzes, questions, and results. This action cannot be undone. Are you absolutely sure?')">
                <?php wp_nonce_field('reset_all_data'); ?>
                <input type="submit" name="reset_all_data" class="button button-link-delete" value="🗑️ Reset All Data">
            </form>
        </div>
    </div>
</div>

<style>
    .card {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
        max-width: 100% !important;
    }

    .button-link-delete {
        color: #a00 !important;
    }

    .button-link-delete:hover {
        color: #dc3232 !important;
    }
</style>
