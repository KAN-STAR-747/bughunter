const { chromium } = require('playwright');
(async () => {
    const browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
    const page = await browser.newPage({ viewport: { width: 1100, height: 800 } });
    const base = 'http://127.0.0.1:18766';
    await page.goto(base + '/?page=login');
    await page.locator('[name=email]').fill('demo@example.test');
    await page.locator('[name=password]').fill('demo-password-16');
    await page.locator('button').click();
    for (const [query, name] of [
        ['page=projects', 'list'], ['page=project-new', 'create'],
        ['page=project-view&id=1', 'view'], ['page=project-edit&id=1', 'edit'],
        ['page=project-delete&id=2', 'delete']
    ]) {
        await page.goto(base + '/?' + query);
        await page.screenshot({ path: 'docs/images/' + name + '.png' });
    }
    const guest = await browser.newPage({ viewport: { width: 1100, height: 800 } });
    await guest.goto(base + '/?page=login');
    await guest.locator('[name=email]').fill('tester@example.test');
    await guest.locator('[name=password]').fill('demo-password-16');
    await guest.locator('button').click();
    const response = await guest.goto(base + '/?page=project-edit&id=1');
    if (response.status() !== 403) throw new Error('Expected HTTP 403');
    await guest.screenshot({ path: 'docs/images/rights.png' });
    await browser.close();
})().catch(error => { console.error(error); process.exit(1); });
