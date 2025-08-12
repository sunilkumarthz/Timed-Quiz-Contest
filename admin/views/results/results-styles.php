<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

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

    .tqc-user-info,
    .tqc-quiz-summary,
    .tqc-detailed-answers {
        margin-bottom: 30px;
    }

    .tqc-summary-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }

    .tqc-stat {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        text-align: center;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .tqc-stat-label {
        display: block;
        font-size: 12px;
        opacity: 0.9;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .tqc-stat-value {
        display: block;
        font-size: 28px;
        font-weight: bold;
    }

    .tqc-question-report {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        border-left: 4px solid #ddd;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }

    .tqc-question-report:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .tqc-question-report.correct {
        border-left-color: #28a745;
        background: linear-gradient(135deg, #f8fff9 0%, #e8f5e8 100%);
    }

    .tqc-question-report.incorrect {
        border-left-color: #dc3545;
        background: linear-gradient(135deg, #fff8f8 0%, #ffe8e8 100%);
    }

    .tqc-question-report.skipped {
        border-left-color: #ffc107;
        background: linear-gradient(135deg, #fffef8 0%, #fff8e8 100%);
    }

    .tqc-question-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .tqc-question-header h4 {
        margin: 0;
        color: #2c3e50;
        font-size: 18px;
    }

    .tqc-status-correct {
        color: #28a745;
        font-weight: bold;
        background: #d4edda;
        padding: 4px 8px;
        border-radius: 4px;
    }

    .tqc-status-incorrect {
        color: #dc3545;
        font-weight: bold;
        background: #f8d7da;
        padding: 4px 8px;
        border-radius: 4px;
    }

    .tqc-status-skipped {
        color: #ffc107;
        font-weight: bold;
        background: #fff3cd;
        padding: 4px 8px;
        border-radius: 4px;
    }

    .tqc-question-text {
        font-size: 16px;
        margin-bottom: 15px;
        color: #333;
        line-height: 1.6;
    }

    .tqc-options-list {
        margin-bottom: 15px;
    }

    .tqc-option-item {
        padding: 12px 15px;
        margin: 8px 0;
        border-radius: 8px;
        background: #fff;
        border: 2px solid #ddd;
        transition: all 0.3s ease;
    }

    .tqc-option-item:hover {
        transform: translateX(5px);
    }

    .tqc-option-item.correct-answer {
        background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
        border-color: #28a745;
    }

    .tqc-option-item.selected-answer {
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        border-color: #2196f3;
    }

    .tqc-option-item.wrong-answer {
        background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
        border-color: #dc3545;
    }

    .tqc-option-label {
        font-weight: bold;
        margin-right: 10px;
        color: #666;
    }

    .tqc-option-indicator {
        float: right;
        color: #28a745;
        font-weight: bold;
        font-size: 18px;
    }

    .tqc-question-stats {
        display: flex;
        gap: 20px;
        font-size: 14px;
        color: #666;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }

    .tqc-stat-item {
        display: flex;
        gap: 5px;
        align-items: center;
    }

    .tqc-print-section {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #eee;
        text-align: center;
    }

    /* Export Section Styles */
    .tqc-export-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        text-align: center;
    }

    .tqc-export-section h3 {
        margin: 0 0 10px 0;
        font-size: 18px;
    }

    .tqc-export-section p {
        margin: 0 0 15px 0;
        opacity: 0.9;
    }

    .tqc-export-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .tqc-export-buttons .button {
        background: rgba(255, 255, 255, 0.2);
        border: 2px solid rgba(255, 255, 255, 0.3);
        color: white;
        padding: 12px 24px;
        border-radius: 25px;
        font-weight: bold;
        transition: all 0.3s ease;
        backdrop-filter: blur(10px);
    }

    .tqc-export-buttons .button:hover {
        background: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.5);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .tqc-export-buttons .button-primary {
        background: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.5);
    }

    .tqc-export-buttons .button-primary:hover {
        background: rgba(255, 255, 255, 0.4);
        border-color: rgba(255, 255, 255, 0.6);
    }

    /* Prize Distribution Styles */
    .tqc-prize-distribution {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
    }

    .tqc-prize-distribution h3 {
        margin: 0 0 15px 0;
        text-align: center;
    }

    .tqc-prizes {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }

    .tqc-prize-category {
        background: rgba(255, 255, 255, 0.1);
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        backdrop-filter: blur(10px);
    }

    .tqc-prize-category h4 {
        margin: 0 0 8px 0;
        font-size: 16px;
    }

    .tqc-prize-category p {
        margin: 0;
        font-size: 14px;
        opacity: 0.9;
    }

    /* Winner Row Styles */
    .tqc-winner-row {
        background: linear-gradient(135deg, #fff8e1 0%, #fff3cd 100%);
        animation: winnerGlow 2s ease-in-out infinite alternate;
    }

    @keyframes winnerGlow {
        from {
            box-shadow: 0 0 5px rgba(255, 215, 0, 0.3);
        }

        to {
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.6);
        }
    }

    .tqc-rank-badge {
        display: inline-block;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        text-align: center;
        line-height: 30px;
        font-weight: bold;
        color: white;
    }

    .tqc-rank-1 {
        background: linear-gradient(135deg, #fff8e1 0%, #fff3cd 100%);
        border-left: 4px solid #ffd700;
    }

    .tqc-rank-1 .tqc-rank-badge {
        background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        color: #333;
    }

    .tqc-rank-2 {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-left: 4px solid #c0c0c0;
    }

    .tqc-rank-2 .tqc-rank-badge {
        background: linear-gradient(135deg, #c0c0c0 0%, #e0e0e0 100%);
        color: #333;
    }

    .tqc-rank-3 {
        background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
        border-left: 4px solid #cd7f32;
    }

    .tqc-rank-3 .tqc-rank-badge {
        background: linear-gradient(135deg, #cd7f32 0%, #daa520 100%);
        color: white;
    }

    /* Tie Scenarios Styles */
    .tqc-tie-scenarios {
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        margin: 20px 0;
        border-left: 4px solid #ffc107;
    }

    .tqc-tie-scenarios h3 {
        margin: 0 0 15px 0;
        color: #333;
    }

    .tqc-tie-group {
        background: white;
        border-radius: 8px;
        padding: 15px;
        margin: 15px 0;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .tqc-tie-group h4 {
        margin: 0 0 10px 0;
        color: #333;
    }

    .tqc-tied-users {
        margin: 10px 0;
    }

    .tqc-tied-user {
        display: inline-block;
        background: #e9ecef;
        padding: 5px 10px;
        border-radius: 15px;
        margin: 2px;
        font-size: 14px;
    }

    /* Winner Section Styles */
    .tqc-winner-section {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        text-align: center;
        margin: 20px 0;
    }

    .tqc-winner-section h3 {
        margin: 0 0 15px 0;
    }

    .tqc-winner-section button {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
        color: white;
        padding: 15px 30px;
        border-radius: 30px;
        font-weight: bold;
        font-size: 16px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .tqc-winner-section button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        background: linear-gradient(135deg, #20c997 0%, #28a745 100%);
    }

    /* Spin Wheel Button Styles */
    .tqc-spin-wheel-btn {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: white;
        padding: 10px 20px;
        border-radius: 25px;
        font-weight: bold;
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .tqc-spin-wheel-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    }

    /* Modal Styles */
    .tqc-modal {
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
    }

    .tqc-modal-content {
        position: relative;
        background-color: #fefefe;
        margin: 5% auto;
        padding: 20px;
        border-radius: 12px;
        width: 80%;
        max-width: 600px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }

    .tqc-modal-close {
        position: absolute;
        right: 20px;
        top: 15px;
        color: #aaa;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: color 0.3s ease;
    }

    .tqc-modal-close:hover {
        color: #333;
    }

    /* Wheel Styles */
    .tqc-wheel-section {
        text-align: center;
    }

    .tqc-wheel {
        width: 300px;
        height: 300px;
        border-radius: 50%;
        margin: 20px auto;
        position: relative;
        background: conic-gradient(from 0deg, #ff6b6b, #4ecdc4, #45b7d1, #96ceb4, #ffeaa7, #dda0dd, #98d8c8, #f7dc6f);
        transition: transform 3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    .tqc-wheel-spinning {
        animation: spin 3s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(1800deg);
        }
    }

    .tqc-winner-result {
        margin-top: 20px;
        padding: 20px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border-radius: 12px;
        text-align: center;
    }

    @media print {

        .tqc-print-section,
        .wrap h1,
        .card h2,
        .tqc-tie-scenarios,
        .tqc-winner-section {
            display: none !important;
        }

        .tqc-question-report {
            page-break-inside: avoid;
        }
    }

    @media (max-width: 768px) {
        .tqc-summary-stats {
            grid-template-columns: 1fr;
        }

        .tqc-prizes {
            grid-template-columns: 1fr;
        }

        .tqc-export-buttons {
            flex-direction: column;
            align-items: center;
        }

        .tqc-export-buttons .button {
            width: 100%;
            max-width: 250px;
        }

        .tqc-modal-content {
            width: 95%;
            margin: 10% auto;
        }

        .tqc-wheel {
            width: 250px;
            height: 250px;
        }

        .tqc-tie-scenarios {
            padding: 15px;
        }

        .tqc-tie-group {
            padding: 10px;
        }

        .tqc-tied-users {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }

        .tqc-tied-user {
            font-size: 12px;
            padding: 3px 8px;
        }
    }
</style>
