#!/bin/bash
# Install the fixture module Yireo_RemoveSearchTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-remove-search-test-fixture path "$MODULE_DIR/Test/Fixture/RemoveSearchTestFixture"
composer show yireo/magento2-remove-search-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-remove-search-test-fixture:@dev
bin/magento module:enable Yireo_RemoveSearchTestFixture
