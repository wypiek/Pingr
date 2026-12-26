<?php namespace Pingr; ?>
<div class="cols">
  <div class="wide">
    <section class="box">
      <h2>Welcome to <?= e(Settings::get('site_name')) ?>!</h2>
      <p class="big">The place where your friends are actually your friends.</p>
      <ul class="stars">
        <li>Make a <b>profile</b> and paint it any color you like</li>
        <li>Pick your <b>Top 8</b> (choose wisely)</li>
        <li>Write a <b>blog</b>, share <b>photos</b> and post <b>bulletins</b></li>
        <li><b>Ping</b> people for no reason at all</li>
      </ul>
      <p>No ads. No algorithm. No tracking. <?= plural($members, 'member') ?> and counting!</p>
      <p><a class="cta" href="/signup">Sign Up!</a></p>
    </section>
    <?php if ($cool !== []): ?>
    <section class="box">
      <h2>Cool New People</h2>
      <div class="cards"><?php foreach ($cool as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
    </section>
    <?php endif ?>
  </div>
  <div class="slim">
    <section class="box">
      <h2>Member Login</h2>
      <form method="post" action="/login" class="stack">
        <?= csrf() ?>
        <label>Username <input name="username" autocomplete="username" required maxlength="20"></label>
        <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
        <button>Log In</button>
        <a href="/recover">Forgot your password?</a>
      </form>
    </section>
  </div>
</div>
