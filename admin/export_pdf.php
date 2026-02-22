<?php
// admin/export_pdf.php
require_once 'auth_check.php';
require_once '../config.php';

// Include FPDF
require_once 'fpdf/fpdf.php';

// Get parameters
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$selected_course = isset($_GET['course']) ? $_GET['course'] : '';

// Build WHERE clause
$where_conditions = ["a.date BETWEEN '$date_from' AND '$date_to'"];

if (!empty($selected_course)) {
    $where_conditions[] = "s.course = '$selected_course'";
}

$where = "WHERE " . implode(" AND ", $where_conditions);

// Get overall statistics
$overall_query = mysqli_query($conn, "
    SELECT 
        COUNT(DISTINCT a.student_id) as total_students,
        COUNT(*) as total_records,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    $where
");
$overall = mysqli_fetch_assoc($overall_query);

$total_records = $overall['total_records'] ?: 0;
$present_percentage = $total_records > 0 ? round(($overall['present_count'] / $total_records) * 100, 1) : 0;
$absent_percentage = $total_records > 0 ? round(($overall['absent_count'] / $total_records) * 100, 1) : 0;
$late_percentage = $total_records > 0 ? round(($overall['late_count'] / $total_records) * 100, 1) : 0;

// Get statistics by course
$course_stats = mysqli_query($conn, "
    SELECT 
        s.course,
        COUNT(DISTINCT s.id) as total_students,
        COUNT(a.id) as total_records,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count,
        ROUND(SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) / COUNT(a.id) * 100, 1) as attendance_rate
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id AND a.date BETWEEN '$date_from' AND '$date_to'
    " . (!empty($selected_course) ? "WHERE s.course = '$selected_course'" : "") . "
    GROUP BY s.course
    ORDER BY attendance_rate DESC
");

// Get detailed student attendance
$student_details = mysqli_query($conn, "
    SELECT 
        s.id,
        s.student_id,
        s.name,
        s.course,
        COUNT(a.id) as total_records,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count,
        ROUND(SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) / COUNT(a.id) * 100, 1) as attendance_rate
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id AND a.date BETWEEN '$date_from' AND '$date_to'
    " . (!empty($selected_course) ? "WHERE s.course = '$selected_course'" : "") . "
    GROUP BY s.id
    ORDER BY s.course, s.name
");

// Create PDF
class PDF extends FPDF {
    // Page header
    function Header() {
        // Logo (optional - unaweza kuondoa au kuweka logo yako)
        // $this->Image('logo.png', 10, 6, 30);
        
        // Title
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(41, 128, 185); // Blue color
        $this->Cell(0, 10, 'ATTENDANCE SYSTEM REPORT', 0, 1, 'C');
        
        // Subtitle
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 6, 'Generated on: ' . date('F j, Y g:i a'), 0, 1, 'C');
        
        // Line break
        $this->Ln(10);
        
        // Report period
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 6, 'Report Period: ' . date('M j, Y', strtotime($GLOBALS['date_from'])) . ' - ' . date('M j, Y', strtotime($GLOBALS['date_to'])), 0, 1);
        
        if (!empty($GLOBALS['selected_course'])) {
            $this->Cell(0, 6, 'Course: ' . $GLOBALS['selected_course'], 0, 1);
        }
        
        $this->Ln(5);
        
        // Draw line
        $this->SetDrawColor(41, 128, 185);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(10);
    }
    
    // Page footer
    function Footer() {
        // Position at 1.5 cm from bottom
        $this->SetY(-15);
        
        // Line
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(2);
        
        // Page number
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 5, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
    
    // Function to create a statistics card
    function StatsCard($title, $value, $percentage = null, $color = null) {
        $this->SetFillColor(245, 245, 245);
        $this->SetDrawColor(200, 200, 200);
        
        // Card background
        $this->Rect($this->GetX(), $this->GetY(), 45, 25, 'FD');
        
        // Title
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(100, 100, 100);
        $this->SetXY($this->GetX() + 2, $this->GetY() + 2);
        $this->Cell(41, 5, $title, 0, 2);
        
        // Value
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor($color ?: 41, 128, 185);
        $this->SetX($this->GetX() + 2);
        $this->Cell(41, 8, $value, 0, 2);
        
        // Percentage if provided
        if ($percentage !== null) {
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(150, 150, 150);
            $this->SetX($this->GetX() + 2);
            $this->Cell(41, 4, $percentage . '% of total', 0, 2);
        }
        
        $this->SetX($this->GetX() + 47);
    }
    
    // Function to create progress bar
    function ProgressBar($percentage, $width = 40, $color = null) {
        $x = $this->GetX();
        $y = $this->GetY();
        
        // Background
        $this->SetFillColor(230, 230, 230);
        $this->Rect($x, $y, $width, 4, 'F');
        
        // Fill
        $this->SetFillColor($color ?: 41, 128, 185);
        $this->Rect($x, $y, ($percentage / 100) * $width, 4, 'F');
        
        $this->SetXY($x + $width + 2, $y - 2);
        $this->SetFont('Arial', 'B', 7);
        $this->Cell(15, 4, $percentage . '%', 0, 2);
    }
}

