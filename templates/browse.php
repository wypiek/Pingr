<?php namespace Pingr; ?>
<section class="box">
  <h2>Browse Members</h2>
  <form action="/browse" class="row">
    <label>Name <input name="q" value="<?= e($query) ?>" maxlength="50"></label>
    <label><input type="checkbox" name="online" value="1"<?php if ($onlineOnly): ?> checked<?php endif ?>> Online now only</label>
    <button>Search</button>
  </form>
  <?php if ($people === []): ?><p>Nobody found.</p><?php endif ?>
  <div class="cards"><?php foreach ($people as $person): ?><?= user_card($person) ?><?php endforeach ?></div>
  <?= pager($page, $more, array_filter(['q' => $query, 'online' => $onlineOnly ? '1' : ''])) ?>
</section>
