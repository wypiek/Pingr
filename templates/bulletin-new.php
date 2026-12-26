<?php namespace Pingr; ?>
<section class="box">
  <h2>Post Bulletin</h2>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/bulletins/new" class="stack">
    <?= csrf() ?>
    <label>Subject <input name="subject" value="<?= e($subject) ?>" required maxlength="100"></label>
    <label>Bulletin <textarea name="body" rows="8" maxlength="5000" required><?= textarea($body) ?></textarea></label>
    <button>Post</button>
  </form>
</section>
