<img src="public/favicon.svg" alt="Headscale UI logo" width="64">

# Headscale UI

A web dashboard for [headscale](https://headscale.net), the self-hosted Tailscale control server. Manage devices, users, keys, routes and your policy without the CLI.

It's built for one admin on a private network. Keep it on your LAN or tailnet, never on the public internet. Tested against headscale v0.29.7.

![The dashboard, with device counts, routes waiting for approval and keys about to expire](.github/screenshots/dashboard.webp)

| Devices                                                                                                          | Policy                                                |
| ---------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------- |
| ![The devices table, with owner, addresses, status and expiry for each device](.github/screenshots/devices.webp) | ![The policy editor](.github/screenshots/policy.webp) |

## Run it with Docker

1. Create an API key on your headscale server:

```bash
headscale apikeys create --expiration 90d
```

2. Download the compose file and write `.env`. Fill in your host, headscale URL and API key first. The app key is generated here; never change it.

```bash
mkdir headscale-ui && cd headscale-ui
curl -fsSLo docker-compose.yml https://raw.githubusercontent.com/jkimble/headscale-ui/master/compose.registry.yml
cat > .env <<EOF
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=http://<host>:3001
HEADSCALE_URL=https://headscale.example.com
HEADSCALE_API_KEY=<your-api-key>
EOF
```

3. Start it and create your login:

```bash
docker compose up -d --wait
docker compose exec app php artisan headscale:admin you@example.com
```

Open `http://<host>:3001`. If something's wrong, `docker compose exec app php artisan headscale:doctor` says what to fix.

**To edit your policy in the app,** headscale must keep it in its database. Set `policy.mode: database` in headscale's `config.yaml` and restart headscale.

**To update,** run `docker compose pull && docker compose up -d`. The compose file uses `latest`; to pin a version, set `HEADSCALE_UI_IMAGE=ghcr.io/jkimble/headscale-ui:0.5.1` in `.env`. Edits to `.env` also need `docker compose up -d`; `restart` doesn't pick them up.

**Backups:** the app keeps its own data, like policy history and the activity log, in the `headscale-ui-db` volume, and copies it to `storage/backups` weekly. Run one now with `docker compose exec app php artisan headscale-ui:backup`. Back up `.env` yourself, because `APP_KEY` isn't in the backups.

**Snap Docker:** if the containers keep restarting with `operation not permitted`, add `NO_NEW_PRIVILEGES=false` to `.env`.

### Optional settings

| Setting                  | What it does                                                           |
| ------------------------ | ---------------------------------------------------------------------- |
| `APP_PORT`               | The port to publish. The default is 3001.                              |
| `HEADSCALE_BASE_DOMAIN`  | Your MagicDNS domain, to show each device's full name.                 |
| `HEADSCALE_INSECURE_TLS` | `true` accepts a self-signed certificate.                              |
| `HEADSCALE_POLL_MS`      | How often pages refresh, in milliseconds. The default is 8000.         |
| `HEADSCALE_DIGEST_TO`    | Where the daily expiry digest goes. You can also set it in the app.    |
| `HEADSCALE_DIGEST_DAYS`  | How many days ahead the digest looks. The default is 7.                |
| `SCHEDULE_TIMEZONE`      | The timezone for the 08:00 digest, like `America/New_York`.            |
| `HOMEPAGE_API_TOKEN`     | Turns on `GET /api/summary` for a gethomepage widget, as bearer token. |
| `MAIL_*`                 | The mail server. You can also set it in the app, under Settings.       |

## Development

You need PHP 8.4 or newer, Composer and Node 22.

```bash
git clone https://github.com/jkimble/headscale-ui.git && cd headscale-ui
composer setup
php artisan headscale:admin you@example.com
composer dev
```

`composer setup` installs everything, creates `.env` and the SQLite database, and builds the frontend. `composer dev` serves the app at <http://127.0.0.1:8000> with a queue worker. It starts on fake data, so you don't need a headscale server. To use a real one, set the headscale lines in `.env` as above.

Run the linter, type checks and tests with `composer test`.

**To run your own build on a server,** clone the repo, fill in `.env`, and run `./deploy.sh`, which pulls, builds and restarts the stack.

## What it does

- **Dashboard:** tailnet counts and a list of anything that needs attention
- **Devices:** search, filter, rename, tag, expire, delete and bulk actions
- **Register a device:** paste the link a device shows and pick its owner
- **Routes:** approve subnet routes and manage exit nodes
- **Users:** create, rename and delete users, with their devices and keys
- **Pre-auth keys:** create keys, with a ready-to-run command and QR code
- **API keys:** create, expire and delete keys, with the app's own key protected
- **Policy:** an editor with validation, a diff before saving, and version history
- **Access view:** which devices can reach which, worked out from your policy
- **Maintenance:** server health and IP backfill
- **Activity:** a log of every change made through this app
- **Email:** a daily digest of devices and keys about to expire, with the mail server set in the app
- **Homepage widget:** `GET /api/summary` gives counts for a gethomepage `customapi` widget
- **Keyboard shortcuts:** `/` to search, and `g` then `d`, `u` or `p` for Devices, Users or Policy

### Security

- The headscale API key stays on the server and never reaches the browser.
- There's one admin login. Registration and password reset are turned off.
- Destructive actions, API key changes, saving the policy and the mail settings ask for your password again.
- A mail password saved in the app is encrypted with `APP_KEY`.
- The app serves plain HTTP, so keep it on your LAN or tailnet.

### What it can't show

Headscale's API doesn't provide these, so the app leaves them out:

- Device OS, client version, hostname or update status
- Network details like endpoints, DERP relays, latency or traffic
- Server settings like DERP, DNS or MagicDNS, which live in headscale's `config.yaml`
- Moving a device to another user
- A true test of whether one device can reach another, so the Access view is the app's own estimate
- Changes made outside this app, since headscale keeps no audit log

## License

MIT. See [LICENSE](LICENSE).
