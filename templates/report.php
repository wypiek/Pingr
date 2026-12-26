<?php namespace Pingr; ?>
<section class="box narrow">
  <h2>Report</h2>
  <p>You are reporting this <?= e($kind === 'user' ? 'profile' : ($kind === 'postcomment' ? 'comment' : $kind)) ?> by <?= user_link($user) ?>:</p>
  <?php if (trim($excerpt) !== ''): ?><blockquote><?= e($excerpt) ?></blockquote><?php endif ?>
  <p>The people who run this site will get a copy of it. <?= e($user['display_name']) ?> will not be told.</p>
  <form method="post" action="/report/<?= e($kind) ?>/<?= e($id) ?>" class="stack">
    <?= csrf() ?>
    <label>What is wrong with it? <textarea name="body" rows="4" maxlength="1000" required></textarea></label>
    <button>Send Report</button>
  </form>
</section>
