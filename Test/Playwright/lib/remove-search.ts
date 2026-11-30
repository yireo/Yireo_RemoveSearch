import {test, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const categoryUrl = '/rs-category.html';
export const visibleProducts = ['RS Product 1', 'RS Product 2', 'RS Product 3'];
export const hiddenProducts = ['RS Disabled', 'RS Not Visible', 'RS Search Only'];

const token = () => process.env.TEST_TOKEN;

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openPage(page: Page, url: string) {
    const response = await page.goto(url, {waitUntil: 'load'});
    expect(response, `Response of ${url}`).not.toBeNull();
    expect(response!.status(), `Status of ${url}`).toBe(200);
}

export async function getProductNames(page: Page): Promise<string[]> {
    const names = await page.locator('.product-item-link').allInnerTexts();

    return [...new Set(names.map(name => name.trim()).filter(name => name.startsWith('RS ')))];
}

export {test, expect};
