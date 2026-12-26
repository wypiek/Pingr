<?php namespace Pingr; ?>
<section>
  <h2><?= e($message['subject']) ?></h2>
  <p class="tabs"><a href="/mail">Inbox</a> | <a href="/mail/sent">Sent</a> | <a href="/mail/new">New message</a></p>
  <div class="comment">
    <div class="who"><?= avatar($other) ?></div>
    <div class="said">
      <p><?= e($incoming ? 'From' : 'To') ?> <?= user_link($other) ?> <span class="dim"><?= when($message['created_at']) ?></span></p>
      <div><?= rich($message['body']) ?></div>
      <div class="tools">
        <?php if ($incoming): ?><a href="/mail/new?reply=<?= e($message['id']) ?>">Reply</a><?php endif ?>
        <?= button('/mail/' . $message['id'] . '/delete', 'Delete') ?>
        <?php if ($incoming): ?><a href="/report/message/<?= e($message['id']) ?>">Report</a><?php endif ?>
      </div>
    </div>
  </div>
</section>
