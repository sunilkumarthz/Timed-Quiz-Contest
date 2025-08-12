<?php
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$database = new TQC_Database();

// Get all quizzes with their result counts
$quizzes = $database->get_quizzes();
$quiz_stats = array();

foreach ($quizzes as $quiz) {
    $participant_count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}tqc_results WHERE quiz_id = %d",
        $quiz->id
    ));

    $quiz_stats[$quiz->id] = array(
        'quiz' => $quiz,
        'participants' => $participant_count
    );
}
?>

<div class="wrap">
    <h1><?php _e('Quiz Results Management', 'timed-quiz-contest'); ?></h1>

    <?php if (empty($quizzes)): ?>
        <div class="card">
            <h2><?php _e('No Quizzes Found', 'timed-quiz-contest'); ?></h2>
            <p><?php _e('No quizzes have been created yet. Please create a quiz first to view results.', 'timed-quiz-contest'); ?></p>
            <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-primary">
                <?php _e('Create Quiz', 'timed-quiz-contest'); ?>
            </a>
        </div>
    <?php else: ?>
        <!-- Quiz Selection -->
        <div class="card">
            <h2><?php _e('Select Quiz to View Results', 'timed-quiz-contest'); ?></h2>
            <p><?php _e('Choose a quiz from the list below to view detailed results and generate PDF reports.', 'timed-quiz-contest'); ?></p>

            <!-- Export Information -->
            <div style="background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #0073aa;">
                <h4 style="margin-top: 0; color: #0073aa;">📄 Export Options</h4>
                <p style="margin-bottom: 10px;">Available export formats:</p>
                <ul style="margin: 0; padding-left: 20px;">
                    <li><strong>PDF Export:</strong> Professional PDF report with formatting and styling</li>
                    <li><strong>CSV Export:</strong> Spreadsheet-friendly format for data analysis</li>
                </ul>
                <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">Note: If PDF export fails, the system will automatically fall back to CSV export.</p>
            </div>

            <div class="tqc-quiz-grid">
                <?php foreach ($quiz_stats as $quiz_id => $stats): ?>
                    <div class="tqc-quiz-card">
                        <div class="tqc-quiz-header">
                            <h3><?php echo esc_html($stats['quiz']->title); ?></h3>
                            <span class="tqc-quiz-status <?php echo $stats['quiz']->is_active ? 'active' : 'inactive'; ?>">
                                <?php echo $stats['quiz']->is_active ? __('Active', 'timed-quiz-contest') : __('Inactive', 'timed-quiz-contest'); ?>
                            </span>
                        </div>

                        <div class="tqc-quiz-details">
                            <p><strong><?php _e('Time Limit:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($stats['quiz']->time_limit); ?> <?php _e('minutes', 'timed-quiz-contest'); ?></p>
                            <p><strong><?php _e('Participants:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html($stats['participants']); ?></p>
                            <p><strong><?php _e('Created:', 'timed-quiz-contest'); ?></strong> <?php echo esc_html(date('M j, Y', strtotime($stats['quiz']->created_date))); ?></p>
                        </div>

                        <div class="tqc-quiz-actions">
                            <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $quiz_id); ?>" class="button button-primary">
                                📊 <?php _e('View Results', 'timed-quiz-contest'); ?>
                            </a>

                            <?php if ($stats['participants'] > 0): ?>
                                <div class="tqc-export-options">
                                    <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $quiz_id . '&action=export_pdf'); ?>" class="button button-secondary">
                                        📄 <?php _e('Export PDF', 'timed-quiz-contest'); ?>
                                    </a>
                                    <a href="<?php echo admin_url('admin.php?page=tqc-results&quiz_id=' . $quiz_id . '&action=export_csv'); ?>" class="button button-secondary">
                                        📊 <?php _e('Export CSV', 'timed-quiz-contest'); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <h2><?php _e('Quick Actions', 'timed-quiz-contest'); ?></h2>
            <div class="tqc-quick-actions">
                <a href="<?php echo admin_url('admin.php?page=tqc-quizzes'); ?>" class="button button-secondary">
                    <?php _e('← Back to Quizzes', 'timed-quiz-contest'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=tqc-dashboard'); ?>" class="button button-secondary">
                    <?php _e('← Back to Dashboard', 'timed-quiz-contest'); ?>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .card {
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        max-width: 100% !important;
    }

    .tqc-quiz-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .tqc-quiz-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .tqc-quiz-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .tqc-quiz-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }

    .tqc-quiz-header h3 {
        margin: 0;
        color: #2c3e50;
        font-size: 18px;
    }

    .tqc-quiz-status {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: bold;
        text-transform: uppercase;
    }

    .tqc-quiz-status.active {
        background: #d4edda;
        color: #155724;
    }

    .tqc-quiz-status.inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .tqc-quiz-details {
        margin-bottom: 20px;
    }

    .tqc-quiz-details p {
        margin: 5px 0;
        color: #666;
    }

    .tqc-quiz-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .tqc-export-options {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .tqc-quick-actions {
        display: flex;
        gap: 15px;
        margin-top: 15px;
    }

    @media (max-width: 768px) {
        .tqc-quiz-grid {
            grid-template-columns: 1fr;
        }

        .tqc-quiz-actions {
            flex-direction: column;
        }

        .tqc-export-options {
            flex-direction: column;
        }

        .tqc-quick-actions {
            flex-direction: column;
        }
    }
</style>
