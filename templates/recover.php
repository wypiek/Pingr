<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Get Back In</h2>
  <p>Use the recovery code you got when you signed up. It lets you choose a new password and turns off two-step login.
     Lost the code too? Ask the person who runs this site for a new one.</p>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/recover" class="stack">
    <?= csrf() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required maxlength="20" autocomplete="username"></label>
    <label>Recovery code <input name="code" required maxlength="60" autocomplete="off" spellcheck="false"></label>
    <label>New password <input name="password" type="password" required minlength="<?= e(Auth::MIN_PASSWORD) ?>" maxlength="<?= e(Auth::MAX_PASSWORD) ?>" autocomplete="new-password"></label>
    <label>New password again <input name="password2" type="password" required autocomplete="new-password"></label>
    <button>Set New Password</button>
  </form>
</section>
