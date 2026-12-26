<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Oops!</h2>
  <p class="error" role="alert"><?= e($message) ?></p>
  <?php if ($typed !== ''): ?>
  <p><label for="typed">Here is what you typed, so you can copy it:</label></p>
  <textarea id="typed" rows="8" readonly><?= e($typed) ?></textarea>
  <?php endif ?>
  <p><a href="/">« Back to the front page</a></p>
</section>
