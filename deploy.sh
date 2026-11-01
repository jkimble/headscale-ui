#!/usr/bin/env bash
# Updates this stack only. It never touches other containers on the host.
set -euo pipefail

run() {
    echo "+ $*"
    "$@"
}

run git pull --ff-only
run docker compose build
run docker compose up -d
run docker compose ps
run docker image prune -f --filter label=app=headscale-ui
