const {chromium} = require('playwright');
const fs = require('node:fs');
(async () => {
    const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    try {
        const page=await browser.newPage({viewport:{width:1100,height:900}});
        const base='http://127.0.0.1:18769';
        fs.mkdirSync('docs/pr19-images',{recursive:true});
        await page.goto(base+'/?page=login');
        await page.locator('[name=email]').fill('demo@example.test');
        await page.locator('[name=password]').fill('demo-password-19');
        await page.locator('button').click();
        await page.waitForURL('**/?page=dashboard');
        await page.getByRole('heading',{name:'По проектам'}).waitFor();
        await page.screenshot({path:'docs/pr19-images/dashboard.png',fullPage:true});
        await page.locator('section').filter({has:page.getByRole('heading',{name:'По проектам'})}).screenshot({path:'docs/pr19-images/projects.png'});
        await page.goto(base+'/?page=bugs');
        await page.getByRole('heading',{name:'Поиск и фильтры'}).waitFor();
        await page.screenshot({path:'docs/pr19-images/search.png'});
        await page.locator('[name=project]').selectOption('1');
        await page.locator('[name=priority]').selectOption('critical');
        await page.locator('[name=q]').fill('Ошибка');
        await page.getByRole('button',{name:'Найти'}).click();
        await page.waitForURL('**/*priority=critical*');
        await page.getByText('Найдено дефектов —').waitFor();
        await page.screenshot({path:'docs/pr19-images/filter.png'});
        await page.getByRole('link',{name:'Сбросить'}).click();
        await page.getByRole('link',{name:'Далее →'}).click();
        await page.getByText('Страница 2 из 4').waitFor();
        await page.locator('.pagination').scrollIntoViewIfNeeded();
        await page.screenshot({path:'docs/pr19-images/pagination.png'});
        const response=await page.goto(base+'/?page=bugs&sort=bad');
        if(response.status()!==400) throw Error('Expected HTTP 400');
        await page.goto(base+'/?page=bugs&q='+encodeURIComponent('<script>alert(1)</script>'));
        if(await page.locator('script').count()) throw Error('Unexpected script element');
        console.log('Browser checks passed');
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
