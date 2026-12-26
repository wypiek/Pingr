<?php
namespace Pingr;

use Pingr\Controllers\SettingsController as S;

?>
<?= partial('settings-tabs') ?>
<section class="box">
  <h2>Edit Profile</h2>
  <p>Want a picture? <a href="<?= e(profile_url($me)) ?>/photos">Upload a photo</a>. Your first one becomes your profile picture.</p>
  <form method="post" action="/settings" class="stack">
    <?= csrf() ?>
    <?php foreach (S::PROFILE_FIELDS as $field => [$label, $max, $large]): ?>
    <label><?= e($label) ?>
      <?php if ($large): ?><textarea name="<?= e($field) ?>" rows="4" maxlength="<?= e($max) ?>"><?= textarea($me[$field]) ?></textarea>
      <?php else: ?><input name="<?= e($field) ?>" value="<?= e($me[$field]) ?>" maxlength="<?= e($max) ?>"><?php endif ?>
    </label>
    <?php endforeach ?>
    <label>Relationship status <select name="relationship"><?= options(array_combine(S::RELATIONSHIPS, S::RELATIONSHIPS), $me['relationship']) ?></select></label>
    <label>Here for <select name="here_for"><?= options(array_combine(S::HERE_FOR, S::HERE_FOR), $me['here_for']) ?></select></label>
    <button>Save Profile</button>
  </form>
</section>
