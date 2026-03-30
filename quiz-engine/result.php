<?php require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$result_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($result_id) {
    $result = $conn->query("SELECT r.*, q.title as quiz_title, q.passing_score, u.username 
                            FROM results r 
                            JOIN quizzes q ON r.quiz_id = q.id 
                            JOIN users u ON r.user_id = u.id 
                            WHERE r.id = $result_id AND r.user_id = {$_SESSION['user_id']}");
    
    if($result->num_rows == 0) {
        redirect('result.php');
    }
    
    $data = $result->fetch_assoc();
} else {
    $results = $conn->query("SELECT r.*, q.title as quiz_title 
                             FROM results r 
                             JOIN quizzes q ON r.quiz_id = q.id 
                             WHERE r.user_id = {$_SESSION['user_id']} 
                             ORDER BY r.completed_at DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .result-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            margin: 30px auto;
            border: 5px solid;
            font-weight: bold;
        }
        .score-circle.pass { border-color: #28a745; color: #28a745; }
        .score-circle.fail { border-color: #dc3545; color: #dc3545; }
        .score-number { font-size: 2.5rem; }
        .score-percent { font-size: 1.5rem; }
        .certificate-section {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 30px;
            border-radius: 10px;
            margin: 30px 0;
        }
        .results-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .results-table th {
            background: #007bff;
            color: white;
            padding: 15px;
        }
        .results-table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
        }
        .status-badge.passed { background: #d4edda; color: #155724; }
        .status-badge.failed { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php"><?php echo SITE_NAME; ?></a>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="quiz.php" class="nav-link">Take Quiz</a>
                <a href="logout.php" class="nav-link">Logout (<?php echo $_SESSION['username']; ?>)</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if(isset($data)): ?>
            <div class="result-card">
                <h1>Quiz Results</h1>
                <h2><?php echo htmlspecialchars($data['quiz_title']); ?></h2>
                
                <div class="score-circle <?php echo $data['passed'] ? 'pass' : 'fail'; ?>">
                    <span class="score-number"><?php echo $data['score']; ?>/<?php echo $data['total_questions']; ?></span>
                    <span class="score-percent"><?php echo round($data['percentage'], 1); ?>%</span>
                </div>
                
                <p><strong>Completed:</strong> <?php echo date('F j, Y, g:i a', strtotime($data['completed_at'])); ?></p>
                
                <?php if($data['passed']): ?>
                    <div class="certificate-section">
                        <h3>Congratulations! You've earned a certificate!</h3>
                        <a href="certificate.php?result_id=<?php echo $data['id']; ?>" class="btn btn-success" target="_blank">
                            View/Print Certificate
                        </a>
                    </div>
                <?php else: ?>
                    <p>Score at least <?php echo $data['passing_score']; ?>% to earn a certificate.</p>
                    <a href="quiz.php?quiz_id=<?php echo $data['quiz_id']; ?>" class="btn btn-primary">Try Again</a>
                <?php endif; ?>
                
                <a href="result.php" class="btn btn-secondary">View All Results</a>
            </div>
        <?php else: ?>
            <h1>My Results</h1>
            
            <?php if($results->num_rows == 0): ?>
                <div style="text-align: center; padding: 60px; background: white; border-radius: 10px;">
                    <p>No results yet. Take a quiz to see your results!</p>
                    <a href="quiz.php" class="btn btn-primary">Take Quiz</a>
                </div>
            <?php else: ?>
                <table class="results-table">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Date</th>
                            <th>Score</th>
                            <th>Percentage</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $results->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['quiz_title']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($row['completed_at'])); ?></td>
                                <td><?php echo $row['score']; ?>/<?php echo $row['total_questions']; ?></td>
                                <td><?php echo round($row['percentage'], 1); ?>%</td>
                                <td>
                                    <span class="status-badge <?php echo $row['passed'] ? 'passed' : 'failed'; ?>">
                                        <?php echo $row['passed'] ? 'Passed' : 'Failed'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="result.php?id=<?php echo $row['id']; ?>" class="btn btn-small">View</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="script.js"></script>
</body>
</html>