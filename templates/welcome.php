<?php
namespace Pingr;

$mode = Settings::get('registration');
?>
<div class="cols">
  <div class="wide">
    <section>
      <h2>Welcome</h2>
      <p>A small site for keeping up with people you know. Members have a profile, a blog and a photo album, and leave
         comments on each other's pages.</p>
      <p><?php if ($mode === 'open'): ?><a href="/signup">Sign up</a> to make a profile.
         <?php elseif ($mode === 'invite'): ?>You need an invite from a member to <a href="/signup">sign up</a>.
         <?php else: ?>New sign-ups are closed at the moment.<?php endif ?>
         There <?= e($members === 1 ? 'is' : 'are') ?> <?= plural($members, 'member') ?> so far.</p>
    </section>
    <?php if ($cool !== []): ?>
    <section>
      <h2>New members</h2>
      <div class="cards"><?php foreach ($cool as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
    </section>
    <?php endif ?>
  </div>
  <section>
    <h2>Log in</h2>
    <form method="post" action="/login" class="stack">
      <?= csrf() ?>
      <label>Username <input name="username" autocomplete="username" required maxlength="20"></label>
      <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
      <button>Log in</button>
      <a href="/recover">Forgot your password?</a>
    </form>
  </section>
</div>
