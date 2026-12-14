#!/bin/sh
# The repository's gate, run before every push and by CI on each pull request: the SDK as
# openapi.json generates it, failing on any drift, and the release named alike in both places of the
# settings, then every PHP file read and every class of the SDK loaded. scripts/test.sh runs the
# specs. It takes openapi-generator, jq and PHP from the PATH.
set -eu
cd "$(dirname "$0")/.."
# The scan for keys before each push, .githooks/pre-push, is turned on in each clone that runs the gate.
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then git config core.hooksPath .githooks || true; fi

sh scripts/generate.sh

# What the generator writes, by the list it wrote now and the one the commit holds: a generated file
# that differs from the commit, is new to it or is gone from it fails the gate.
generated=$({
  cat .openapi-generator/FILES
  git show HEAD:./.openapi-generator/FILES 2>/dev/null || true
} | grep -E '^src/([A-Za-z0-9_]+/)*[A-Za-z0-9_]+\.php$' | sort -u)
changed=$(git status --porcelain --untracked-files=all -- src/ApiVersion.php .openapi-generator $generated)
if [ -n "$changed" ]; then
  echo "The SDK differs from what openapi.json generates: run scripts/generate.sh and commit it." >&2
  echo "$changed" >&2
  exit 1
fi

version=$(sed -n 's/^artifactVersion: //p' openapi-generator.yaml)
agent=$(sed -n 's/^httpUserAgent: //p' openapi-generator.yaml)
if [ -z "$version" ] || [ "$agent" != "xipsign-php/$version" ]; then
  echo "openapi-generator.yaml's httpUserAgent, $agent, isn't xipsign-php/ and its artifactVersion, $version: name the release in both." >&2
  exit 1
fi

php scripts/build.php
echo "Gates: GREEN"
