<?php
declare(strict_types=1);

const CONTACT_FILTERS = [
    'all' => 'All Contacts',
    'sales' => 'Sales Leads',
    'support' => 'Support',
    'assigned' => 'Assigned to me',
];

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
