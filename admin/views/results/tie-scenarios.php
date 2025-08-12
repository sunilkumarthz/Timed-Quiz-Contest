<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get data from controller
$results = $controller->get_results();
$database = $controller->get_database();

// Group results by score for tie detection
$tie_groups = array();
foreach ($results as $result) {
    $score = $result->score;
    if (!isset($tie_groups[$score])) {
        $tie_groups[$score] = array();
    }
    $tie_groups[$score][] = $result;
}
?>

<!-- Tie Scenarios -->
<div class="tqc-tie-scenarios">
    <h3>🎲 <?php _e('Tie Scenarios', 'timed-quiz-contest'); ?></h3>
    <p><?php _e('Use the spin wheel to resolve ties and determine winners:', 'timed-quiz-contest'); ?></p>

    <?php foreach ($tie_groups as $score => $tied_results): ?>
        <?php if (count($tied_results) > 1): ?>
            <div class="tqc-tie-group">
                <h4><?php _e('Score:', 'timed-quiz-contest'); ?> <?php echo esc_html($score); ?> (<?php echo count($tied_results); ?> <?php _e('participants', 'timed-quiz-contest'); ?>)</h4>
                <div class="tqc-tied-users">
                    <?php foreach ($tied_results as $tied_result): ?>
                        <?php $tied_user = $database->get_user_by_id($tied_result->user_id); ?>
                        <?php if ($tied_user): ?>
                            <span class="tqc-tied-user"><?php echo esc_html($tied_user->full_name); ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <button class="button button-primary tqc-spin-wheel-btn"
                    data-rank="<?php echo array_search($score, array_keys($tie_groups)) + 1; ?>"
                    data-score="<?php echo esc_attr($score); ?>"
                    data-users='<?php echo json_encode(array_map(function ($r) use ($database) {
                                    $user = $database->get_user_by_id($r->user_id);
                                    return $user ? array('id' => $user->id, 'full_name' => $user->full_name, 'college_company' => $user->college_company, 'email' => $user->email, 'city' => $user->city) : null;
                                }, $tied_results)); ?>'>
                    🎲 <?php _e('Spin the Wheel for This Tie', 'timed-quiz-contest'); ?>
                </button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
