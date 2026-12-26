<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Sign Up</h2>
  <?php if ($mode === 'closed'): ?>
  <p>Sign up is closed right now. Check back later!</p>
  <?php else: ?>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/signup" class="stack">
    <?= csrf() ?>
    <?php if ($mode === 'invite' || $invite !== ''): ?>
    <label>Invite code <input name="invite" value="<?= e($invite) ?>" <?php if ($mode === 'invite'): ?>required<?php endif ?> maxlength="100" autocomplete="off"></label>
    <?php if ($mode === 'invite'): ?><small>You need an invite from somebody who is already here.</small><?php endif ?>
    <?php endif ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required minlength="3" maxlength="20" pattern="[A-Za-z][A-Za-z0-9_]{2,19}" autocomplete="username"></label>
    <small>Letters, numbers and underscores. This is your address on the site, and it cannot be changed.</small>
    <label>Password <input name="password" type="password" required minlength="<?= e(Auth::MIN_PASSWORD) ?>" maxlength="<?= e(Auth::MAX_PASSWORD) ?>" autocomplete="new-password"></label>
    <small>At least <?= e(Auth::MIN_PASSWORD) ?> characters. A few random words work great.</small>
    <label>Password again <input name="password2" type="password" required autocomplete="new-password"></label>
    <label class="trap" aria-hidden="true">Leave this empty <input name="website" tabindex="-1" autocomplete="off"></label>
    <button>Sign Up!</button>
  </form>
  <p>We do not ask for your email address.</p>
  <?php endif ?>
</section>
