const {chromium} = require('playwright');
const fs = require('node:fs');
(async () => {
    const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page = await browser.newPage({viewport:{width:1100,height:900}});
        const base = 'http://127.0.0.1:18768';
        await page.goto(base + '/?page=login');
        await page.locator('[name=email]').fill('tester@example.test');
        await page.locator('[name=password]').fill('demo-password-16');
        await page.locator('button').click();
        await page.waitForURL('**/?page=dashboard');
        await page.goto(base + '/?page=bug-create');
        await page.locator('[name=project]').selectOption({index:1});
        for (const [field, value] of Object.entries({title:'Ошибка проверки статуса', description:'Форма не открывается',
            steps:'Открыть форму', expected_result:'Форма открыта', actual_result:'Ошибка 500'})) {
            await page.locator('[name=' + field + ']').fill(value);
        }
        await page.locator('button').click();
        await page.waitForURL('**/?page=bugs');
        await page.getByRole('link',{name:'Ошибка проверки статуса'}).first().click();
        fs.mkdirSync('docs/pr18-images',{recursive:true});
        await page.screenshot({path:'docs/pr18-images/status.png',fullPage:true});
        await page.locator('[name=status]').selectOption('Review');
        await page.getByRole('button',{name:'Изменить статус'}).click();
        await page.locator('[name=body]').fill('Дефект передан на проверку.');
        await page.getByRole('button',{name:'Добавить комментарий'}).click();
        await page.getByText('Дефект передан на проверку.').waitFor();
        await page.screenshot({path:'docs/pr18-images/history.png',fullPage:true});
    } finally { await browser.close(); }
})().catch(error => {console.error(error);process.exit(1);});
