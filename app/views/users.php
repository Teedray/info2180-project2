<header class="page-header">
    <h2 id="screen-title">Users</h2>
    <a class="action-link" href="index.php?view=new-user" data-view>Add User</a>
</header>

<?php if ($usersError !== ''): ?>
    <p class="form-feedback" role="status"><?= escape($usersError) ?></p>
<?php elseif (!$users): ?>
    <p>No users found.</p>
<?php else: ?>
    <div class="table-scroll" tabindex="0">
        <table class="users-table" aria-labelledby="screen-title">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Date created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php $createdAt = new DateTimeImmutable($user['created_at']); ?>
                    <tr>
                        <td><?= escape($user['firstname'] . ' ' . $user['lastname']) ?></td>
                        <td><?= escape($user['email']) ?></td>
                        <td><?= escape($user['role']) ?></td>
                        <td>
                            <time datetime="<?= escape($createdAt->format('Y-m-d\TH:i:s')) ?>">
                                <?= escape($createdAt->format('M j, Y g:i a')) ?>
                            </time>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
