<?php
session_start();
require 'db.php';

$code = $_GET['code'] ?? '';
$error = '';
$success = '';

if (empty($code)) {
    die('Invalid board link.');
}

$stmt = $pdo->prepare("SELECT * FROM boards WHERE unique_code = ?");
$stmt->execute([$code]);
$board = $stmt->fetch();

if (!$board) {
    die('Board not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message']);
    $category = $_POST['category'];

    if (empty($message)) {
        $error = 'Please write your feedback.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO feedback (board_id, message, category) VALUES (?, ?, ?)");
        $stmt->execute([$board['id'], $message, $category]);
        $success = 'Feedback submitted anonymously!';
    }
}

$stmt = $pdo->prepare("SELECT * FROM feedback WHERE board_id = ? ORDER BY created_at DESC");
$stmt->execute([$board['id']]);
$feedbacks = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($board['title']) ?> — FeedbackBoard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="board-page">

    <nav class="board-nav">
        <div class="nav-logo">💬 FeedbackBoard</div>
        <a href="index.php" class="btn-create">+ Create Board</a>
    </nav>

    <div class="board-container">

        <div class="board-header">
            <h1><?= htmlspecialchars($board['title']) ?></h1>
            <?php if ($board['description']): ?>
                <p class="board-desc"><?= htmlspecialchars($board['description']) ?></p>
            <?php endif; ?>
            <div class="board-stats">
                <span>💬 <?= count($feedbacks) ?> responses</span>
            </div>
        </div>

        <div class="feedback-form-box">
            <h3>Submit Anonymous Feedback</h3>

            <?php if ($error): ?>
                <p class="msg error"><?= $error ?></p>
            <?php endif; ?>
            <?php if ($success): ?>
                <p class="msg success"><?= $success ?></p>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Your Feedback *</label>
                    <textarea name="message" rows="3" placeholder="Share your honest thoughts..." required></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="positive">👍 Positive</option>
                            <option value="negative">👎 Negative</option>
                            <option value="suggestion">💡 Suggestion</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-submit">Submit →</button>
                </div>
            </form>
        </div>

        <div class="feedback-list">
            <h3>All Feedback (<?= count($feedbacks) ?>)</h3>
            <?php if (count($feedbacks) === 0): ?>
                <div class="empty-state">
                    <p>No feedback yet. Be the first to share!</p>
                </div>
            <?php else: ?>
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
                        <span class="feedback-time"><?= date('M d, Y', strtotime($fb['created_at'])) ?></span>
                    </div>
                    <p class="feedback-msg"><?= htmlspecialchars($fb['message']) ?></p>
                    <div class="reaction-row">
                        <button class="react-btn" onclick="react(<?= $fb['id'] ?>, 'like', this)">
                            👍 <span><?= $fb['likes'] ?></span>
                        </button>
                        <button class="react-btn" onclick="react(<?= $fb['id'] ?>, 'dislike', this)">
                            👎 <span><?= $fb['dislikes'] ?></span>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <script>
        function react(id, type, btn) {
            fetch('react.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, type })
            })
            .then(r => r.json())
            .then(data => {
                const spans = btn.parentElement.querySelectorAll('span');
                if (type === 'like') spans[0].textContent = data.likes;
                else spans[1].textContent = data.dislikes;
            });
        }
    </script>

</body>
</html>