// Create PDF instance
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 25);

// Store global variables for header
$GLOBALS['date_from'] = $date_from;
$GLOBALS['date_to'] = $date_to;
$GLOBALS['selected_course'] = $selected_course;

// Overall Statistics Section
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(41, 128, 185);
$pdf->Cell(0, 10, 'OVERALL STATISTICS', 0, 1);
$pdf->Ln(2);

// Statistics Cards
$pdf->StatsCard('Total Records', $total_records);
$pdf->StatsCard('Present', $overall['present_count'] ?: 0, $present_percentage, 46, 204, 113); // Green
$pdf->StatsCard('Absent', $overall['absent_count'] ?: 0, $absent_percentage, 231, 76, 60); // Red
$pdf->StatsCard('Late', $overall['late_count'] ?: 0, $late_percentage, 241, 196, 15); // Yellow
$pdf->Ln(15);

// Attendance Rate Progress Bar
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 8, 'Overall Attendance Rate: ' . $present_percentage . '%', 0, 1);
$pdf->SetX(20);
$pdf->ProgressBar($present_percentage, 150, 46, 204, 113);
$pdf->Ln(15);

// Course-wise Statistics
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(41, 128, 185);
$pdf->Cell(0, 10, 'COURSE-WISE ATTENDANCE', 0, 1);
$pdf->Ln(5);

if (mysqli_num_rows($course_stats) > 0) {
    // Table header
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(40, 8, 'Course', 1, 0, 'C', true);
    $pdf->Cell(20, 8, 'Students', 1, 0, 'C', true);
    $pdf->Cell(20, 8, 'Records', 1, 0, 'C', true);
    $pdf->Cell(20, 8, 'Present', 1, 0, 'C', true);
    $pdf->Cell(20, 8, 'Absent', 1, 0, 'C', true);
    $pdf->Cell(20, 8, 'Late', 1, 0, 'C', true);
    $pdf->Cell(30, 8, 'Rate', 1, 1, 'C', true);
    
    // Table data
    $pdf->SetFont('Arial', '', 9);
    while($course = mysqli_fetch_assoc($course_stats)) {
        $rate_color = $course['attendance_rate'] >= 75 ? 'G' : ($course['attendance_rate'] >= 50 ? 'Y' : 'R');
        
        $pdf->Cell(40, 7, $course['course'], 1);
        $pdf->Cell(20, 7, $course['total_students'], 1, 0, 'C');
        $pdf->Cell(20, 7, $course['total_records'], 1, 0, 'C');
        
        // Present (Green)
        $pdf->SetTextColor(46, 204, 113);
        $pdf->Cell(20, 7, $course['present_count'], 1, 0, 'C');
        
        // Absent (Red)
        $pdf->SetTextColor(231, 76, 60);
        $pdf->Cell(20, 7, $course['absent_count'], 1, 0, 'C');
        
        // Late (Yellow/Orange)
        $pdf->SetTextColor(241, 196, 15);
        $pdf->Cell(20, 7, $course['late_count'], 1, 0, 'C');
        
        // Rate (Color coded)
        $pdf->SetTextColor($rate_color == 'G' ? 46 : ($rate_color == 'Y' ? 241 : 231), 
                          $rate_color == 'G' ? 204 : ($rate_color == 'Y' ? 196 : 76), 
                          $rate_color == 'G' ? 113 : ($rate_color == 'Y' ? 15 : 60));
        $pdf->Cell(30, 7, $course['attendance_rate'] . '%', 1, 1, 'C');
        
        $pdf->SetTextColor(0, 0, 0); // Reset color
    }
} else {
    $pdf->SetFont('Arial', 'I', 10);
    $pdf->SetTextColor(150, 150, 150);
    $pdf->Cell(0, 10, 'No course data available for the selected period', 0, 1, 'C');
}

