<a class="text-link" href="index.php" data-view>Back to Dashboard</a>
<?php if ($contactError !== ''): ?>
    <h2 id="screen-title">Contact Details</h2>
    <p class="form-feedback" role="alert"><?= escape($contactError) ?></p>
<?php else: ?>
    <h2 id="screen-title"><?= escape($contact['title'] . ' ' . $contact['firstname'] . ' ' . $contact['lastname']) ?></h2>
    <div class="contact-actions">
        <?php $switchLabel = $contact['type'] === 'Sales Lead' ? 'Switch to Support' : 'Switch to Sales Lead'; ?>
        <?php foreach (['assign-contact' => 'Assign to me', 'switch-contact-type' => $switchLabel] as $action => $label): ?>
            <form method="post" action="index.php" data-contact-action>
                <input type="hidden" name="action" value="<?= escape($action) ?>">
                <input type="hidden" name="contact_id" value="<?= (int) $contact['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <button type="submit"><?= escape($label) ?></button>
                <p class="form-feedback" role="status"></p>
            </form>
        <?php endforeach; ?>
    </div>
    <dl class="contact-details">
        <?php foreach ([
            'Email' => 'email',
            'Telephone' => 'telephone',
            'Company' => 'company',
            'Type' => 'type',
            'Assigned to' => 'assignee',
            'Created at' => 'created_at',
            'Created by' => 'creator',
            'Last updated' => 'updated_at',
        ] as $label => $field): ?>
            <div>
                <dt><?= escape($label) ?></dt>
                <dd><?= escape($contact[$field]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
<?php endif; ?>
