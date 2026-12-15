// Run against the isolated database created with tools/init.php and tests/fixtures/pr20.php.
const {chromium} = require('playwright');
const fs = require('node:fs');
(async () => {
    const browser = await chromium.launch({
        executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe', headless:true
    });
    try {
        const page = await browser.newPage({viewport:{width:1100,height:900}});
        const base = process.env.BUGHUNTER_URL || 'http://127.0.0.1:18770';
        fs.mkdirSync('docs/pr20-images', {recursive:true});
        await page.goto(base+'/?page=login');
        await page.locator('[name=email]').fill('tester@example.test');
        await page.locator('[name=password]').fill('test-password-20');
        await page.locator('button').click();
        await page.waitForURL('**/?page=dashboard');
        await page.screenshot({path:'docs/pr20-images/dashboard.png', fullPage:true});
        await page.goto(base+'/?page=bugs&status=Review&p=2');
        await page.getByText('Страница 2 из 3').waitFor();
        await page.screenshot({path:'docs/pr20-images/search.png'});
        await page.goto(base+'/?page=project-delete&id=1');
        await page.getByText('Удаление невозможно, у проекта есть дефекты.').waitFor();
        await page.screenshot({path:'docs/pr20-images/project.png'});
        await page.goto(base+'/?page=bug-view&id=1');
        await page.locator('[name=status]').selectOption('Review');
        await page.getByRole('button',{name:'Изменить статус'}).click();
        await page.locator('[name=body]').fill('Передано на проверку.');
        await page.getByRole('button',{name:'Добавить комментарий'}).click();
        await page.getByText('Передано на проверку.').waitFor();
        await page.screenshot({path:'docs/pr20-images/history.png',fullPage:true});
    } finally { await browser.close(); }
})().catch(error => {console.error(error);process.exit(1);});
