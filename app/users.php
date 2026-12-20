<?php
declare(strict_types=1);

function listUsers(): array
{
    return database()->query(
        'SELECT id, firstname, lastname, email, role, created_at
        FROM users ORDER BY created_at DESC, id DESC'
    )->fetchAll();
}

function createUser(array $input): void
{
    $names = [];
    foreach (['firstname' => 'First name', 'lastname' => 'Last name'] as $field => $label) {
        $value = $input[$field] ?? '';
        $name = is_string($value) ? trim($value) : '';
        if (preg_match('/\A[^\x00-\x1F\x7F]{1,80}\z/u', $name) !== 1) {
            throw new InvalidArgumentException("$label must be between 1 and 80 characters.");
        }
        $names[$field] = $name;
    }

    $email = $input['email'] ?? '';
    $email = is_string($email) ? trim($email) : '';
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    $role = $input['role'] ?? '';
    if (!in_array($role, ['Admin', 'Member'], true)) {
        throw new InvalidArgumentException('Select Admin or Member.');
    }

    $password = $input['password'] ?? '';
    if (!is_string($password) || preg_match('/\A(?=.*[A-Z])(?=.*[0-9])[^\x00-\x1F\x7F]{8,}\z/u', $password) !== 1) {
        throw new InvalidArgumentException('Use at least 8 characters, including an uppercase letter and a number.');
    }
    if (strlen($password) > 72) {
        throw new InvalidArgumentException('Use a password of 72 bytes or fewer.');
    }

    $statement = database()->prepare(
        'INSERT INTO users (firstname, lastname, email, role, password)
        VALUES (:firstname, :lastname, :email, :role, :password)'
    );
    $statement->execute([
        'firstname' => $names['firstname'],
        'lastname' => $names['lastname'],
        'email' => $email,
        'role' => $role,
        'password' => password_hash($password, PASSWORD_DEFAULT),
    ]);
}
