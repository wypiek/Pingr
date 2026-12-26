<?php namespace Pingr; ?>
<?= partial('settings-tabs') ?>
<section class="box">
  <h2>Invite Friends</h2>
  <p>Send one of these links to somebody you know. Each works once, for 14 days, and makes you their first friend.</p>
  <?= button('/invites', 'Make an invite link', [], '') ?>
  <?php if ($invites !== []): ?>
  <table class="list">
    <tr><th>Link</th><th>Works until</th><th></th></tr>
    <?php foreach ($invites as $invite): ?>
    <tr><td class="address"><?= e(Config::url() . '/signup?invite=' . $invite['code']) ?></td><td><?= day($invite['expires_at']) ?></td><td><?= button('/invites/' . $invite['id'] . '/delete', 'Delete') ?></td></tr>
    <?php endforeach ?>
  </table>
  <?php endif ?>
</section>
