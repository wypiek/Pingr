<?php namespace Pingr; ?>
<section>
  <h2>Bulletins</h2>
  <p>A bulletin goes to all of your friends. <a href="/bulletins/new">Post a bulletin</a></p>
  <?php if ($bulletins === []): ?><p>No bulletins yet.</p><?php else: ?>
  <table class="list">
    <tr><th>From</th><th>Subject</th><th>Date</th></tr>
    <?php foreach ($bulletins as $b): ?>
    <tr><td><?= user_link($b) ?></td><td><a href="/bulletins/<?= e($b['id']) ?>"><?= e($b['subject']) ?></a></td><td><?= when($b['created_at']) ?></td></tr>
    <?php endforeach ?>
  </table>
  <?php endif ?>
  <?= pager($page, $more) ?>
</section>
