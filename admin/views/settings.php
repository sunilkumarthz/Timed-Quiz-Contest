<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Timed Quiz Contest Settings', 'timed-quiz-contest'); ?></h1>

    <form method="post" action="options.php">
        <?php settings_fields('tqc_settings'); ?>
        <?php do_settings_sections('tqc_settings'); ?>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="tqc_default_time_limit"><?php _e('Default Time Limit', 'timed-quiz-contest'); ?></label>
                </th>
                <td>
                    <select id="tqc_default_time_limit" name="tqc_default_time_limit">
                        <option value="1" <?php selected(get_option('tqc_default_time_limit', 10), 1); ?>>
                            1 <?php _e('minute', 'timed-quiz-contest'); ?>
                        </option>
                        <option value="2" <?php selected(get_option('tqc_default_time_limit', 10), 2); ?>>
                            2 <?php _e('minutes', 'timed-quiz-contest'); ?>
                        </option>
                        <option value="5" <?php selected(get_option('tqc_default_time_limit', 10), 5); ?>>
                            5 <?php _e('minutes', 'timed-quiz-contest'); ?>
                        </option>
                        <option value="10" <?php selected(get_option('tqc_default_time_limit', 10), 10); ?>>
                            10 <?php _e('minutes', 'timed-quiz-contest'); ?>
                        </option>
                        <option value="custom" <?php selected(get_option('tqc_default_time_limit', 10), 'custom'); ?>>
                            <?php _e('Custom', 'timed-quiz-contest'); ?>
                        </option>
                    </select>
                    <p class="description"><?php _e('Default time limit for new quizzes.', 'timed-quiz-contest'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="tqc_show_timer"><?php _e('Show Timer', 'timed-quiz-contest'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="tqc_show_timer" name="tqc_show_timer" value="1" <?php checked(get_option('tqc_show_timer', 1), 1); ?>>
                    <label for="tqc_show_timer"><?php _e('Display countdown timer during quiz', 'timed-quiz-contest'); ?></label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="tqc_auto_submit"><?php _e('Auto Submit', 'timed-quiz-contest'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="tqc_auto_submit" name="tqc_auto_submit" value="1" <?php checked(get_option('tqc_auto_submit', 1), 1); ?>>
                    <label for="tqc_auto_submit"><?php _e('Automatically submit quiz when time expires', 'timed-quiz-contest'); ?></label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="tqc_allow_retake"><?php _e('Allow Retake', 'timed-quiz-contest'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="tqc_allow_retake" name="tqc_allow_retake" value="1" <?php checked(get_option('tqc_allow_retake', 0), 1); ?>>
                    <label for="tqc_allow_retake"><?php _e('Allow users to retake the quiz', 'timed-quiz-contest'); ?></label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="tqc_email_notifications"><?php _e('Email Notifications', 'timed-quiz-contest'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="tqc_email_notifications" name="tqc_email_notifications" value="1" <?php checked(get_option('tqc_email_notifications', 0), 1); ?>>
                    <label for="tqc_email_notifications"><?php _e('Send email notifications for new registrations', 'timed-quiz-contest'); ?></label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="tqc_admin_email"><?php _e('Admin Email', 'timed-quiz-contest'); ?></label>
                </th>
                <td>
                    <input type="email" id="tqc_admin_email" name="tqc_admin_email" value="<?php echo esc_attr(get_option('tqc_admin_email', get_option('admin_email'))); ?>" class="regular-text">
                    <p class="description"><?php _e('Email address for notifications (defaults to site admin email).', 'timed-quiz-contest'); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php _e('Shortcode Usage', 'timed-quiz-contest'); ?></h2>
        <p><?php _e('Use the following shortcodes to display quizzes on any page or post:', 'timed-quiz-contest'); ?></p>

        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 15px 0;">
            <h3><?php _e('📋 Shortcode Examples:', 'timed-quiz-contest'); ?></h3>

            <div style="margin: 15px 0;">
                <strong><?php _e('Active Quiz (Default):', 'timed-quiz-contest'); ?></strong>
                <code style="display: block; background: #fff; padding: 10px; margin: 5px 0; border-radius: 4px; border: 1px solid #ddd;">[timed_quiz]</code>
                <small><?php _e('Displays the currently active quiz', 'timed-quiz-contest'); ?></small>
            </div>

            <div style="margin: 15px 0;">
                <strong><?php _e('Specific Quiz by ID:', 'timed-quiz-contest'); ?></strong>
                <code style="display: block; background: #fff; padding: 10px; margin: 5px 0; border-radius: 4px; border: 1px solid #ddd;">[timed_quiz id="1"]</code>
                <small><?php _e('Displays a specific quiz by its ID', 'timed-quiz-contest'); ?></small>
            </div>
        </div>

        <p><strong><?php _e('💡 Tip:', 'timed-quiz-contest'); ?></strong> <?php _e('You can find the shortcode for each quiz in the "Manage Quizzes" page. Click on any shortcode to copy it to your clipboard.', 'timed-quiz-contest'); ?></p>

        <h2><?php _e('Database Information', 'timed-quiz-contest'); ?></h2>
        <p><?php _e('Plugin version:', 'timed-quiz-contest'); ?> <strong><?php echo esc_html(TQC_PLUGIN_VERSION); ?></strong></p>
        <p><?php _e('Database version:', 'timed-quiz-contest'); ?> <strong><?php echo esc_html(get_option('tqc_db_version', '1.0')); ?></strong></p>

        <p class="submit">
            <input type="submit" name="submit" id="submit" class="button button-primary" value="<?php _e('Save Settings', 'timed-quiz-contest'); ?>">
        </p>
    </form>

    <div class="tqc-danger-zone">
        <h2><?php _e('Danger Zone', 'timed-quiz-contest'); ?></h2>
        <p><?php _e('These actions cannot be undone:', 'timed-quiz-contest'); ?></p>

        <div style="display: flex; gap: 15px; margin-top: 15px;">
            <form method="post" action="" onsubmit="return confirm('<?php _e('Are you sure you want to reset all data? This action cannot be undone.', 'timed-quiz-contest'); ?>')">
                <?php wp_nonce_field('reset_all_data', 'tqc_reset_nonce'); ?>
                <input type="hidden" name="tqc_action" value="reset_data">
                <button type="submit" class="button button-secondary">
                    <?php _e('Reset All Data', 'timed-quiz-contest'); ?>
                </button>
            </form>

            <form method="post" action="">
                <?php wp_nonce_field('insert_dummy_data'); ?>
                <input type="submit" name="insert_dummy_data" class="button button-primary" value="📊 Insert Sample Data">
            </form>
        </div>
    </div>
</div>
