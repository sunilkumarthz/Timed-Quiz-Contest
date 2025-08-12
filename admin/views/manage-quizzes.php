<?php

/**
 * Manage Quizzes View
 *
 * @package Timed_Quiz_Contest
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Handle dummy data insertion
if (isset($_POST['insert_dummy_data']) && wp_verify_nonce($_POST['_wpnonce'], 'insert_dummy_data')) {
    if (current_user_can('manage_options')) {
        $database = new TQC_Database();
        $result = $database->insert_dummy_data();

        if ($result) {
            echo '<div class="notice notice-success"><p>✅ Dummy data inserted successfully! You now have a sample quiz with questions and user results.</p></div>';
        } else {
            echo '<div class="notice notice-warning"><p>⚠️ Dummy data already exists or could not be inserted.</p></div>';
        }
    }
}

// Check if we have any quizzes
$quizzes = $database->get_quizzes();
$has_quizzes = !empty($quizzes);
?>

<div class="wrap">
    <h1><?php _e('Manage Quizzes', 'timed-quiz-contest'); ?></h1>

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

    <!-- Create New Quiz Section -->
    <div class="card">
        <h2><?php _e('Create New Quiz', 'timed-quiz-contest'); ?></h2>
        <form method="post" action="">
            <?php wp_nonce_field('create_quiz'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="quiz_title"><?php _e('Quiz Title', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="quiz_title" name="quiz_title" class="regular-text" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="quiz_description"><?php _e('Description', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <textarea id="quiz_description" name="quiz_description" rows="3" class="large-text"></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="time_limit"><?php _e('Time Limit (minutes)', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <select id="time_limit" name="time_limit" required>
                            <option value="1">1 minute</option>
                            <option value="2">2 minutes</option>
                            <option value="5">5 minutes</option>
                            <option value="10" selected>10 minutes</option>
                            <option value="custom">Custom</option>
                        </select>
                        <div id="custom_time_limit" style="display: none; margin-top: 10px;">
                            <input type="number" name="custom_time_limit" min="1" max="120" placeholder="Enter custom time in minutes" class="regular-text">
                            <p class="description"><?php _e('Enter a custom time limit between 1-120 minutes', 'timed-quiz-contest'); ?></p>
                        </div>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="logo_url"><?php _e('Quiz Logo', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <div class="tqc-media-upload">
                            <input type="hidden" id="logo_attachment_id" name="logo_attachment_id" value="">
                            <input type="url" id="logo_url" name="logo_url" class="regular-text" placeholder="https://example.com/logo.png" readonly>
                            <button type="button" class="button" id="upload-logo-btn"><?php _e('Choose from Media Library', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button" id="remove-logo-btn" style="display: none;"><?php _e('Remove Logo', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div id="logo-preview" class="tqc-media-preview" style="display: none;">
                            <img src="" alt="Logo Preview" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                        <p class="description"><?php _e('Upload or choose a logo from the media library that will appear at the top of the quiz.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="sponsor_data"><?php _e('Sponsors', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <div id="sponsors-container">
                            <div class="sponsor-item" data-sponsor-index="0">
                                <h4><?php _e('Sponsor', 'timed-quiz-contest'); ?> #1</h4>
                                <table class="form-table">
                                    <tr>
                                        <th scope="row"><?php _e('Sponsor Name', 'timed-quiz-contest'); ?></th>
                                        <td>
                                            <input type="text" name="sponsors[0][name]" class="regular-text" placeholder="<?php _e('Enter sponsor name', 'timed-quiz-contest'); ?>">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php _e('Sponsor Logo', 'timed-quiz-contest'); ?></th>
                                        <td>
                                            <div class="tqc-media-upload">
                                                <input type="hidden" name="sponsors[0][attachment_id]" value="">
                                                <input type="url" name="sponsors[0][logo_url]" class="regular-text" placeholder="https://example.com/sponsor-logo.png" readonly>
                                                <button type="button" class="button upload-sponsor-logo-btn" data-sponsor-index="0"><?php _e('Choose from Media Library', 'timed-quiz-contest'); ?></button>
                                                <button type="button" class="button remove-sponsor-logo-btn" data-sponsor-index="0" style="display: none;"><?php _e('Remove Logo', 'timed-quiz-contest'); ?></button>
                                            </div>
                                            <div class="sponsor-logo-preview" data-sponsor-index="0" style="display: none;">
                                                <img src="" alt="Sponsor Logo Preview" style="max-width: 150px; max-height: 80px; border: 1px solid #ddd; border-radius: 4px;">
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                                <button type="button" class="button remove-sponsor-btn" data-sponsor-index="0"><?php _e('Remove Sponsor', 'timed-quiz-contest'); ?></button>
                            </div>
                        </div>
                        <button type="button" class="button" id="add-sponsor-btn"><?php _e('+ Add Sponsor', 'timed-quiz-contest'); ?></button>
                        <p class="description"><?php _e('Add sponsors with their names and logos. Logos will be displayed below the quiz.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="single_question_mode"><?php _e('Single Question Mode', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="single_question_mode" name="single_question_mode" value="1">
                            <?php _e('Show one question at a time with navigation', 'timed-quiz-contest'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, questions will be displayed one at a time with skip and next buttons.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="enable_skip_questions"><?php _e('Enable Skip Questions', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="enable_skip_questions" name="enable_skip_questions" value="1">
                            <?php _e('Allow users to skip questions', 'timed-quiz-contest'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, users can skip questions they are unsure about.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="skip_negative_points"><?php _e('Skip Negative Points', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="skip_negative_points" name="skip_negative_points" min="0" max="100" value="0" class="small-text">
                        <p class="description"><?php _e('Points deducted for each skipped question (0 = no penalty).', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
            </table>

            <!-- Prize Distribution Settings -->
            <h3><?php _e('🏆 Prize Distribution Settings', 'timed-quiz-contest'); ?></h3>
            <p class="description"><?php _e('Configure how prizes are distributed among winners. You can customize the categories, prizes, and associated sponsors for each rank.', 'timed-quiz-contest'); ?></p>

            <?php
            $database = new TQC_Database();
            $prize_distribution = $database->get_default_prize_distribution();
            ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('1st Place', 'timed-quiz-contest'); ?></th>
                    <td>
                        <input type="text" name="prize_distribution[top_1][title]" value="<?php echo esc_attr($prize_distribution['top_1']['title']); ?>" class="regular-text" placeholder="🏆 1st Place">
                        <br><br>
                        <input type="text" name="prize_distribution[top_1][prize]" value="<?php echo esc_attr($prize_distribution['top_1']['prize']); ?>" class="regular-text" placeholder="Grand Prize">
                        <br><br>
                        
                        <!-- Prize Image -->
                        <div class="tqc-media-upload">
                            <input type="hidden" name="prize_distribution[top_1][prize_image_attachment_id]" value="">
                            <input type="url" name="prize_distribution[top_1][prize_image_url]" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_1"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_1" style="display: none;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_1" style="display: none;"></div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <p class="description"><?php _e('Add sponsors first, then select them here.', 'timed-quiz-contest'); ?></p>
                        </div>
                        <p class="description"><?php _e('Title, prize description, prize image, and associated sponsors for the 1st place winner.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('2nd Place', 'timed-quiz-contest'); ?></th>
                    <td>
                        <input type="text" name="prize_distribution[top_2][title]" value="<?php echo esc_attr($prize_distribution['top_2']['title']); ?>" class="regular-text" placeholder="🥈 2nd Place">
                        <br><br>
                        <input type="text" name="prize_distribution[top_2][prize]" value="<?php echo esc_attr($prize_distribution['top_2']['prize']); ?>" class="regular-text" placeholder="Second Prize">
                        <br><br>
                        
                        <!-- Prize Image -->
                        <div class="tqc-media-upload">
                            <input type="hidden" name="prize_distribution[top_2][prize_image_attachment_id]" value="">
                            <input type="url" name="prize_distribution[top_2][prize_image_url]" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_2"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_2" style="display: none;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_2" style="display: none;"></div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <p class="description"><?php _e('Add sponsors first, then select them here.', 'timed-quiz-contest'); ?></p>
                        </div>
                        <p class="description"><?php _e('Title, prize description, prize image, and associated sponsors for the 2nd place winner.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('3rd-10th Place', 'timed-quiz-contest'); ?></th>
                    <td>
                        <input type="text" name="prize_distribution[top_10][title]" value="<?php echo esc_attr($prize_distribution['top_10']['title']); ?>" class="regular-text" placeholder="🥉 3rd-10th Place">
                        <br><br>
                        <input type="text" name="prize_distribution[top_10][prize]" value="<?php echo esc_attr($prize_distribution['top_10']['prize']); ?>" class="regular-text" placeholder="Third Prize">
                        <br><br>
                        
                        <!-- Prize Image -->
                        <div class="tqc-media-upload">
                            <input type="hidden" name="prize_distribution[top_10][prize_image_attachment_id]" value="">
                            <input type="url" name="prize_distribution[top_10][prize_image_url]" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_10"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_10" style="display: none;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_10" style="display: none;"></div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <p class="description"><?php _e('Add sponsors first, then select them here.', 'timed-quiz-contest'); ?></p>
                        </div>
                        <p class="description"><?php _e('Title, prize description, prize image, and associated sponsors for 3rd through 10th place winners (8 winners total).', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('11th-20th Place', 'timed-quiz-contest'); ?></th>
                    <td>
                        <input type="text" name="prize_distribution[top_20][title]" value="<?php echo esc_attr($prize_distribution['top_20']['title']); ?>" class="regular-text" placeholder="🎖️ 11th-20th Place">
                        <br><br>
                        <input type="text" name="prize_distribution[top_20][prize]" value="<?php echo esc_attr($prize_distribution['top_20']['prize']); ?>" class="regular-text" placeholder="Honorable Mention">
                        <br><br>
                        
                        <!-- Prize Image -->
                        <div class="tqc-media-upload">
                            <input type="hidden" name="prize_distribution[top_20][prize_image_attachment_id]" value="">
                            <input type="url" name="prize_distribution[top_20][prize_image_url]" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_20"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_20" style="display: none;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_20" style="display: none;"></div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <p class="description"><?php _e('Add sponsors first, then select them here.', 'timed-quiz-contest'); ?></p>
                        </div>
                        <p class="description"><?php _e('Title, prize description, prize image, and associated sponsors for 11th through 20th place winners (10 winners total).', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" name="create_quiz" class="button button-primary" value="<?php _e('Create Quiz', 'timed-quiz-contest'); ?>">
            </p>
        </form>
    </div>

    <!-- Existing Quizzes Section -->
    <?php if ($has_quizzes): ?>
        <div class="card">
            <h2><?php _e('Existing Quizzes', 'timed-quiz-contest'); ?></h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th class="primary"><?php _e('Title', 'timed-quiz-contest'); ?></th>
                        <th><?php _e('Time Limit', 'timed-quiz-contest'); ?></th>
                        <th><?php _e('Status', 'timed-quiz-contest'); ?></th>
                        <th><?php _e('Questions', 'timed-quiz-contest'); ?></th>
                        <th><?php _e('Participants', 'timed-quiz-contest'); ?></th>
                        <th><?php _e('Shortcode', 'timed-quiz-contest'); ?></th>
                        <th><?php _e('Created', 'timed-quiz-contest'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($quizzes as $quiz): ?>
                        <tr>
                            <td class="primary">
                                <strong><?php echo esc_html($quiz->title); ?></strong>
                                <?php if ($quiz->description): ?>
                                    <br><small><?php echo esc_html($quiz->description); ?></small>
                                <?php endif; ?>

                                <div class="tqc-inner">
                                    <a href="<?php echo admin_url('admin.php?page=tqc-questions&quiz_id=' . $quiz->id); ?>" class="button button-small">
                                        <?php _e('Manage Questions', 'timed-quiz-contest'); ?>
                                    </a>
                                    <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $quiz->id); ?>" class="button button-small">
                                        <?php _e('View Results', 'timed-quiz-contest'); ?>
                                    </a>
                                    <a href="<?php echo admin_url('admin.php?page=tqc-edit-quiz&quiz_id=' . $quiz->id); ?>" class="button button-small">
                                        <?php _e('Edit', 'timed-quiz-contest'); ?>
                                    </a>

                                    <!-- Status Toggle -->
                                    <form method="post" style="display: inline;">
                                        <?php wp_nonce_field('toggle_quiz_status'); ?>
                                        <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">
                                        <input type="hidden" name="is_active" value="<?php echo $quiz->is_active ? '0' : '1'; ?>">
                                        <button type="submit" name="toggle_quiz_status" class="button button-small <?php echo $quiz->is_active ? 'button-secondary' : 'button-primary'; ?>">
                                            <?php echo $quiz->is_active ? __('Deactivate', 'timed-quiz-contest') : __('Activate', 'timed-quiz-contest'); ?>
                                        </button>
                                    </form>

                                    <form method="post" style="display: inline;">
                                        <?php wp_nonce_field('delete_quiz'); ?>
                                        <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">
                                        <input type="submit" name="delete_quiz" class="button button-small button-link-delete" value="<?php _e('Delete', 'timed-quiz-contest'); ?>" onclick="return confirm('<?php _e('Are you sure you want to delete this quiz? This action cannot be undone.', 'timed-quiz-contest'); ?>')">
                                    </form>
                                </div>
                            </td>
                            <td><?php echo esc_html($quiz->time_limit); ?> <?php _e('minutes', 'timed-quiz-contest'); ?></td>
                            <td>
                                <?php if ($quiz->is_active): ?>
                                    <span class="status-active"><?php _e('Active', 'timed-quiz-contest'); ?></span>
                                <?php else: ?>
                                    <span class="status-inactive"><?php _e('Inactive', 'timed-quiz-contest'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $question_count = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_questions WHERE quiz_id = %d",
                                    $quiz->id
                                ));
                                echo esc_html($question_count);
                                ?>
                            </td>
                            <td>
                                <?php
                                $participant_count = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_results WHERE quiz_id = %d",
                                    $quiz->id
                                ));
                                echo esc_html($participant_count);
                                ?>
                            </td>
                            <td>
                                <code class="tqc-shortcode" data-shortcode='[timed_quiz id="<?php echo esc_attr($quiz->id); ?>"]' style="cursor: pointer; background: #f1f1f1; padding: 4px 8px; border-radius: 3px;" title="Click to copy">
                                    [timed_quiz id="<?php echo esc_attr($quiz->id); ?>"]
                                </code>
                            </td>
                            <td><?php echo esc_html(date('M j, Y', strtotime($quiz->created_date))); ?></td>

                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Data Management Section -->
    <div class="card">
        <h2><?php _e('Data Management', 'timed-quiz-contest'); ?></h2>
        <p><?php _e('Use these options to manage your quiz data:', 'timed-quiz-contest'); ?></p>

        <div style="display: flex; gap: 15px; margin-top: 15px;">
            <form method="post" style="display: inline;">
                <?php wp_nonce_field('insert_dummy_data'); ?>
                <input type="submit" name="insert_dummy_data" class="button button-secondary" value="📊 Insert Sample Data">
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

    .status-active {
        color: #46b450;
        font-weight: bold;
    }

    .status-inactive {
        color: #dc3232;
        font-weight: bold;
    }

    .button-link-delete {
        color: #a00 !important;
    }

    .button-link-delete:hover {
        color: #dc3232 !important;
    }

    .wp-list-table .primary {
        width: 10rem !important;
    }

    .wp-list-table td,
    .wp-list-table th {
        width: 3rem !important;
    }

    /* Media Upload Styles */
    .tqc-media-upload {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-bottom: 10px;
    }

    .tqc-media-upload input[type="url"] {
        flex: 1;
        max-width: 300px;
    }

    .tqc-media-preview {
        margin-top: 10px;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        background: #f9f9f9;
        text-align: center;
    }

    /* Sponsor Management Styles */
    .sponsor-item {
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        position: relative;
    }

    .sponsor-item h4 {
        margin-top: 0;
        margin-bottom: 15px;
        color: #0073aa;
        border-bottom: 2px solid #0073aa;
        padding-bottom: 5px;
    }

    .sponsor-item .form-table {
        margin-bottom: 15px;
    }

    .sponsor-item .form-table th {
        width: 150px;
        font-weight: 600;
    }

    .sponsor-logo-preview {
        margin-top: 10px;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        background: white;
        text-align: center;
    }

    .remove-sponsor-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #dc3232 !important;
        color: white !important;
        border-color: #dc3232 !important;
    }

    .remove-sponsor-btn:hover {
        background: #a00 !important;
        border-color: #a00 !important;
    }

    #add-sponsor-btn {
        background: #0073aa;
        color: white;
        border-color: #0073aa;
        margin-top: 10px;
    }

    #add-sponsor-btn:hover {
        background: #005a87;
        border-color: #005a87;
    }
