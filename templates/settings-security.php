<?php
namespace Pingr;

$events = array_map(static fn (array $row): array => $row + ['label' => [
    'login.ok' => 'Logged in', 'login.failed' => 'Wrong password', 'login.bad_code' => 'Wrong 6-digit code', 'account.created' => 'Account created',
    'password.changed' => 'Password changed', 'recovery_code.replaced' => 'New recovery code', 'recover.ok' => 'Recovery code used',
    'recover.failed' => 'Wrong recovery code', '2fa.on' => 'Two-step login turned on', '2fa.off' => 'Two-step login turned off',
    'confirm.failed' => 'Wrong password (confirming)', 'data.exported' => 'Data downloaded',
][$row['event']] ?? $row['event']], $events);
?>
<?= partial('settings-tabs') ?>
<section class="box">
  <h2>Two-Step Login</h2>
  <?php if ($me['totp_secret'] !== null): ?>
  <p><b class="ok">On.</b> Logging in needs your password and a code from your phone.</p>
  <?= button('/settings/2fa/off', 'Turn off', [], '') ?>
  <?php else: ?>
  <p><b class="new">Off.</b> With two-step login, a stolen password is not enough to get into your account.</p>
  <p><a class="cta" href="/settings/2fa">Turn it on</a></p>
  <?php endif ?>
</section>
<section class="box">
  <h2>Change Password</h2>
  <form method="post" action="/settings/password" class="stack">
    <?= csrf() ?>
    <input type="hidden" name="username" value="<?= e($me['username']) ?>" autocomplete="username">
    <label>New password <input name="password" type="password" required minlength="<?= e(Auth::MIN_PASSWORD) ?>" maxlength="<?= e(Auth::MAX_PASSWORD) ?>" autocomplete="new-password"></label>
    <label>New password again <input name="password2" type="password" required autocomplete="new-password"></label>
    <button>Change Password</button>
  </form>
</section>
<section class="box">
  <h2>Recovery Code</h2>
  <p>Lost the code you wrote down? Get a new one. The old one stops working.</p>
  <?= button('/settings/recovery-code', 'Get a new recovery code', [], '') ?>
</section>
<section class="box">
  <h2>Where You Are Logged In</h2>
  <table class="list">
    <tr><th>Browser</th><th>Last used</th><th></th></tr>
    <?php foreach ($sessions as $session): ?>
    <tr><td><?= e($session['user_agent'] ?: 'Unknown') ?></td><td><?= when($session['last_seen_at']) ?></td>
      <td><?php if ($session['id'] === $current): ?><b>This one</b><?php else: ?><?= button('/settings/sessions/' . $session['id'] . '/end', 'Log out') ?><?php endif ?></td></tr>
    <?php endforeach ?>
  </table>
  <?php if (count($sessions) > 1): ?><div class="p"><?= button('/settings/sessions/end-others', 'Log out everywhere else', [], '') ?></div><?php endif ?>
</section>
<section class="box">
  <h2>Recent Activity</h2>
  <table class="list">
    <tr><th>What</th><th>When</th><th>Address</th></tr>
    <?php foreach ($events as $event): ?>
    <tr><td><?= e($event['label']) ?></td><td><?= when($event['created_at']) ?></td><td><?= e($event['ip']) ?></td></tr>
    <?php endforeach ?>
  </table>
</section>
<section class="box">
  <h2>Your Data</h2>
  <p>Download everything you have written here as one file.</p>
  <?= button('/settings/export', 'Download my data', [], '') ?>
</section>
<section class="box danger">
  <h2>Delete Account</h2>
  <p>This erases your profile, posts, photos, comments and messages, including the messages in other people's inboxes. It cannot be undone.</p>
  <form method="post" action="/settings/delete" class="stack">
    <?= csrf() ?>
    <label>Type your username (<?= e($me['username']) ?>) to confirm <input name="username" required autocomplete="off"></label>
    <button>Delete My Account Forever</button>
  </form>
</section>
