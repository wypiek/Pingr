<?php namespace Pingr; ?>
<section>
  <h2>Confirm your password</h2>
  <p>Type your password again to open this page.</p>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/confirm" class="stack">
    <?= csrf() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Password <input name="password" type="password" required autocomplete="current-password" autofocus></label>
    <button>Continue</button>
  </form>
</section>
