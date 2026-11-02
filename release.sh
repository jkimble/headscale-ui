#!/usr/bin/env bash
# Builds the image for x86 and ARM servers and pushes it to GitHub's registry.
# Log in first with "docker login ghcr.io". Then run:
#   GHCR_OWNER=<github-username> ./release.sh
set -euo pipefail

owner="${GHCR_OWNER:?Set GHCR_OWNER to your GitHub username}"
owner="$(printf '%s' "$owner" | tr '[:upper:]' '[:lower:]')"
version="$(tr -d '[:space:]' < VERSION)"
image="ghcr.io/${owner}/headscale-ui"

if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "VERSION must look like 1.2.3, but it holds: ${version}" >&2
    exit 1
fi

if [[ -n "$(git status --porcelain)" ]]; then
    echo "Commit your changes first, so the image matches a commit." >&2
    exit 1
fi

if git rev-parse --quiet --verify "refs/tags/v${version}" > /dev/null; then
    echo "v${version} is already released. Raise VERSION first." >&2
    exit 1
fi

docker buildx build \
    --platform linux/amd64,linux/arm64 \
    --build-arg "APP_VERSION=${version}" \
    --tag "${image}:${version}" \
    --tag "${image}:latest" \
    --push \
    .

git tag -a "v${version}" -m "Release ${version}"

echo "Pushed ${image}:${version}"
