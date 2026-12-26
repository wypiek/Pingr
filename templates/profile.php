<?php
namespace Pingr;

$url = profile_url($user);
$name = $user['display_name'];
$details = $full ? array_filter([
    'Mood' => $user['mood'], 'Location' => $user['location'], 'Status' => $user['relationship'], 'Here for' => $user['here_for'],
]) : [];
$interests = $full ? array_filter([
    'General' => $user['likes_general'], 'Music' => $user['likes_music'], 'Movies' => $user['likes_movies'],
    'Books' => $user['likes_books'], 'Heroes' => $user['likes_heroes'],
]) : [];
?>
<h1><?= e($name) ?></h1>
<?php if ($user['headline'] !== ''): ?><p>"<?= e($user['headline']) ?>"</p><?php endif ?>
<div class="cols flip">
  <div>
    <?= avatar($user) ?>
    <?= online_badge($user) ?>
    <div class="contact">
      <?php if ($full): ?>
      <a href="<?= e($url) ?>/photos">Photos (<?= e($photoCount) ?>)</a>
      <a href="<?= e($url) ?>/blog">Blog</a>
      <?php endif ?>
      <?php if ($me === null): ?>
      <span><a href="/login">Log in</a> or <a href="/signup">sign up</a> to write to <?= e($name) ?>.</span>
      <?php elseif ($isMe): ?>
      <a href="/settings">Edit my profile</a>
      <a href="/settings/theme">Change my colors</a>
      <a href="/settings/privacy">Who can see this?</a>
      <?php else: ?>
      <a href="/mail/new?to=<?= e($user['username']) ?>">Send a message</a>
      <?= button($url . '/ping', 'Ping') ?>
      <?php if ($relation['friends']): ?><?= button($url . '/unfriend', 'Remove from friends') ?>
      <?php elseif ($relation['received']): ?><?= button($url . '/friend', 'Accept friend request') ?>
      <?php elseif ($relation['sent']): ?><span>Friend request sent</span>
      <?php else: ?><?= button($url . '/friend', 'Add to friends') ?><?php endif ?>
      <?= button($url . '/block', 'Block') ?>
      <a href="/report/user/<?= e($user['id']) ?>">Report</a>
      <?php endif ?>
    </div>
    <?php if ($full): ?>
    <section>
      <h2>Details</h2>
      <table class="facts">
        <?php foreach ($details as $label => $text): ?><tr><th><?= e($label) ?></th><td><?= e($text) ?></td></tr><?php endforeach ?>
        <tr><th>Username</th><td><?= e($user['username']) ?></td></tr>
        <?php if ($me !== null): ?><tr><th>Last login</th><td><?= day($user['last_login_at'] ?? $user['created_at']) ?></td></tr><?php endif ?>
        <tr><th>Member since</th><td><?= day($user['created_at']) ?></td></tr>
        <tr><th>Profile views</th><td><?= e(number_format($user['profile_views'])) ?></td></tr>
      </table>
    </section>
    <?php endif ?>
  </div>

  <div class="wide">
    <?php if (!$full): ?>
    <section>
      <h2>Private profile</h2>
      <p>Only <?= e($name) ?>'s friends can see the rest of this profile.</p>
    </section>
    <?php else: ?>
    <?php if ($me !== null && !$isMe && $relation['extended']): ?>
    <p><?= e($name) ?> is <?= e($relation['friends'] ? 'your friend' : 'a friend of a friend') ?>.
      <?php if ($relation['mutual'] !== []): ?>You both know <?php foreach ($relation['mutual'] as $i => $friend): ?><?= e($i > 0 ? ', ' : '') ?><?= user_link($friend) ?><?php endforeach ?>.<?php endif ?></p>
    <?php endif ?>
    <?php if ($user['about'] !== '' || $user['meet'] !== ''): ?>
    <section>
      <h2>About me</h2>
      <?php if ($user['about'] !== ''): ?><div class="text"><?= rich($user['about']) ?></div><?php endif ?>
      <?php if ($user['meet'] !== ''): ?><h3>Who I'd like to meet</h3><div class="text"><?= rich($user['meet']) ?></div><?php endif ?>
    </section>
    <?php endif ?>
    <?php if ($interests !== []): ?>
    <section>
      <h2>Interests</h2>
      <table class="facts"><?php foreach ($interests as $label => $text): ?><tr><th><?= e($label) ?></th><td><?= rich($text) ?></td></tr><?php endforeach ?></table>
    </section>
    <?php endif ?>
    <section>
      <h2>Blog <a href="<?= e($url) ?>/blog">All entries</a></h2>
      <?php if ($posts === []): ?><p>No entries yet.</p><?php endif ?>
      <ul class="plain"><?php foreach ($posts as $post): ?><li><a href="/blog/<?= e($post['id']) ?>"><?= e($post['title']) ?></a> <span class="dim"><?= when($post['created_at']) ?></span></li><?php endforeach ?></ul>
    </section>
    <?php if ($me === null): ?>
    <section><h2>Friends and comments</h2><p><a href="/login">Log in</a> to see them.</p></section>
    <?php else: ?>
    <section>
      <h2>Top 8 <a href="<?= e($url) ?>/friends">All friends (<?= e($friendCount) ?>)</a></h2>
      <?php if ($top === []): ?><p>No friends yet.</p><?php endif ?>
      <div class="cards"><?php foreach ($top as $friend): ?><?= user_card($friend) ?><?php endforeach ?></div>
    </section>
    <section id="comments">
      <h2>Comments <?php if ($commentCount > 0): ?><a href="<?= e($url) ?>/comments">All comments (<?= e($commentCount) ?>)</a><?php endif ?></h2>
      <?php if ($comments === []): ?><p>No comments yet.</p><?php endif ?>
      <?php foreach ($comments as $comment): ?>
      <?= partial('comment', ['comment' => $comment, 'kind' => 'comment', 'delete' => '/comments/' . $comment['id'] . '/delete',
          'mayDelete' => $isMe || $comment['author_id'] === $me['id'] || $me['is_admin']]) ?>
      <?php endforeach ?>
      <?php if ($isMe || $relation['friends']): ?>
      <form method="post" action="<?= e($url) ?>/comments" class="stack">
        <?= csrf() ?>
        <label>Write a comment <textarea name="body" rows="3" maxlength="2000" required></textarea></label>
        <button>Post</button>
      </form>
      <?php endif ?>
    </section>
    <?php endif ?>
    <?php endif ?>
  </div>
</div>
