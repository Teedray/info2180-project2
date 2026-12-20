<header class="page-header">
    <h2 id="screen-title">Add User</h2>
    <a class="text-link" href="index.php?view=users" data-view>Back to Users</a>
</header>

<form id="add-user-form" class="record-form" method="post" action="index.php" data-ajax>
    <input type="hidden" name="action" value="add-user">
    <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">

    <div class="form-columns">
        <div class="form-field">
            <label for="firstname">First name</label>
            <input id="firstname" name="firstname" maxlength="80" required>
        </div>
        <div class="form-field">
            <label for="lastname">Last name</label>
            <input id="lastname" name="lastname" maxlength="80" required>
        </div>
    </div>
    <div class="form-field">
        <label for="user-email">Email address</label>
        <input id="user-email" name="email" type="email" maxlength="254" required>
    </div>
    <div class="form-field">
        <label for="user-role">Role</label>
        <select id="user-role" name="role" required>
            <option value="Member">Member</option>
            <option value="Admin">Admin</option>
        </select>
    </div>
    <div class="form-field">
        <label for="user-password">Password</label>
        <input id="user-password" name="password" type="password" autocomplete="new-password"
            minlength="8" maxlength="72" aria-describedby="password-hint" required>
        <p id="password-hint" class="field-hint">Use at least 8 characters, including an uppercase letter and a number.</p>
    </div>
    <button type="submit">Add User</button>
    <p class="form-feedback" role="status"></p>
</form>
