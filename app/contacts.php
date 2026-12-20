<?php
declare(strict_types=1);

const CONTACT_FILTERS = [
    'all' => 'All Contacts',
    'sales' => 'Sales Leads',
    'support' => 'Support',
    'assigned' => 'Assigned to me',
];

const CONTACT_TITLES = ['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'];
const CONTACT_TYPES = ['Sales Lead', 'Support'];

function listContacts(string $filter, int $userId): array
{
    [$where, $parameters] = match ($filter) {
        'sales' => [' WHERE type = :type', ['type' => 'Sales Lead']],
        'support' => [' WHERE type = :type', ['type' => 'Support']],
        'assigned' => [' WHERE assigned_to = :user_id', ['user_id' => $userId]],
        default => ['', []],
    };

    $statement = database()->prepare(
        'SELECT id, title, firstname, lastname, email, company, type FROM contacts'
        . $where . ' ORDER BY created_at DESC, id DESC'
    );
    $statement->execute($parameters);

    return $statement->fetchAll();
}

function createContact(array $input, int $creatorId): void
{
    $fields = [];
    foreach ([
        'firstname' => ['First name', 80],
        'lastname' => ['Last name', 80],
        'email' => ['Email address', 254],
        'telephone' => ['Telephone', 30],
        'company' => ['Company', 150],
    ] as $field => [$label, $limit]) {
        $value = $input[$field] ?? '';
        $value = is_string($value) ? trim($value) : '';
        if (preg_match('/\A[^\x00-\x1F\x7F]{1,' . $limit . '}\z/u', $value) !== 1) {
            throw new InvalidArgumentException("$label must be between 1 and $limit characters.");
        }
        $fields[$field] = $value;
    }

    if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    if (preg_match('/\A\+?[0-9(). -]*[0-9][0-9(). -]*\z/', $fields['telephone']) !== 1) {
        throw new InvalidArgumentException('Enter a valid telephone number.');
    }

    $title = $input['title'] ?? '';
    $type = $input['type'] ?? '';
    if (!in_array($title, CONTACT_TITLES, true)) {
        throw new InvalidArgumentException('Select a contact title.');
    }
    if (!in_array($type, CONTACT_TYPES, true)) {
        throw new InvalidArgumentException('Select Sales Lead or Support.');
    }

    $assignee = filter_var(
        $input['assigned_to'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($assignee === false) {
        throw new InvalidArgumentException('Select a user to assign this contact to.');
    }

    $statement = database()->prepare(
        'INSERT INTO contacts (title, firstname, lastname, email, telephone, company, type, assigned_to, created_by)
        SELECT :title, :firstname, :lastname, :email, :telephone, :company, :type, id, :created_by
        FROM users WHERE id = :assignee'
    );
    $statement->execute($fields + [
        'title' => $title,
        'type' => $type,
        'assignee' => $assignee,
        'created_by' => $creatorId,
    ]);

    if ($statement->rowCount() === 0) {
        throw new InvalidArgumentException('Select an existing user to assign this contact to.');
    }
}
