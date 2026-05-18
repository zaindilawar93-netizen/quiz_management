<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$attempt_id = isset($_GET['attempt_id']) ? intval($_GET['attempt_id']) : 0;

if ($attempt_id <= 0) {
    die("Invalid request.");
}

// Fetch the attempt details
$stmt = $pdo->prepare("
    SELECT a.*, u.name as user_name, q.title as quiz_title, q.total_marks 
    FROM attempts a 
    JOIN users u ON a.user_id = u.id 
    JOIN quizzes q ON a.quiz_id = q.id 
    WHERE a.id = ?
");
$stmt->execute([$attempt_id]);
$attempt = $stmt->fetch();

if (!$attempt) {
    die("Attempt not found.");
}

// Check authorization (only the student who took it or an admin can view it)
if ($_SESSION['user_role'] == 'student' && $attempt['user_id'] != $_SESSION['user_id']) {
    die("Unauthorized access.");
}

// Check if passed
if ($attempt['result'] != 'pass') {
    die("Certificate is only available for passed quizzes.");
}

$student_name = !empty($attempt['student_info_name']) ? $attempt['student_info_name'] : $attempt['user_name'];
$quiz_title = $attempt['quiz_title'];
$score = $attempt['score'];
$total_marks = $attempt['total_marks'];
$date_completed = date('F j, Y', strtotime($attempt['end_time']));
$certificate_id = "QF-" . str_pad($attempt['id'], 6, "0", STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate of Completion - <?php echo htmlspecialchars($student_name); ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700&family=Great+Vibes&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        :root {
            --cert-bg: #fff;
            --cert-border: #2c3e50;
            --cert-accent: #d4af37; /* Gold */
            --cert-text: #333;
        }

        body {
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            font-family: 'Montserrat', sans-serif;
        }

        .cert-container {
            position: relative;
            width: 1000px;
            height: 700px;
            background: var(--cert-bg);
            border: 15px solid var(--cert-border);
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
            box-sizing: border-box;
            background-image: radial-gradient(circle at center, #fff 0%, #fefdfa 100%);
        }

        .cert-inner-border {
            position: absolute;
            top: 15px;
            left: 15px;
            right: 15px;
            bottom: 15px;
            border: 3px solid var(--cert-accent);
            box-sizing: border-box;
            padding: 40px;
        }

        .cert-header {
            font-family: 'Cinzel', serif;
            color: var(--cert-border);
            font-size: 45px;
            font-weight: 700;
            letter-spacing: 5px;
            margin-top: 20px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .cert-subheader {
            font-size: 18px;
            color: #666;
            margin-bottom: 40px;
            letter-spacing: 2px;
        }

        .cert-presented-to {
            font-size: 22px;
            color: var(--cert-text);
            margin-bottom: 20px;
        }

        .cert-name {
            font-family: 'Great Vibes', cursive;
            font-size: 65px;
            color: var(--cert-border);
            margin-bottom: 30px;
            line-height: 1;
        }

        .cert-reason {
            font-size: 18px;
            color: #555;
            max-width: 600px;
            margin: 0 auto 40px auto;
            line-height: 1.6;
        }

        .cert-quiz-title {
            font-family: 'Cinzel', serif;
            font-size: 28px;
            font-weight: bold;
            color: var(--cert-accent);
            margin-top: 10px;
        }

        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 60px;
            padding: 0 60px;
        }

        .cert-signature {
            text-align: center;
            width: 250px;
        }

        .cert-signature .line {
            border-bottom: 2px solid var(--cert-text);
            margin-bottom: 10px;
            height: 40px;
            font-family: 'Great Vibes', cursive;
            font-size: 30px;
            line-height: 1;
        }

        .cert-signature .label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .cert-seal {
            width: 120px;
            height: 120px;
            background: var(--cert-accent);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 50px;
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
            border: 4px dashed white;
            outline: 2px solid var(--cert-accent);
            position: absolute;
            bottom: 50px;
            left: 50%;
            transform: translateX(-50%);
        }

        .cert-id {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 12px;
            color: #999;
            letter-spacing: 1px;
        }

        .action-buttons {
            position: fixed;
            top: 20px;
            right: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-left: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .btn-primary {
            background-color: #007bff;
            color: white;
        }

        .btn-primary:hover {
            background-color: #0056b3;
        }
        
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .action-buttons {
                display: none;
            }
            .cert-container {
                box-shadow: none;
                border: 10px solid var(--cert-border);
                width: 100%;
                height: 100vh;
                page-break-inside: avoid;
            }
            @page {
                size: landscape;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <div class="action-buttons">
        <a href="javascript:history.back()" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Go Back</a>
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print / Save PDF</button>
    </div>

    <div class="cert-container">
        <div class="cert-inner-border">
            
            <div class="cert-header">Certificate of Completion</div>
            <div class="cert-subheader">QUIZFLOW MANAGEMENT SYSTEM</div>

            <div class="cert-presented-to">This is proudly presented to</div>

            <div class="cert-name"><?php echo htmlspecialchars($student_name); ?></div>

            <div class="cert-reason">
                For successfully completing the assessment and achieving a score of 
                <strong><?php echo $score; ?> / <?php echo $total_marks; ?></strong> 
                in the following module:
                <div class="cert-quiz-title"><?php echo htmlspecialchars($quiz_title); ?></div>
            </div>

            <div class="cert-footer">
                <div class="cert-signature">
                    <div class="line"><?php echo date('M d, Y', strtotime($date_completed)); ?></div>
                    <div class="label">Date of Completion</div>
                </div>

                <div class="cert-signature">
                    <div class="line" style="font-family: 'Cinzel', serif; font-size: 22px;">QuizFlow Admin</div>
                    <div class="label">Authorized Signature</div>
                </div>
            </div>

            <div class="cert-seal">
                <i class="fas fa-award"></i>
            </div>
            
            <div class="cert-id">Certificate ID: <?php echo $certificate_id; ?></div>

        </div>
    </div>

</body>
</html>
