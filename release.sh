#!/usr/bin/env bash
# Builds the image for x86 and ARM servers and pushes it to GitHub's registry.
# Log in first with "docker login ghcr.io", then run ./release.sh. To publish
# under another account, set GHCR_OWNER to its GitHub username.
set -euo pipefail

owner="${GHCR_OWNER:-jkimble}"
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

# Buildx would record this clone's git remote in the published image, which can be a
# private mirror. The labels already name the GitHub repo and the commit.
BUILDX_GIT_INFO=0 docker buildx build \
    --platform linux/amd64,linux/arm64 \
    --build-arg "APP_VERSION=${version}" \
    --build-arg "APP_REVISION=$(git rev-parse HEAD)" \
    --build-arg "APP_CREATED=$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
    --tag "${image}:${version}" \
    --tag "${image}:latest" \
    --push \
    .

git tag -a "v${version}" -m "Release ${version}"

echo "Pushed ${image}:${version}"
