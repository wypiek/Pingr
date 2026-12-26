<?php namespace Pingr; ?>
<section class="box">
  <h2>New Message</h2>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/mail/new" class="stack">
    <?= csrf() ?>
    <label>To (username) <input name="to" value="<?= e($old['to']) ?>" required maxlength="20" autocomplete="off"></label>
    <label>Subject <input name="subject" value="<?= e($old['subject']) ?>" maxlength="100"></label>
    <label>Message <textarea name="body" rows="12" maxlength="10000" required><?= textarea($old['body']) ?></textarea></label>
    <button>Send</button>
  </form>
</section>
