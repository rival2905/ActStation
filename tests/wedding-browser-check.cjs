const { chromium } = require('../storage/app/studio-qa/node_modules/playwright-core')
const fs = require('node:fs')
const path = require('node:path')
const assert = require('node:assert')
async function run() {
    const pages = JSON.parse(fs.readFileSync(0, 'utf8'))
    const wedding = Object.keys(pages).find((k) => k.startsWith('/panel/weddings/'))
    const invite = Object.keys(pages).find((k) => k.startsWith('/w/'))
    const browser = await chromium.launch({
        executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
        headless: true,
    })
    try {
        const page = await browser.newPage({ viewport: { width: 1350, height: 980 } })
        const errors = []
        const submitted = []
        page.setDefaultTimeout(6000)
        page.on('pageerror', (e) => {
            errors.push(e.message)
            console.error(e.message)
        })
        await page.route('**/*', async (route) => {
            const req = route.request(),
                url = new URL(req.url()),
                key = url.pathname
            if (url.hostname !== 'localhost') return route.abort()
            if (req.method() === 'POST') {
                submitted.push(req.postDataJSON())
                return route.fulfill({ status: 200, json: { data: { id: wedding.split('/').at(-1) } } })
            }
            if (pages[key])
                return route.fulfill({
                    body: pages[key],
                    contentType: key.startsWith('/api/') ? 'application/json' : 'text/html',
                })
            if (
                /^\/(build|assets)\/[a-zA-Z0-9./_-]+$/.test(key) &&
                !key.includes('..') &&
                fs.existsSync('public' + key)
            )
                return route.fulfill({ path: path.resolve('public' + key) })
            return route.abort()
        })
        const visit = async (url) => page.goto('http://localhost' + url)
        const shot = async (name) => {
            if (process.env.WEDDING_SCREENSHOTS)
                await page.screenshot({ path: 'storage/app/studio-qa/wedding-' + name + '.png' })
            assert(
                await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1),
                'overflow ' + name,
            )
        }
        const button = (name) => page.getByRole('button', { name, exact: true })
        await visit('/panel/weddings')
        await button('+ Buat pernikahan').click()
        await shot('wizard')
        await page.locator('dialog input').first().fill('Dara & Bima')
        for (let i = 0; i < 4; i++) await button('Lanjut').click()
        await button('Buat draf').click()
        await page.waitForURL('**' + wedding)
        await page.getByText('Arus dana', { exact: true }).waitFor()
        assert.equal(submitted[0].action, 'create')
        await shot('overview')
        await page.locator('.wed-nav a[href="#gift"]').click()
        await button('+ Barang pribadi').waitFor()
        await page
            .locator('.wed-body .wed-box')
            .filter({ hasText: 'Mukena' })
            .getByRole('button', { name: 'Edit', exact: true })
            .click()
        await page.locator('dialog').waitFor()
        await button('Batal').click()
        await page.setViewportSize({ width: 390, height: 850 })
        await shot('gifts')
        for (const t of [
            'calendar',
            'task',
            'event',
            'budget',
            'payment',
            'saving',
            'guest',
            'scanner',
            'invitation',
            'run',
            'song',
            'album',
            'orders',
            'team',
            'activity',
            'profile',
        ]) {
            await page.locator('.wed-nav select').selectOption(t)
            if (t === 'task') {
                await button('Kanban').click()
                await shot('kanban')
                await button('Gantt').click()
                await shot('gantt')
            }
            if (t === 'guest') await button('Meja').click()
            await shot(t)
        }
        await visit('/admin/weddings')
        await page.getByText('Performa rekomendasi').waitFor()
        await shot('admin-home')
        await visit('/admin/weddings#product')
        await button('+ Tambah').click()
        await page.locator('dialog').waitFor()
        await shot('admin')
        await button('Batal').click()
        for (const view of ['settings', 'tickets', 'partners', 'package', 'task', 'budget', 'theme']) {
            await page.locator('.wed-nav select').selectOption(view)
            await shot('admin-' + view)
        }
        await visit(invite)
        await page.locator('#wedding-pass img').waitFor()
        await shot('invite')
        assert.deepEqual(errors, [])
        console.log('Wedding screens OK')
    } finally {
        await browser.close()
    }
}
run().catch((e) => {
    console.error(e)
    process.exitCode = 1
})
