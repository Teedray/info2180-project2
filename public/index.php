<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/database.php';
require dirname(__DIR__) . '/app/users.php';
require dirname(__DIR__) . '/app/contacts.php';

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

$signedIn = isset($_SESSION['user_id']);
$isAdmin = $signedIn && ($_SESSION['role'] ?? '') === 'Admin';

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function reply(int $status, string $message, ?string $location = null): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    $response = ['message' => $message];
    if ($location !== null) {
        $response['location'] = $location;
    }
    echo json_encode($response, JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $contactAction = in_array($action, ['assign-contact', 'switch-contact-type', 'add-contact-note'], true);
    if (($contactAction || $action === 'add-contact') && !$signedIn) {
        reply(401, 'Sign in to continue.');
    }
    if ($action === 'add-user' && !$isAdmin) {
        reply(
            $signedIn ? 403 : 401,
            $signedIn ? 'Administrator access is required.' : 'Sign in to continue.'
        );
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        reply(403, 'Refresh the page and try again.');
    }

    if ($action === 'logout') {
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

    if ($action === 'add-user') {
        try {
            createUser($_POST);
        } catch (InvalidArgumentException $error) {
            reply(422, $error->getMessage());
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                reply(409, 'A user with this email address already exists.');
            }
            error_log($error->getMessage());
            reply(500, 'Could not add the user. Try again.');
        }

        reply(201, 'User added successfully.', 'index.php?view=users');
    }

    if ($action === 'add-contact') {
        try {
            createContact($_POST, (int) $_SESSION['user_id']);
        } catch (InvalidArgumentException $error) {
            reply(422, $error->getMessage());
        } catch (PDOException $error) {
            error_log($error->getMessage());
            reply(500, 'Could not add the contact. Try again.');
        }

        reply(201, 'Contact added successfully.', 'index.php');
    }

    if ($contactAction) {
        try {
            $id = contactId($_POST['contact_id'] ?? null);
            $userId = (int) $_SESSION['user_id'];
            if ($action === 'add-contact-note') {
                addContactNote($id, $_POST['comment'] ?? null, $userId);
            } else {
                updateContact($id, $action, $userId);
            }
        } catch (InvalidArgumentException $error) {
            reply(422, $error->getMessage());
        } catch (OutOfBoundsException $error) {
            reply(404, $error->getMessage());
        } catch (PDOException $error) {
            error_log($error->getMessage());
            reply(500, 'Could not update the contact. Try again.');
        }
        $message = match ($action) {
            'assign-contact' => 'Contact assigned to you.',
            'switch-contact-type' => 'Contact type updated.',
            'add-contact-note' => 'Note added.',
        };
        reply($action === 'add-contact-note' ? 201 : 200, $message, 'index.php?view=contact&id=' . $id);
    }

    if ($action !== 'login') {
        reply(400, 'This action is unavailable.');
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

$view = $_GET['view'] ?? 'dashboard';
if (!in_array($view, ['dashboard', 'users', 'new-user', 'contact', 'new-contact'], true)) {
    $view = 'dashboard';
}
if (in_array($view, ['users', 'new-user'], true) && !$isAdmin) {
    http_response_code($signedIn ? 403 : 401);
    $view = 'access-denied';
}
if (in_array($view, ['contact', 'new-contact'], true) && !$signedIn) {
    http_response_code(401);
}

if ($view === 'users' || ($signedIn && $view === 'new-contact')) {
    $usersError = '';
    try {
        $users = listUsers();
    } catch (PDOException $error) {
        error_log($error->getMessage());
        $usersError = $view === 'new-contact'
            ? 'Could not load the users for assignment. Try again.'
            : 'Could not load the Users list. Try again.';
        http_response_code(500);
    }
}

if ($signedIn && $view === 'contact') {
    $contactError = '';
    try {
        $contact = findContact(contactId($_GET['id'] ?? null));
        $notes = listContactNotes((int) $contact['id']);
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        $contactError = $error->getMessage();
    } catch (OutOfBoundsException $error) {
        http_response_code(404);
        $contactError = $error->getMessage();
    } catch (PDOException $error) {
        error_log($error->getMessage());
        http_response_code(500);
        $contactError = 'Could not load the contact. Try again.';
    }
}

if ($signedIn && $view === 'dashboard') {
    $contactFilter = $_GET['filter'] ?? 'all';
    if (!is_string($contactFilter) || !isset(CONTACT_FILTERS[$contactFilter])) {
        $contactFilter = 'all';
    }

    $contactsError = '';
    try {
        $contacts = listContacts($contactFilter, (int) $_SESSION['user_id']);
    } catch (PDOException $error) {
        error_log($error->getMessage());
        $contactsError = 'Could not load contacts. Try again.';
        http_response_code(500);
    }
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
    <main class="login-card<?= $signedIn ? ' app-card' : '' ?>">
        <h1>Dolphin CRM</h1>
        <section id="screen" aria-labelledby="screen-title">
            <?php if ($signedIn): ?>
                <nav class="app-nav" aria-label="Main navigation">
                    <div class="nav-links">
                        <a href="index.php" data-view<?= $view === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
                        <?php if ($isAdmin): ?>
                            <a href="index.php?view=users" data-view<?= in_array($view, ['users', 'new-user'], true) ? ' aria-current="page"' : '' ?>>Users</a>
                        <?php endif; ?>
                    </div>
                    <form id="logout-form" method="post" action="index.php" data-ajax>
                        <input type="hidden" name="action" value="logout">
                        <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                        <button type="submit">Log out</button>
                        <p class="form-feedback" role="status"></p>
                    </form>
                </nav>
                <p id="screen-message" class="screen-message" role="status"></p>

                <?php if ($view === 'users'): ?>
                    <?php require dirname(__DIR__) . '/app/views/users.php'; ?>
                <?php elseif ($view === 'new-user'): ?>
                    <?php require dirname(__DIR__) . '/app/views/new-user.php'; ?>
                <?php elseif ($view === 'access-denied'): ?>
                    <h2 id="screen-title">Access denied</h2>
                    <p>Administrator access is required to manage users.</p>
                <?php elseif ($view === 'new-contact'): ?>
                    <?php require dirname(__DIR__) . '/app/views/new-contact.php'; ?>
                <?php elseif ($view === 'contact'): ?>
                    <?php require dirname(__DIR__) . '/app/views/contact.php'; ?>
                <?php else: ?>
                    <?php require dirname(__DIR__) . '/app/views/dashboard.php'; ?>
                <?php endif; ?>
            <?php else: ?>
                <h2 id="screen-title">Sign in</h2>
                <form id="login-form" method="post" action="index.php" data-ajax>
                    <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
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
