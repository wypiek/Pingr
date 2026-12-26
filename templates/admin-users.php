<?php namespace Pingr; ?>
<?= partial('admin-tabs') ?>
<section>
  <h2>Members</h2>
  <form action="/admin/users" class="row"><label>Name <input name="q" value="<?= e($query) ?>" maxlength="50"></label> <button>Search</button></form>
  <table class="list">
    <tr><th>Member</th><th>Joined</th><th>Last seen</th><th>Two-step</th><th>Actions</th></tr>
    <?php foreach ($users as $user): ?>
    <tr<?php if ($user['banned_at'] !== null): ?> class="banned"<?php endif ?>>
      <td><?= user_link($user) ?> @<?= e($user['username']) ?></td><td data-label="Joined"><?= day($user['created_at']) ?></td><td data-label="Last seen"><?= when($user['last_seen_at']) ?></td>
      <td data-label="Two-step login"><?= e($user['totp_secret'] === null ? 'no' : 'yes') ?></td>
      <td><?php if ($user['is_admin']): ?><b>Admin</b><?php else: ?>
        <?php if ($user['banned_at'] === null): ?><?= button('/admin/users/' . $user['id'] . '/ban', 'Suspend') ?><?php else: ?><?= button('/admin/users/' . $user['id'] . '/unban', 'Unsuspend') ?><?php endif ?>
        | <?= button('/admin/users/' . $user['id'] . '/recovery', 'New recovery code') ?>
        <details><summary>Delete</summary><form method="post" action="/admin/users/<?= e($user['id']) ?>/delete" class="inline"><?= csrf() ?>
          <label>Type "<?= e($user['username']) ?>" <input name="confirm" size="12" autocomplete="off"></label> <button>Delete forever</button></form></details>
      <?php endif ?></td>
    </tr>
    <?php endforeach ?>
  </table>
  <?= pager($page, $more, array_filter(['q' => $query])) ?>
</section>
