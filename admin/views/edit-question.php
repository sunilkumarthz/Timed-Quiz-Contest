<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1><?php _e('Edit Question', 'timed-quiz-contest'); ?></h1>

    <div class="card">
        <h2><?php _e('Question Details', 'timed-quiz-contest'); ?></h2>
        <p><strong><?php _e('Quiz:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($quiz->title); ?></p>
        <p><?php _e('Update the question details below:', 'timed-quiz-contest'); ?></p>

        <form method="post" action="">
            <?php wp_nonce_field('edit_question'); ?>
            <input type="hidden" name="question_id" value="<?php echo esc_attr($question->id); ?>">
            <input type="hidden" name="quiz_id" value="<?php echo esc_attr($question->quiz_id); ?>">

            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="question_title"><?php _e('Question', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <textarea id="question_title" name="question_title" rows="3" class="large-text" required><?php echo esc_textarea($question->question_title); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="option_1"><?php _e('Option 1', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="option_1" name="option_1" class="regular-text" value="<?php echo esc_attr($question->option_1); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="option_2"><?php _e('Option 2', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="option_2" name="option_2" class="regular-text" value="<?php echo esc_attr($question->option_2); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="option_3"><?php _e('Option 3', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="option_3" name="option_3" class="regular-text" value="<?php echo esc_attr($question->option_3); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="option_4"><?php _e('Option 4', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="option_4" name="option_4" class="regular-text" value="<?php echo esc_attr($question->option_4); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="correct_answer"><?php _e('Correct Answer', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <select id="correct_answer" name="correct_answer" required>
                            <option value=""><?php _e('Select correct answer', 'timed-quiz-contest'); ?></option>
                            <option value="1" <?php selected($question->correct_answer, 1); ?>><?php _e('Option 1', 'timed-quiz-contest'); ?></option>
                            <option value="2" <?php selected($question->correct_answer, 2); ?>><?php _e('Option 2', 'timed-quiz-contest'); ?></option>
                            <option value="3" <?php selected($question->correct_answer, 3); ?>><?php _e('Option 3', 'timed-quiz-contest'); ?></option>
                            <option value="4" <?php selected($question->correct_answer, 4); ?>><?php _e('Option 4', 'timed-quiz-contest'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="weight"><?php _e('Weight (Points)', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="weight" name="weight" min="1" max="100" value="<?php echo esc_attr($question->weight); ?>" class="small-text">
                        <p class="description"><?php _e('Points awarded for correct answer (1-100)', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="question_order"><?php _e('Question Order', 'timed-quiz-contest'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="question_order" name="question_order" min="1" value="<?php echo esc_attr($question->question_order); ?>" class="small-text">
                        <p class="description"><?php _e('Order in which this question appears', 'timed-quiz-contest'); ?></p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" name="update_question" class="button button-primary" value="<?php _e('Update Question', 'timed-quiz-contest'); ?>">
                <a href="<?php echo admin_url('admin.php?page=tqc-questions&quiz_id=' . $question->quiz_id); ?>" class="button button-secondary"><?php _e('Cancel', 'timed-quiz-contest'); ?></a>
            </p>
        </form>
    </div>

    <!-- Question Preview -->
    <div class="card">
        <h2><?php _e('Question Preview', 'timed-quiz-contest'); ?></h2>
        <div class="tqc-question-preview">
            <h3><?php echo esc_html($question->question_title); ?></h3>
            <div class="tqc-options">
                <div class="tqc-option">
                    <input type="radio" name="preview_answer" value="1" disabled>
                    <span><?php echo esc_html($question->option_1); ?></span>
                </div>
                <div class="tqc-option">
                    <input type="radio" name="preview_answer" value="2" disabled>
                    <span><?php echo esc_html($question->option_2); ?></span>
                </div>
                <div class="tqc-option">
                    <input type="radio" name="preview_answer" value="3" disabled>
                    <span><?php echo esc_html($question->option_3); ?></span>
                </div>
                <div class="tqc-option">
                    <input type="radio" name="preview_answer" value="4" disabled>
                    <span><?php echo esc_html($question->option_4); ?></span>
                </div>
            </div>
            <p><strong><?php _e('Correct Answer:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($question->{'option_' . $question->correct_answer}); ?></p>
            <p><strong><?php _e('Points:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($question->weight); ?></p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card">
        <h2><?php _e('Quick Actions', 'timed-quiz-contest'); ?></h2>
        <p>
            <a href="<?php echo admin_url('admin.php?page=tqc-questions&quiz_id=' . $question->quiz_id); ?>" class="button button-primary">
                <?php _e('← Back to Questions', 'timed-quiz-contest'); ?>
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
    .form-table select,
    .form-table textarea {
        width: 100%;
        max-width: 400px;
    }

    .tqc-question-preview {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin: 15px 0;
    }

    .tqc-question-preview h3 {
        color: #2c3e50;
        margin-bottom: 15px;
        font-size: 18px;
    }

    .tqc-options {
        margin: 15px 0;
    }

    .tqc-option {
        display: flex;
        align-items: center;
        margin: 10px 0;
        padding: 10px;
        background: #fff;
        border-radius: 4px;
        border: 1px solid #ddd;
    }

    .tqc-option input[type="radio"] {
        margin-right: 10px;
    }

    .tqc-option span {
        font-size: 14px;
        color: #333;
    }
</style>
