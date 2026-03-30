<?php
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$result_id = isset($_GET['result_id']) ? (int)$_GET['result_id'] : 0;

if($result_id == 0) {
    redirect('result.php');
}

$result = $conn->query("SELECT r.*, q.title as quiz_title, q.passing_score, u.username 
                        FROM results r 
                        JOIN quizzes q ON r.quiz_id = q.id 
                        JOIN users u ON r.user_id = u.id 
                        WHERE r.id = $result_id AND r.user_id = {$_SESSION['user_id']}");

if($result->num_rows == 0) {
    redirect('result.php');
}

$data = $result->fetch_assoc();

if(!$data['passed']) {
    redirect('result.php?id=' . $result_id);
}

// Generate unique certificate number
$certificate_number = 'CERT-' . str_pad($data['id'], 6, '0', STR_PAD_LEFT) . '-' . date('Ymd');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate - <?php echo SITE_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            font-family: 'Georgia', serif;
        }
        
        .certificate-wrapper {
            max-width: 900px;
            width: 100%;
        }
        
        .certificate {
            background: white;
            padding: 60px;
            border: 20px solid #007bff;
            position: relative;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            width: 100%;
            margin-bottom: 30px;
        }
        
        .certificate::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 15px;
            right: 15px;
            bottom: 15px;
            border: 3px solid #ffc107;
            pointer-events: none;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 100px;
            color: rgba(0,123,255,0.05);
            white-space: nowrap;
            font-weight: bold;
            pointer-events: none;
            z-index: 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            z-index: 1;
        }
        
        .header h1 {
            font-size: 48px;
            color: #007bff;
            text-transform: uppercase;
            letter-spacing: 5px;
            margin-bottom: 10px;
        }
        
        .header h2 {
            font-size: 24px;
            color: #6c757d;
            font-style: italic;
        }
        
        .content {
            text-align: center;
            margin: 40px 0;
            position: relative;
            z-index: 1;
        }
        
        .content p {
            font-size: 24px;
            color: #343a40;
            margin: 20px 0;
        }
        
        .content .name {
            font-size: 42px;
            color: #007bff;
            font-weight: bold;
            text-transform: uppercase;
            margin: 20px 0;
            border-bottom: 3px solid #ffc107;
            display: inline-block;
            padding-bottom: 10px;
        }
        
        .content .quiz-title {
            font-size: 36px;
            color: #28a745;
            font-weight: bold;
            margin: 20px 0;
        }
        
        .content .score {
            font-size: 32px;
            color: #dc3545;
            margin: 20px 0;
            font-weight: bold;
        }
        
        .content .score-detail {
            font-size: 18px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .footer {
            margin-top: 60px;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .date {
            font-size: 18px;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .date strong {
            color: #343a40;
        }
        
        .certificate-id {
            font-size: 14px;
            color: #999;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #dee2e6;
            font-family: monospace;
        }
        
        .qr-section {
            margin-top: 20px;
            opacity: 0.7;
        }
        
        .qr-placeholder {
            width: 80px;
            height: 80px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #999;
        }
        
        .actions {
            text-align: center;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            min-width: 200px;
        }
        
        .btn-primary {
            background: #007bff;
            box-shadow: 0 5px 15px rgba(0,123,255,0.3);
        }
        
        .btn-primary:hover {
            background: #0056b3;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,123,255,0.4);
        }
        
        .btn-success {
            background: #28a745;
            box-shadow: 0 5px 15px rgba(40,167,69,0.3);
        }
        
        .btn-success:hover {
            background: #218838;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40,167,69,0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            box-shadow: 0 5px 15px rgba(108,117,125,0.3);
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108,117,125,0.4);
        }
        
        .btn i {
            font-size: 20px;
        }
        
        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .actions {
                display: none;
            }
            .certificate {
                border: 20px solid #007bff;
                box-shadow: none;
                margin: 0;
                page-break-after: avoid;
            }
            .watermark {
                color: rgba(0,123,255,0.1);
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .certificate {
            animation: fadeIn 1s ease;
        }
    </style>
</head>
<body>
    <div class="certificate-wrapper">
        <div class="certificate" id="certificate">
            <div class="watermark"><?php echo SITE_NAME; ?></div>
            
            <div class="header">
                <h1><?php echo SITE_NAME; ?></h1>
                <h2>Certificate of Achievement</h2>
            </div>
            
            <div class="content">
                <p>This is to certify that</p>
                <div class="name"><?php echo strtoupper($data['username']); ?></div>
                <p>has successfully completed</p>
                <div class="quiz-title"><?php echo strtoupper($data['quiz_title']); ?></div>
                <p>with outstanding performance</p>
                <div class="score">
                    <?php echo $data['score']; ?>/<?php echo $data['total_questions']; ?>
                    <div class="score-detail">(<?php echo round($data['percentage'], 1); ?>%)</div>
                </div>
            </div>
            
            <div class="footer">
                <div class="date">
                    <strong>Date:</strong> <?php echo date('F j, Y', strtotime($data['completed_at'])); ?>
                </div>
                <div class="certificate-id">
                    Certificate ID: <?php echo $certificate_number; ?>
                </div>
                <div class="qr-section">
                    <div class="qr-placeholder">
                        ✓ Verified
                    </div>
                </div>
            </div>
        </div>
        
        <div class="actions">
            <button onclick="downloadCertificate()" class="btn btn-success">
                <i>📥</i> Download PDF
            </button>
            <button onclick="window.print()" class="btn btn-primary">
                <i>🖨️</i> Print
            </button>
            <a href="result.php?id=<?php echo $result_id; ?>" class="btn btn-secondary">
                <i>←</i> Back
            </a>
        </div>
    </div>

    <script>
        function downloadCertificate() {
            // Get the certificate element
            const certificate = document.getElementById('certificate');
            
            // Store original styles
            const originalActions = document.querySelector('.actions').style.display;
            
            // Hide actions for PDF
            document.querySelector('.actions').style.display = 'none';
            
            // Configure html2pdf options
            const options = {
                margin:        [0.5, 0.5, 0.5, 0.5],
                filename:     '<?php echo $certificate_number; ?>.pdf',
                image:        { type: 'jpeg', quality: 1 },
                html2canvas:  { scale: 2, letterRendering: true },
                jsPDF:        { unit: 'in', format: 'a4', orientation: 'landscape' }
            };
            
            // Use html2pdf if available, otherwise fallback to print
            if (typeof html2pdf !== 'undefined') {
                html2pdf().set(options).from(certificate).save();
            } else {
                // Fallback: Use browser's print with PDF save
                window.print();
            }
            
            // Restore actions after a delay
            setTimeout(() => {
                document.querySelector('.actions').style.display = originalActions;
            }, 1000);
        }
        
        // Alternative method using browser's print to PDF
        function downloadAsPDF() {
            window.print();
            // User can choose "Save as PDF" from print dialog
        }
    </script>
    
    <!-- Optional: Include html2pdf library for better PDF generation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
</body>
</html>