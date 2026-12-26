<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Member Login</h2>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <?php if ($notice !== ''): ?><p class="flash"><?= e($notice) ?></p><?php endif ?>
  <?php if ($next !== '/' && $error === ''): ?><p class="error">You must be logged in to do that!</p><?php endif ?>
  <form method="post" action="/login" class="stack">
    <?= csrf() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Username <input name="username" value="<?= e($username) ?>" required maxlength="20" autocomplete="username"></label>
    <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
    <button>Log In</button>
  </form>
  <p><a href="/recover">Forgot your password, or lost your phone?</a> | <a href="/signup">Sign Up</a></p>
</section>
