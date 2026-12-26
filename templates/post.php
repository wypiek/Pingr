<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($post['title']) ?></h2>
  <p class="dim">by <?= user_link($author) ?>, <?= when($post['created_at']) ?><?php if ($post['updated_at'] !== null): ?> (edited <?= when($post['updated_at']) ?>)<?php endif ?></p>
  <?php if ($post['mood'] !== ''): ?><p><b>Current mood:</b> <?= e($post['mood']) ?></p><?php endif ?>
  <?php if ($post['listening'] !== ''): ?><p><b>Currently listening to:</b> <?= e($post['listening']) ?></p><?php endif ?>
  <div class="user-text"><?= rich($post['body']) ?></div>
  <div class="tools">
    <span><?= plural($kudos, 'kudo', 'kudos') ?></span>
    <?php if ($me !== null): ?>
    <?= button('/blog/' . $post['id'] . '/kudos', $gaveKudos ? 'Take back kudos' : 'Give kudos') ?>
    <?php if ($me['id'] === $author['id']): ?><a href="/blog/<?= e($post['id']) ?>/edit">Edit</a><?php else: ?><a href="/report/post/<?= e($post['id']) ?>">Report</a><?php endif ?>
    <?php if ($me['id'] === $author['id'] || $me['is_admin']): ?><?= button('/blog/' . $post['id'] . '/delete', 'Delete') ?><?php endif ?>
    <?php endif ?>
  </div>
  <p><a href="<?= e(profile_url($author)) ?>/blog">« Back to <?= e($author['display_name']) ?>'s blog</a></p>
</section>
<section class="box" id="comments">
  <h2>Comments</h2>
  <?php if ($me === null): ?><p><a href="/login">Log in</a> to read and write comments.</p><?php else: ?>
  <?php if ($comments === []): ?><p>No comments yet. Be the first!</p><?php endif ?>
  <?php foreach ($comments as $comment): ?>
  <?= partial('comment', ['comment' => $comment, 'kind' => 'postcomment', 'delete' => '/blog-comments/' . $comment['id'] . '/delete',
      'mayDelete' => $author['id'] === $me['id'] || $comment['author_id'] === $me['id'] || $me['is_admin']]) ?>
  <?php endforeach ?>
  <form method="post" action="/blog/<?= e($post['id']) ?>/comments" class="stack">
    <?= csrf() ?>
    <label>Add a comment <textarea name="body" rows="3" maxlength="2000" required></textarea></label>
    <button>Post Comment</button>
  </form>
  <?php endif ?>
</section>
