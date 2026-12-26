<?php namespace Pingr; ?>
<?= partial('settings-tabs') ?>
<section class="box">
  <h2>Ready-Made Colors</h2>
  <p>This page always shows your current colors.</p>
  <div class="presets"><?php foreach (array_keys(Theme::PRESETS) as $name): ?><?= button('/settings/theme', $name, ['preset' => $name], '') ?> <?php endforeach ?></div>
</section>
<section class="box">
  <h2>Mix Your Own</h2>
  <form method="post" action="/settings/theme" class="stack">
    <?= csrf() ?>
    <?php foreach (Theme::PARTS as $part => $label): ?>
    <label class="side"><input type="color" name="<?= e($part) ?>" value="<?= e($colours[$part]) ?>"> <?= e($label) ?></label>
    <?php endforeach ?>
    <button>Save Colors</button>
  </form>
</section>
