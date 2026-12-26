<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($user['display_name']) ?>'s Friends</h2>
  <p><a href="<?= e(profile_url($user)) ?>">« Back to profile</a></p>
  <?php if ($friends === []): ?><p>No friends to show yet.</p><?php endif ?>
  <div class="cards"><?php foreach ($friends as $friend): ?><?= user_card($friend) ?><?php endforeach ?></div>
  <?= pager($page, $more) ?>
</section>
