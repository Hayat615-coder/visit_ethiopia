<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    'use_strict_mode' => true,
]);

require __DIR__ . '/config.php';

$clientAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($clientAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Initial admin setup is only available from this computer.');
}

$adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if ($adminCount > 0) {
    http_response_code(403);
    exit('An admin account already exists. Remove this setup file after setup.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(400);
        $error = 'The form expired. Reload the page and try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $username)) {
            $error = 'Use 3–80 letters, numbers, dots, underscores, or hyphens for the username.';
        } elseif (strlen($password) < 12 || strlen($password) > 200) {
            $error = 'Choose a password between 12 and 200 characters.';
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO admin_users (username, password_hash) VALUES (:username, :password_hash)'
            );
            $statement->execute([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            redirectTo('manageAdventure.php');
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Set up Visit Ethiopia admin</title>
  <style>
    body { background: #111; color: #fff; font: 16px Arial, sans-serif; margin: 0; padding: 3rem 1rem; }
    main { background: #222; border-radius: 12px; margin: auto; max-width: 440px; padding: 2rem; }
    label { display: block; margin: 1rem 0 .4rem; }
    input { box-sizing: border-box; padding: .8rem; width: 100%; }
    button { background: #ecb85a; border: 0; border-radius: 6px; cursor: pointer; margin-top: 1.2rem; padding: .8rem 1rem; }
    .error { color: #ff9a9a; }
  </style>
</head>
<body>
<main>
  <h1>Create admin account</h1>
  <p>This one-time local setup page stops working after an account is created.</p>
  <?php if ($error !== ''): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
    <label for="username">Username</label>
    <input id="username" name="username" required minlength="3" maxlength="80" autocomplete="username">
    <label for="password">Password (at least 12 characters)</label>
    <input id="password" name="password" type="password" required minlength="12" maxlength="200" autocomplete="new-password">
    <button type="submit">Create admin</button>
  </form>
</main>
</body>
</html>
