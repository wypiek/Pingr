<?php namespace Pingr; ?>
<section class="box narrow">
  <h2><?= e($heading) ?></h2>
  <?php if ($forUser !== null): ?>
  <p>Give this code to the person, and make sure you are really talking to them. They can use it on
     <b><?= e(Config::url()) ?>/recover</b> to choose a new password.</p>
  <?php else: ?>
  <p><b>Write this recovery code down now.</b> It is the only way back in if you forget your password or lose your phone.</p>
  <?php endif ?>
  <p class="code"><?= e($code) ?></p>
  <p>It works once, and it will never be shown again. Any older code has stopped working.</p>
  <?php if ($forUser !== null): ?>
  <p><a href="/admin/users">« Back to members</a></p>
  <?php else: ?>
  <p><a class="cta" href="/settings">I wrote it down. Set up my profile!</a></p>
  <?php endif ?>
</section>
