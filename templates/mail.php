<?php namespace Pingr; ?>
<section class="box">
  <h2>Mail Center: <?= e($folder) ?></h2>
  <p class="tabs"><a href="/mail">Inbox</a> | <a href="/mail/sent">Sent</a> | <a href="/mail/new">New Message</a></p>
  <?php if ($messages === []): ?><p>Nothing here.</p><?php else: ?>
  <table class="list">
    <tr><th><?= e($folder === 'Inbox' ? 'From' : 'To') ?></th><th>Date</th><th>Subject</th><th>Status</th></tr>
    <?php foreach ($messages as $m): ?>
    <tr<?php if ($folder === 'Inbox' && $m['read_at'] === null): ?> class="unread"<?php endif ?>>
      <td><?= user_link($m) ?></td><td><?= when($m['created_at']) ?></td><td><a href="/mail/<?= e($m['id']) ?>"><?= e($m['subject']) ?></a></td>
      <td><?= e($m['read_at'] === null ? ($folder === 'Inbox' ? 'New!' : 'Not read yet') : 'Read') ?></td>
    </tr>
    <?php endforeach ?>
  </table>
  <?php endif ?>
  <?= pager($page, $more) ?>
</section>
