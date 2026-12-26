<?php namespace Pingr; ?>
<section class="box">
  <h2><?= e($user['display_name']) ?>'s Blog</h2>
  <p><a href="<?= e(profile_url($user)) ?>">« Back to profile</a><?php if ($me !== null && $me['id'] === $user['id']): ?> | <a href="/blog/new">Write a new entry</a><?php endif ?></p>
  <?php if ($posts === []): ?><p>No entries yet.</p><?php endif ?>
  <?php foreach ($posts as $post): ?>
  <article class="teaser">
    <h3><a href="/blog/<?= e($post['id']) ?>"><?= e($post['title']) ?></a></h3>
    <p class="dim"><?= when($post['created_at']) ?><?php if ($post['mood'] !== ''): ?> | Mood: <?= e($post['mood']) ?><?php endif ?></p>
    <p><?= e(Text::excerpt($post['body'], 500)) ?></p>
    <p class="tools"><a href="/blog/<?= e($post['id']) ?>"><?= plural($post['comments'], 'comment') ?></a> <span><?= plural($post['kudos'], 'kudo', 'kudos') ?></span></p>
  </article>
  <?php endforeach ?>
  <?= pager($page, $more) ?>
</section>
