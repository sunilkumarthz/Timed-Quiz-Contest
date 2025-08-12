<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Edit Quiz', 'timed-quiz-contest'); ?></h1>

    <div class="card">
        <h2><?php echo esc_html($quiz->title); ?></h2>
        <p><?php _e('Update the quiz details below:', 'timed-quiz-contest'); ?></p>

        <form method="post" action="">
            <?php wp_nonce_field('edit_quiz'); ?>
            <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="quiz_title"><?php _e('Quiz Title', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="quiz_title" name="quiz_title" class="regular-text" value="<?php echo esc_attr($quiz->title); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="quiz_description"><?php _e('Description', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <textarea id="quiz_description" name="quiz_description" rows="3" class="large-text"><?php echo esc_textarea($quiz->description); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="time_limit"><?php _e('Time Limit (minutes)', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <select id="time_limit" name="time_limit" required>
                            <option value="1" <?php selected($quiz->time_limit, 1); ?>>1 minute</option>
                            <option value="2" <?php selected($quiz->time_limit, 2); ?>>2 minutes</option>
                            <option value="5" <?php selected($quiz->time_limit, 5); ?>>5 minutes</option>
                            <option value="10" <?php selected($quiz->time_limit, 10); ?>>10 minutes</option>
                            <option value="15" <?php selected($quiz->time_limit, 15); ?>>15 minutes</option>
                            <option value="20" <?php selected($quiz->time_limit, 20); ?>>20 minutes</option>
                            <option value="30" <?php selected($quiz->time_limit, 30); ?>>30 minutes</option>
                            <option value="custom" <?php selected($quiz->time_limit, 'custom'); ?>>Custom</option>
                        </select>
                        <div id="custom_time_limit" style="display: <?php echo ($quiz->time_limit > 30) ? 'block' : 'none'; ?>; margin-top: 10px;">
                            <input type="number" name="custom_time_limit" min="1" max="120" value="<?php echo ($quiz->time_limit > 30) ? esc_attr($quiz->time_limit) : ''; ?>" placeholder="Enter custom time in minutes" class="regular-text">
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
                            <input type="hidden" id="logo_attachment_id" name="logo_attachment_id" value="<?php echo esc_attr(isset($quiz->logo_attachment_id) ? $quiz->logo_attachment_id : ''); ?>">
                            <input type="url" id="logo_url" name="logo_url" class="regular-text" value="<?php echo esc_url($quiz->logo_url); ?>" placeholder="https://example.com/logo.png" readonly>
                            <button type="button" class="button" id="upload-logo-btn"><?php _e('Choose from Media Library', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button" id="remove-logo-btn" style="display: <?php echo (!empty($quiz->logo_url) ? 'inline-block' : 'none'); ?>;"><?php _e('Remove Logo', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div id="logo-preview" class="tqc-media-preview" style="display: <?php echo (!empty($quiz->logo_url) ? 'block' : 'none'); ?>;">
                            <?php if (!empty($quiz->logo_url)): ?>
                                <img src="<?php echo esc_url($quiz->logo_url); ?>" alt="Logo Preview" style="max-width: 200px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
                            <?php endif; ?>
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
                            <?php
                            $sponsors = array();
                            if (!empty($quiz->sponsor_data)) {
                                $sponsors = json_decode($quiz->sponsor_data, true);
                            }
                            if (empty($sponsors)) {
                                $sponsors = array(array('name' => '', 'logo_url' => '', 'attachment_id' => ''));
                            }
                            foreach ($sponsors as $index => $sponsor):
                            ?>
                                <div class="sponsor-item" data-sponsor-index="<?php echo $index; ?>">
                                    <h4><?php _e('Sponsor', 'timed-quiz-contest'); ?> #<?php echo $index + 1; ?></h4>
                                    <table class="form-table">
                                        <tr>
                                            <th scope="row"><?php _e('Sponsor Name', 'timed-quiz-contest'); ?></th>
                                            <td>
                                                <input type="text" name="sponsors[<?php echo $index; ?>][name]" value="<?php echo esc_attr($sponsor['name']); ?>" class="regular-text" placeholder="<?php _e('Enter sponsor name', 'timed-quiz-contest'); ?>">
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><?php _e('Sponsor Logo', 'timed-quiz-contest'); ?></th>
                                            <td>
                                                <div class="tqc-media-upload">
                                                    <input type="hidden" name="sponsors[<?php echo $index; ?>][attachment_id]" value="<?php echo esc_attr($sponsor['attachment_id']); ?>">
                                                    <input type="url" name="sponsors[<?php echo $index; ?>][logo_url]" value="<?php echo esc_url($sponsor['logo_url']); ?>" class="regular-text" placeholder="https://example.com/sponsor-logo.png" readonly>
                                                    <button type="button" class="button upload-sponsor-logo-btn" data-sponsor-index="<?php echo $index; ?>"><?php _e('Choose from Media Library', 'timed-quiz-contest'); ?></button>
                                                    <button type="button" class="button remove-sponsor-logo-btn" data-sponsor-index="<?php echo $index; ?>" style="display: <?php echo (!empty($sponsor['logo_url']) ? 'inline-block' : 'none'); ?>;"><?php _e('Remove Logo', 'timed-quiz-contest'); ?></button>
                                                </div>
                                                <div class="sponsor-logo-preview" data-sponsor-index="<?php echo $index; ?>" style="display: <?php echo (!empty($sponsor['logo_url']) ? 'block' : 'none'); ?>;">
                                                    <?php if (!empty($sponsor['logo_url'])): ?>
                                                        <img src="<?php echo esc_url($sponsor['logo_url']); ?>" alt="Sponsor Logo Preview" style="max-width: 150px; max-height: 80px; border: 1px solid #ddd; border-radius: 4px;">
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    </table>
                                    <button type="button" class="button remove-sponsor-btn" data-sponsor-index="<?php echo $index; ?>"><?php _e('Remove Sponsor', 'timed-quiz-contest'); ?></button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="button" id="add-sponsor-btn"><?php _e('+ Add Sponsor', 'timed-quiz-contest'); ?></button>
                        <p class="description"><?php _e('Add sponsors with their names and logos. Logos will be displayed below the quiz.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="is_active"><?php _e('Status', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <select id="is_active" name="is_active">
                            <option value="1" <?php selected($quiz->is_active, 1); ?>><?php _e('Active', 'timed-quiz-contest'); ?></option>
                            <option value="0" <?php selected($quiz->is_active, 0); ?>><?php _e('Inactive', 'timed-quiz-contest'); ?></option>
                        </select>
                        <p class="description"><?php _e('Active quizzes can be accessed by users.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="random_question_order"><?php _e('Random Question Order', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="random_question_order" name="random_question_order" value="1" <?php checked(isset($quiz->random_question_order) ? $quiz->random_question_order : 0, 1); ?>>
                            <?php _e('Enable random question order for each quiz attempt', 'timed-quiz-contest'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, questions will be displayed in a random order for each user.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="auto_submit_on_timeout"><?php _e('Auto Submit on Timeout', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="auto_submit_on_timeout" name="auto_submit_on_timeout" value="1" <?php checked(isset($quiz->auto_submit_on_timeout) ? $quiz->auto_submit_on_timeout : 1, 1); ?>>
                            <?php _e('Automatically submit quiz when time runs out', 'timed-quiz-contest'); ?>
                        </label>
                        <p class="description"><?php _e('When enabled, the quiz will be automatically submitted when the timer expires.', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="single_question_mode"><?php _e('Single Question Mode', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" id="single_question_mode" name="single_question_mode" value="1" <?php checked(isset($quiz->single_question_mode) ? $quiz->single_question_mode : 0, 1); ?>>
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
                            <input type="checkbox" id="enable_skip_questions" name="enable_skip_questions" value="1" <?php checked(isset($quiz->enable_skip_questions) ? $quiz->enable_skip_questions : 0, 1); ?>>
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
                        <input type="number" id="skip_negative_points" name="skip_negative_points" min="0" max="100" value="<?php echo esc_attr(isset($quiz->skip_negative_points) ? $quiz->skip_negative_points : 0); ?>" class="small-text">
                        <p class="description"><?php _e('Points deducted for each skipped question (0 = no penalty).', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
            </table>

            <!-- Prize Distribution Settings -->
            <h3><?php _e('🏆 Prize Distribution Settings', 'timed-quiz-contest'); ?></h3>
            <p class="description"><?php _e('Configure how prizes are distributed among winners. You can customize the categories, prizes, and associated sponsors for each rank.', 'timed-quiz-contest'); ?></p>

            <?php
            $database = new TQC_Database();
            $prize_distribution = isset($quiz->prize_distribution) ? json_decode($quiz->prize_distribution, true) : $database->get_default_prize_distribution();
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
                            <input type="hidden" name="prize_distribution[top_1][prize_image_attachment_id]" value="<?php echo esc_attr(isset($prize_distribution['top_1']['prize_image_attachment_id']) ? $prize_distribution['top_1']['prize_image_attachment_id'] : ''); ?>">
                            <input type="url" name="prize_distribution[top_1][prize_image_url]" value="<?php echo esc_url(isset($prize_distribution['top_1']['prize_image_url']) ? $prize_distribution['top_1']['prize_image_url'] : ''); ?>" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_1"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_1" style="display: <?php echo (!empty($prize_distribution['top_1']['prize_image_url']) ? 'inline-block' : 'none'); ?>;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_1" style="display: <?php echo (!empty($prize_distribution['top_1']['prize_image_url']) ? 'block' : 'none'); ?>;">
                            <?php if (!empty($prize_distribution['top_1']['prize_image_url'])): ?>
                                <img src="<?php echo esc_url($prize_distribution['top_1']['prize_image_url']); ?>" alt="Prize Image Preview" style="max-width: 150px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
                            <?php endif; ?>
                        </div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <?php
                            $sponsors = array();
                            if (!empty($quiz->sponsor_data)) {
                                $sponsors = json_decode($quiz->sponsor_data, true);
                            }
                            $selected_sponsors = isset($prize_distribution['top_1']['sponsor_ids']) ? $prize_distribution['top_1']['sponsor_ids'] : array();
                            foreach ($sponsors as $index => $sponsor):
                                if (!empty($sponsor['name'])):
                            ?>
                                    <label style="display: block; margin: 5px 0;">
                                        <input type="checkbox" name="prize_distribution[top_1][sponsor_ids][]" value="<?php echo $index; ?>" <?php checked(in_array($index, $selected_sponsors)); ?>>
                                        <?php echo esc_html($sponsor['name']); ?>
                                    </label>
                            <?php
                                endif;
                            endforeach;
                            ?>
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
                            <input type="hidden" name="prize_distribution[top_2][prize_image_attachment_id]" value="<?php echo esc_attr(isset($prize_distribution['top_2']['prize_image_attachment_id']) ? $prize_distribution['top_2']['prize_image_attachment_id'] : ''); ?>">
                            <input type="url" name="prize_distribution[top_2][prize_image_url]" value="<?php echo esc_url(isset($prize_distribution['top_2']['prize_image_url']) ? $prize_distribution['top_2']['prize_image_url'] : ''); ?>" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_2"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_2" style="display: <?php echo (!empty($prize_distribution['top_2']['prize_image_url']) ? 'inline-block' : 'none'); ?>;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_2" style="display: <?php echo (!empty($prize_distribution['top_2']['prize_image_url']) ? 'block' : 'none'); ?>;">
                            <?php if (!empty($prize_distribution['top_2']['prize_image_url'])): ?>
                                <img src="<?php echo esc_url($prize_distribution['top_2']['prize_image_url']); ?>" alt="Prize Image Preview" style="max-width: 150px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
                            <?php endif; ?>
                        </div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <?php
                            $selected_sponsors = isset($prize_distribution['top_2']['sponsor_ids']) ? $prize_distribution['top_2']['sponsor_ids'] : array();
                            foreach ($sponsors as $index => $sponsor):
                                if (!empty($sponsor['name'])):
                            ?>
                                    <label style="display: block; margin: 5px 0;">
                                        <input type="checkbox" name="prize_distribution[top_2][sponsor_ids][]" value="<?php echo $index; ?>" <?php checked(in_array($index, $selected_sponsors)); ?>>
                                        <?php echo esc_html($sponsor['name']); ?>
                                    </label>
                            <?php
                                endif;
                            endforeach;
                            ?>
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
                            <input type="hidden" name="prize_distribution[top_10][prize_image_attachment_id]" value="<?php echo esc_attr(isset($prize_distribution['top_10']['prize_image_attachment_id']) ? $prize_distribution['top_10']['prize_image_attachment_id'] : ''); ?>">
                            <input type="url" name="prize_distribution[top_10][prize_image_url]" value="<?php echo esc_url(isset($prize_distribution['top_10']['prize_image_url']) ? $prize_distribution['top_10']['prize_image_url'] : ''); ?>" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_10"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_10" style="display: <?php echo (!empty($prize_distribution['top_10']['prize_image_url']) ? 'inline-block' : 'none'); ?>;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_10" style="display: <?php echo (!empty($prize_distribution['top_10']['prize_image_url']) ? 'block' : 'none'); ?>;">
                            <?php if (!empty($prize_distribution['top_10']['prize_image_url'])): ?>
                                <img src="<?php echo esc_url($prize_distribution['top_10']['prize_image_url']); ?>" alt="Prize Image Preview" style="max-width: 150px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
                            <?php endif; ?>
                        </div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <?php
                            $selected_sponsors = isset($prize_distribution['top_10']['sponsor_ids']) ? $prize_distribution['top_10']['sponsor_ids'] : array();
                            foreach ($sponsors as $index => $sponsor):
                                if (!empty($sponsor['name'])):
                            ?>
                                    <label style="display: block; margin: 5px 0;">
                                        <input type="checkbox" name="prize_distribution[top_10][sponsor_ids][]" value="<?php echo $index; ?>" <?php checked(in_array($index, $selected_sponsors)); ?>>
                                        <?php echo esc_html($sponsor['name']); ?>
                                    </label>
                            <?php
                                endif;
                            endforeach;
                            ?>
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
                            <input type="hidden" name="prize_distribution[top_20][prize_image_attachment_id]" value="<?php echo esc_attr(isset($prize_distribution['top_20']['prize_image_attachment_id']) ? $prize_distribution['top_20']['prize_image_attachment_id'] : ''); ?>">
                            <input type="url" name="prize_distribution[top_20][prize_image_url]" value="<?php echo esc_url(isset($prize_distribution['top_20']['prize_image_url']) ? $prize_distribution['top_20']['prize_image_url'] : ''); ?>" class="regular-text" placeholder="Prize Image URL" readonly>
                            <button type="button" class="button upload-prize-image-btn" data-prize-category="top_20"><?php _e('Choose Prize Image', 'timed-quiz-contest'); ?></button>
                            <button type="button" class="button remove-prize-image-btn" data-prize-category="top_20" style="display: <?php echo (!empty($prize_distribution['top_20']['prize_image_url']) ? 'inline-block' : 'none'); ?>;"><?php _e('Remove Image', 'timed-quiz-contest'); ?></button>
                        </div>
                        <div class="prize-image-preview" data-prize-category="top_20" style="display: <?php echo (!empty($prize_distribution['top_20']['prize_image_url']) ? 'block' : 'none'); ?>;">
                            <?php if (!empty($prize_distribution['top_20']['prize_image_url'])): ?>
                                <img src="<?php echo esc_url($prize_distribution['top_20']['prize_image_url']); ?>" alt="Prize Image Preview" style="max-width: 150px; max-height: 100px; border: 1px solid #ddd; border-radius: 4px;">
                            <?php endif; ?>
                        </div>
                        <br><br>
                        
                        <!-- Multiple Sponsors Selection -->
                        <div class="prize-sponsors-selection">
                            <label><strong><?php _e('Select Sponsors:', 'timed-quiz-contest'); ?></strong></label><br>
                            <?php
                            $selected_sponsors = isset($prize_distribution['top_20']['sponsor_ids']) ? $prize_distribution['top_20']['sponsor_ids'] : array();
                            foreach ($sponsors as $index => $sponsor):
                                if (!empty($sponsor['name'])):
                            ?>
                                    <label style="display: block; margin: 5px 0;">
                                        <input type="checkbox" name="prize_distribution[top_20][sponsor_ids][]" value="<?php echo $index; ?>" <?php checked(in_array($index, $selected_sponsors)); ?>>
                                        <?php echo esc_html($sponsor['name']); ?>
                                    </label>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        </div>
                        <p class="description"><?php _e('Title, prize description, prize image, and associated sponsors for 11th through 20th place winners (10 winners total).', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" name="update_quiz" class="button button-primary" value="<?php _e('Update Quiz', 'timed-quiz-contest'); ?>">
                <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-secondary"><?php _e('Cancel', 'timed-quiz-contest'); ?></a>
            </p>
        </form>
    </div>

    <!-- Quiz Statistics -->
    <div class="card">
        <h2><?php _e('Quiz Statistics', 'timed-quiz-contest'); ?></h2>
        <?php
        global $wpdb;
        $question_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_questions WHERE quiz_id = %d",
            $quiz->id
        ));
        $participant_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_results WHERE quiz_id = %d",
            $quiz->id
        ));
        ?>
        <p><strong><?php _e('Questions:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($question_count); ?></p>
        <p><strong><?php _e('Participants:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($participant_count); ?></p>
        <p><strong><?php _e('Created:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html(date('F j, Y', strtotime($quiz->created_date))); ?></p>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <h2><?php _e('Quick Actions', 'timed-quiz-contest'); ?></h2>
        <p>
            <a href="<?php echo admin_url('admin.php?page=tqc-questions&quiz_id=' . $quiz->id); ?>" class="button button-primary">
                <?php _e('Manage Questions', 'timed-quiz-contest'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $quiz->id); ?>" class="button button-secondary">
                <?php _e('View Results', 'timed-quiz-contest'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-secondary">
                <?php _e('← Back to Quizzes', 'timed-quiz-contest'); ?>
            </a>
        </p>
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

    .form-table th {
        width: 200px;
    }

    .form-table input[type='text'],
    .form-table input[type='number'],
    .form-table input[type='url'],
    .form-table select,
    .form-table textarea {
        width: 100%;
        max-width: 400px;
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

    /* Prize Distribution Styles */
    .form-table select[name*="sponsor_id"] {
        margin-top: 5px;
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
