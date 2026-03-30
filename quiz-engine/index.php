<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php"><?php echo SITE_NAME; ?></a>
            </div>
            <div class="nav-menu">
                <a href="index.php" class="nav-link active">Home</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="quiz.php" class="nav-link">Take Quiz</a>
                    <a href="result.php" class="nav-link">My Results</a>
                    <a href="logout.php" class="nav-link">Logout (<?php echo $_SESSION['username']; ?>)</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="register.php" class="nav-link">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <header class="hero">
        <div class="container">
            <h1>Welcome to <?php echo SITE_NAME; ?></h1>
            <p>Test your knowledge and earn certificates</p>
            <?php if(!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn btn-primary">Get Started</a>
            <?php else: ?>
                <a href="quiz.php" class="btn btn-primary">Start Quiz</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="features">
        <div class="container">
            <h2>Features</h2>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">📝</div>
                    <h3>Multiple Quizzes</h3>
                    <p>Choose from various categories</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📄</div>
                    <h3>PDF Certificates</h3>
                    <p>Print certificates for achievements</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">⏱️</div>
                    <h3>Timed Quizzes</h3>
                    <p>Test your speed</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Track Progress</h3>
                    <p>View your history</p>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>