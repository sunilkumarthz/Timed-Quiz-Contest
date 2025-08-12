<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get data from controller
$prize_distribution = $controller->get_prize_distribution();
?>

<!-- Prize Distribution Display -->
<div class="tqc-prize-distribution">
    <h3>🏆 <?php _e('Prize Distribution', 'timed-quiz-contest'); ?></h3>
    <div class="tqc-prizes">
        <div class="tqc-prize-category">
            <h4><?php echo esc_html($prize_distribution['top_1']['title']); ?></h4>
            <p><?php echo esc_html($prize_distribution['top_1']['prize']); ?></p>
        </div>
        <div class="tqc-prize-category">
            <h4><?php echo esc_html($prize_distribution['top_2']['title']); ?></h4>
            <p><?php echo esc_html($prize_distribution['top_2']['prize']); ?></p>
        </div>
        <div class="tqc-prize-category">
            <h4><?php echo esc_html($prize_distribution['top_10']['title']); ?></h4>
            <p><?php echo esc_html($prize_distribution['top_10']['prize']); ?></p>
        </div>
        <div class="tqc-prize-category">
            <h4><?php echo esc_html($prize_distribution['top_20']['title']); ?></h4>
            <p><?php echo esc_html($prize_distribution['top_20']['prize']); ?></p>
        </div>
    </div>
</div>
