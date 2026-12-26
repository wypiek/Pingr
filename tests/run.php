<?php
declare(strict_types=1);

/*
 * Run with:  php tests/run.php
 *
 * Starts the real site on a spare port with an empty data folder, then uses it over HTTP the way
 * members, strangers and attackers would. Needs the PHP curl extension, which the site itself does not.
 */

namespace Pingr;

$dir = sys_get_temp_dir() . '/pingr-test-' . bin2hex(random_bytes(4));
$socket = stream_socket_server('tcp://127.0.0.1:0');
$port = (int) substr((string) strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$url = "http://localhost:$port";
putenv("PINGR_DATA=$dir");
putenv("PINGR_URL=$url");
putenv('PINGR_TRUSTED_PROXIES=127.0.0.0/8');

require __DIR__ . '/../src/bootstrap.php';

$server = proc_open([PHP_BINARY, '-d', 'upload_max_filesize=8M', '-d', 'post_max_size=9M', '-S', "127.0.0.1:$port", '-t', ROOT . '/public', ROOT . '/public/index.php'],
    [1 => ['file', "$dir.log", 'w'], 2 => ['file', "$dir.log", 'a']], $pipes);
register_shutdown_function(static function () use ($server, $dir): void {
    proc_terminate($server);
    exec('rm -rf ' . escapeshellarg($dir) . ' ' . escapeshellarg("$dir.log"));
});
for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(50_000);
}

$passed = $failed = 0;
function check(string $what, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    if (!$ok) {
        echo "FAIL  $what\n";
    }
}
function section(string $name): void
{
    echo "- $name\n";
}

/** A browser with its own cookies. */
final class Browser
{
    public int $status = 0;
    public string $body = '';
    public string $headers = '';
    public string $location = '';
    public array $cookies = [];

    public function __construct(public string $ip = '')
    {
        $this->ip = $ip ?: '10.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254);
    }

