<?php
declare(strict_types=1);

const CONTACT_FILTERS = [
    'all' => 'All Contacts',
    'sales' => 'Sales Leads',
    'support' => 'Support',
    'assigned' => 'Assigned to me',
];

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
