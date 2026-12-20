<header class="page-header">
    <h2 id="screen-title">Dashboard</h2>
    <a class="action-link" href="index.php?view=new-contact" data-view>New Contact</a>
</header>

<nav class="contact-filters" aria-label="Contact filters">
    <?php foreach (CONTACT_FILTERS as $filter => $label): ?>
        <a href="index.php?filter=<?= escape($filter) ?>" data-view
            <?= $contactFilter === $filter ? 'aria-current="page"' : '' ?>><?= escape($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($contactsError !== ''): ?>
    <p class="form-feedback" role="status"><?= escape($contactsError) ?></p>
<?php else: ?>
    <div class="table-scroll" tabindex="0">
        <table class="data-table contacts-table" aria-label="Contacts">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Company</th>
                    <th scope="col">Type</th>
                    <th scope="col" aria-label="Actions"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$contacts): ?>
                    <tr>
                        <td class="empty-row" colspan="5">
                            <?= $contactFilter === 'all' ? 'No contacts yet.' : 'No contacts match this filter.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($contacts as $contact): ?>
                    <?php
                    $name = $contact['title'] . ' ' . $contact['firstname'] . ' ' . $contact['lastname'];
                    $typeClass = $contact['type'] === 'Sales Lead' ? 'sales-lead' : 'support';
                    $contactUrl = 'index.php?view=contact&id=' . (int) $contact['id'];
                    ?>
                    <tr>
                        <td>
                            <a class="text-link" href="<?= escape($contactUrl) ?>" data-view><?= escape($name) ?></a>
                        </td>
                        <td><?= escape($contact['email']) ?></td>
                        <td><?= escape($contact['company']) ?></td>
                        <td>
                            <span class="contact-type <?= $typeClass ?>"><?= escape($contact['type']) ?></span>
                        </td>
                        <td>
                            <a class="text-link" href="<?= escape($contactUrl) ?>" data-view
                                aria-label="View <?= escape($name) ?>">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
