<?php namespace Pingr; ?>
<section>
  <h2><?= e($status === 404 ? 'Not found' : 'That did not work') ?></h2>
  <p role="alert"><?= e($message) ?></p>
  <?php if ($typed !== ''): ?>
  <div class="stack">
    <label>This is what you typed, in case you want to copy it: <textarea id="typed" rows="8" readonly><?= textarea($typed) ?></textarea></label>
  </div>
  <?php endif ?>
  <p><a href="/">Home</a></p>
</section>
