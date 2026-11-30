# The Playwright tests need the fixture module Yireo_RemoveSearchTestFixture, which creates a category and products
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/RemoveSearchTestFixture
  composer require -n -- yireo/magento2-remove-search:@dev yireo/magento2-remove-search-test-fixture:@dev
  ;;
esac
