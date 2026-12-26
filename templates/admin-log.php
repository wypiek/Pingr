<?php namespace Pingr; ?>
<?= partial('admin-tabs') ?>
<section class="box">
  <h2>Security Log</h2>
  <p>Kept for <?= e(Audit::KEEP_DAYS) ?> days.</p>
  <table class="list">
    <tr><th>When</th><th>Event</th><th>Member</th><th>Detail</th><th>Address</th></tr>
    <?php foreach ($rows as $row): ?>
    <tr><td><?= when($row['created_at']) ?></td><td><?= e($row['event']) ?></td><td><?= e($row['username'] === null ? '-' : '@' . $row['username']) ?></td><td><?= e($row['detail']) ?></td><td><?= e($row['ip']) ?></td></tr>
    <?php endforeach ?>
  </table>
  <?= pager($page, $more) ?>
</section>
