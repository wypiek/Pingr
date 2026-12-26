<?php
namespace Pingr;

/** @var string $title @var string $content @var ?array $me @var string $flash @var ?array $theme */
$site = Settings::get('site_name');
$count = static fn (string $sql): int => (int) Db::value($sql, [$me['id']]);
$unread = $me === null ? 0 : $count('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND recipient_deleted = 0 AND read_at IS NULL');
$requests = $me === null ? 0 : $count('SELECT COUNT(*) FROM friend_requests r JOIN users u ON u.id = r.from_id WHERE r.to_id = ? AND u.banned_at IS NULL');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= e($site) ?></title>
<link rel="icon" href="/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="/style.css?v=<?= e(VERSION) ?>">
<?php if ($theme !== null): ?>
<link rel="stylesheet" href="<?= e(profile_url($theme)) ?>/theme.css?v=<?= e(substr(hash('sha256', $theme['theme']), 0, 12)) ?>">
<?php endif ?>
</head>
<body>
<div id="wrap">
<header>
  <a class="logo" href="/"><img src="/img/logo.svg" alt="" width="34" height="34"><b><?= e($site) ?></b><i>reach out and ping someone</i></a>
  <?php if ($me !== null): ?>
  <form class="search" action="/browse"><label for="q">Find people</label> <input id="q" name="q" maxlength="50" size="14"> <button>Search</button></form>
  <?php endif ?>
</header>
<nav>
  <?php if ($me !== null): ?>
  <a href="/">Home</a>
  <a href="<?= e(profile_url($me)) ?>">My Profile</a>
  <a href="/browse">Browse</a>
  <a href="/mail"<?php if ($unread > 0): ?> class="new"<?php endif ?>>Mail<?php if ($unread > 0): ?> (<?= e($unread) ?>)<?php endif ?></a>
  <a href="/friends"<?php if ($requests > 0): ?> class="new"<?php endif ?>>Friends<?php if ($requests > 0): ?> (<?= e($requests) ?>)<?php endif ?></a>
  <a href="/bulletins">Bulletins</a>
  <a href="<?= e(profile_url($me)) ?>/blog">Blog</a>
  <a href="<?= e(profile_url($me)) ?>/photos">Photos</a>
  <a href="/settings">Settings</a>
  <?php if ($me['is_admin']): ?><a href="/admin">Admin</a><?php endif ?>
  <?= button('/logout', 'Log Out') ?>
  <?php else: ?>
  <a href="/">Home</a>
  <a href="/login">Log In</a>
  <a href="/signup">Sign Up</a>
  <a href="/about">About</a>
  <?php endif ?>
</nav>
<main>
<?php if ($flash !== ''): ?><p class="flash" role="status"><?= e($flash) ?></p><?php endif ?>
<?= raw_html($content) ?>
</main>
<footer>
  <p><a href="/about">About</a> | <a href="/browse">Browse</a> | <a href="/settings/privacy">Privacy</a> | <a href="/settings/security">Security</a></p>
  <p>Best viewed with your eyes, in any browser, at 1024 x 768 or whatever you have.</p>
  <p class="badges"><span class="b1">NO <b>TRACKERS</b></span><span class="b2">NO <b>SCRIPTS</b></span><span class="b3">POWERED BY <b>PHP</b></span></p>
</footer>
</div>
</body>
</html>
