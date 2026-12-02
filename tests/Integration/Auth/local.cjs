'use strict';

const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const { setTimeout: delay } = require('node:timers/promises');

const options = process.argv.slice(2);
const withCatalog = options.includes('--catalog');
const roomRc = options.includes('--room-rc');
const fullSystem = options.includes('--full-system') || roomRc;
const [mysql, php, playwright, chrome] = options.filter(option => !option.startsWith('--'));
if (!mysql || !php || Boolean(playwright) !== Boolean(chrome)) {
    throw new Error('Usage: node tests/Integration/Auth/local.cjs <mysql-bin> <php.exe> [<playwright-directory> <chrome.exe>] [--catalog] [--full-system | --room-rc]');
}
if (fullSystem && (!playwright || !fs.existsSync(path.join(__dirname, '../../../vendor/autoload.php')))) {
    throw new Error('Full system acceptance requires Composer dependencies, Playwright and Chrome.');
}
const root = path.resolve(__dirname, '../../..');
const scratch = fs.mkdtempSync(path.join(os.tmpdir(), 'vc-auth-integration-'));
const workers = [];

async function port() {
    const socket = net.createServer();
    await new Promise((resolve, reject) => socket.once('error', reject).listen(0, '127.0.0.1', resolve));
    const number = socket.address().port;
    await new Promise(resolve => socket.close(resolve));
    return number;
}

function start(command, args, cwd, env, stdio) {
    const child = spawn(command, args, { cwd, env, stdio, windowsHide: true });
    const result = new Promise(resolve => {
        child.once('error', error => resolve({ error }));
        child.once('close', (code, signal) => resolve({ code, signal }));
    });
    return { child, result };
}

async function worker(environment) {
    const address = '127.0.0.1:' + await port();
    const process = start(path.resolve(php), ['-d', 'upload_max_filesize=6M', '-d', 'post_max_size=8M', '-S', address, '-t', 'public', 'public/index.php'],
        scratch, environment, ['ignore', 'ignore', 'ignore']);
    workers.push(process);
    const base = 'http://' + address;
    for (let attempt = 0; attempt < 50; attempt++) {
        if ((await fetch(base + '/health', { signal: AbortSignal.timeout(500) }).catch(() => null))?.ok) {
            return base;
        }
        await delay(100);
    }
    throw new Error('Isolated PHP worker failed to start.');
}

async function responsive(base, demoPassword) {
    const { chromium } = require(path.resolve(playwright));
    const browser = await chromium.launch({ executablePath: path.resolve(chrome), headless: true });
    const viewports = [[360, 800], [390, 844], [768, 1024], [1366, 768], [1920, 1080]];
    let passed = 0;

    async function fits(page, name) {
        assert(await page.locator('header').isVisible());
        assert(await page.locator('main').isVisible());
        assert(await page.evaluate(() => {
            if (document.documentElement.scrollWidth > innerWidth) return false;
            return [...document.querySelectorAll('header :is(a, button), form.panel :is(input:not([type=hidden]), button)')]
                .every(element => {
                    const box = element.getBoundingClientRect();
                    return box.width > 0 && box.left >= -1 && box.right <= innerWidth + 1;
                });
        }), 'Auth controls overflow: ' + name);
        console.log('PASS [responsive-auth] ' + name);
        passed++;
    }

    try {
        for (const [width, height] of viewports) {
            const size = width + 'x' + height;
            const context = await browser.newContext({ viewport: { width, height }, hasTouch: width < 800 });
            try {
                const page = await context.newPage();
                for (const [url, status] of [['/login', 200], ['/register', 200], ['/admin', 401]]) {
                    assert.equal((await page.goto(base + url)).status(), status);
                    await fits(page, size + ' guest ' + url);
                }
                for (const [email, destination] of [['demo3@example.test', '/'], ['demo1@example.test', '/admin']]) {
                    await page.goto(base + '/login');
                    await page.locator('#email').fill(email);
                    await page.locator('#password').fill(demoPassword);
                    await Promise.all([
                        page.waitForURL(base + destination),
                        page.locator('form.panel button[type=submit]').click(),
                    ]);
                    assert.equal(await page.locator('header a[href="/admin"]').count(), destination === '/admin' ? 1 : 0);
                    await fits(page, size + ' signed-in ' + destination);
                    const logout = page.locator('header form[action="/logout"] button');
                    await Promise.all([page.waitForURL(base + '/'), logout.click()]);
                    await page.locator('header a[href="/login"]').waitFor();
                }
            } finally {
                await context.close();
            }
        }
    } finally {
        await browser.close();
    }
    console.log('TOTAL RESPONSIVE AUTH: ' + passed + ' passed; Chrome ' + browser.version());
}

