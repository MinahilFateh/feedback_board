<?php
session_start();
require 'db.php';

$code = $_GET['code'] ?? '';
$error = '';
$board = null;
$feedbacks = [];

if (empty($code)) {
    die('Invalid admin link.');
}

$stmt = $pdo->prepare("SELECT * FROM boards WHERE unique_code = ?");
$stmt->execute([$code]);
$board = $stmt->fetch();

if (!$board) {
    die('Board not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
    if (password_verify($_POST['admin_password'], $board['admin_password'])) {
        $_SESSION['admin_' . $code] = true;
    } else {
        $error = 'Wrong password.';
    }
}

$is_admin = isset($_SESSION['admin_' . $code]);

if ($is_admin) {
    $stmt = $pdo->prepare("SELECT * FROM feedback WHERE board_id = ? ORDER BY created_at DESC");
    $stmt->execute([$board['id']]);
    $feedbacks = $stmt->fetchAll();

    $positive = count(array_filter($feedbacks, fn($f) => $f['category'] === 'positive'));
    $negative = count(array_filter($feedbacks, fn($f) => $f['category'] === 'negative'));
    $suggestion = count(array_filter($feedbacks, fn($f) => $f['category'] === 'suggestion'));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — <?= htmlspecialchars($board['title']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= $is_admin ? 'dashboard-page' : 'auth-page' ?>">

<?php if (!$is_admin): ?>
    <div class="auth-box">
        <div class="logo">💬 FeedbackBoard</div>
        <h1>Admin Access</h1>
        <p class="auth-sub"><?= htmlspecialchars($board['title']) ?></p>

        <?php if ($error): ?>
            <p class="msg error"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Admin Password</label>
                <input type="password" name="admin_password" placeholder="Enter your password" required />
            </div>
            <button type="submit" class="btn-submit">Access Dashboard →</button>
        </form>
    </div>

<?php else: ?>

    <nav class="board-nav">
        <div class="nav-logo">💬 FeedbackBoard — Admin</div>
        <a href="board.php?code=<?= $code ?>" class="btn-create">View Board</a>
    </nav>

    <div class="dash-container">

        <div class="board-header">
            <h1><?= htmlspecialchars($board['title']) ?></h1>
            <p class="board-desc"><?= htmlspecialchars($board['description']) ?></p>
        </div>

        <div class="stats-grid">
            <div class="stat-card total">
                <p class="stat-label">Total Feedback</p>
                <h2 class="stat-value"><?= count($feedbacks) ?></h2>
            </div>
            <div class="stat-card">
                <p class="stat-label">👍 Positive</p>
                <h2 class="stat-value" style="color:#4CAF7D"><?= $positive ?></h2>
            </div>
            <div class="stat-card">
                <p class="stat-label">👎 Negative</p>
                <h2 class="stat-value" style="color:#E05555"><?= $negative ?></h2>
            </div>
            <div class="stat-card">
                <p class="stat-label">💡 Suggestions</p>
                <h2 class="stat-value" style="color:#C9A84C"><?= $suggestion ?></h2>
            </div>
        </div>

        <div class="feedback-list" style="margin-top:1.5rem;">
            <h3 style="margin-bottom:1rem; font-size:16px;">All Feedback</h3>
            <?php foreach($feedbacks as $fb): ?>
            <div class="feedback-card <?= $fb['category'] ?>">
                <div class="feedback-top">
                    <span class="cat-tag <?= $fb['category'] ?>">
                        <?php
                            if ($fb['category'] === 'positive') echo '👍 Positive';
                            elseif ($fb['category'] === 'negative') echo '👎 Negative';
                            else echo '💡 Suggestion';
                        ?>
                    </span>
                    <span class="feedback-time"><?= date('M d, Y h:i A', strtotime($fb['created_at'])) ?></span>
                </div>
                <p class="feedback-msg"><?= htmlspecialchars($fb['message']) ?></p>
                <div class="reaction-row">
                    <span class="react-count">👍 <?= $fb['likes'] ?></span>
                    <span class="react-count">👎 <?= $fb['dislikes'] ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>

<?php endif; ?>

</body>
</html>