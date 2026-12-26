<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($user['display_name']) ?>'s Photos</h2>
  <p><a href="<?= e(profile_url($user)) ?>">« Back to profile</a></p>
  <?php if ($photos === []): ?><p>No photos yet.</p><?php endif ?>
  <div class="cards">
    <?php foreach ($photos as $photo): ?>
    <div class="card"><a href="/photo/<?= e($photo['id']) ?>"><img class="avatar" src="/photo/<?= e($photo['id']) ?>/thumb" alt="<?= e($photo['caption'] ?: 'Photo') ?>" loading="lazy"></a><small><?= e(Text::excerpt($photo['caption'], 40)) ?></small></div>
    <?php endforeach ?>
  </div>
</section>
<?php if ($isMe): ?>
<section class="box">
  <h2>Upload a Photo</h2>
  <form method="post" action="/photos" enctype="multipart/form-data" class="stack">
    <?= csrf() ?>
    <label>Picture <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp" required></label>
    <small>JPEG, PNG, GIF or WebP, up to 8 MB. Location data is removed.</small>
    <label>Caption <input name="caption" maxlength="200"></label>
    <button>Upload</button>
  </form>
</section>
<?php endif ?>
