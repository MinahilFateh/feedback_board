<?php
session_start();
require 'db.php';

$error = '';
$success = '';
$board_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $password = $_POST['admin_password'];

    if (empty($title) || empty($password)) {
        $error = 'Title and password are required.';
    } else {
        // Generate unique code
        $unique_code = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO boards (title, description, unique_code, admin_password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $description, $unique_code, $hashed]);

        $board_link = "board.php?code=" . $unique_code;
        $success = 'Board created successfully!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anonymous Feedback Board</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">

    <div class="auth-box">
        <div class="logo">💬 FeedbackBoard</div>
        <h1>Create a Board</h1>
        <p class="auth-sub">Collect honest anonymous feedback instantly</p>

        <?php if ($error): ?>
            <p class="msg error"><?= $error ?></p>
        <?php endif; ?>

        <?php if ($success): ?>
            <p class="msg success"><?= $success ?></p>
            <div class="link-box">
                <p class="link-label">Share this link:</p>
                <div class="link-row">
                    <span class="link-text" id="boardLink">
                        <?= 'http://' . $_SERVER['HTTP_HOST'] . '/' . dirname($_SERVER['PHP_SELF']) . '/' . $board_link ?>
                    </span>
                    <button onclick="copyLink()" class="btn-copy">Copy</button>
                </div>
                <p class="link-label" style="margin-top:1rem;">Admin link:</p>
                <div class="link-row">
                    <span class="link-text">
                        <?= 'http://' . $_SERVER['HTTP_HOST'] . '/' . dirname($_SERVER['PHP_SELF']) . '/admin.php?code=' . substr($board_link, strpos($board_link, '=') + 1) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST">
            <div class="form-group">
                <label>Board Title *</label>
                <input type="text" name="title" placeholder="e.g. CS Department Feedback" required />
            </div>
            <div class="form-group">
                <label>Description (optional)</label>
                <textarea name="description" rows="3" placeholder="What is this board for?"></textarea>
            </div>
            <div class="form-group">
                <label>Admin Password *</label>
                <input type="password" name="admin_password" placeholder="To access your admin panel" required />
            </div>
            <button type="submit" class="btn-submit">Create Board →</button>
        </form>
        <?php endif; ?>
    </div>

    <script>
        function copyLink() {
            const text = document.getElementById('boardLink').innerText.trim();
            navigator.clipboard.writeText(text);
            alert('Link copied!');
        }
    </script>

</body>
</html>