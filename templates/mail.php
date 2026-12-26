<?php namespace Pingr; ?>
<section>
  <h2><?= e($folder) ?></h2>
  <p class="tabs"><a href="/mail">Inbox</a> | <a href="/mail/sent">Sent</a> | <a href="/mail/new">New message</a></p>
  <?php if ($messages === []): ?><p>No messages.</p><?php else: ?>
  <table class="list">
    <tr><th><?= e($folder === 'Inbox' ? 'From' : 'To') ?></th><th>Subject</th><th>Date</th><th>Status</th></tr>
    <?php foreach ($messages as $m): ?>
    <tr<?php if ($folder === 'Inbox' && $m['read_at'] === null): ?> class="unread"<?php endif ?>>
      <td><?= user_link($m) ?></td><td><a href="/mail/<?= e($m['id']) ?>"><?= e($m['subject']) ?></a></td><td><?= when($m['created_at']) ?></td>
      <td><?= e($m['read_at'] === null ? ($folder === 'Inbox' ? 'New' : 'Not read yet') : 'Read') ?></td>
    </tr>
    <?php endforeach ?>
  </table>
  <?php endif ?>
  <?= pager($page, $more) ?>
</section>
