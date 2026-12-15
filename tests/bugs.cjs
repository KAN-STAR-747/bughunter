const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = process.env.BUGHUNTER_URL || 'http://127.0.0.1:18767';
const capture = process.env.CAPTURE_PR17 === '1';
async function shot(page, name) {
    if (capture) {
        fs.mkdirSync('docs/pr17-images', {recursive:true});
        await page.screenshot({path:'docs/pr17-images/' + name + '.png'});
    }
}
async function login(browser, email) {
    const page = await browser.newPage({viewport:{width:1100,height:800}});
    await page.goto(base + '/?page=login');
    await page.locator('[name=email]').fill(email);
    await page.locator('[name=password]').fill('demo-password-16');
    await page.locator('button').click();
    await page.waitForURL('**/?page=dashboard');
    return page;
}
(async () => {
    const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page = await login(browser, 'tester@example.test');
        await page.goto(base + '/?page=bug-create');
        await shot(page, 'create');
        const token = await page.locator('[name=csrf]').inputValue();
        const post = (url, form) => page.request.post(base + '/?page=' + url, {form, maxRedirects:0});
        const valid = {csrf:token, project:'1', title:'Ошибка входа', description:'Форма не открывается',
            steps:'Открыть страницу входа', expected_result:'Форма открыта', actual_result:'Ошибка 500',
            priority:'high', assignee:''};
        assert.equal((await post('bug-create', {...valid, csrf:'bad'})).status(), 400);
        assert.equal((await post('bug-create', {...valid, title:''})).status(), 422);
        assert.equal((await post('bug-create', {...valid, project:'999999'})).status(), 422);
        assert.equal((await post('bug-create', {...valid, priority:'invalid'})).status(), 422);
        assert.equal((await post('bug-create', valid)).status(), 303);
        await page.goto(base + '/?page=bugs');
        await shot(page, 'list');
        const link = page.getByRole('link', {name:'Ошибка входа'}).first();
        const href = await link.getAttribute('href');
        const id = new URL(href, base).searchParams.get('id');
        await link.click();
        assert.match(await page.locator('body').innerText(), /Ожидаемый результат/);
        await shot(page, 'view');
        await page.getByRole('link', {name:'Редактировать'}).click();
        await shot(page, 'edit');
        assert.equal((await post('bug-edit&id=' + id, {...valid, title:'Ошибка исправлена'})).status(), 303);
        assert.equal((await page.goto(base + '/?page=bug-view&id=999999')).status(), 404);
        const admin = await login(browser, 'demo@example.test');
        await admin.goto(base + '/?page=bug-edit&id=' + id);
        assert.equal(await admin.locator('input[name=title]').count(), 1);
        const adminToken = await admin.locator('[name=csrf]').inputValue();
        const created = await admin.request.post(base + '/?page=bug-create', {form:{...valid, csrf:adminToken,
            title:"<script>alert(1)</script>", description:"' OR 1=1 --"}, maxRedirects:0});
        assert.equal(created.status(), 303);
        await admin.goto(base + '/?page=bugs');
        const adminLink = admin.getByRole('link', {name:'<script>alert(1)</script>'}).first();
        const otherId = new URL(await adminLink.getAttribute('href'), base).searchParams.get('id');
        await adminLink.click();
        assert.match(await admin.locator('body').innerText(), /' OR 1=1 --/);
        assert.equal(await admin.locator('script').count(), 0);
        assert.equal((await page.goto(base + '/?page=bug-edit&id=' + otherId)).status(), 403);
        await shot(page, 'rights');
        assert.equal((await post('bug-edit&id=' + otherId, valid)).status(), 403);
        console.log('Проверки карточек, доступа, валидации, CSRF, XSS и SQL выполнены.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
