# Pingr

A 2004-style social network you can run on your own server. Members have a profile in their own colors with a Top 8 and
comments, plus a blog, photos, bulletins, mail and pings. It works without JavaScript and fits any screen size.

## Start it with Docker

You need a server with Docker, and a domain name that points to it.

```sh
git clone https://github.com/wypiek/pingr && cd pingr
cp .env.example .env        # then put your address in .env
docker compose up -d --build
docker compose exec pingr pingr create-admin yourname
```

That is all. The HTTPS certificate is fetched and renewed automatically. Write down the recovery code it prints.

New sites are **invite only**. Make invite links under *Settings > Invites*, or let anybody join under *Admin*.

To try it on your own computer first, skip the `.env` step and open <http://localhost>.

## Looking after it

| To do this | Run this |
|---|---|
| Check that everything is set up right | `docker compose exec pingr pingr doctor` |
| Make a backup | `docker compose exec pingr pingr backup` |
| Copy backups off the server | `docker compose cp pingr:/app/data/backups ./backups` |
| Update Pingr, PHP and the web server | `git pull && docker compose build --pull && docker compose up -d` |
| Let somebody back in who lost everything | *Admin > Members > New recovery code* |
| See all commands | `docker compose exec pingr pingr` |

Update about once a month, because that is how PHP security fixes reach you. Database changes are applied by
themselves, and old sessions and logs are cleaned up without a cron job. For a nightly backup, add this to the
server's crontab:

```
17 3 * * * cd /path/to/pingr && docker compose exec -T pingr pingr backup && docker compose cp pingr:/app/data/backups ./backups
```

To restore a backup:

```sh
docker compose stop
docker compose run --rm -T pingr pingr restore - < backups/pingr-DATE.tar.gz
docker compose up -d
```

A backup holds private messages and the site's secret key, so store it somewhere private.

### Behind your own reverse proxy

Add this to `.env`, and change the port in `compose.yaml` to one your proxy can reach. The proxy has to pass on the
original `Host` header and add the visitor's address to `X-Forwarded-For`.

```
PINGR_LISTEN=:80
PINGR_TRUSTED_PROXIES=172.16.0.0/12
```

## Start it without Docker

You need PHP 8.3 or newer with the `pdo_sqlite`, `gd`, `mbstring` and `sodium` extensions
(on Debian and Ubuntu: `php-fpm php-sqlite3 php-gd php-mbstring`). There is nothing to compile and no Composer step.

1. Copy `config.example.ini` to `config.ini` and set your address.
2. Point the web server at the **`public/`** folder. Nothing outside it may be reachable from the web.
3. Let the web server's user, and nobody else, write to `data/`:
   `chown -R www-data: data && chmod 700 data`
4. Run `sudo -u www-data bin/pingr create-admin yourname`, then `sudo -u www-data bin/pingr doctor`.

Apache works with the `.htaccess` file that is included (turn on `mod_rewrite` and `AllowOverride All`). For nginx:

```nginx
root /var/www/pingr/public;
client_max_body_size 10m;
location / { try_files $uri /index.php$is_args$args; }
location ~ /\. { deny all; }
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_pass unix:/run/php/php-fpm.sock;
}
```

To look around while developing: `php -S localhost:8080 -t public public/index.php`

## How it is kept secure

- **Nothing to inject into.** Everything users type is escaped, and the browser is told to run no scripts from anywhere.
  A test fails if a template prints something without escaping it. Database values are always bound parameters.
- **Logins.** Passwords are hashed with Argon2id. Two-step login is available. Sessions can be seen and ended, and
  sensitive pages ask for the password again. Guessing is limited by address and by account.
- **No email.** Members get a recovery code instead, so there is no mail server to run and no address list to leak.
- **Photos** are redrawn from scratch, which removes GPS positions and anything hidden in the file. They are stored
  outside the web folder and only handed out after a privacy check.
- **Colors, not CSS.** The old sites let people paste in their own CSS, which made fake login forms easy. Here people
  pick colors.
- **Small.** No frameworks or packages, so the only things to keep updated are PHP and the web server.
- **Boxed in.** The container runs without root, without special rights and with a read-only file system.

What it does not do:

- Messages are not end-to-end encrypted. Whoever runs the server can read the database.
- A blocked person can still log out and look at a profile that is set to "Everybody on the internet".
- Somebody determined, using many addresses, can keep one account from logging in for up to an hour at a time.
- It has not been reviewed by an outside security expert.

## How it is built

PHP and one SQLite file. That is plenty for a community of friends on one small server.

| Folder | What is in it |
|---|---|
| `public/` | The only folder the web can reach. `style.css` is the whole design |
| `src/routes.php` | Every page, and who may open it. Start reading here |
| `src/Users.php` | The privacy rules |
| `src/Auth.php` | Passwords, sessions and form tokens |
| `src/Controllers/`, `templates/` | The pages |
| `migrations/` | Database changes. Add `002_something.sql` and it runs by itself |
| `data/` | Database, photos, secret key and backups |

Run the tests with `php tests/run.php`. They start a real copy of the site and attack it. They need PHP's `curl` extension.
