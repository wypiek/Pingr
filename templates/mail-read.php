<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($message['subject']) ?></h2>
  <p class="tabs"><a href="/mail">Inbox</a> | <a href="/mail/sent">Sent</a> | <a href="/mail/new">New Message</a></p>
  <div class="comment">
    <div class="who"><?= user_link($other) ?><?= avatar($other) ?></div>
    <div class="said">
      <p class="dim"><?= e($incoming ? 'From' : 'To') ?> @<?= e($other['username']) ?>, <?= when($message['created_at']) ?></p>
      <div><?= rich($message['body']) ?></div>
      <div class="tools">
        <?php if ($incoming): ?><a href="/mail/new?reply=<?= e($message['id']) ?>">Reply</a><?php endif ?>
        <?= button('/mail/' . $message['id'] . '/delete', 'Delete') ?>
        <?php if ($incoming): ?><a href="/report/message/<?= e($message['id']) ?>">Report</a><?php endif ?>
      </div>
    </div>
  </div>
</section>
