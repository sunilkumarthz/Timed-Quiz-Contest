<?php

/**
 * PDF Generator Class for Timed Quiz Contest
 *
 * This class provides PDF generation functionality with multiple fallback options.
 * It tries to use TCPDF if available, falls back to HTML-to-PDF conversion,
 * and finally provides CSV export as a last resort.
 */

class TQC_PDF_Generator
{
    /**
     * Generate PDF with multiple fallback options
     *
     * @param string $html The HTML content to convert
     * @param string $filename The filename for the PDF
     * @return void
     */
    public static function generate_pdf($html, $filename = 'document.pdf')
    {
        // Try multiple PDF generation methods
        if (self::try_tcpdf_generation($html, $filename)) {
            return;
        }
        
        if (self::try_mpdf_generation($html, $filename)) {
            return;
        }
        
        if (self::try_html_to_pdf_conversion($html, $filename)) {
            return;
        }
        
        // Final fallback: CSV export
        self::fallback_to_csv_export($html, $filename);
    }

    /**
     * Try to generate PDF using TCPDF
     */
    private static function try_tcpdf_generation($html, $filename)
    {
        try {
            // Check if TCPDF is available
            if (!class_exists('TCPDF')) {
                return false;
            }

            // Create new PDF document
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

            // Set document information
            $pdf->SetCreator('Timed Quiz Contest Plugin');
            $pdf->SetAuthor('WordPress Admin');
            $pdf->SetTitle('Quiz Results Report');

            // Set default header data
            $pdf->SetHeaderData('', 0, 'Quiz Results Report', 'Generated on ' . date('F j, Y g:i A'));

            // Set header and footer fonts
            $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
            $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

            // Set default monospaced font
            $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

            // Set margins
            $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
            $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
            $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

            // Set auto page breaks
            $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

            // Set image scale factor
            $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

            // Add a page
            $pdf->AddPage();

            // Set font
            $pdf->SetFont('helvetica', '', 10);

            // Convert HTML to PDF
            $pdf->writeHTML($html, true, false, true, false, '');

            // Output PDF
            $pdf->Output($filename, 'D');
            return true;

        } catch (Exception $e) {
            error_log('TCPDF generation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Try to generate PDF using mPDF
     */
    private static function try_mpdf_generation($html, $filename)
    {
        try {
            // Check if mPDF is available
            if (!class_exists('Mpdf\Mpdf')) {
                return false;
            }

            // Create new mPDF instance
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 15,
                'margin_right' => 15,
                'margin_top' => 16,
                'margin_bottom' => 16,
                'margin_header' => 9,
                'margin_footer' => 9,
            ]);

            // Set document properties
            $mpdf->SetTitle('Quiz Results Report');
            $mpdf->SetAuthor('WordPress Admin');
            $mpdf->SetCreator('Timed Quiz Contest Plugin');

            // Add content
            $mpdf->WriteHTML($html);

            // Output PDF
            $mpdf->Output($filename, 'D');
            return true;

        } catch (Exception $e) {
            error_log('mPDF generation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Try HTML to PDF conversion using browser print functionality
     */
    private static function try_html_to_pdf_conversion($html, $filename)
    {
        try {
            // Set headers for PDF download
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            // Output HTML that can be printed as PDF
            echo $html;
            exit;

        } catch (Exception $e) {
            error_log('HTML to PDF conversion failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Fallback to CSV export
     */
    private static function fallback_to_csv_export($html, $filename)
    {
        try {
            // Extract data from HTML and convert to CSV
            $csv_data = self::extract_csv_data_from_html($html);
            
            // Set headers for CSV download
            $csv_filename = str_replace('.pdf', '.csv', $filename);
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $csv_filename . '"');
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            // Output CSV
            echo $csv_data;
            exit;

        } catch (Exception $e) {
            error_log('CSV export failed: ' . $e->getMessage());
            wp_die('Export failed. Please try again or contact support.');
        }
    }

    /**
     * Extract CSV data from HTML content
     */
    private static function extract_csv_data_from_html($html)
    {
        // Create a simple CSV structure
        $csv_data = "Quiz Results Report\n";
        $csv_data .= "Generated on: " . date('F j, Y g:i A') . "\n\n";
        
        // Extract table data if present
        if (preg_match('/<table[^>]*>(.*?)<\/table>/s', $html, $matches)) {
            $table_html = $matches[1];
            
            // Extract headers
            if (preg_match('/<thead[^>]*>(.*?)<\/thead>/s', $table_html, $thead_matches)) {
                $headers = array();
                preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $thead_matches[1], $header_matches);
                foreach ($header_matches[1] as $header) {
                    $headers[] = strip_tags($header);
                }
                $csv_data .= implode(',', $headers) . "\n";
            }
            
            // Extract rows
            if (preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $table_html, $tbody_matches)) {
                preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $tbody_matches[1], $row_matches);
                foreach ($row_matches[1] as $row) {
                    $cells = array();
                    preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $cell_matches);
                    foreach ($cell_matches[1] as $cell) {
                        $cells[] = '"' . str_replace('"', '""', strip_tags($cell)) . '"';
                    }
                    $csv_data .= implode(',', $cells) . "\n";
                }
            }
        }
        
        return $csv_data;
    }

    /**
     * Generate a simple HTML template for PDF
     *
     * @param string $title The document title
     * @param string $content The main content
     * @param array $options Additional options
     * @return string The complete HTML document
     */
    public static function create_html_template($title, $content, $options = array())
    {
        $default_options = array(
            'orientation' => 'portrait',
            'page_size' => 'A4',
            'margin' => '20px',
            'font_family' => 'Arial, sans-serif',
            'header' => '',
            'footer' => ''
        );

        $options = wp_parse_args($options, $default_options);

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . esc_html($title) . '</title>
    <style>
        @page {
            size: ' . $options['page_size'] . ' ' . $options['orientation'] . ';
            margin: ' . $options['margin'] . ';
        }

        body {
            font-family: ' . $options['font_family'] . ';
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }

        .header h1 {
            margin: 0;
            color: #2c3e50;
            font-size: 24px;
        }

        .header h2 {
            margin: 10px 0 0 0;
            color: #34495e;
            font-size: 18px;
        }

        .content {
            margin-bottom: 30px;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .stat-box {
            border: 1px solid #ddd;
            padding: 15px;
            text-align: center;
            margin: 5px;
            display: inline-block;
            min-width: 120px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            display: block;
        }

        .stat-label {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            text-transform: uppercase;
        }

        .question-report {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }

        .question-report.correct {
            border-left: 4px solid #28a745;
        }

        .question-report.incorrect {
            border-left: 4px solid #dc3545;
        }

        .question-report.skipped {
            border-left: 4px solid #ffc107;
        }

        .question-header {
            background-color: #f8f9fa;
            padding: 10px;
            margin: -15px -15px 15px -15px;
            border-bottom: 1px solid #ddd;
        }

        .option-item {
            padding: 5px 10px;
            margin: 2px 0;
            border-radius: 3px;
        }

        .option-item.correct {
            background-color: #d4edda;
            border: 1px solid #28a745;
        }

        .option-item.selected {
            background-color: #cce5ff;
            border: 1px solid #007bff;
        }

        .option-item.wrong {
            background-color: #f8d7da;
            border: 1px solid #dc3545;
        }

        @media print {
            body {
                font-size: 12px;
            }

            .header h1 {
                font-size: 20px;
            }

            .header h2 {
                font-size: 16px;
            }

            .stat-value {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>' . esc_html($title) . '</h1>
        <p>Generated on: ' . date('F j, Y g:i A') . '</p>
        ' . $options['header'] . '
    </div>

    <div class="content">
        ' . $content . '
    </div>

    <div class="footer">
        <p>This report was generated by the Timed Quiz Contest plugin.</p>
        <p>Thank you for participating in our quiz!</p>
        ' . $options['footer'] . '
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Generate quiz results PDF
     *
     * @param object $quiz The quiz object
     * @param array $results The quiz results
     * @return string The PDF content
     */
    public static function generate_quiz_results_pdf($quiz, $results)
    {
        $content = '<h3>Quiz Information</h3>
        <p><strong>Description:</strong> ' . esc_html($quiz->description) . '</p>
        <p><strong>Time Limit:</strong> ' . esc_html($quiz->time_limit) . ' minutes</p>
        <p><strong>Total Participants:</strong> ' . count($results) . '</p>

        <h3>Results Summary</h3>
        <table>
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Score</th>
                    <th>Correct Answers</th>
                    <th>Time Taken</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>';

        $database = new TQC_Database();
        $rank = 1;
        foreach ($results as $result) {
            $user = $database->get_user_by_id($result->user_id);
            if (!$user) continue;

            $content .= '<tr>
                <td>' . $rank . '</td>
                <td>' . esc_html($user->full_name) . '</td>
                <td>' . esc_html($user->email) . '</td>
                <td><strong>' . esc_html($result->score) . '</strong></td>
                <td>' . esc_html($result->correct_answers) . '/' . esc_html($result->total_questions) . '</td>
                <td>' . esc_html(floor($result->time_taken / 60)) . ':' . esc_html(str_pad($result->time_taken % 60, 2, '0', STR_PAD_LEFT)) . '</td>
                <td>' . esc_html(date('M j, Y g:i A', strtotime($result->completed_date))) . '</td>
            </tr>';
            $rank++;
        }

        $content .= '</tbody></table>';

        return self::create_html_template(
            'Quiz Results - ' . esc_html($quiz->title),
            $content,
            array(
                'header' => '<p><strong>Quiz:</strong> ' . esc_html($quiz->title) . '</p>'
            )
        );
    }

    /**
     * Generate individual result PDF
     *
     * @param object $quiz The quiz object
     * @param array $user_info User information
     * @param array $detailed_answers Detailed answers
     * @return string The PDF content
     */
    public static function generate_individual_result_pdf($quiz, $user_info, $detailed_answers)
    {
        // Calculate summary statistics
        $total_questions = count($detailed_answers);
        $correct_answers = 0;
        $skipped_questions = 0;
        $total_time = 0;
        $total_score = 0;

        foreach ($detailed_answers as $answer) {
            if ($answer->is_correct) $correct_answers++;
            if ($answer->is_skipped) $skipped_questions++;
            $total_time += $answer->time_spent;
            $total_score = $answer->score;
        }

        $content = '<h3>Participant Information</h3>
        <p><strong>Name:</strong> ' . esc_html($user_info['full_name']) . '</p>
        <p><strong>Email:</strong> ' . esc_html($user_info['email']) . '</p>
        <p><strong>College/Company:</strong> ' . esc_html($user_info['college_company']) . '</p>

        <h3>Quiz Summary</h3>
        <div style="text-align: center; margin: 20px 0;">
            <div class="stat-box">
                <span class="stat-value">' . esc_html($total_score) . '</span>
                <span class="stat-label">Final Score</span>
            </div>
            <div class="stat-box">
                <span class="stat-value">' . esc_html($correct_answers) . '/' . esc_html($total_questions) . '</span>
                <span class="stat-label">Correct Answers</span>
            </div>
            <div class="stat-box">
                <span class="stat-value">' . esc_html($skipped_questions) . '</span>
                <span class="stat-label">Skipped Questions</span>
            </div>
            <div class="stat-box">
                <span class="stat-value">' . esc_html(floor($total_time / 60)) . ':' . esc_html(str_pad($total_time % 60, 2, '0', STR_PAD_LEFT)) . '</span>
                <span class="stat-label">Total Time</span>
            </div>
        </div>

        <h3>Question-by-Question Analysis</h3>';

        foreach ($detailed_answers as $index => $answer) {
            $status_class = $answer->is_correct ? 'correct' : ($answer->is_skipped ? 'skipped' : 'incorrect');
            $status_text = $answer->is_correct ? 'Correct' : ($answer->is_skipped ? 'Skipped' : 'Incorrect');

            $content .= '<div class="question-report ' . $status_class . '">
                <div class="question-header">
                    <h4>Question ' . ($index + 1) . ' - ' . $status_text . '</h4>
                </div>
                <p><strong>Question:</strong> ' . esc_html($answer->question_title) . '</p>
                <p><strong>Your Answer:</strong> ' . esc_html($answer->user_answer) . '</p>
                <p><strong>Correct Answer:</strong> ' . esc_html($answer->correct_answer) . '</p>
                <p><strong>Time Spent:</strong> ' . esc_html($answer->time_spent) . ' seconds</p>
                <p><strong>Points:</strong> ' . esc_html($answer->points_earned) . '</p>
            </div>';
        }

        return self::create_html_template(
            'Quiz Report - ' . esc_html($user_info['full_name']),
            $content,
            array(
                'header' => '<p><strong>Quiz:</strong> ' . esc_html($quiz->title) . '</p>',
                'footer' => '<p><strong>Final Message:</strong> Congratulations on completing the quiz! Your performance demonstrates your knowledge and skills. Keep learning and improving!</p>'
            )
        );
    }
}
