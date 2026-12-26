<?php namespace Pingr; ?>
<section class="box">
  <h2>About <?= e(Settings::get('site_name')) ?></h2>
  <p>This is a small social network that somebody runs on their own server. It works the way these sites did in 2004: you
     have a profile, you have friends, and you see what they post in the order they posted it.</p>
  <h3>What this site knows about you</h3>
  <ul>
    <li>What you type in and the pictures you upload. Location data is removed from pictures.</li>
    <li>A cookie that keeps you logged in, and one that protects forms. Nothing else, and nothing from other companies.</li>
    <li>A security log with the address you logged in from, kept for <?= e(Audit::KEEP_DAYS) ?> days.</li>
  </ul>
  <p>Messages are private from other members, but they are not end-to-end encrypted. Like on almost every site, the person
     who runs the server is technically able to read the database.</p>
  <p>You can download everything you have posted, or delete your account, on the <a href="/settings/security">Security</a> page.</p>
  <h3>Writing</h3>
  <p>Links and smileys work by themselves. You can also use [b]<b>bold</b>[/b], [i]<i>italic</i>[/i], [u]<u>underline</u>[/u],
     [s]<s>strike</s>[/s] and [quote]a quote[/quote].</p>
  <p class="dim">Pingr <?= e(VERSION) ?></p>
</section>
