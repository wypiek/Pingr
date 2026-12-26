<?php
namespace Pingr;

/** One comment. $kind is the report kind, $delete the address that removes it, $mayDelete who can. */
?>
<div class="comment">
  <div class="who"><?= user_link($comment) ?><?= avatar($comment) ?><?= online_badge($comment) ?></div>
  <div class="said">
    <p class="dim"><?= when($comment['created_at']) ?></p>
    <div><?= rich($comment['body']) ?></div>
    <div class="tools">
      <?php if ($mayDelete): ?><?= button($delete, 'Delete') ?><?php endif ?>
      <?php if (Auth::id() !== $comment['author_id']): ?><a href="/report/<?= e($kind) ?>/<?= e($comment['id']) ?>">Report</a><?php endif ?>
    </div>
  </div>
</div>