    public function request(string $method, string $path, array $fields = [], array $headers = []): self
    {
        global $url;
        $curl = curl_init($url . $path);
        $cookies = implode('; ', array_map(static fn ($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIE => $cookies, CURLOPT_PROXY => '',
            CURLOPT_HTTPHEADER => ['X-Forwarded-For: ' . $this->ip, ...$headers],
        ]);
        if ($method === 'POST') {
            $hasFile = array_filter($fields, static fn ($f) => $f instanceof \CURLFile) !== [];
            curl_setopt($curl, CURLOPT_POSTFIELDS, $hasFile ? $fields : http_build_query($fields));
        }
        $raw = (string) curl_exec($curl);
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $this->headers = substr($raw, 0, $size);
        $this->body = substr($raw, $size);
        $this->location = preg_match('/^Location: (.*?)\r$/mi', $this->headers, $m) ? $m[1] : '';
        preg_match_all('/^Set-Cookie: ([^=]+)=([^;]*)/mi', $this->headers, $set, PREG_SET_ORDER);
        foreach ($set as [, $name, $value]) {
            if ($value === '' || $value === 'deleted') {
                unset($this->cookies[$name]);
            } else {
                $this->cookies[$name] = $value;
            }
        }
        return $this;
    }

    public function get(string $path): self
    {
        return $this->request('GET', $path);
    }

    /** Posts a form with a valid token, like a real visitor. */
    public function post(string $path, array $fields = []): self
    {
        if (!isset($this->cookies['pingr_session']) && !isset($this->cookies['pingr_visitor'])) {
            $this->get('/login');
        }
        $base = $this->cookies['pingr_session'] ?? $this->cookies['pingr_visitor'];
        return $this->request('POST', $path, $fields + ['csrf' => Crypto::mac('csrf', $base)]);
    }

    public function sees(string $text): bool
    {
        return str_contains($this->body, $text);
    }
}

const PASSWORD = 'purple monkey dishwasher';

function member(string $name): Browser
{
    global $codes;
    [, $codes[$name]] = Users::create($name, PASSWORD);
    return login($name);
}
function login(string $name, string $password = PASSWORD): Browser
{
    $browser = new Browser();
    $browser->post('/login', ['username' => $name, 'password' => $password]);
    return $browser;
}
function id(string $name): int
{
    return (int) Db::value('SELECT id FROM users WHERE username = ?', [$name]);
}
/** The write limit is tested on its own; elsewhere it would only get in the way. */
function reset_limits(): void
{
    Db::exec('DELETE FROM rate_limits');
}

// ------------------------------------------------------------------------------------------------
section('templates escape everything');
preg_match_all('/^function (\w+)\(/m', (string) file_get_contents(ROOT . '/src/helpers.php'), $m);
$helpers = $m[1];
foreach (glob(ROOT . '/templates/*.php') as $file) {
    $source = (string) file_get_contents($file);
    preg_match_all('/<\?=\s*([^\s(]*)\(?/', $source, $m);
    foreach ($m[1] as $function) {
        check(basename($file) . " prints with $function()", in_array($function, $helpers, true) && ($function !== 'raw_html' || basename($file) === 'layout.php'));
    }
    check(basename($file) . ' has no echo, inline style or script', preg_match('/\b(echo|print)\b[^<]*;|\sstyle=|<script|\son\w+=/i', $source) === 0);
    check(basename($file) . ' has no form inside a paragraph (browsers would split it)', preg_match('~<p(\s[^>]*)?>(?:(?!</p>).)*(button\(|<form)~s', $source) === 0);
}

section('text formatting');
check('html is escaped', Text::format('<script>"\'&') === '&lt;script&gt;&quot;&apos;&amp;');
check('unclosed and crossed tags stay balanced', Text::format('[b][i]x[/b]') === '<b><i>x[/b]</i></b>');
check('javascript links are not links', !str_contains(Text::format('javascript:alert(1)'), '<a'));
check('a link cannot break out of its attribute', substr_count(Text::format('http://a/"onclick="x'), '"') === 6);
check('smiley inside an entity is left alone', Text::format('"x";)') === '&quot;x&quot;;)');
check('smiley works', Text::format('hi :) there') === 'hi 🙂 there');
check('bad UTF-8 does not crash', is_string(Text::format("a\xFFb")));

section('one-time codes match RFC 6238');
$rfc = Crypto::base32('12345678901234567890');
check('time 59', Totp::code($rfc, intdiv(59, 30)) === '287082');
check('time 1111111109', Totp::code($rfc, intdiv(1111111109, 30)) === '081804');
check('time 20000000000', Totp::code($rfc, intdiv(20000000000, 30)) === '353130');
check('base32 round trip', Crypto::base32Decode(Crypto::base32('hello')) === 'hello');

// ------------------------------------------------------------------------------------------------
section('every page has the right lock on it');
Users::create('boss', PASSWORD, true);
$boss = login('boss');
$ann = member('ann');
$stranger = new Browser();
$publicPaths = ['/', '/about', '/signup', '/login', '/login/code', '/recover', '/u/{name}', '/u/{name}/theme.css', '/u/{name}/blog', '/blog/{id}',
    '/u/{name}/photos', '/photo/{id}', '/photo/{id}/full', '/photo/{id}/thumb'];
foreach (require ROOT . '/src/routes.php' as [$method, $path, $access]) {
    $real = strtr($path, ['{id}' => '1', '{name}' => 'ann', '{kind}' => 'user']);
    if ($access === 'public') {
        check("$path is meant to be public", in_array($path, $publicPaths, true));
        continue;
    }
    $method === 'GET' ? $stranger->get($real) : $stranger->post($real);
    check("$method $path sends strangers to log in", $stranger->status === 303 && str_starts_with($stranger->location, '/login'));
    if ($access === 'admin') {
        $method === 'GET' ? $ann->get($real) : $ann->post($real);
        check("$method $path is hidden from members", $ann->status === 404);
    }
    if ($method === 'POST') {
        $ann->request('POST', $real, ['username' => 'ann']);
        check("POST $path needs a form token", $ann->status === 403);
        reset_limits();
    }
}
foreach (['/', '/browse', '/friends', '/mail', '/mail/sent', '/mail/new', '/bulletins', '/bulletins/new', '/blog/new', '/settings', '/settings/theme',
    '/settings/privacy', '/settings/security', '/settings/2fa', '/invites', '/u/boss', '/u/ann', '/u/boss/friends', '/u/boss/comments', '/u/boss/blog', '/u/boss/photos', '/report/user/1', '/about'] as $path) {
    check("$path works", $ann->get($path)->status === 200);
}
foreach (['/admin', '/admin/users', '/admin/log'] as $path) {
    check("$path works for the admin", $boss->get($path)->status === 200);
}

section('requests from elsewhere are refused');
$token = Crypto::mac('csrf', $ann->cookies['pingr_session']);
$form = ['csrf' => $token, 'visibility' => 'public'];
check('other Origin', $ann->request('POST', '/settings/privacy', $form, ['Origin: https://evil.example'])->status === 403);
check('null Origin', $ann->request('POST', '/settings/privacy', $form, ['Origin: null'])->status === 403);
check('cross-site fetch', $ann->request('POST', '/settings/privacy', $form, ['Sec-Fetch-Site: cross-site'])->status === 403);
check('own Origin is fine', $ann->request('POST', '/settings/privacy', ['csrf' => $token, 'visibility' => 'members'], ["Origin: $url"])->status === 303);
check("another person's token", $ann->request('POST', '/settings/privacy', ['csrf' => Crypto::mac('csrf', $boss->cookies['pingr_session'])])->status === 403);
check('wrong Host', $stranger->request('GET', '/', [], ['Host: evil.example'])->status === 421);
check('headers', str_contains($stranger->get('/')->headers, "default-src 'none'") && str_contains($stranger->headers, 'nosniff') && !str_contains($stranger->headers, 'X-Powered-By'));
check('session cookie is HttpOnly and SameSite', preg_match('/pingr_session=\w+;.*HttpOnly; SameSite=Lax/i', (new Browser())->post('/login', ['username' => 'ann', 'password' => PASSWORD])->headers) === 1);
check('login never redirects off the site', (new Browser())->post('/login', ['username' => 'ann', 'password' => PASSWORD, 'next' => '//evil.example'])->location === '/');
check('nor through a backslash', (new Browser())->post('/login', ['username' => 'ann', 'password' => PASSWORD, 'next' => '/\\evil.example'])->location === '/');
foreach (['/../config.ini', '/..%2f..%2fdata%2fpingr.sqlite', '/data/pingr.sqlite', '/u/ann%00', '/u/1', '/photo/99999999999999999999'] as $path) {
    check("$path is not found", $stranger->get($path)->status === 404);
}

// ------------------------------------------------------------------------------------------------
section('signing up');
reset_limits();
$signup = static fn (array $fields): Browser => (new Browser())->post('/signup', $fields + ['password' => PASSWORD, 'password2' => PASSWORD]);
check('no invite, no account', $signup(['username' => 'eve'])->status === 422 && id('eve') === 0);
check('no invite, no hint about taken names', !$signup(['username' => 'ann'])->sees('already has'));
$ann->post('/invites');
$invite = (string) Db::value('SELECT code FROM invites');
check('weak password', $signup(['username' => 'bob', 'invite' => $invite, 'password' => 'password12', 'password2' => 'password12'])->status === 422);
check('password with username', $signup(['username' => 'bobby', 'invite' => $invite, 'password' => 'bobby-1234567', 'password2' => 'bobby-1234567'])->status === 422);
check('taken username, any case', $signup(['username' => 'ANN', 'invite' => $invite])->sees('already has'));
check('strange username', $signup(['username' => '<b>', 'invite' => $invite])->status === 422);
check('reserved username', $signup(['username' => 'Admin', 'invite' => $invite])->status === 422);
$bob = $signup(['username' => 'bob', 'invite' => $invite]);
check('invite works and shows a recovery code', $bob->status === 200 && preg_match('/class="code">([A-Z2-7-]{29})</', $bob->body, $m) === 1);
$bobCode = $m[1] ?? '';
check('the inviter is the first friend', Users::areFriends(id('ann'), id('bob')));
check('invite works once', $signup(['username' => 'eve', 'invite' => $invite])->status === 422);
Settings::set('registration', 'open');
check('open sign up', $signup(['username' => 'carl'])->status === 200);
check('bots that fill the hidden field are stopped', $signup(['username' => 'spammy', 'website' => 'x'])->status === 403);
Settings::set('registration', 'closed');
check('closed sign up', $signup(['username' => 'dora'])->status === 403 && id('dora') === 0);
$carl = login('carl');

// ------------------------------------------------------------------------------------------------
section('people cannot inject anything');
$evil = '"><script>alert(1)</script>';
$ann->post('/settings', ['display_name' => $evil, 'headline' => $evil, 'about' => $evil, 'mood' => $evil, 'location' => $evil, 'likes_music' => $evil, 'relationship' => $evil]);
$ann->post('/blog/new', ['title' => $evil, 'body' => $evil, 'mood' => $evil, 'listening' => $evil]);
$ann->post('/bulletins/new', ['subject' => $evil, 'body' => $evil]);
$ann->post('/u/bob/comments', ['body' => $evil]);
$ann->post('/mail/new', ['to' => 'bob', 'subject' => $evil, 'body' => $evil]);
$ann->post('/u/bob/ping');
$bob->post('/report/user/' . id('ann'), ['body' => $evil]);
foreach (['/', '/u/ann', '/u/bob', '/u/ann/blog', '/blog/1', '/bulletins', '/bulletins/1', '/mail', '/mail/1', '/mail/new?reply=1', '/friends', '/u/bob/friends', '/u/bob/comments',
    '/browse?q=' . rawurlencode($evil), '/mail/new?to=' . rawurlencode($evil)] as $path) {
    check("$path is clean", $bob->get($path)->status === 200 && !$bob->sees('<script') && $bob->sees('&lt;script&gt;'));
}
foreach (['/admin', '/admin/users', '/admin/users?q=' . rawurlencode($evil)] as $path) {
    check("$path is clean", $boss->get($path)->status === 200 && !$boss->sees('<script'));
}
check('login form is clean', !(new Browser())->get('/login?username=' . rawurlencode($evil) . '&next=' . rawurlencode($evil))->sees('<script'));
check('sql in search', $bob->get('/browse?q=' . rawurlencode("' OR 1=1 --"))->sees('Nobody found'));
check('arrays instead of text', $bob->get('/browse?q[]=x')->status === 200);
check('made-up relationship is ignored', Db::value("SELECT relationship FROM users WHERE username = 'ann'") === '');
$ann->post('/settings/theme', ['page' => 'red;} body{background:url(//evil)}', 'link' => '#123456', 'extra' => '#ffffff']);
$css = $bob->get('/u/ann/theme.css')->body;
check('theme keeps colours only', str_contains($css, '--link: #123456') && !str_contains($css, 'evil') && !str_contains($css, 'extra'));
$ann->post('/settings/theme', ['preset' => 'The Matrix']);
check('theme preset', str_contains($ann->get('/u/ann/theme.css')->body, '#001100'));
$ann->post('/settings', ['display_name' => "Ann\u{202E}nimda", 'mood' => "a\nb\0c"]);
check('direction tricks are removed from names', Db::value("SELECT display_name FROM users WHERE username = 'ann'") === 'Annnimda');

// ------------------------------------------------------------------------------------------------
section('photos');
reset_limits();
$jpeg = "$dir/in.jpg";
$canvas = imagecreatetruecolor(2000, 1000);
imagejpeg($canvas, $jpeg);
$data = (string) file_get_contents($jpeg);
$comment = 'GPS-SECRET <?php system("id"); ?>';
file_put_contents($jpeg, substr($data, 0, 2) . "\xFF\xFE" . pack('n', strlen($comment) + 2) . $comment . substr($data, 2));
$ann->post('/photos', ['photo' => new \CURLFile($jpeg, 'image/jpeg', '../../x.php'), 'caption' => 'me']);
$photo = Db::row('SELECT * FROM photos');
$stored = $photo === null ? '' : (string) file_get_contents(Images::path($photo['file'], false));
check('photo is stored without its hidden data', $stored !== '' && !str_contains($stored, 'GPS-SECRET') && getimagesizefromstring($stored)[0] === 1600);
check('first photo becomes the profile picture', Db::value("SELECT avatar_photo_id FROM users WHERE username = 'ann'") === $photo['id']);
file_put_contents("$dir/bad.jpg", '<?php echo 1;');
check('not a picture', $ann->post('/photos', ['photo' => new \CURLFile("$dir/bad.jpg", 'image/jpeg', 'a.jpg')])->status === 422);
file_put_contents("$dir/bad.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
check('SVG is refused', $ann->post('/photos', ['photo' => new \CURLFile("$dir/bad.svg", 'image/png', 'a.png')])->status === 422);
file_put_contents("$dir/cut.jpg", substr($data, 0, 300));
check('broken picture', $ann->post('/photos', ['photo' => new \CURLFile("$dir/cut.jpg", 'image/jpeg', 'a.jpg')])->status === 422);
$ihdr = 'IHDR' . pack('NNCCCCC', 60000, 60000, 8, 2, 0, 0, 0);
file_put_contents("$dir/bomb.png", "\x89PNG\r\n\x1a\n" . pack('N', 13) . $ihdr . pack('N', crc32($ihdr)));
check('decompression bomb', $ann->post('/photos', ['photo' => new \CURLFile("$dir/bomb.png", 'image/png', 'a.png')])->sees('too many pixels'));
file_put_contents("$dir/big.jpg", $data . str_repeat('x', 8_500_000));
check('file over 8 MB', $ann->post('/photos', ['photo' => new \CURLFile("$dir/big.jpg", 'image/jpeg', 'a.jpg')])->sees('too big'));
file_put_contents("$dir/huge.jpg", $data . str_repeat('x', 10_000_000));
check('file over the whole form limit', $ann->post('/photos', ['photo' => new \CURLFile("$dir/huge.jpg", 'image/jpeg', 'a.jpg')])->status === 413);
check('others cannot delete it', $bob->post("/photo/{$photo['id']}/delete")->status === 404);
check('others cannot use it as their picture', $bob->post("/photo/{$photo['id']}/avatar")->status === 404);

// ------------------------------------------------------------------------------------------------
section('privacy: ann is friends with bob, not with carl');
reset_limits();
$ann->post('/settings', ['display_name' => 'Ann', 'headline' => 'hello', 'about' => 'ABOUT-SECRET']);
$bob->post('/u/ann/comments', ['body' => 'hello from bob']);
$pages = ['/u/ann/blog', '/blog/1', '/u/ann/photos', "/photo/{$photo['id']}", "/photo/{$photo['id']}/full", '/u/ann/theme.css'];
$expect = [ // visibility => [visitor, carl, bob]
    'public' => [200, 200, 200], 'members' => [404, 200, 200], 'friends' => [404, 404, 200],
];
foreach ($expect as $visibility => $statuses) {
    $ann->post('/settings/privacy', ['visibility' => $visibility]);
    foreach ([$stranger, $carl, $bob] as $i => $browser) {
        foreach ($pages as $path) {
            check("$visibility: $path gives viewer $i a {$statuses[$i]}", $browser->get($path)->status === $statuses[$i]);
        }
    }
}
check('friends-only profile shows members a small card', $carl->get('/u/ann')->status === 200 && $carl->sees('Profile Is Private') && !$carl->sees('hello from bob') && !$carl->sees('ABOUT-SECRET'));
check('nor does the report form give it away', $carl->get('/report/user/' . id('ann'))->status === 200 && !$carl->sees('ABOUT-SECRET') && $bob->get('/report/user/' . id('ann'))->sees('ABOUT-SECRET'));
check('friends-only profile does not exist for visitors', $stranger->get('/u/ann')->status === 404);
check('members still see the profile picture', $carl->get("/photo/{$photo['id']}/thumb")->status === 200);
check('non-friends cannot comment on the blog', $carl->post('/blog/1/comments', ['body' => 'x'])->status === 404);
check('non-friends cannot give kudos', $carl->post('/blog/1/kudos')->status === 404);
check('non-friends cannot comment on the profile', $carl->post('/u/ann/comments', ['body' => 'x'])->status === 404);
check('bulletins are for friends', $bob->get('/bulletins/1')->status === 200 && $carl->get('/bulletins/1')->status === 404);
check('reports cannot be used to peek', $carl->get('/report/post/1')->status === 404 && $carl->get('/report/comment/' . Db::value("SELECT id FROM profile_comments WHERE body = 'hello from bob'"))->status === 404 && $carl->get('/report/bulletin/1')->status === 404);
$ann->post('/settings/privacy', ['visibility' => 'public']);
check('visitors do not see friends or comments', $stranger->get('/u/ann')->status === 200 && !$stranger->sees('hello from bob') && !$stranger->sees('/u/bob'));

section('mail');
check('only the two people can read a message', $bob->get('/mail/1')->status === 200 && $ann->get('/mail/1')->status === 200 && $carl->get('/mail/1')->status === 404);
check('not even the admin', $boss->get('/mail/1')->status === 404);
check('nor by replying, deleting or reporting', $carl->get('/mail/new?reply=1')->status === 404 && $carl->post('/mail/1/delete')->status === 404 && $carl->get('/report/message/1')->status === 404);
$bob->post('/mail/1/delete');
check('deleting hides only my copy', $bob->get('/mail/1')->status === 404 && $ann->get('/mail/1')->status === 200);
$ann->post('/mail/1/delete');
check('deleted by both means erased', Db::value('SELECT COUNT(*) FROM messages') === 0);
$ann->post('/settings/privacy', ['visibility' => 'members', 'pm_friends_only' => '1']);
check('friends-only mail', $carl->post('/mail/new', ['to' => 'ann', 'body' => 'hi there'])->status === 403 && $carl->sees('hi there') && $bob->post('/mail/new', ['to' => 'ann', 'body' => 'hi'])->status === 303);

section("other people's things");
check('edit a blog entry', $bob->get('/blog/1/edit')->status === 404 && $bob->post('/blog/1/edit', ['title' => 'x', 'body' => 'x'])->status === 404);
check('delete a blog entry', $bob->post('/blog/1/delete')->status === 404);
check('delete a bulletin', $bob->post('/bulletins/1/delete')->status === 404);
check('delete a comment', $carl->post('/comments/1/delete')->status === 404);
$ann->post('/invites');
Settings::set('registration', 'invite');
$ann->post('/invites');
$bob->post('/invites/' . Db::value('SELECT MAX(id) FROM invites') . '/delete');
check('delete an invite', Db::value('SELECT COUNT(*) FROM invites') === 1);
$bob->post('/settings/sessions/' . Db::value('SELECT MAX(id) FROM sessions WHERE user_id = ?', [id('ann')]) . '/end');
check('end a session', $ann->get('/settings')->status === 200);

section('friends, pings and blocks');
reset_limits();
$carl->post('/u/ann/friend');
check('a request is not a friendship', !Users::areFriends(id('ann'), id('carl')));
$carl->post('/u/ann/friend');
check('asking twice does not accept it', !Users::areFriends(id('ann'), id('carl')));
$ann->post('/u/carl/friend');
check('accepting does', Users::areFriends(id('ann'), id('carl')) && Users::areFriends(id('carl'), id('ann')));
$ann->post('/friends/top', ['top1' => id('carl'), 'top2' => id('bob'), 'top3' => id('boss')]);
check('top 8 holds friends only', array_column(Db::all('SELECT friend_id FROM friends WHERE user_id = ? AND top_rank > 0 ORDER BY top_rank', [id('ann')]), 'friend_id') === [id('carl'), id('bob')]);
$carl->post('/u/ann/ping');
check('ping arrives', $ann->get('/')->sees('Pinged!'));
$ann->post('/u/carl/ping');
check('ping back answers it', !$ann->get('/')->sees('Pinged!') && $carl->get('/')->sees('Pinged!'));
$ann->post('/u/carl/block');
check('a block ends the friendship', !Users::areFriends(id('ann'), id('carl')));
foreach (['/u/ann', '/u/ann/blog', '/blog/1', "/photo/{$photo['id']}/thumb"] as $path) {
    check("blocked: $path", $carl->get($path)->status === 404);
}
check('blocked: friend, ping and mail', $carl->post('/u/ann/friend')->status === 404 && $carl->post('/u/ann/ping')->status === 404 && $carl->post('/mail/new', ['to' => 'ann', 'body' => 'x'])->status === 422);
check('blocked: not in search', !$carl->get('/browse')->sees('/u/ann'));

// ------------------------------------------------------------------------------------------------
section('passwords, sessions and two-step login');
reset_limits();
check('wrong password and unknown user look the same', (new Browser())->post('/login', ['username' => 'bob', 'password' => 'nope'])->sees('Wrong username or password') && (new Browser())->post('/login', ['username' => 'nobody1', 'password' => 'nope'])->sees('Wrong username or password'));
check('passwords and session tokens are not stored', !str_contains(json_encode([Db::all('SELECT * FROM users'), Db::all('SELECT * FROM sessions')]), PASSWORD) && !str_contains(json_encode(Db::all('SELECT * FROM sessions')), $bob->cookies['pingr_session']));
$before = $bob->cookies['pingr_session'];
$bob->post('/logout');
$old = new Browser();
$old->cookies['pingr_session'] = $before;
check('a logged-out session is dead', $old->get('/mail')->status === 303);

$bob = login('bob');
$bob2 = login('bob');
Db::exec('UPDATE sessions SET sudo_until = 0 WHERE user_id = ?', [id('bob')]);
check('sensitive pages ask for the password again', $bob->get('/settings/security')->location === '/confirm?next=%2Fsettings%2Fsecurity');
check('also for direct posts', str_starts_with($bob->post('/settings/delete', ['username' => 'bob'])->location, '/confirm') && id('bob') > 0);
check('wrong password does not confirm', $bob->post('/confirm', ['password' => 'nope'])->status === 422);
$bob->post('/confirm', ['password' => PASSWORD]);
$bob->post('/settings/password', ['password' => 'a much newer password', 'password2' => 'a much newer password']);
check('changing the password logs out other devices', $bob->get('/mail')->status === 200 && $bob2->get('/mail')->status === 303);

$bob->get('/settings/2fa');
preg_match('/name="sealed" value="([^"]+)"/', $bob->body, $m);
$sealed = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
preg_match('/class="code">([A-Z2-7 ]+)</', $bob->body, $m);
$secret = str_replace(' ', '', $m[1]);
$code = static fn (int $offset = 0): string => Totp::code($secret, intdiv(time(), 30) + $offset);
check('2FA needs a right code first', $bob->post('/settings/2fa', ['sealed' => $sealed, 'code' => '000000'])->status === 422);
check("someone else's setup key is refused", $boss->post('/settings/2fa', ['sealed' => $sealed, 'code' => $code()])->status === 422);
check('2FA turns on', $bob->post('/settings/2fa', ['sealed' => $sealed, 'code' => $code(-1)])->status === 303);
check('the secret is encrypted in the database', !str_contains((string) Db::value("SELECT totp_secret FROM users WHERE username = 'bob'"), $secret));
$half = login('bob', 'a much newer password');
check('the password alone is not enough', str_starts_with($half->location, '/login/code') && $half->get('/mail')->status === 303 && $half->get('/settings/security')->status === 303);
check('a used code does not work again', $half->post('/login/code', ['code' => $code(-1)])->status === 422);
check('a fresh code does', $half->post('/login/code', ['code' => $code(0)])->status === 303 && $half->get('/mail')->status === 200);
$half2 = login('bob', 'a much newer password');
for ($i = 0; $i < 8; $i++) {
    $half2->post('/login/code', ['code' => '000000']);
}
check('codes cannot be guessed forever', $half2->post('/login/code', ['code' => $code(1)])->status === 429);

$thief = new Browser();
check('wrong recovery code', $thief->post('/recover', ['username' => 'bob', 'code' => str_repeat('A', 25), 'password' => PASSWORD, 'password2' => PASSWORD])->status === 422);
$rescued = new Browser();
$rescued->post('/recover', ['username' => 'bob', 'code' => strtolower($bobCode), 'password' => 'third password of bob?', 'password2' => 'third password of bob?']);
check('password with the username in it is refused here too', $rescued->status === 422);
$rescued->post('/recover', ['username' => 'bob', 'code' => strtolower($bobCode), 'password' => PASSWORD, 'password2' => PASSWORD]);
check('the recovery code works, in lower case too', $rescued->status === 200 && $rescued->get('/mail')->status === 200);
check('and logs out everybody else', $half->get('/mail')->status === 303);
check('and works only once', $thief->post('/recover', ['username' => 'bob', 'code' => $bobCode, 'password' => PASSWORD, 'password2' => PASSWORD])->status === 422);
$bob = $rescued;

section('limits');
reset_limits();
$guesser = new Browser('203.0.113.9');
for ($i = 0; $i < 10; $i++) {
    $guesser->post('/login', ['username' => 'ann', 'password' => "guess$i"]);
}
check('password guessing is stopped', $guesser->post('/login', ['username' => 'ann', 'password' => PASSWORD])->status === 429);
check('ann can still log in from her own address', login('ann')->get('/mail')->status === 200);
$guesser6 = [];
for ($i = 0; $i < 11; $i++) {
    $guesser6[] = (new Browser("2001:db8:1:2::$i"))->post('/login', ['username' => 'boss', 'password' => 'guess'])->status;
}
check('changing IPv6 address does not help', end($guesser6) === 429);
$spoof = new Browser('198.51.100.7, 203.0.113.9');
check('a made-up X-Forwarded-For entry does not help', $spoof->post('/login', ['username' => 'ann', 'password' => PASSWORD])->status === 429);
for ($i = 0; $i < 60; $i++) {
    $last = $carl->post('/u/bob/ping/clear')->status;
}
check('flooding is stopped', $last === 303 && $carl->post('/bulletins/new', ['subject' => 'x', 'body' => 'my long text'])->status === 429 && $carl->sees('my long text'));
reset_limits();

// ------------------------------------------------------------------------------------------------
section('running the site');
check('ban', $boss->post('/admin/users/' . id('carl') . '/ban')->status === 303 && $carl->get('/mail')->status === 303 && login('carl')->status === 403 && $bob->get('/u/carl')->status === 404);
check('unban', $boss->post('/admin/users/' . id('carl') . '/unban')->status === 303 && login('carl')->get('/mail')->status === 200);
check('admins cannot touch admins', $boss->post('/admin/users/' . id('boss') . '/ban')->status === 403 && $boss->post('/admin/users/' . id('boss') . '/recovery')->status === 403);
check('the last admin cannot leave', $boss->post('/settings/delete', ['username' => 'boss'])->status === 422);
check('settings', $boss->post('/admin/settings', ['site_name' => 'Our <Site>', 'registration' => 'invite', 'timezone' => 'Europe/Warsaw', 'news' => '[b]hi[/b]'])->status === 303 && $bob->get('/')->sees('Our &lt;Site&gt;') && $bob->sees('<b>hi</b>'));
check('export has my data and no secrets', ($export = json_decode($ann->post('/settings/export')->body, true)) !== null && $export['profile']['username'] === 'ann' && !str_contains($ann->body, 'argon2') && !isset($export['profile']['recovery_hash']));
$cli = static function (string ...$args): string {
    exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, ROOT . '/bin/pingr', ...$args])) . ' 2>&1', $out, $status);
    return $status . ' ' . implode("\n", $out);
};
check('doctor', str_starts_with($cli('doctor'), '0'));
check('backup', str_starts_with($cli('backup'), '0'));
$files = [Images::path($photo['file'], true), Images::path($photo['file'], false)];
check('delete my account', $ann->post('/settings/delete', ['username' => 'ann'])->sees('Goodbye') && id('ann') === 0);
check('with everything in it', Db::value('SELECT (SELECT COUNT(*) FROM posts) + (SELECT COUNT(*) FROM photos) + (SELECT COUNT(*) FROM profile_comments) + (SELECT COUNT(*) FROM friends)') === 0 && !file_exists($files[0]) && !file_exists($files[1]));
check('restore', str_starts_with($cli('restore', glob("$dir/backups/*.tar.gz")[0]), '0') && file_exists($files[0]) && str_starts_with($cli('recovery-code', 'ann'), '0'));
check('a restore logs everybody out', $bob->get('/mail')->status === 303);

// PHP itself logs the oversized upload tested above; that one is expected.
$log = (string) preg_replace('/.*POST Content-Length.*/', '', (string) file_get_contents("$dir.log"));
check('nothing went wrong in the server log', preg_match('/PHP (?!\d)|Exception|Stack trace|Deprecated/', $log) === 0);
if ($failed > 0) {
    echo implode("\n", array_slice(preg_grep('/PHP (?!\d)|Exception|Deprecated|^#\d/', explode("\n", $log)), 0, 20)), "\n";
}
echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
