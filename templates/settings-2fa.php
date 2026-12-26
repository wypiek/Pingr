<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Turn On Two-Step Login</h2>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <ol>
    <li>Open an authenticator app on your phone, such as Aegis, 2FAS, or Google Authenticator.</li>
    <li>Add an account by typing in this setup key (time-based, 6 digits):
      <p class="code"><?= e(implode(' ', str_split($secret, 4))) ?></p>
      Already on your phone? <a href="<?= e($uri) ?>">Open it in the app</a> instead.</li>
    <li>Type the 6-digit code that the app shows:</li>
  </ol>
  <form method="post" action="/settings/2fa" class="stack">
    <?= csrf() ?>
    <input type="hidden" name="sealed" value="<?= e($sealed) ?>">
    <label>6-digit code <input name="code" inputmode="numeric" autocomplete="one-time-code" required maxlength="10"></label>
    <button>Turn It On</button>
  </form>
  <p>If you lose your phone, your recovery code gets you back in. If you do not have it any more,
     <a href="/settings/security">get a new one</a> first.</p>
</section>
