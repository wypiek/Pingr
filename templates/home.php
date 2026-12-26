<?php namespace Pingr; ?>
<?php if ($newComments > 0): ?><p><a class="new" href="<?= e(profile_url($me)) ?>#comments"><?= plural($newComments, 'new comment') ?></a> on your profile.</p><?php endif ?>
<?php foreach ($pings as $ping): ?>
<div class="p"><?= user_link($ping) ?> pinged you, <?= when($ping['created_at']) ?>. <?= button(profile_url($ping) . '/ping', 'Ping back', ['next' => '/']) ?> or <?= button(profile_url($ping) . '/ping/clear', 'ignore') ?></div>
<?php endforeach ?>
<div class="cols">
  <div class="wide">
    <?php if (Settings::get('news') !== ''): ?>
    <section><h2>Site news</h2><p><?= rich(Settings::get('news')) ?></p></section>
    <?php endif ?>
    <section>
      <h2>Bulletins <a href="/bulletins/new">Post a bulletin</a></h2>
      <?php if ($bulletins === []): ?>
      <p>No bulletins from you or your friends yet.</p>
      <?php else: ?>
      <table class="list">
        <tr><th>From</th><th>Subject</th><th>Date</th></tr>
        <?php foreach ($bulletins as $b): ?>
        <tr><td><?= user_link($b) ?></td><td><a href="/bulletins/<?= e($b['id']) ?>"><?= e($b['subject']) ?></a></td><td><?= when($b['created_at']) ?></td></tr>
        <?php endforeach ?>
      </table>
      <p><a href="/bulletins">All bulletins</a></p>
      <?php endif ?>
    </section>
    <section>
      <h2>Friends' blogs <a href="/blog/new">Write an entry</a></h2>
      <?php if ($posts === []): ?><p>Nothing from your friends yet.</p><?php endif ?>
      <?php foreach ($posts as $post): ?>
      <article class="text">
        <h3><a href="/blog/<?= e($post['id']) ?>"><?= e($post['title']) ?></a></h3>
        <p><?= e(Text::excerpt($post['body'], 220)) ?></p>
        <p class="dim"><?= user_link($post) ?>, <?= when($post['created_at']) ?></p>
      </article>
      <?php endforeach ?>
    </section>
  </div>
  <div>
    <section>
      <h2><?= e($me['display_name']) ?> <a href="/settings">Edit</a></h2>
      <div class="comment">
        <div class="who"><?= avatar($me) ?></div>
        <div class="said"><?= plural($me['profile_views'], 'profile view') ?><br><a href="/friends"><?= plural($friendCount, 'friend') ?></a><br>Member since <?= day($me['created_at']) ?></div>
      </div>
    </section>
    <section>
      <h2>Friends <a href="/invites">Invite somebody</a></h2>
      <?php if ($online === []): ?><p>No friends yet. You can <a href="/browse">look through the members</a>.</p><?php endif ?>
      <div class="cards"><?php foreach ($online as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
    </section>
    <?php if ($newPeople !== []): ?>
    <section>
      <h2>New members <a href="/browse">Browse</a></h2>
      <div class="cards"><?php foreach ($newPeople as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
    </section>
    <?php endif ?>
  </div>
</div>
