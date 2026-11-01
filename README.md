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
| `HOMEPAGE_API_TOKEN`     | Turns on `GET /api/summary`, which uses this as a bearer token.                          |
| `HEADSCALE_FAKE_POLICY`  | Sets which policy state the fake driver shows: `database`, `unset`, `file` or `no-file`. |

The digest also needs the `MAIL_*` settings, and it only runs while the scheduler does:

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

Destructive actions ask for your password again. Headscale's API doesn't expose device OS, client version, traffic or latency, so the app can't show them.

Docker deployment isn't available yet.

## Development

```bash
composer test
```

This runs the linter, static analysis and the test suite. Tests never touch a real server.
