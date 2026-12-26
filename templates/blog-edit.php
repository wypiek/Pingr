<?php namespace Pingr; ?>
<section class="box">
  <h2>Blog Entry</h2>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="<?= e($action) ?>" class="stack">
    <?= csrf() ?>
    <label>Title <input name="title" value="<?= e($old['title']) ?>" required maxlength="120"></label>
    <label>Current mood <input name="mood" value="<?= e($old['mood']) ?>" maxlength="40" placeholder="e.g. caffeinated"></label>
    <label>Currently listening to <input name="listening" value="<?= e($old['listening']) ?>" maxlength="100"></label>
    <label>Entry <textarea name="body" rows="16" maxlength="20000" required><?= textarea($old['body']) ?></textarea></label>
    <small>You can use [b]bold[/b], [i]italic[/i], [u]underline[/u], [s]strike[/s] and [quote]quotes[/quote].</small>
    <button>Save Entry</button>
  </form>
</section>
