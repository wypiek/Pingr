<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($bulletin['subject']) ?></h2>
  <div class="comment">
    <div class="who"><?= user_link($author) ?><?= avatar($author) ?></div>
    <div class="said">
      <p class="dim"><?= when($bulletin['created_at']) ?></p>
      <div><?= rich($bulletin['body']) ?></div>
      <div class="tools">
        <?php if ($me['id'] !== $author['id']): ?><a href="/mail/new?to=<?= e($author['username']) ?>">Reply</a> <a href="/report/bulletin/<?= e($bulletin['id']) ?>">Report</a><?php endif ?>
        <?php if ($me['id'] === $author['id'] || $me['is_admin']): ?><?= button('/bulletins/' . $bulletin['id'] . '/delete', 'Delete') ?><?php endif ?>
      </div>
    </div>
  </div>
  <p><a href="/bulletins">« Back to the bulletin board</a></p>
</section>
