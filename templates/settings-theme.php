<?php namespace Pingr; ?>
<?= partial('settings-tabs') ?>
<section>
  <h2>Ready-made colors</h2>
  <p>This page shows the colors your profile has now.</p>
  <div class="presets"><?php foreach (array_keys(Theme::PRESETS) as $name): ?><?= button('/settings/theme', $name, ['preset' => $name], '') ?> <?php endforeach ?></div>
</section>
<section>
  <h2>Your own colors</h2>
  <form method="post" action="/settings/theme" class="stack">
    <?= csrf() ?>
    <?php foreach (Theme::PARTS as $part => $label): ?>
    <label class="side"><input type="color" name="<?= e($part) ?>" value="<?= e($colours[$part]) ?>"> <?= e($label) ?></label>
    <?php endforeach ?>
    <button>Save</button>
  </form>
</section>
