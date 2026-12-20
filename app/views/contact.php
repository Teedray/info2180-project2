<a class="text-link" href="index.php" data-view>Back to Dashboard</a>
<?php if ($contactError !== ''): ?>
    <h2 id="screen-title">Contact Details</h2>
    <p class="form-feedback" role="alert"><?= escape($contactError) ?></p>
<?php else: ?>
    <h2 id="screen-title"><?= escape($contact['title'] . ' ' . $contact['firstname'] . ' ' . $contact['lastname']) ?></h2>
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
