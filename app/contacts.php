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

function contactId(mixed $value): int
{
    $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]) : false;
    if ($id === false) {
        throw new InvalidArgumentException('Invalid contact ID.');
    }
    return $id;
}

function findContact(int $id): array
{
    $statement = database()->prepare(
        "SELECT c.*, CONCAT(assignee.firstname, ' ', assignee.lastname) AS assignee,
                CONCAT(creator.firstname, ' ', creator.lastname) AS creator
         FROM contacts c
         JOIN users assignee ON assignee.id = c.assigned_to
         JOIN users creator ON creator.id = c.created_by
         WHERE c.id = :id"
    );
    $statement->execute(['id' => $id]);
    $contact = $statement->fetch();
    if (!$contact) {
        throw new OutOfBoundsException('Contact not found.');
    }
    return $contact;
}

function updateContact(int $id, string $action, int $userId): void
{
    $parameters = ['id' => $id];
    if ($action === 'assign-contact') {
        $change = 'assigned_to = :user_id';
        $parameters['user_id'] = $userId;
    } else {
        $change = "type = CASE type WHEN 'Sales Lead' THEN 'Support' ELSE 'Sales Lead' END";
    }
    $statement = database()->prepare(
        'UPDATE contacts SET ' . $change . ', updated_at = CURRENT_TIMESTAMP(6) WHERE id = :id'
    );
    $statement->execute($parameters);
    if ($statement->rowCount() === 0) {
        findContact($id);
    }
}

function listContactNotes(int $id): array
{
    $statement = database()->prepare(
        "SELECT n.comment, n.created_at, CONCAT(u.firstname, ' ', u.lastname) AS author
         FROM notes n JOIN users u ON u.id = n.created_by
         WHERE n.contact_id = :id ORDER BY n.created_at DESC, n.id DESC"
    );
    $statement->execute(['id' => $id]);
    return $statement->fetchAll();
}

function addContactNote(int $id, mixed $input, int $userId): void
{
    $comment = is_string($input) ? trim($input) : '';
    if ($comment === '' || preg_match('/^\s*$/u', $comment) === 1) {
        throw new InvalidArgumentException('Enter a note before saving.');
    }
    if (strlen($comment) > 65535 || preg_match('//u', $comment) !== 1) {
        throw new InvalidArgumentException('Enter a valid note within the maximum length.');
    }

    $connection = database();
    $connection->beginTransaction();
    try {
        $contact = $connection->prepare('SELECT id FROM contacts WHERE id = :id FOR UPDATE');
        $contact->execute(['id' => $id]);
        if (!$contact->fetch()) {
            throw new OutOfBoundsException('Contact not found.');
        }
        $note = $connection->prepare(
            'INSERT INTO notes (contact_id, comment, created_by) VALUES (:id, :comment, :user_id)'
        );
        $note->execute(['id' => $id, 'comment' => $comment, 'user_id' => $userId]);
        $touch = $connection->prepare(
            'UPDATE contacts SET updated_at = CURRENT_TIMESTAMP(6) WHERE id = :id'
        );
        $touch->execute(['id' => $id]);
        $connection->commit();
    } catch (Throwable $error) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $error;
    }
}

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
