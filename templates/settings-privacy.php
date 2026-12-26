<?php namespace Pingr; ?>
<?= partial('settings-tabs') ?>
<section class="box">
  <h2>Privacy</h2>
  <form method="post" action="/settings/privacy" class="stack">
    <?= csrf() ?>
    <label>Who can see my profile, blog and photos?
      <select name="visibility"><?= options(['friends' => 'Only my friends', 'members' => 'All members', 'public' => 'Everybody on the internet'], $me['visibility']) ?></select></label>
    <small>All members can always see your name, headline and profile picture. Visitors who are not logged in never see your friends or comments.</small>
    <label class="side"><input type="checkbox" name="pm_friends_only" value="1"<?php if ($me['pm_friends_only']): ?> checked<?php endif ?>> Only friends can send me messages</label>
    <button>Save</button>
  </form>
</section>
<section class="box">
  <h2>Blocked People</h2>
  <?php if ($blocked === []): ?><p>You have not blocked anybody.</p><?php endif ?>
  <ul class="plain"><?php foreach ($blocked as $person): ?><li><?= e($person['display_name']) ?> (@<?= e($person['username']) ?>) - <?= button(profile_url($person) . '/unblock', 'Unblock') ?></li><?php endforeach ?></ul>
</section>