</style>

<script>
    jQuery(document).ready(function($) {
        // Handle custom time limit toggle
        $('#time_limit').on('change', function() {
            const selectedValue = $(this).val();
            const customContainer = $('#custom_time_limit');
            const customInput = $('input[name="custom_time_limit"]');

            if (selectedValue === 'custom') {
                customContainer.show();
                customInput.prop('required', true);
            } else {
                customContainer.hide();
                customInput.prop('required', false);
            }
        });

        // Media Library Integration for Quiz Logo
        $('#upload-logo-btn').on('click', function(e) {
            e.preventDefault();

            var image = wp.media({
                title: '<?php _e('Select Quiz Logo', 'timed-quiz-contest'); ?>',
                multiple: false,
                library: {
                    type: 'image'
                }
            }).open().on('select', function() {
                var uploaded_image = image.state().get('selection').first();
                var image_url = uploaded_image.toJSON().url;
                var attachment_id = uploaded_image.toJSON().id;

                $('#logo_url').val(image_url);
                $('#logo_attachment_id').val(attachment_id);
                $('#logo-preview').html('<img src="' + image_url + '" alt="Logo Preview" style="max-width: 200px; max-height: 100px;">').show();
                $('#remove-logo-btn').show();
            });
        });

        $('#remove-logo-btn').on('click', function(e) {
            e.preventDefault();
            $('#logo_url').val('');
            $('#logo_attachment_id').val('');
            $('#logo-preview').hide();
            $(this).hide();
        });

        // Sponsor Management
        var sponsorIndex = $('.sponsor-item').length;

        $('#add-sponsor-btn').on('click', function(e) {
            e.preventDefault();

            var sponsorHtml = `
                <div class="sponsor-item" data-index="${sponsorIndex}">
                    <h4><?php _e('Sponsor', 'timed-quiz-contest'); ?> #${sponsorIndex + 1}</h4>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Sponsor Name', 'timed-quiz-contest'); ?></th>
                            <td>
                                <input type="text" name="sponsors[${sponsorIndex}][name]" class="regular-text" placeholder="<?php _e('Enter sponsor name', 'timed-quiz-contest'); ?>">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Sponsor Logo', 'timed-quiz-contest'); ?></th>
                            <td>
                                <div class="tqc-media-upload">
                                    <input type="hidden" name="sponsors[${sponsorIndex}][attachment_id]" value="">
                                    <input type="url" name="sponsors[${sponsorIndex}][logo_url]" class="regular-text" placeholder="https://example.com/sponsor-logo.png">
                                    <button type="button" class="button upload-sponsor-logo-btn" data-index="${sponsorIndex}"><?php _e('Choose Logo', 'timed-quiz-contest'); ?></button>
                                    <button type="button" class="button remove-sponsor-logo-btn" data-index="${sponsorIndex}" style="display: none;"><?php _e('Remove', 'timed-quiz-contest'); ?></button>
                                </div>
                                <div class="sponsor-logo-preview" data-index="${sponsorIndex}" style="display: none;">
                                    <img src="" alt="Sponsor Logo Preview" style="max-width: 150px; max-height: 80px;">
                                </div>
                            </td>
                        </tr>
                    </table>
                    <button type="button" class="button remove-sponsor-btn" data-index="${sponsorIndex}"><?php _e('Remove Sponsor', 'timed-quiz-contest'); ?></button>
                </div>
            `;

            $('#sponsors-container').append(sponsorHtml);
            sponsorIndex++;
        });

        // Handle sponsor logo upload
        $(document).on('click', '.upload-sponsor-logo-btn', function(e) {
            e.preventDefault();
            var index = $(this).data('index');

            var image = wp.media({
                title: '<?php _e('Select Sponsor Logo', 'timed-quiz-contest'); ?>',
                multiple: false,
                library: {
                    type: 'image'
                }
            }).open().on('select', function() {
                var uploaded_image = image.state().get('selection').first();
                var image_url = uploaded_image.toJSON().url;
                var attachment_id = uploaded_image.toJSON().id;

                $(`input[name="sponsors[${index}][logo_url]"]`).val(image_url);
                $(`input[name="sponsors[${index}][attachment_id]"]`).val(attachment_id);
                $(`.sponsor-logo-preview[data-index="${index}"] img`).attr('src', image_url);
                $(`.sponsor-logo-preview[data-index="${index}"]`).show();
                $(`.remove-sponsor-logo-btn[data-index="${index}"]`).show();
            });
        });

        // Handle sponsor logo removal
        $(document).on('click', '.remove-sponsor-logo-btn', function(e) {
            e.preventDefault();
            var index = $(this).data('index');

            $(`input[name="sponsors[${index}][logo_url]"]`).val('');
            $(`input[name="sponsors[${index}][attachment_id]"]`).val('');
            $(`.sponsor-logo-preview[data-index="${index}"]`).hide();
            $(this).hide();
        });

        // Handle sponsor removal
        $(document).on('click', '.remove-sponsor-btn', function(e) {
            e.preventDefault();
            $(this).closest('.sponsor-item').remove();

            // Reindex remaining sponsors
            $('.sponsor-item').each(function(newIndex) {
                $(this).attr('data-index', newIndex);
                $(this).find('h4').text('<?php _e('Sponsor', 'timed-quiz-contest'); ?> #' + (newIndex + 1));
                $(this).find('input, select').each(function() {
                    var name = $(this).attr('name');
                    if (name) {
                        $(this).attr('name', name.replace(/sponsors\[\d+\]/, 'sponsors[' + newIndex + ']'));
                    }
                });
                $(this).find('.upload-sponsor-logo-btn, .remove-sponsor-logo-btn, .remove-sponsor-btn').attr('data-index', newIndex);
                $(this).find('.sponsor-logo-preview').attr('data-index', newIndex);
            });

            sponsorIndex = $('.sponsor-item').length;
        });
    });
</script>