async function main() {
    const sources = ['app', 'public', 'routes', 'bootstrap.php'];
    if (fullSystem) sources.push('vendor');
    for (const source of sources) {
        fs.cpSync(path.join(root, source), path.join(scratch, source), { recursive: true });
    }
    fs.mkdirSync(path.join(scratch, 'storage/cache'), { recursive: true });
    fs.mkdirSync(path.join(scratch, 'storage/logs'), { recursive: true });
    const databasePort = await port();
    assert.notEqual(databasePort, 3306);
    const databasePassword = randomBytes(24).toString('hex');
    const demoPassword = randomBytes(24).toString('hex');
    const environment = { ...process.env, APP_ENV: 'local', SESSION_SECURE: 'false',
        VC_DEV_DB_PASSWORD: databasePassword, VC_DEMO_PASSWORD: demoPassword };
    const powerShell = path.join(process.env.SystemRoot, 'System32/WindowsPowerShell/v1.0/powershell.exe');
    const launcher = start(powerShell, ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File',
        path.join(root, 'tests/Integration/Database/run.ps1'), '-MySqlBin', path.resolve(mysql),
        '-Php', path.resolve(php), '-Port', String(databasePort), '-Dev'], root, environment, ['pipe', 'pipe', 'pipe']);
    launcher.child.stdin.on('error', () => {});
    let output = '';
    const launcherLog = path.join(scratch, 'mysql-launcher.log');
    const collect = chunk => {
        output += chunk.toString();
        fs.appendFileSync(launcherLog, chunk);
    };
    launcher.child.stdout.on('data', collect);
    launcher.child.stderr.on('data', collect);
    try {
        const ready = await Promise.race([
            (async () => {
                for (let attempt = 0; attempt < 900; attempt++) {
                    const match = output.match(/^PASS \[runtime\] (\{[^\r\n]+\})/m);
                    if (match && output.includes('Local dev is ready:')) {
                        return JSON.parse(match[1]);
                    }
                    await delay(100, undefined, { ref: false });
                }
                throw new Error('Isolated database readiness timed out. See launcher log.');
            })(),
            launcher.result.then(() => { throw new Error('Database launcher exited before readiness. See launcher log.'); }),
        ]);
        assert.equal(Number(ready.port), databasePort);
        assert.equal(ready.bind_address, '127.0.0.1');
        assert.equal(ready.version, '8.0.30');
        console.log('PASS [runtime-auth] MySQL ' + ready.version + ' on an isolated loopback port ' + databasePort);
        const appEnvironment = { ...environment,
            DB_DSN: 'mysql:host=127.0.0.1;port=' + databasePort + ';dbname=viet_cinema_test;charset=utf8mb4',
            DB_USERNAME: 'vc_app', DB_PASSWORD: databasePassword,
        };
        const base = await worker(appEnvironment);
        const second = await worker(appEnvironment);
        const testEnvironment = { ...appEnvironment, VC_TEST_PORT: String(databasePort),
            VC_TEST_PID: String(ready.pid), VC_TEST_DATADIR: ready.datadir, VC_TEST_PID_FILE: ready.pid_file };
        if (!roomRc) {
            const test = start(path.resolve(php), [path.join(__dirname, 'run.php'), base, second, scratch],
                root, testEnvironment, 'inherit');
            assert.equal((await test.result).code, 0, 'Auth MySQL / HTTP suite failed.');
        }
        if (fullSystem) {
            await require('../FullSystem/browser.cjs')({
                chromium: require(path.resolve(playwright)).chromium,
                chrome: path.resolve(chrome), base, second, scratch, demoPassword,
                php: path.resolve(php), testEnvironment, start, root, roomRc,
            });
        }
        if (!roomRc) {
            if (playwright) {
                await responsive(base, demoPassword);
            } else {
                console.log('NOT RUN [responsive-auth] Playwright and Chrome paths omitted.');
            }
        }
        if (withCatalog) {
            const catalog = start(path.resolve(php), [path.join(root, 'tests/Integration/Catalog/run.php'), base, scratch],
                root, testEnvironment, 'inherit');
            assert.equal((await catalog.result).code, 0, 'Catalog MySQL / HTTP suite failed.');
            if (playwright) {
                const runCatalogBrowser = require('../Catalog/browser.cjs');
                await runCatalogBrowser({
                    chromium: require(path.resolve(playwright)).chromium,
                    executablePath: path.resolve(chrome), base, demoPassword,
                    posterFixture: path.join(scratch, 'fixture-one.png'),
                });
            } else {
                console.log('NOT RUN [responsive-catalog] Playwright and Chrome paths omitted.');
            }
        }
    } finally {
        for (const worker of workers) {
            worker.child.kill();
            await worker.result;
        }
        if (launcher.child.exitCode === null) {
            launcher.child.stdin.end('\r\n');
        }
        const stopped = await launcher.result;
        assert.equal(stopped.code, 0, 'Database launcher failed or did not shut down cleanly. See launcher log.');
        const logPath = path.join(path.dirname(JSON.parse(output.match(/^PASS \[runtime\] (\{[^\r\n]+\})/m)[1]).pid_file), 'mysql.log');
        assert(fs.readFileSync(logPath, 'utf8').includes('Shutdown complete'), 'Missing MySQL shutdown confirmation.');
        console.log('PASS [runtime-auth] Isolated MySQL shutdown confirmed.');
    }
}

main().catch(error => {
    console.error(error.message);
    process.exitCode = 1;
}).finally(() => console.log('Auth evidence: ' + scratch));
