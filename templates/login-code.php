<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Enter Your Code</h2>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/login/code" class="stack">
    <?= csrf() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>6-digit code from your authenticator app <input name="code" inputmode="numeric" autocomplete="one-time-code" required maxlength="10" autofocus></label>
    <button>Log In</button>
  </form>
  <p><a href="/recover">I lost my phone</a></p>
</section>
