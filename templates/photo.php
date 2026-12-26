<?php namespace Pingr; ?>
<section class="box photo">
  <h2><?= e($owner['display_name']) ?>'s Photos</h2>
  <p><?php if ($newer !== null): ?><a href="/photo/<?= e($newer) ?>">« Newer</a> | <?php endif ?><a href="<?= e(profile_url($owner)) ?>/photos">All photos</a><?php if ($older !== null): ?> | <a href="/photo/<?= e($older) ?>">Older »</a><?php endif ?></p>
  <img class="full" src="/photo/<?= e($photo['id']) ?>/full" alt="<?= e($photo['caption'] ?: 'Photo') ?>">
  <?php if ($photo['caption'] !== ''): ?><p><b><?= e($photo['caption']) ?></b></p><?php endif ?>
  <p class="dim"><?= when($photo['created_at']) ?></p>
  <?php if ($me !== null): ?>
  <div class="tools">
    <?php if ($me['id'] === $owner['id']): ?><?= button('/photo/' . $photo['id'] . '/avatar', 'Make this my profile picture') ?><?php else: ?><a href="/report/photo/<?= e($photo['id']) ?>">Report</a><?php endif ?>
    <?php if ($me['id'] === $owner['id'] || $me['is_admin']): ?><?= button('/photo/' . $photo['id'] . '/delete', 'Delete') ?><?php endif ?>
  </div>
  <?php endif ?>
</section>
