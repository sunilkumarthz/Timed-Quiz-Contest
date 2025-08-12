<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$database = new TQC_Database();
?>

<div class="wrap">
    <h1><?php _e('Manage Questions', 'timed-quiz-contest'); ?></h1>

    <?php if (!$quiz): ?>
        <div class="card">
            <h2><?php _e('Select a Quiz', 'timed-quiz-contest'); ?></h2>
            <p><?php _e('Please select a quiz to manage its questions:', 'timed-quiz-contest'); ?></p>

            <?php
            $quizzes = $database->get_quizzes();
            if (!empty($quizzes)):
            ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Quiz Title', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Questions', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Status', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Actions', 'timed-quiz-contest'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quizzes as $quiz_item): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($quiz_item->title); ?></strong>
                                    <?php if ($quiz_item->description): ?>
                                        <br><small><?php echo esc_html($quiz_item->description); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $question_count = $wpdb->get_var($wpdb->prepare(
                                        "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_questions WHERE quiz_id = %d",
                                        $quiz_item->id
                                    ));
                                    echo esc_html($question_count);
                                    ?>
                                </td>
                                <td>
                                    <?php if ($quiz_item->is_active): ?>
                                        <span class="status-active"><?php _e('Active', 'timed-quiz-contest'); ?></span>
                                    <?php else: ?>
                                        <span class="status-inactive"><?php _e('Inactive', 'timed-quiz-contest'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?php echo admin_url('admin.php?page=tqc-questions&quiz_id=' . $quiz_item->id); ?>" class="button button-primary">
                                        <?php _e('Manage Questions', 'timed-quiz-contest'); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p><?php _e('No quizzes found. Please create a quiz first.', 'timed-quiz-contest'); ?></p>
                <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-primary">
                    <?php _e('Create Quiz', 'timed-quiz-contest'); ?>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Quiz Info -->
        <div class="card">
            <h2><?php echo esc_html($quiz->title); ?></h2>
            <?php if ($quiz->description): ?>
                <p><?php echo esc_html($quiz->description); ?></p>
            <?php endif; ?>
            <p><strong><?php _e('Time Limit:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($quiz->time_limit); ?> <?php _e('minutes', 'timed-quiz-contest'); ?></p>
            <p><strong><?php _e('Status:', 'timed-quiz-contest'); ?></strong>
                <?php if ($quiz->is_active): ?>
                    <span class="status-active"><?php _e('Active', 'timed-quiz-contest'); ?></span>
                <?php else: ?>
                    <span class="status-inactive"><?php _e('Inactive', 'timed-quiz-contest'); ?></span>
                <?php endif; ?>
            </p>
        </div>

        <!-- Add Question Form -->
        <div class="card">
            <h2><?php _e('Add New Question', 'timed-quiz-contest'); ?></h2>
            <form method="post" action="">
                <?php wp_nonce_field('add_question'); ?>
                <input type="hidden" name="quiz_id" value="<?php echo esc_attr($quiz->id); ?>">
                <input type="hidden" name="question_id" value="" id="edit_question_id">
                <input type="hidden" name="form_action" value="add" id="form_action">

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="question_title"><?php _e('Question', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <textarea id="question_title" name="question_title" rows="3" class="large-text" required></textarea>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="option_1"><?php _e('Option 1', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="option_1" name="option_1" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="option_2"><?php _e('Option 2', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="option_2" name="option_2" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="option_3"><?php _e('Option 3', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="option_3" name="option_3" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="option_4"><?php _e('Option 4', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="option_4" name="option_4" class="regular-text" required>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="correct_answer"><?php _e('Correct Answer', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <select id="correct_answer" name="correct_answer" required>
                                <option value=""><?php _e('Select correct answer', 'timed-quiz-contest'); ?></option>
                                <option value="1"><?php _e('Option 1', 'timed-quiz-contest'); ?></option>
                                <option value="2"><?php _e('Option 2', 'timed-quiz-contest'); ?></option>
                                <option value="3"><?php _e('Option 3', 'timed-quiz-contest'); ?></option>
                                <option value="4"><?php _e('Option 4', 'timed-quiz-contest'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="weight"><?php _e('Weight (Points)', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="weight" name="weight" min="1" max="100" value="10" class="small-text">
                            <p class="description"><?php _e('Points awarded for correct answer (1-100)', 'timed-quiz-contest'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="question_order"><?php _e('Question Order', 'timed-quiz-contest'); ?></label>
                        </th>
                        <td>
                            <input type="number" id="question_order" name="question_order" min="1" value="<?php echo count($questions) + 1; ?>" class="small-text">
                            <p class="description"><?php _e('Order in which this question appears', 'timed-quiz-contest'); ?></p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <input type="submit" name="add_question" class="button button-primary" value="<?php _e('Add Question', 'timed-quiz-contest'); ?>">
                    <button type="button" id="reset-form" class="button button-secondary" style="display: none;"><?php _e('Cancel Edit', 'timed-quiz-contest'); ?></button>
                </p>
            </form>
        </div>

        <!-- Existing Questions -->
        <?php if (!empty($questions)): ?>
            <div class="card">
                <h2><?php _e('Existing Questions', 'timed-quiz-contest'); ?></h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Order', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Question', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Options', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Correct Answer', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Weight', 'timed-quiz-contest'); ?></th>
                            <th><?php _e('Actions', 'timed-quiz-contest'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($questions as $question): ?>
                            <tr>
                                <td><?php echo esc_html($question->question_order); ?></td>
                                <td>
                                    <strong><?php echo esc_html($question->question_title); ?></strong>
                                </td>
                                <td>
                                    <ol style="margin: 0; padding-left: 20px;">
                                        <li><?php echo esc_html($question->option_1); ?></li>
                                        <li><?php echo esc_html($question->option_2); ?></li>
                                        <li><?php echo esc_html($question->option_3); ?></li>
                                        <li><?php echo esc_html($question->option_4); ?></li>
                                    </ol>
                                </td>
                                <td>
                                    <strong><?php echo esc_html($question->{'option_' . $question->correct_answer}); ?></strong>
                                </td>
                                <td><?php echo esc_html($question->weight); ?></td>
                                <td>
                                    <a href="<?php echo admin_url('admin.php?page=tqc-edit-question&question_id=' . $question->id); ?>" class="button button-small">
                                        <?php _e('Edit', 'timed-quiz-contest'); ?>
                                    </a>
                                    <form method="post" style="display: inline;">
                                        <?php wp_nonce_field('delete_question'); ?>
                                        <input type="hidden" name="question_id" value="<?php echo esc_attr($question->id); ?>">
                                        <input type="submit" name="delete_question" class="button button-small button-link-delete" value="<?php _e('Delete', 'timed-quiz-contest'); ?>" onclick="return confirm('<?php _e('Are you sure you want to delete this question? This action cannot be undone.', 'timed-quiz-contest'); ?>')">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="card">
                <h2><?php _e('No Questions Yet', 'timed-quiz-contest'); ?></h2>
                <p><?php _e('This quiz doesn\'t have any questions yet. Add your first question using the form above.', 'timed-quiz-contest'); ?></p>
            </div>
        <?php endif; ?>

        <!-- Back to Quizzes -->
        <div class="card">
            <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-secondary">
                <?php _e('← Back to Quizzes', 'timed-quiz-contest'); ?>
            </a>
        </div>
    <?php endif; ?>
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
</style>
