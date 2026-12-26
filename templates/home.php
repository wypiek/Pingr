<?php namespace Pingr; ?>
<div class="cols">
  <div class="slim">
    <section class="box">
      <h2>Hello, <?= e($me['display_name']) ?>!</h2>
      <div class="hello"><?= avatar($me) ?>
        <ul>
          <li><a href="/settings">Edit Profile</a></li>
          <li><a href="/settings/theme">Change Colors</a></li>
          <li><a href="<?= e(profile_url($me)) ?>/photos">Add Photos</a></li>
          <li><a href="/blog/new">Write in Blog</a></li>
          <li><a href="/bulletins/new">Post Bulletin</a></li>
          <li><a href="/invites">Invite Friends</a></li>
        </ul>
      </div>
      <table class="facts">
        <tr><th>Profile views</th><td><?= e(number_format($me['profile_views'])) ?></td></tr>
        <tr><th>Friends</th><td><?= e($friendCount) ?></td></tr>
        <tr><th>Member since</th><td><?= day($me['created_at']) ?></td></tr>
      </table>
      <?php if ($newComments > 0): ?><p><a class="new" href="<?= e(profile_url($me)) ?>#comments"><?= plural($newComments, 'new comment') ?>!</a></p><?php endif ?>
    </section>
    <?php if ($pings !== []): ?>
    <section class="box">
      <h2>You Got Pinged!</h2>
      <?php foreach ($pings as $ping): ?>
      <div class="p"><?= user_link($ping) ?> pinged you. <span class="dim"><?= when($ping['created_at']) ?></span><br>
        <?= button(profile_url($ping) . '/ping', 'Ping back', ['next' => '/']) ?> | <?= button(profile_url($ping) . '/ping/clear', 'Ignore') ?></div>
      <?php endforeach ?>
    </section>
    <?php endif ?>
    <section class="box">
      <h2>Friends Around Lately</h2>
      <?php if ($online === []): ?><p>No friends yet. <a href="/browse">Go find some!</a></p><?php endif ?>
      <div class="cards two"><?php foreach ($online as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
    </section>
  </div>
  <div class="wide">
    <?php if (Settings::get('news') !== ''): ?>
    <section class="box news"><h2>Site News</h2><p><?= rich(Settings::get('news')) ?></p></section>
    <?php endif ?>
    <section class="box">
      <h2>Bulletin Board</h2>
      <?php if ($bulletins === []): ?>
      <p>It is quiet in here. <a href="/bulletins/new">Post the first bulletin.</a></p>
      <?php else: ?>
      <table class="list">
        <tr><th>From</th><th>Date</th><th>Subject</th></tr>
        <?php foreach ($bulletins as $b): ?>
        <tr><td><?= user_link($b) ?></td><td><?= when($b['created_at']) ?></td><td><a href="/bulletins/<?= e($b['id']) ?>"><?= e($b['subject']) ?></a></td></tr>
        <?php endforeach ?>
      </table>
      <p><a href="/bulletins">View all bulletins</a></p>
      <?php endif ?>
    </section>
    <section class="box">
      <h2>What Your Friends Are Writing</h2>
      <?php if ($posts === []): ?><p>None of your friends have written anything yet.</p><?php endif ?>
      <?php foreach ($posts as $post): ?>
      <article class="teaser">
        <h3><a href="/blog/<?= e($post['id']) ?>"><?= e($post['title']) ?></a></h3>
        <p class="dim">by <?= user_link($post) ?>, <?= when($post['created_at']) ?></p>
        <p><?= e(Text::excerpt($post['body'], 220)) ?></p>
      </article>
      <?php endforeach ?>
    </section>
    <?php if ($newPeople !== []): ?>
    <section class="box">
      <h2>Cool New People</h2>
      <div class="cards"><?php foreach ($newPeople as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
    </section>
    <?php endif ?>
  </div>
</div>
