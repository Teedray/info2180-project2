<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/database.php';

session_name('DolphinCRM');
session_start([
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('Cache-Control: no-store');

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function reply(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['message' => $message], JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        reply(403, 'Refresh the sign-in page and try again.');
    }

    if (($_POST['action'] ?? 'login') === 'logout') {
        $cookie = session_get_cookie_params();
        $_SESSION = [];

        if (!session_destroy()) {
            reply(500, 'Could not sign out. Try again.');
        }

        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);

        reply(200, 'Signed out.');
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)
        || !is_string($password) || $password === '') {
        reply(422, 'Enter a valid email address and password.');
    }

    try {
        $statement = database()->prepare(
            'SELECT id, role, password FROM users WHERE email = :email'
        );
        $statement->execute(['email' => trim($email)]);
        $user = $statement->fetch();
    } catch (PDOException $error) {
        error_log($error->getMessage());
        reply(500, 'The database is unavailable.');
    }

    if (!$user || !password_verify($password, $user['password'])) {
        reply(401, 'Incorrect email address or password.');
    }

    if (!session_regenerate_id()) {
        reply(500, 'Could not start your signed-in session.');
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    session_write_close();

    reply(200, 'Signed in successfully.');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dolphin CRM</title>
    <link rel="stylesheet" href="login.css">
    <script src="login.js" defer></script>
</head>
<body>
    <main class="login-card">
        <h1>Dolphin CRM</h1>
        <section id="screen" aria-labelledby="screen-title">
            <?php if (isset($_SESSION['user_id'])): ?>
                <h2 id="screen-title">Dashboard</h2>
                <p class="sign-in-status">Signed in successfully.</p>
                <form id="logout-form" method="post" action="index.php">
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit">Log out</button>
                    <p class="form-feedback" role="status"></p>
                </form>
            <?php else: ?>
                <h2 id="screen-title">Sign in</h2>
                <form id="login-form" method="post" action="index.php">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-field">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" autocomplete="username" required>
                    </div>
                    <div class="form-field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button type="submit">Sign in</button>
                    <p id="login-message" class="form-feedback" role="status"></p>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
