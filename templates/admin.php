<?php
namespace Pingr;

$links = ['post' => '/blog/%d', 'bulletin' => '/bulletins/%d', 'photo' => '/photo/%d'];
$zones = timezone_identifiers_list();
?>
<?= partial('admin-tabs') ?>
<div class="cols">
  <div class="slim">
    <section class="box">
      <h2>At a Glance</h2>
      <table class="facts"><?php foreach ($counts as $label => $number): ?><tr><th><?= e(ucfirst($label)) ?></th><td><?= e(number_format($number)) ?></td></tr><?php endforeach ?></table>
    </section>
    <section class="box">
      <h2>Settings</h2>
      <form method="post" action="/admin/settings" class="stack">
        <?= csrf() ?>
        <label>Site name <input name="site_name" value="<?= e(Settings::get('site_name')) ?>" required maxlength="40"></label>
        <label>Who can sign up? <select name="registration"><?= options(['invite' => 'People with an invite', 'open' => 'Anybody', 'closed' => 'Nobody'], Settings::get('registration')) ?></select></label>
        <label class="side"><input type="checkbox" name="member_invites" value="1"<?php if (Settings::get('member_invites') === '1'): ?> checked<?php endif ?>> Members can invite people</label>
        <label>Time zone <select name="timezone"><?= options(array_combine($zones, $zones), Settings::get('timezone')) ?></select></label>
        <label>Site news (on everybody's home page) <textarea name="news" rows="4" maxlength="2000"><?= textarea(Settings::get('news')) ?></textarea></label>
        <button>Save Settings</button>
      </form>
    </section>
  </div>
  <div class="wide">
    <section class="box">
      <h2>Open Reports</h2>
      <?php if ($reports === []): ?><p>None. Everybody is behaving!</p><?php endif ?>
      <?php foreach ($reports as $report): ?>
      <article class="teaser">
        <p><b><?= e(ucfirst($report['kind'])) ?></b> by <?php if ($report['target'] !== null): ?><a href="/u/<?= e($report['target']) ?>">@<?= e($report['target']) ?></a><?php endif ?>,
          reported by @<?= e($report['reporter'] ?? 'deleted') ?> <span class="dim"><?= when($report['created_at']) ?></span></p>
        <blockquote><?= e($report['excerpt']) ?></blockquote>
        <p><b>Reason:</b> <?= e($report['reason']) ?></p>
        <div class="tools"><?php if (isset($links[$report['kind']])): ?><a href="<?= e(sprintf($links[$report['kind']], $report['target_id'])) ?>">Open it</a><?php endif ?>
          <a href="/admin/users?q=<?= e($report['target'] ?? '') ?>">Manage member</a> <?= button('/admin/reports/' . $report['id'] . '/resolve', 'Close report') ?></div>
      </article>
      <?php endforeach ?>
    </section>
  </div>
</div>
