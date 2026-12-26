<?php namespace Pingr; ?>
<section>
  <h2>About <?= e(Settings::get('site_name')) ?></h2>
  <p>This is a small social network that somebody runs on their own server. You see what your friends post, in the order
     they posted it.</p>
  <h3>What is stored about you</h3>
  <ul>
    <li>What you type in and the pictures you upload. Location data is removed from pictures.</li>
    <li>One cookie that keeps you logged in, and one that protects forms.</li>
    <li>The address you logged in from, kept for <?= e(Audit::KEEP_DAYS) ?> days.</li>
  </ul>
  <p>Other members cannot read your messages. The person who runs the server technically can, because messages are not
     end-to-end encrypted.</p>
  <p>You can download everything you have posted, or delete your account, under <a href="/settings/security">Security</a>.</p>
  <h3>Writing</h3>
  <p>Web addresses turn into links. For the rest, use [b]<b>bold</b>[/b], [i]<i>italic</i>[/i], [u]<u>underline</u>[/u],
     [s]<s>strike</s>[/s] and [quote]a quote[/quote].</p>
  <p class="dim">Pingr <?= e(VERSION) ?></p>
</section>
