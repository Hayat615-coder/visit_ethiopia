<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true,
]);

require __DIR__ . '/config.php';

$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(400);
        $error = 'The form expired. Reload the page and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'login' && empty($_SESSION['admin_id'])) {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $statement = $pdo->prepare(
                'SELECT id, username, password_hash FROM admin_users WHERE username = :username'
            );
            $statement->execute(['username' => $username]);
            $admin = $statement->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                unset($_SESSION['csrf_token']);
                redirectTo('manageAdventure.php');
            }

            $error = 'Incorrect username or password.';
        } elseif ($action === 'logout' && !empty($_SESSION['admin_id'])) {
            $_SESSION = [];
            session_destroy();
            redirectTo('manageAdventure.php');
        } elseif (empty($_SESSION['admin_id'])) {
            http_response_code(401);
            $error = 'Please sign in to continue.';
        } elseif ($action === 'save_adventure') {
            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            $validImageUrl = $imageUrl === ''
                || preg_match('~^(https?://|/|\.\.?/)~i', $imageUrl) === 1;

            if (
                $title === ''
                || strlen($title) > 160
                || $description === ''
                || strlen($description) > 10000
                || strlen($imageUrl) > 500
                || !$validImageUrl
                || ($id !== false && $id < 1)
            ) {
                $error = 'Enter a title, description, and a valid image URL or relative image path.';
            } elseif ($id === false) {
                $statement = $pdo->prepare(
                    'INSERT INTO adventures (title, description, image_url, is_active)
                     VALUES (:title, :description, :image_url, :is_active)'
                );
                $statement->execute([
                    'title' => $title,
                    'description' => $description,
                    'image_url' => $imageUrl,
                    'is_active' => $isActive,
                ]);
                $notice = 'Adventure added.';
            } else {
                $statement = $pdo->prepare(
                    'UPDATE adventures
                     SET title = :title, description = :description,
                         image_url = :image_url, is_active = :is_active
                     WHERE id = :id'
                );
                $statement->execute([
                    'title' => $title,
                    'description' => $description,
                    'image_url' => $imageUrl,
                    'is_active' => $isActive,
                    'id' => $id,
                ]);
                $notice = $statement->rowCount() > 0 ? 'Adventure updated.' : 'No adventure changes were made.';
            }
        } elseif ($action === 'update_booking') {
            $bookingId = filter_var($_POST['booking_id'] ?? '', FILTER_VALIDATE_INT);
            $status = (string) ($_POST['status'] ?? '');
            if ($bookingId === false || $bookingId < 1 || !in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
                $error = 'Choose a valid booking and status.';
            } else {
                $statement = $pdo->prepare(
                    'UPDATE bookings SET status = :status WHERE id = :id'
                );
                $statement->execute(['status' => $status, 'id' => $bookingId]);
                $notice = $statement->rowCount() > 0 ? 'Booking status updated.' : 'Booking status is unchanged.';
            }
        } else {
            http_response_code(400);
            $error = 'Unknown action.';
        }
    }
}

