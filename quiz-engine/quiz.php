<?php require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 1;

// Get quiz details
$quiz = $conn->query("SELECT * FROM quizzes WHERE id = $quiz_id");
if($quiz->num_rows == 0) {
    redirect('index.php');
}
$quiz_data = $quiz->fetch_assoc();

// Handle quiz submission
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_quiz'])) {
    $score = 0;
    $answers = $_POST['answers'] ?? [];
    $total = count($answers);
    
    foreach($answers as $question_id => $answer) {
        $check = $conn->query("SELECT correct_answer FROM questions WHERE id = $question_id");
        $correct = $check->fetch_assoc()['correct_answer'];
        if(strtoupper($answer) == $correct) {
            $score++;
        }
    }
    
    $percentage = ($score / $total) * 100;
    $passed = $percentage >= PASSING_PERCENTAGE ? 1 : 0;
    
    $stmt = $conn->prepare("INSERT INTO results (user_id, quiz_id, score, total_questions, percentage, passed) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiidi", $_SESSION['user_id'], $quiz_id, $score, $total, $percentage, $passed);
    $stmt->execute();
    $result_id = $conn->insert_id;
    
    redirect("result.php?id=$result_id");
}

// Get all quizzes
$quizzes = $conn->query("SELECT id, title FROM quizzes ORDER BY title");

// Get ALL questions for selected quiz
$questions = $conn->query("SELECT * FROM questions WHERE quiz_id = $quiz_id ORDER BY id");
$total_questions = $questions->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .quiz-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin: 20px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .question-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .question-card.active {
            display: block;
        }
        .question-number {
            background: #007bff;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 15px;
        }
        .options {
            display: grid;
            gap: 15px;
            margin-top: 20px;
        }
        .option {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .option:hover {
            border-color: #007bff;
            background: #f8f9fa;
        }
        .option input[type="radio"] {
            margin-right: 15px;
            width: 20px;
            height: 20px;
        }
        .quiz-actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 30px 0;
        }
        .progress-bar {
            width: 100%;
            height: 10px;
            background: #e9ecef;
            border-radius: 5px;
            margin-top: 20px;
            overflow: hidden;
        }
        .progress {
            height: 100%;
            background: #28a745;
            transition: width 0.3s;
        }
        .timer {
            color: #dc3545;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .quiz-info {
            display: flex;
            justify-content: space-between;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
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
                <a href="result.php" class="nav-link">My Results</a>
                <a href="logout.php" class="nav-link">Logout (<?php echo $_SESSION['username']; ?>)</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="quiz-header">
            <h1><?php echo htmlspecialchars($quiz_data['title']); ?></h1>
            <p><?php echo htmlspecialchars($quiz_data['description']); ?></p>
            
            <div class="quiz-selector">
                <label for="quiz_select">Select Quiz: </label>
                <select id="quiz_select" onchange="changeQuiz(this.value)" style="padding: 8px; border-radius: 5px;">
                    <?php while($q = $quizzes->fetch_assoc()): ?>
                        <option value="<?php echo $q['id']; ?>" <?php echo $q['id'] == $quiz_id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($q['title']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="quiz-info">
                <div><strong>Time Limit:</strong> <span class="timer" id="timer"><?php echo $quiz_data['time_limit']; ?>:00</span></div>
                <div><strong>Questions:</strong> <?php echo $total_questions; ?></div>
                <div><strong>Passing Score:</strong> <?php echo PASSING_PERCENTAGE; ?>%</div>
            </div>
            
            <div class="progress-bar">
                <div class="progress" id="progress" style="width: 0%"></div>
            </div>
        </div>

        <form method="POST" action="" id="quizForm">
            <?php 
            $q_num = 1;
            while($q = $questions->fetch_assoc()): 
            ?>
            <div class="question-card" data-question="<?php echo $q_num; ?>">
                <span class="question-number">Question <?php echo $q_num; ?> of <?php echo $total_questions; ?></span>
                <h3><?php echo htmlspecialchars($q['question_text']); ?></h3>
                
                <div class="options">
                    <label class="option">
                        <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="A" onchange="updateProgress()">
                        <span>A. <?php echo htmlspecialchars($q['option_a']); ?></span>
                    </label>
                    <label class="option">
                        <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="B" onchange="updateProgress()">
                        <span>B. <?php echo htmlspecialchars($q['option_b']); ?></span>
                    </label>
                    <label class="option">
                        <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="C" onchange="updateProgress()">
                        <span>C. <?php echo htmlspecialchars($q['option_c']); ?></span>
                    </label>
                    <label class="option">
                        <input type="radio" name="answers[<?php echo $q['id']; ?>]" value="D" onchange="updateProgress()">
                        <span>D. <?php echo htmlspecialchars($q['option_d']); ?></span>
                    </label>
                </div>
            </div>
            <?php 
            $q_num++;
            endwhile; 
            ?>
            
            <div class="quiz-actions">
                <button type="button" class="btn btn-secondary" onclick="navigateQuestion('prev')" id="prevBtn" style="display: none;">Previous</button>
                <button type="button" class="btn btn-secondary" onclick="navigateQuestion('next')" id="nextBtn">Next</button>
                <button type="submit" name="submit_quiz" class="btn btn-primary" id="submitBtn" style="display: none;">Submit Quiz</button>
            </div>
        </form>
    </div>

    <script>
        // Timer
        let timeLimit = <?php echo $quiz_data['time_limit']; ?> * 60;
        const timerDisplay = document.getElementById('timer');
        
        const timer = setInterval(function() {
            const minutes = Math.floor(timeLimit / 60);
            const seconds = timeLimit % 60;
            timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if(timeLimit <= 0) {
                clearInterval(timer);
                alert('Time is up! Submitting quiz...');
                document.getElementById('quizForm').submit();
            }
            timeLimit--;
        }, 1000);

        // Quiz navigation
        let currentQuestion = 1;
        const totalQuestions = <?php echo $total_questions; ?>;
        
        function showQuestion(num) {
            document.querySelectorAll('.question-card').forEach(q => q.classList.remove('active'));
            document.querySelector(`.question-card[data-question="${num}"]`).classList.add('active');
            
            document.getElementById('prevBtn').style.display = num === 1 ? 'none' : 'inline-block';
            document.getElementById('nextBtn').style.display = num === totalQuestions ? 'none' : 'inline-block';
            document.getElementById('submitBtn').style.display = num === totalQuestions ? 'inline-block' : 'none';
            
            currentQuestion = num;
        }
        
        window.navigateQuestion = function(direction) {
            if(direction === 'prev' && currentQuestion > 1) {
                showQuestion(currentQuestion - 1);
            } else if(direction === 'next' && currentQuestion < totalQuestions) {
                showQuestion(currentQuestion + 1);
            }
        };
        
        window.updateProgress = function() {
            const total = <?php echo $total_questions; ?>;
            let answered = 0;
            
            document.querySelectorAll('.question-card').forEach(q => {
                if(q.querySelector('input[type="radio"]:checked')) {
                    answered++;
                }
            });
            
            const percentage = (answered / total) * 100;
            document.getElementById('progress').style.width = percentage + '%';
        };
        
        window.changeQuiz = function(quizId) {
            if(confirm('Changing quiz will reset your progress. Continue?')) {
                window.location.href = 'quiz.php?quiz_id=' + quizId;
            }
        };
        
        // Show first question on load
        window.onload = function() {
            showQuestion(1);
        };
    </script>
</body>
</html>