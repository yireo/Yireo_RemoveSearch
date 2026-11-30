import {test, HYVA_THEME} from './lib/remove-search';
import {defineRemoveSearchTests} from './lib/remove-search-tests';

test.describe('Remove Search (Hyva)', function () {
    defineRemoveSearchTests(HYVA_THEME);
});