$adventures = [];
$bookings = [];
$dashboardError = '';
if (!empty($_SESSION['admin_id'])) {
    try {
        $adventures = $pdo->query(
            'SELECT id, title, description, image_url, is_active
             FROM adventures ORDER BY created_at DESC, id DESC'
        )->fetchAll();
        $bookings = $pdo->query(
            'SELECT b.id, b.visitor_name, b.email, b.phone, b.visit_date,
                    b.guests, b.message, b.status, b.created_at, a.title AS adventure_title
             FROM bookings b
             INNER JOIN adventures a ON a.id = b.adventure_id
             ORDER BY b.created_at DESC'
        )->fetchAll();
    } catch (Throwable $exception) {
        error_log($exception->__toString());
        $dashboardError = 'Unable to load the dashboard data. Check the database connection.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Visit Ethiopia</title>
  <style>
    :root { color-scheme: dark; font-family: Arial, sans-serif; background: #101010; color: #f5f5f5; }
    body { margin: 0; }
    header { align-items: center; background: #050505; display: flex; justify-content: space-between; padding: 1rem 5vw; }
    h1, h2 { color: #f7c76b; }
    main { margin: 2rem auto; max-width: 1200px; padding: 0 1rem; }
    section, .login-card { background: #1d1d1d; border: 1px solid #363636; border-radius: 10px; margin: 1.5rem 0; padding: 1.25rem; }
    label { display: block; font-weight: bold; margin: .8rem 0 .35rem; }
    input, textarea, select { background: #111; border: 1px solid #555; border-radius: 5px; box-sizing: border-box; color: #fff; padding: .7rem; width: 100%; }
    textarea { min-height: 100px; resize: vertical; }
    input[type=checkbox] { width: auto; }
    button { background: #ecb85a; border: 0; border-radius: 5px; color: #171717; cursor: pointer; font-weight: bold; margin-top: .8rem; padding: .7rem 1rem; }
    .secondary { background: #444; color: #fff; }
    .notice { color: #9de3a1; }
    .error { color: #ff9a9a; }
    .grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
    .card { border: 1px solid #444; border-radius: 8px; padding: 1rem; }
    .card h3 { margin-top: 0; }
    .muted { color: #bbb; }
    .scroll { overflow-x: auto; }
    table { border-collapse: collapse; min-width: 850px; width: 100%; }
    th, td { border-bottom: 1px solid #444; padding: .7rem; text-align: left; vertical-align: top; }
    @media (max-width: 640px) { header { align-items: flex-start; flex-direction: column; } }
  </style>
</head>
<body>
<header>
  <h1>Visit Ethiopia Admin</h1>
  <?php if (!empty($_SESSION['admin_id'])): ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
      <input type="hidden" name="action" value="logout">
      <button class="secondary" type="submit">Sign out (<?= h((string) $_SESSION['admin_username']) ?>)</button>
    </form>
  <?php endif; ?>
</header>
<main>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif; ?>
  <?php if ($dashboardError !== ''): ?><p class="error" role="alert"><?= h($dashboardError) ?></p><?php endif; ?>

  <?php if (empty($_SESSION['admin_id'])): ?>
    <section class="login-card">
      <h2>Admin sign in</h2>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="login">
        <label for="username">Username</label>
        <input id="username" name="username" required autocomplete="username">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <button type="submit">Sign in</button>
      </form>
    </section>
  <?php else: ?>
    <section>
      <h2>Add an adventure</h2>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="save_adventure">
        <label for="new-title">Title</label>
        <input id="new-title" name="title" maxlength="160" required>
        <label for="new-description">Description</label>
        <textarea id="new-description" name="description" maxlength="10000" required></textarea>
        <label for="new-image">Image URL or page-relative path (optional)</label>
        <input id="new-image" name="image_url" maxlength="500" placeholder="../assets/images/example.jpg">
        <label><input type="checkbox" name="is_active" checked> Visible to visitors</label>
        <button type="submit">Add adventure</button>
      </form>
    </section>

    <section>
      <h2>Adventures</h2>
      <?php if (!$adventures): ?><p class="muted">No adventures have been added yet.</p><?php endif; ?>
      <div class="grid">
        <?php foreach ($adventures as $adventure): ?>
          <article class="card">
            <h3><?= h($adventure['title']) ?></h3>
            <p class="muted"><?= (int) $adventure['is_active'] === 1 ? 'Published' : 'Hidden' ?></p>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
              <input type="hidden" name="action" value="save_adventure">
              <input type="hidden" name="id" value="<?= (int) $adventure['id'] ?>">
              <label for="title-<?= (int) $adventure['id'] ?>">Title</label>
              <input id="title-<?= (int) $adventure['id'] ?>" name="title" value="<?= h($adventure['title']) ?>" maxlength="160" required>
              <label for="description-<?= (int) $adventure['id'] ?>">Description</label>
              <textarea id="description-<?= (int) $adventure['id'] ?>" name="description" maxlength="10000" required><?= h($adventure['description']) ?></textarea>
              <label for="image-<?= (int) $adventure['id'] ?>">Image URL or page-relative path</label>
              <input id="image-<?= (int) $adventure['id'] ?>" name="image_url" value="<?= h($adventure['image_url']) ?>" maxlength="500">
              <label><input type="checkbox" name="is_active" <?= (int) $adventure['is_active'] === 1 ? 'checked' : '' ?>> Visible to visitors</label>
              <button type="submit">Save changes</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section>
      <h2>Visitor booking requests</h2>
      <?php if (!$bookings): ?><p class="muted">No booking requests yet.</p><?php endif; ?>
      <?php if ($bookings): ?>
      <div class="scroll">
        <table>
          <thead><tr><th>Visitor</th><th>Adventure / date</th><th>Guests</th><th>Message</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($bookings as $booking): ?>
            <tr>
              <td>
                <?= h($booking['visitor_name']) ?><br>
                <a href="mailto:<?= h($booking['email']) ?>"><?= h($booking['email']) ?></a><br>
                <?= h($booking['phone']) ?>
              </td>
              <td><?= h($booking['adventure_title']) ?><br><?= h($booking['visit_date']) ?></td>
              <td><?= (int) $booking['guests'] ?></td>
              <td><?= h($booking['message']) ?></td>
              <td>
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                  <input type="hidden" name="action" value="update_booking">
                  <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                  <label class="muted" for="status-<?= (int) $booking['id'] ?>">Status</label>
                  <select id="status-<?= (int) $booking['id'] ?>" name="status">
                    <?php foreach (['pending', 'confirmed', 'cancelled'] as $status): ?>
                      <option value="<?= h($status) ?>" <?= $booking['status'] === $status ? 'selected' : '' ?>><?= h(ucfirst($status)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit">Update</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</main>
</body>
</html>