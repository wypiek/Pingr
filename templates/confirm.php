<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Confirm Your Password</h2>
  <p>This part of the site is sensitive, so please type your password again.</p>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/confirm" class="stack">
    <?= csrf() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Password <input name="password" type="password" required autocomplete="current-password" autofocus></label>
    <button>Continue</button>
  </form>
</section>
