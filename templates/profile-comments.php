<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($user['display_name']) ?>'s Comments</h2>
  <p><a href="<?= e(profile_url($user)) ?>">« Back to profile</a></p>
  <?php if ($canComment): ?>
  <form method="post" action="<?= e(profile_url($user)) ?>/comments" class="stack">
    <?= csrf() ?>
    <label>Add a comment <textarea name="body" rows="3" maxlength="2000" required></textarea></label>
    <button>Post Comment</button>
  </form>
  <?php endif ?>
  <?php if ($comments === []): ?><p>No comments yet.</p><?php endif ?>
  <?php foreach ($comments as $comment): ?>
  <?= partial('comment', ['comment' => $comment, 'kind' => 'comment', 'delete' => '/comments/' . $comment['id'] . '/delete',
      'mayDelete' => $user['id'] === $me['id'] || $comment['author_id'] === $me['id'] || $me['is_admin']]) ?>
  <?php endforeach ?>
  <?= pager($page, $more) ?>
</section>
