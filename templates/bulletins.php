<?php namespace Pingr; ?>
<section class="box">
  <h2>Bulletin Board</h2>
  <p>Bulletins go out to all of your friends at once. <a href="/bulletins/new">Post a bulletin</a></p>
  <?php if ($bulletins === []): ?><p>No bulletins yet.</p><?php else: ?>
  <table class="list">
    <tr><th>From</th><th>Date</th><th>Subject</th></tr>
    <?php foreach ($bulletins as $b): ?>
    <tr><td><?= user_link($b) ?></td><td><?= when($b['created_at']) ?></td><td><a href="/bulletins/<?= e($b['id']) ?>"><?= e($b['subject']) ?></a></td></tr>
    <?php endforeach ?>
  </table>
  <?php endif ?>
  <?= pager($page, $more) ?>
</section>
