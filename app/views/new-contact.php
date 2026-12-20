<header class="page-header">
    <h2 id="screen-title">New Contact</h2>
    <a class="text-link" href="index.php" data-view>Back to Dashboard</a>
</header>

<?php if ($usersError !== ''): ?>
    <p class="form-feedback" role="status"><?= escape($usersError) ?></p>
<?php else: ?>
    <form id="add-contact-form" class="record-form" method="post" action="index.php" data-ajax>
        <input type="hidden" name="action" value="add-contact">
        <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">

        <div class="form-columns">
            <div class="form-field">
                <label for="contact-title">Title</label>
                <select id="contact-title" name="title" required>
                    <option value="" disabled selected>Select a title</option>
                    <?php foreach (CONTACT_TITLES as $title): ?>
                        <option value="<?= escape($title) ?>"><?= escape($title) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="contact-type">Type</label>
                <select id="contact-type" name="type" required>
                    <option value="" disabled selected>Select a type</option>
                    <?php foreach (CONTACT_TYPES as $type): ?>
                        <option value="<?= escape($type) ?>"><?= escape($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-columns">
            <div class="form-field">
                <label for="contact-firstname">First name</label>
                <input id="contact-firstname" name="firstname" maxlength="80" required>
            </div>
            <div class="form-field">
                <label for="contact-lastname">Last name</label>
                <input id="contact-lastname" name="lastname" maxlength="80" required>
            </div>
        </div>

        <div class="form-columns">
            <div class="form-field">
                <label for="contact-email">Email address</label>
                <input id="contact-email" name="email" type="email" maxlength="254" required>
            </div>
            <div class="form-field">
                <label for="contact-telephone">Telephone</label>
                <input id="contact-telephone" name="telephone" type="tel" maxlength="30" required>
            </div>
        </div>

        <div class="form-field">
            <label for="contact-company">Company</label>
            <input id="contact-company" name="company" maxlength="150" required>
        </div>

        <div class="form-field">
            <label for="contact-assignee">Assigned to</label>
            <select id="contact-assignee" name="assigned_to" required>
                <option value="" disabled selected>Select a user</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= (int) $user['id'] ?>">
                        <?= escape($user['firstname'] . ' ' . $user['lastname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit">Add Contact</button>
        <p class="form-feedback" role="status"></p>
    </form>
<?php endif; ?>
