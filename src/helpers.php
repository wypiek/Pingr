<?php
declare(strict_types=1);

/*
 * Functions for templates. Everything a template prints must go through one of these: the test suite
 * fails on any "<?= " that does not start with a function from this file.
 */

namespace Pingr;

/** Escapes text for HTML. */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** User-written text with [b], [i], [u], [s], [quote], links and smileys. */
function rich(string $text): string
{
    return Text::format($text);
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(Auth::csrfToken()) . '">';
}

/** A one-button form, for actions that change something. */
function button(string $action, string $label, array $fields = [], string $class = 'link'): string
{
    $html = '<form method="post" action="' . e($action) . '" class="inline">' . csrf();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return $html . '<button class="' . e($class) . '">' . e($label) . '</button></form>';
}

/** <option> list. $options maps value => label. */
function options(array $options, string|int|null $current): string
{
    $html = '';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === (string) $current ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

function profile_url(array $user): string
{
    return '/u/' . $user['username'];
}

function user_link(array $user): string
{
    return '<a href="' . e(profile_url($user)) . '" title="' . e('@' . $user['username']) . '">' . e($user['display_name']) . '</a>';
}

function is_online(array $user): bool
{
    return $user['last_seen_at'] > time() - 300;
}

/** Visitors who are not logged in do not get to see who is online. */
function online_badge(array $user): string
{
    return is_online($user) && Auth::user() !== null ? '<span class="online">Online Now!</span>' : '';
}

function avatar(array $user, string $class = ''): string
{
    $src = $user['avatar_photo_id'] === null ? '/img/no-photo.svg' : '/photo/' . $user['avatar_photo_id'] . '/thumb';
    return '<a href="' . e(profile_url($user)) . '"><img class="' . e(trim('avatar ' . $class)) . '" src="' . e($src) . '" alt="' . e($user['display_name']) . '"></a>';
}

/** Name over picture, as used in friend lists. */
function user_card(array $user): string
{
    return '<div class="card">' . user_link($user) . avatar($user) . online_badge($user) . '</div>';
}

function when(?int $time): string
{
    if ($time === null || $time === 0) {
        return 'never';
    }
    $date = (new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone(Settings::get('timezone')));
    return '<time datetime="' . e($date->format('c')) . '">' . e($date->format('M j, Y g:i A')) . '</time>';
}

function day(int $time): string
{
    return e((new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone(Settings::get('timezone')))->format('n/j/Y'));
}

function plural(int $count, string $one, ?string $many = null): string
{
    return e(number_format($count) . ' ' . ($count === 1 ? $one : ($many ?? $one . 's')));
}

/** Previous / next links. $hasMore: is there another page after this one? */
function pager(int $page, bool $hasMore, array $query = []): string
{
    $link = static fn (int $to, string $label): string => '<a href="?' . e(http_build_query($query + ['page' => $to])) . '">' . e($label) . '</a>';
    $links = array_filter([$page > 1 ? $link($page - 1, '« Previous') : '', $hasMore ? $link($page + 1, 'Next »') : '']);
    return $links === [] ? '' : '<p class="pager">' . implode(' | ', $links) . '</p>';
}

/** Escaped text for inside <textarea>. The extra newline is needed because HTML drops the first one. */
function textarea(string $text): string
{
    return "\n" . e($text);
}

/** Another template, already safe because it is held to the same rules. */
function partial(string $template, array $vars = []): string
{
    return View::partial($template, $vars);
}

/** Only for layout.php, to insert the page it wraps. */
function raw_html(string $html): string
{
    return $html;
}