$pdf->Ln(15);

// Detailed Student Report
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(41, 128, 185);
$pdf->Cell(0, 10, 'DETAILED STUDENT ATTENDANCE', 0, 1);
$pdf->Ln(5);

if (mysqli_num_rows($student_details) > 0) {
    // Table header
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(25, 8, 'Student ID', 1, 0, 'C', true);
    $pdf->Cell(40, 8, 'Name', 1, 0, 'C', true);
    $pdf->Cell(25, 8, 'Course', 1, 0, 'C', true);
    $pdf->Cell(15, 8, 'Total', 1, 0, 'C', true);
    $pdf->Cell(15, 8, 'P', 1, 0, 'C', true);
    $pdf->Cell(15, 8, 'A', 1, 0, 'C', true);
    $pdf->Cell(15, 8, 'L', 1, 0, 'C', true);
    $pdf->Cell(20, 8, 'Rate', 1, 1, 'C', true);
    
    // Table data
    $pdf->SetFont('Arial', '', 8);
    while($student = mysqli_fetch_assoc($student_details)) {
        $rate = $student['attendance_rate'] ?: 0;
        $rate_color = $rate >= 75 ? 46 : ($rate >= 50 ? 241 : 231);
        
        // Check if we need a new page
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
        }
        
        $pdf->Cell(25, 6, substr($student['student_id'], 0, 15), 1);
        $pdf->Cell(40, 6, substr($student['name'], 0, 20), 1);
        $pdf->Cell(25, 6, $student['course'], 1, 0, 'C');
        $pdf->Cell(15, 6, $student['total_records'], 1, 0, 'C');
        
        // Present
        $pdf->SetTextColor(46, 204, 113);
        $pdf->Cell(15, 6, $student['present_count'], 1, 0, 'C');
        
        // Absent
        $pdf->SetTextColor(231, 76, 60);
        $pdf->Cell(15, 6, $student['absent_count'], 1, 0, 'C');
        
        // Late
        $pdf->SetTextColor(241, 196, 15);
        $pdf->Cell(15, 6, $student['late_count'], 1, 0, 'C');
        
        // Rate
        $pdf->SetTextColor($rate_color, $rate_color == 46 ? 204 : ($rate_color == 241 ? 196 : 76), 
                          $rate_color == 46 ? 113 : ($rate_color == 241 ? 15 : 60));
        $pdf->Cell(20, 6, $rate . '%', 1, 1, 'C');
        
        $pdf->SetTextColor(0, 0, 0);
    }
} else {
    $pdf->SetFont('Arial', 'I', 10);
    $pdf->SetTextColor(150, 150, 150);
    $pdf->Cell(0, 10, 'No student attendance data available for the selected period', 0, 1, 'C');
}

// Summary at the end
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->SetTextColor(41, 128, 185);
$pdf->Cell(0, 20, 'REPORT SUMMARY', 0, 1, 'C');

$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(0, 0, 0);

$summary_data = [
    ['Report Period:', date('F j, Y', strtotime($date_from)) . ' - ' . date('F j, Y', strtotime($date_to))],
    ['Total Students:', $overall['total_students'] ?: 0],
    ['Total Attendance Records:', $total_records],
    ['Total Present:', $overall['present_count'] ?: 0 . ' (' . $present_percentage . '%)'],
    ['Total Absent:', $overall['absent_count'] ?: 0 . ' (' . $absent_percentage . '%)'],
    ['Total Late:', $overall['late_count'] ?: 0 . ' (' . $late_percentage . '%)'],
    ['Generated By:', $_SESSION['full_name']],
    ['Generated On:', date('F j, Y g:i a')]
];

foreach($summary_data as $row) {
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(50, 8, $row[0], 0);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(0, 8, $row[1], 0, 1);
}

// Output PDF
$filename = 'Attendance_Report_' . date('Y-m-d') . '.pdf';
$pdf->Output($filename, 'I'); // 'I' for inline view, 'D' for download
?>