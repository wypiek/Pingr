<?php
namespace Pingr;

$url = profile_url($user);
$first = $user['display_name'];
?>
<div class="cols">
  <div class="slim">
    <h1><?= e($user['display_name']) ?></h1>
    <div class="intro">
      <?= avatar($user, 'large') ?>
      <div>
        <?php if ($user['headline'] !== ''): ?><p><b>"<?= e($user['headline']) ?>"</b></p><?php endif ?>
        <p class="dim">@<?= e($user['username']) ?></p>
        <p><?= online_badge($user) ?></p>
        <?php if ($full): ?>
        <?php if ($user['location'] !== ''): ?><p><?= e($user['location']) ?></p><?php endif ?>
        <?php if ($me !== null): ?><p>Last login:<br><?= day($user['last_login_at'] ?? $user['created_at']) ?></p><?php endif ?>
        <?php endif ?>
      </div>
    </div>
    <?php if ($full): ?>
    <?php if ($user['mood'] !== ''): ?><p><b>Mood:</b> <?= e($user['mood']) ?></p><?php endif ?>
    <p><b>View my:</b> <a href="<?= e($url) ?>/photos">Photos (<?= e($photoCount) ?>)</a> | <a href="<?= e($url) ?>/blog">Blog</a></p>
    <?php endif ?>

    <?php if ($me === null): ?>
    <section class="box"><h2>Contacting <?= e($first) ?></h2><p><a href="/login">Log in</a> or <a href="/signup">sign up</a> to get in touch!</p></section>
    <?php elseif ($isMe): ?>
    <section class="box"><h2>This Is You!</h2>
      <p><a href="/settings">Edit profile</a> | <a href="/settings/theme">Change colors</a> | <a href="/settings/privacy">Privacy</a></p></section>
    <?php else: ?>
    <section class="box">
      <h2>Contacting <?= e($first) ?></h2>
      <div class="contact">
        <a href="/mail/new?to=<?= e($user['username']) ?>">Send Message</a>
        <?= button($url . '/ping', 'Ping!') ?>
        <?php if ($relation['friends']): ?><?= button($url . '/unfriend', 'Remove Friend') ?>
        <?php elseif ($relation['received']): ?><?= button($url . '/friend', 'Accept Friend Request') ?>
        <?php elseif ($relation['sent']): ?><span>Request sent</span>
        <?php else: ?><?= button($url . '/friend', 'Add to Friends') ?><?php endif ?>
        <?= button($url . '/block', 'Block User') ?>
        <a href="/report/user/<?= e($user['id']) ?>">Report</a>
      </div>
    </section>
    <?php endif ?>

    <p class="address"><b>Profile address:</b><br><?= e(Config::url() . $url) ?></p>

    <?php if ($full): ?>
    <?php $interests = array_filter(['General' => $user['likes_general'], 'Music' => $user['likes_music'], 'Movies' => $user['likes_movies'], 'Books' => $user['likes_books'], 'Heroes' => $user['likes_heroes']]); ?>
    <?php if ($interests !== []): ?>
    <section class="box">
      <h2><?= e($first) ?>'s Interests</h2>
      <table class="facts"><?php foreach ($interests as $label => $text): ?><tr><th><?= e($label) ?></th><td><?= rich($text) ?></td></tr><?php endforeach ?></table>
    </section>
    <?php endif ?>
    <section class="box">
      <h2><?= e($first) ?>'s Details</h2>
      <table class="facts">
        <?php if ($user['relationship'] !== ''): ?><tr><th>Status</th><td><?= e($user['relationship']) ?></td></tr><?php endif ?>
        <?php if ($user['here_for'] !== ''): ?><tr><th>Here for</th><td><?= e($user['here_for']) ?></td></tr><?php endif ?>
        <tr><th>Member since</th><td><?= day($user['created_at']) ?></td></tr>
        <tr><th>Profile views</th><td><?= e(number_format($user['profile_views'])) ?></td></tr>
      </table>
    </section>
    <?php endif ?>
  </div>

  <div class="wide">
    <?php if (!$full): ?>
    <section class="box"><h2>This Profile Is Private</h2>
      <p><?= e($first) ?> only shares their profile with friends. Send a friend request to see more.</p></section>
    <?php else: ?>
    <?php if ($me !== null && !$isMe): ?>
    <section class="network">
      <?php if ($relation['friends']): ?><?= e($first) ?> is your friend!
      <?php elseif ($relation['extended']): ?><?= e($first) ?> is in your extended network
      <?php else: ?><?= e($first) ?> is new to your network. Say hi!<?php endif ?>
      <?php if ($relation['mutual'] !== []): ?><small>You both know <?php foreach ($relation['mutual'] as $i => $friend): ?><?php if ($i > 0): ?>, <?php endif ?><?= user_link($friend) ?><?php endforeach ?></small><?php endif ?>
    </section>
    <?php endif ?>
    <section class="box">
      <h2><?= e($first) ?>'s Latest Blog Entries</h2>
      <?php if ($posts === []): ?><p>No entries yet.</p><?php endif ?>
      <ul class="plain"><?php foreach ($posts as $post): ?><li><a href="/blog/<?= e($post['id']) ?>"><?= e($post['title']) ?></a> <span class="dim"><?= when($post['created_at']) ?></span></li><?php endforeach ?></ul>
    </section>
    <section class="box">
      <h2><?= e($first) ?>'s Blurbs</h2>
      <h3>About me:</h3>
      <div class="user-text"><?= rich($user['about'] !== '' ? $user['about'] : 'A mystery, for now.') ?></div>
      <?php if ($user['meet'] !== ''): ?><h3>Who I'd like to meet:</h3><div class="user-text"><?= rich($user['meet']) ?></div><?php endif ?>
    </section>
    <?php if ($me === null): ?>
    <section class="box"><h2><?= e($first) ?>'s Friend Space</h2><p><a href="/login">Log in</a> to see friends and comments.</p></section>
    <?php else: ?>
    <section class="box">
      <h2><?= e($first) ?>'s Friend Space (Top 8)</h2>
      <p><?= e($first) ?> has <b class="new"><?= e($friendCount) ?></b> <?= e($friendCount === 1 ? 'friend' : 'friends') ?>.</p>
      <div class="cards"><?php foreach ($top as $friend): ?><?= user_card($friend) ?><?php endforeach ?></div>
      <p><a href="<?= e($url) ?>/friends">View all of <?= e($first) ?>'s friends</a></p>
    </section>
    <section class="box" id="comments">
      <h2><?= e($first) ?>'s Friends Comments</h2>
      <p>Displaying <b><?= e(count($comments)) ?></b> of <b><?= e($commentCount) ?></b> comments (<a href="<?= e($url) ?>/comments">view all</a>)</p>
      <?php foreach ($comments as $comment): ?>
      <?= partial('comment', ['comment' => $comment, 'kind' => 'comment', 'delete' => '/comments/' . $comment['id'] . '/delete',
          'mayDelete' => $isMe || $comment['author_id'] === $me['id'] || $me['is_admin']]) ?>
      <?php endforeach ?>
      <?php if ($isMe || $relation['friends']): ?>
      <form method="post" action="<?= e($url) ?>/comments" class="stack">
        <?= csrf() ?>
        <label>Add a comment <textarea name="body" rows="3" maxlength="2000" required></textarea></label>
        <button>Post Comment</button>
      </form>
      <?php endif ?>
    </section>
    <?php endif ?>
    <?php endif ?>
  </div>
</div>
