#!/usr/bin/env bash
# Updates this stack only. It never touches other containers on the host.
set -euo pipefail

run() {
    echo "+ $*"
    "$@"
}

run git pull --ff-only
run docker compose build
# --remove-orphans clears the separate queue and scheduler containers that
# 0.4.0 and earlier ran. One container does all three jobs now.
run docker compose up -d --remove-orphans
run docker compose ps
run docker image prune -f --filter label=app=headscale-ui
