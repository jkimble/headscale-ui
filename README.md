# Headscale UI

A self-hosted admin dashboard for [headscale](https://headscale.net), the open-source Tailscale control server. It replaces day-to-day `headscale` CLI work with a web UI for your devices, users, keys, routes and policy.

It is built for one admin on a private network. Keep it on your LAN or tailnet, and don't expose it to the internet.

Built with Laravel, Inertia and React, and tested against headscale v0.29.7.

## Setup

You need PHP 8.4 or newer, Composer and Node 22.

### 1. Install

```bash
git clone <your-repo-url> headscale-ui
cd headscale-ui
composer setup
```

This installs the dependencies, creates `.env`, sets up the SQLite database and builds the frontend.

### 2. Create your admin account

```bash
php artisan headscale:admin you@example.com
```

It asks for a password. Registration is turned off, so this is the only way to create the login. Run it again to reset the password.

### 3. Start the app

```bash
composer dev
```

Open <http://127.0.0.1:8000> and log in. The app starts on fake data, marked by a **Fake data** badge, so you can try everything without a server.

### 4. Connect your headscale server

On your headscale server, create an API key:

```bash
headscale apikeys create --expiration 90d
```

Then update `.env`:

```dotenv
HEADSCALE_DRIVER=http
HEADSCALE_URL=https://headscale.example.com
HEADSCALE_API_KEY=your-api-key
HEADSCALE_BASE_DOMAIN=your-magicdns-domain
```

Restart `composer dev` to pick up the changes. The API key has full admin access and stays on the server, so it is never sent to the browser.

### 5. Let the app edit your policy

The policy editor can only save when headscale keeps its policy in the database. In headscale's `config.yaml`, set:

```yaml
policy:
    mode: database
```

Then restart headscale. The Policy page explains what to do if no policy is set. See the [headscale policy docs](https://headscale.net/stable/ref/policy/) for the policy format.

## Optional settings

| Setting                  | What it does                                                                             |
| ------------------------ | ---------------------------------------------------------------------------------------- |
| `HEADSCALE_INSECURE_TLS` | Set to `true` to accept a self-signed certificate.                                       |
| `HEADSCALE_POLL_MS`      | How often pages refresh, in milliseconds. The default is 8000.                           |
| `HEADSCALE_DIGEST_TO`    | Email address for the daily digest of expiring devices and keys.                         |
| `HEADSCALE_DIGEST_DAYS`  | How many days ahead the digest looks. The default is 7.                                  |
| `SCHEDULE_TIMEZONE`      | The timezone for the 08:00 digest, like `America/New_York`. The default is UTC.          |
| `HOMEPAGE_API_TOKEN`     | Turns on `GET /api/summary`, which uses this as a bearer token.                          |
| `HEADSCALE_FAKE_POLICY`  | Sets which policy state the fake driver shows: `database`, `unset`, `file` or `no-file`. |

The digest also needs a mail server, set with the `MAIL_*` settings or on the Mail settings page, which replaces them once you save. It only runs while the scheduler does:

```bash
php artisan schedule:work
```

Bulk actions need a queue worker. `composer dev` starts one for you. If you serve the app another way, such as with Herd, run `php artisan queue:work` as well.

## Features

- **Dashboard:** tailnet counts, and a list of anything that needs attention
- **Devices:** search, filter, sort, rename, tag, expire, delete and bulk actions
- **Register a device:** paste the link a device shows and choose its owner
- **Routes:** an approval queue for subnet routes, plus exit node controls
- **Users:** create, rename and delete users, and see their devices and keys
- **Pre-auth keys:** create keys, with a ready-to-run enrollment command and QR code
- **API keys:** create, expire and delete keys, with the app's own key protected
- **Policy:** an editor with validation, a diff before saving, version history and restore
- **Access view:** a matrix of which devices can reach which, worked out from your policy
- **Maintenance:** server health and IP backfill
- **Activity:** a log of every change made through this app
- **Homepage widget:** `GET /api/summary` provides counts for gethomepage
- **Expiry digest:** a daily email of devices and keys about to expire
- **Mail settings:** choose the mail server and digest recipient in the app, and send a test email
- **Doctor:** `php artisan headscale:doctor` checks a deployment and says what to fix
- **Keyboard shortcuts:** `/` to search, and `g` then `d`, `u` or `p` for Devices, Users or Policy

## Security model

- **API key:** the headscale key stays on the server and is only used by the app's controllers. It never reaches the browser, and a test checks that.
- **Login:** there's one admin account, created with `php artisan headscale:admin`. Registration and password reset are turned off.
- **Password checks:** deleting or expiring a device, deleting a user, changing API keys, saving the policy, running a backfill and opening the mail settings all ask for your password again.
- **Mail password:** a password saved on the Mail settings page is encrypted with `APP_KEY` and never sent to the browser. It can't be read if `APP_KEY` changes, so keep your `.env` backed up.
- **Network:** the app serves plain HTTP, so keep it on your LAN or tailnet. If you ever expose it, put it behind a reverse proxy with TLS and its own access control.
- **Summary endpoint:** `GET /api/summary` doesn't exist until you set `HOMEPAGE_API_TOKEN`.

## What this UI can't show

Headscale's API doesn't provide these, so the app leaves them out instead of guessing.

| Not shown                                                   | Why                                                                        |
| ----------------------------------------------------------- | -------------------------------------------------------------------------- |
| Device OS, client version, hostname, architecture, updates  | The API has no `hostinfo`.                                                 |
| Endpoints, DERP relay, latency, traffic, direct or relayed  | The API has no network telemetry.                                          |
| DERP, DNS, MagicDNS, Taildrop, Funnel, Serve, server config | The API has no endpoints for them. They live in headscale's `config.yaml`. |
| Moving a device to another user                             | The API has no way to reassign a device.                                   |
| A real test of whether A can reach B                        | Headscale only validates a policy. The Access view is this app's own work. |
| Changes made outside this app                               | Headscale has no audit log, so Activity only covers this app.              |

## Deploy with Docker

The stack runs three containers from one image: the app, a queue worker and a scheduler. It publishes one port, `3001` by default, which you can change with `APP_PORT`. It uses its own network and volumes, all prefixed `headscale-ui-`, so it doesn't touch anything else on the host.

### First run

This builds the image on your server from a clone of the repo. To pull a prebuilt image instead, see [Run a private image from GHCR](#run-a-private-image-from-ghcr).

```bash
git clone <your-repo-url> headscale-ui
cd headscale-ui
cp .env.example .env
```

Fill in `.env`. Set `APP_URL`, `HEADSCALE_DRIVER=http`, `HEADSCALE_URL` and `HEADSCALE_API_KEY`. Generate `APP_KEY` once and never change it:

```bash
docker run --rm php:8.5-cli-alpine php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Then start the stack and create your login:

```bash
docker compose up -d --build
```

```bash
docker compose exec app php artisan headscale:admin you@example.com
```

### Configuration

All settings go in the `.env` file next to `docker-compose.yml`, so you shouldn't need to edit the compose file. Compose passes `.env` to all three containers. It isn't copied into the image, so your API key stays out of it.

Don't change settings inside a running container, because those changes are lost whenever it's recreated, including on every update. Edit `.env` and recreate the containers instead:

```bash
docker compose up -d
```

`docker compose restart` isn't enough, because containers only read `.env` when they're created.

`docker-compose.yml` sets `APP_ENV`, `APP_DEBUG`, the database, and logging itself. These override `.env`, so a copied development file can't turn on debug mode.

If the containers keep restarting and the logs say `exec /app/docker/entrypoint.sh: operation not permitted`, your Docker can't apply the `no-new-privileges` setting. This happens with Docker installed from snap, where AppArmor blocks it. Add `NO_NEW_PRIVILEGES=false` to `.env` and recreate the containers. They still run as a non-root user with every capability dropped.

### Update and roll back

```bash
./deploy.sh
```

To roll back, check out the previous version and deploy it. Migrations only run forward, so a destructive one needs a working `down()`.

```bash
git checkout <previous-sha> && docker compose up -d --build
```

### Backups

The app's only unique data is its policy history and activity log, stored in the `headscale-ui-db` volume. The scheduler copies the database to `storage/backups` weekly and keeps 8 copies. To run a backup yourself:

```bash
docker compose exec app php artisan headscale-ui:backup
```

To restore one, stop the app, copy the backup over the database, and start it again:

```bash
docker compose stop app queue scheduler
docker compose run --rm --no-deps --entrypoint cp app /app/storage/backups/<backup-file> /app/data/database.sqlite
docker compose up -d
```

### Check the deployment

Start with the doctor, which checks everything the app needs from inside the container:

```bash
docker compose exec app php artisan headscale:doctor
```

It reports the app's own settings, whether your headscale server answers, whether the server still knows the API key and when it expires, how many devices and users it can see, where your policy is kept, the queue, the scheduler and the mail server. Each line is `OK`, `WARN` or `FAIL`, and the command exits non-zero only on a failure, so it works in a health script. Add `--mail-to=you@example.com` to send a test email as well.

The report names the API key only by the public prefix headscale itself shows, so it is safe to paste into an issue.

Then check the parts the app can't see:

1. `curl -f http://<host>:3001/up` returns 200.
2. `docker compose ps` shows all three containers running, and `app` healthy.
3. Login works and the devices list shows real devices.
4. `curl -H "Authorization: Bearer <token>" http://<host>:3001/api/summary` returns counts.
5. `docker compose down && docker compose up -d --build` keeps the Activity page's rows.
6. `docker stats` shows each container within its memory limit.
7. Every other container on the host is still running.

The app serves plain HTTP, so keep the port on your LAN or tailnet, and never forward it on your router. To reach headscale over the tailnet instead of its public URL, test it from inside the container before you change `HEADSCALE_URL`. MagicDNS names don't resolve there, so use the tailnet IP:

```bash
docker compose exec app curl -sS -o /dev/null -w '%{http_code}' <url>/health
```

### Run a private image from GHCR

You can skip the repo and the build on your server by pulling a prebuilt image from GitHub's registry, GHCR. The code doesn't need to be on GitHub. Images start out private, and each one is built for both x86 and ARM servers.

If the code is on GitHub, pushing a version tag publishes the image for you. Raise the number in `VERSION` following [semantic versioning](https://semver.org), commit it, then push the matching tag:

```bash
git tag -a v0.4.0 -m "Release 0.4.0" && git push github v0.4.0
```

`.github/workflows/release.yml` builds both architectures and pushes `0.4.0` and `latest`. It needs no secrets, and it stops if the tag and `VERSION` disagree.

To publish from your own machine instead, create a GitHub token (classic) with the `write:packages` scope, then log in and run `release.sh`. Paste the token when asked, and keep it out of your repo and `.env`:

```bash
docker login ghcr.io -u <github-username>
```

```bash
GHCR_OWNER=<github-username> ./release.sh
```

On your server, create a token with only `read:packages` and log in the same way. Then create a folder holding two files from this repo: `compose.registry.yml`, and `.env.example` saved as `.env`. Fill in `.env` as in [First run](#first-run), and add the image:

```dotenv
HEADSCALE_UI_IMAGE=ghcr.io/<github-username>/headscale-ui:0.1.0
```

Then start the stack and create your login:

```bash
docker compose -f compose.registry.yml up -d
```

```bash
docker compose -f compose.registry.yml exec app php artisan headscale:admin you@example.com
```

To update or roll back the server, change the version in `HEADSCALE_UI_IMAGE` and run:

```bash
docker compose -f compose.registry.yml pull
```

```bash
docker compose -f compose.registry.yml up -d
```

If you run the stack from Portainer, add it as its own new stack and never edit an existing one.

### gethomepage widget

```yaml
- Headscale:
      widget:
          type: customapi
          url: http://<host>:3001/api/summary
          headers:
              Authorization: Bearer <token>
          mappings:
              - field: onlineNodes
                label: Online
              - field: totalNodes
                label: Devices
              - field: pendingRoutes
                label: Routes to approve
```

## Development

```bash
composer test
```

This runs the linter, static analysis and the test suite. Tests never touch a real server.

The browser tests in `tests/Browser` need Chromium and a current build:

```bash
npx playwright install chromium
```

```bash
npm run build
```
