<?php
namespace Pingr;

/** @var string $title @var string $content @var ?array $me @var string $flash @var ?array $theme */
$site = Settings::get('site_name');
$count = static fn (string $sql): int => (int) Db::value($sql, [$me['id']]);
$unread = $me === null ? 0 : $count('SELECT COUNT(*) FROM messages WHERE recipient_id = ? AND recipient_deleted = 0 AND read_at IS NULL');
$requests = $me === null ? 0 : $count('SELECT COUNT(*) FROM friend_requests r JOIN users u ON u.id = r.from_id WHERE r.to_id = ? AND u.banned_at IS NULL');
$themed = $theme !== null && $theme['theme'] !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= e($site) ?></title>
<link rel="icon" href="/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="/style.css?v=<?= e(VERSION) ?>">
<?php if ($themed): ?>
<link rel="stylesheet" href="<?= e(profile_url($theme)) ?>/theme.css?v=<?= e(substr(hash('sha256', $theme['theme']), 0, 12)) ?>">
<?php endif ?>
</head>
<body<?php if ($themed): ?> class="themed"<?php endif ?>>
<header>
  <a class="logo" href="/"><?= e($site) ?></a>
  <?php if ($me !== null): ?>
  <form action="/browse"><label for="q">Find</label> <input id="q" name="q" maxlength="50" size="18"> <button>Search</button></form>
  <?php endif ?>
</header>
<div class="site">
<nav>
  <ul>
    <li><a href="/">Home</a></li>
    <?php if ($me !== null): ?>
    <li><a href="<?= e(profile_url($me)) ?>">My profile</a></li>
    <li><a href="<?= e(profile_url($me)) ?>/blog">My blog</a></li>
    <li><a href="<?= e(profile_url($me)) ?>/photos">My photos</a></li>
    <li><a href="/friends"<?php if ($requests > 0): ?> class="new"<?php endif ?>>Friends<?php if ($requests > 0): ?> (<?= e($requests) ?>)<?php endif ?></a></li>
    <li><a href="/mail"<?php if ($unread > 0): ?> class="new"<?php endif ?>>Mail<?php if ($unread > 0): ?> (<?= e($unread) ?>)<?php endif ?></a></li>
    <li><a href="/bulletins">Bulletins</a></li>
    <li><a href="/browse">Browse</a></li>
    <li class="gap"><a href="/settings">Settings</a></li>
    <?php if ($me['is_admin']): ?><li><a href="/admin">Admin</a></li><?php endif ?>
    <li><a href="/about">About</a></li>
    <li><?= button('/logout', 'Log out') ?></li>
    <?php else: ?>
    <li><a href="/login">Log in</a></li>
    <li><a href="/signup">Sign up</a></li>
    <li><a href="/about">About</a></li>
    <?php endif ?>
  </ul>
</nav>
<div class="page">
<main>
<?php if ($flash !== ''): ?><p class="flash" role="status"><?= e($flash) ?></p><?php endif ?>
<?= raw_html($content) ?>
</main>
</div>
</div>
</body>
</html>
