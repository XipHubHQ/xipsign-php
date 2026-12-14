#!/bin/sh
# The SDK's specs. tests/bootstrap.php strips every variable shaped like a credential before a spec
# runs, and each spec stands in for the API, so none reaches the network. It installs nothing: run
# `composer install` first.
set -eu
cd "$(dirname "$0")/.."

php vendor/bin/phpunit
