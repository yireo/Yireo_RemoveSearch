import {
    test,
    expect,
    configureTheme,
    openPage,
    getProductNames,
    categoryUrl,
    visibleProducts,
    hiddenProducts,
} from './remove-search';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineRemoveSearchTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    test('renders the homepage without a search form', async function ({page}) {
        const pageErrors: string[] = [];
        const suggestRequests: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        page.on('request', request => {
            if (request.url().includes('search/ajax/suggest')) {
                suggestRequests.push(request.url());
            }
        });

        await openPage(page, '/');

        await expect(page.locator('#search_mini_form')).toHaveCount(0);
        await expect(page.locator('.block-search')).toHaveCount(0);
        await expect(page.locator('#menu-search-icon')).toBeHidden();
        await expect(page.locator('#search-content')).toBeHidden();
        expect(suggestRequests).toEqual([]);
        expect(pageErrors).toEqual([]);
    });

    test('lists only enabled and catalog-visible products in a category', async function ({page}) {
        await openPage(page, categoryUrl + '?product_list_order=price&product_list_dir=asc');

        const names = await getProductNames(page);
        expect(names, 'Products in category (is Yireo_RemoveSearchTestFixture enabled?)').toEqual(visibleProducts);
        for (const hiddenProduct of hiddenProducts) {
            expect(names).not.toContain(hiddenProduct);
        }
    });

    test('paginates products in a category', async function ({page}) {
        await openPage(page, categoryUrl + '?product_list_order=price&product_list_dir=asc&product_list_limit=2');
        expect(await getProductNames(page)).toEqual(['RS Product 1', 'RS Product 2']);

        await openPage(page, categoryUrl + '?product_list_order=price&product_list_dir=asc&product_list_limit=2&p=2');
        expect(await getProductNames(page)).toEqual(['RS Product 3']);
    });

    test('sorts products in a category', async function ({page}) {
        await openPage(page, categoryUrl + '?product_list_order=price&product_list_dir=desc');

        expect(await getProductNames(page)).toEqual([...visibleProducts].reverse());
    });

    test('does not reflect an unescaped search query', async function ({page}) {
        const payload = '<script>window.rsXss=1</script>';
        const response = await page.request.get('/catalogsearch/result/?q=' + encodeURIComponent(payload));

        expect(response.status()).toBeLessThan(500);
        expect(await response.text()).not.toContain(payload);
    });
}
