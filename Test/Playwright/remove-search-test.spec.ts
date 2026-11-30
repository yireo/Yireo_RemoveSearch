import {test, expect, LUMA_THEME} from './lib/remove-search';
import {defineRemoveSearchTests} from './lib/remove-search-tests';

test.describe('Remove Search (Luma)', function () {
    defineRemoveSearchTests(LUMA_THEME);
});

test.describe('Remove Search (API)', function () {
    test('requires authorization for REST /V1/search', async function ({request}) {
        const response = await request.get('/rest/V1/search?searchCriteria[requestName]=quick_search_container');

        expect(response.status()).toBe(401);
    });

    test('only returns enabled and searchable products via GraphQL', async function ({request}) {
        const skus = ['rs-product-1', 'rs-product-2', 'rs-product-3', 'rs-disabled', 'rs-not-visible', 'rs-search-only'];
        const response = await request.post('/graphql', {
            data: {query: `{ products(search: "RS", filter: {sku: {in: ${JSON.stringify(skus)}}}) { items { name } } }`},
        });
        expect(response.status()).toBe(200);

        const body = await response.json();
        expect(body.errors, JSON.stringify(body.errors)).toBeUndefined();

        const names: string[] = body.data.products.items
            .map((item: {name: string}) => item.name)
            .sort();
        expect(names).toEqual(['RS Product 1', 'RS Product 2', 'RS Product 3', 'RS Search Only']);
    });

    test('does not leak disabled or invisible products via a GraphQL SKU filter', async function ({request}) {
        const skus = ['rs-product-1', 'rs-disabled', 'rs-not-visible'];
        const response = await request.post('/graphql', {
            data: {query: `{ products(filter: {sku: {in: ${JSON.stringify(skus)}}}) { items { sku } } }`},
        });
        expect(response.status()).toBe(200);

        const body = await response.json();
        expect(body.errors, JSON.stringify(body.errors)).toBeUndefined();
        expect(body.data.products.items.map((item: {sku: string}) => item.sku)).toEqual(['rs-product-1']);
    });
});
