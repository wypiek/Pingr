<?php
namespace Pingr;

$names = [0 => '(nobody)'];
$ranked = [];
foreach ($friends as $friend) {
    $names[$friend['uid']] = $friend['display_name'] . ' (@' . $friend['username'] . ')';
    if ($friend['top_rank'] !== null) {
        $ranked[$friend['top_rank']] = $friend['uid'];
    }
}
?>
<?php if ($requests !== []): ?>
<section class="box">
  <h2>Friend Requests</h2>
  <?php foreach ($requests as $person): ?>
  <div class="comment">
    <div class="who"><?= avatar($person) ?></div>
    <div class="said"><p><?= user_link($person) ?> wants to be your friend! <span class="dim"><?= e($person['headline']) ?></span></p>
      <div class="tools"><?= button(profile_url($person) . '/friend', 'Accept', ['next' => '/friends'], '') ?> <?= button(profile_url($person) . '/friend/deny', 'Deny', [], '') ?></div></div>
  </div>
  <?php endforeach ?>
</section>
<?php endif ?>
<section class="box">
  <h2>My Friends (<?= e(count($friends)) ?>)</h2>
  <?php if ($friends === []): ?><p>No friends yet. <a href="/browse">Browse members</a> or <a href="/invites">invite somebody</a>!</p><?php endif ?>
  <div class="cards"><?php foreach ($friends as $friend): ?><?= user_card($friend) ?><?php endforeach ?></div>
</section>
<?php if ($friends !== []): ?>
<section class="box">
  <h2>Edit My Top 8</h2>
  <form method="post" action="/friends/top" class="top8">
    <?= csrf() ?>
    <?php for ($rank = 1; $rank <= 8; $rank++): ?>
    <label>#<?= e($rank) ?> <select name="top<?= e($rank) ?>"><?= options($names, $ranked[$rank] ?? 0) ?></select></label>
    <?php endfor ?>
    <button>Save Top 8</button>
  </form>
</section>
<?php endif ?>
<?php if ($sent !== []): ?>
<section class="box">
  <h2>Waiting for an Answer</h2>
  <ul class="plain"><?php foreach ($sent as $person): ?><li><?= user_link($person) ?> - <?= button(profile_url($person) . '/friend/deny', 'Take back') ?></li><?php endforeach ?></ul>
</section>
<?php endif ?>
