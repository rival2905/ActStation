// Run with Node 22+ and Chrome installed (or set CHROME_PATH).
const { createServer } = require('node:http');
const { spawn, execFileSync } = require('node:child_process');
const { readFileSync, writeFileSync, mkdtempSync } = require('node:fs');
const { join } = require('node:path');
const { tmpdir } = require('node:os');
const { once } = require('node:events');

const files = new Map([
    ['/test.js', 'photobooth-motion-browser.js'],
    ['/export.js', '../public/assets/js/event-photobooth-export.js'],
    ...['index', 'audio', 'renderer', 'timeline'].map(name => ['/' + name + '.js', '../resources/js/photobooth/motion/' + name + '.js']),
]);
const server = createServer((req, res) => {
    if (files.has(req.url)) {
        res.setHeader('Content-Type', 'text/javascript');
        res.end(readFileSync(join(__dirname, files.get(req.url))));
    } else if (req.url === '/') {
        res.setHeader('Content-Type', 'text/html');
        res.end('<!doctype html><meta charset=utf-8><title>Reels</title><main></main><script src="/export.js"></script>');
    } else res.writeHead(204).end();
});

async function run() {
    server.listen(0, '127.0.0.1');
    await once(server, 'listening');
    const url = 'http://127.0.0.1:' + server.address().port + '/';
    const folder = mkdtempSync(join(tmpdir(), 'studio-reels-'));
    const executable = process.env.CHROME_PATH || (process.platform === 'win32' ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : 'google-chrome');
    const chrome = spawn(executable, ['--headless=new', '--no-first-run', '--no-default-browser-check', '--disable-background-networking',
        '--remote-debugging-port=0', '--user-data-dir=' + folder, url], { windowsHide: true, stdio: ['ignore', 'ignore', 'pipe'] });
    let socket;
    const timeout = setTimeout(() => chrome.kill(), 100000);
    try {
        const endpoint = await new Promise((resolve, reject) => {
            chrome.on('error', reject);
            chrome.once('exit', code => reject(new Error('Chrome closed ' + code)));
            chrome.stderr.on('data', data => {
                const match = /DevTools listening on ws:\/\/127\.0\.0\.1:(\d+)/.exec(String(data));
                if (match) resolve('http://127.0.0.1:' + match[1]);
            });
        });
        let tab;
        for (let i = 0; !tab && i < 100; i++) {
            tab = (await (await fetch(endpoint + '/json/list')).json()).find(page => page.url === url && page.title === 'Reels');
            if (!tab) await new Promise(resolve => setTimeout(resolve, 50));
        }
        if (!tab) throw new Error('Test page failed to start.');
        socket = new WebSocket(tab.webSocketDebuggerUrl);
        await once(socket, 'open');
        let id = 0;
        const execute = async expression => {
            socket.send(JSON.stringify({ id: ++id, method: 'Runtime.evaluate', params: { expression, awaitPromise: true, userGesture: true, returnByValue: true } }));
            let response;
            do {
                const [event] = await once(socket, 'message');
                response = JSON.parse(event.data);
            } while (response.id !== id);
            const { result, error } = response;
            if (error || result.exceptionDetails) throw new Error(JSON.stringify(error || result.exceptionDetails));
            return result.result.value;
        };
        await execute('import("/test.js").then(module => { window.test = module })');
        const sheet = await execute('test.exercise()');
        const image = join(folder, 'reels.png');
        writeFileSync(image, Buffer.from(sheet.split(',')[1], 'base64'));
        console.log('17 scores, 102 scene checks, timeline, audio, cancellation. Contact sheet', image);
        for (const kind of ['gif', 'video']) {
            for (const ratio of ['9:16', '1:1', '16:9']) {
                if (kind === 'video' && ratio === '16:9') await execute('test.removeMusic()');
                try {
                    console.log(await execute('test.verify("' + kind + '","' + ratio + '",' + (ratio === '1:1') + ')'));
                } finally {
                    const [mime, content] = (await execute('test.encoded()')).split(',');
                    const path = join(folder, ratio.replace(':', 'x') + '.' + mime.split('/')[1].split(';')[0]);
                    writeFileSync(path, Buffer.from(content, 'base64'));
                    let probe = process.env.FFPROBE_PATH;
                    try { probe ||= require('../storage/app/studio-qa/node_modules/@ffprobe-installer/ffprobe').path; } catch {}
                    if (probe) console.log(execFileSync(probe, [
                        '-v', 'error', '-count_frames', '-show_entries', 'stream=codec_name,width,height,start_time,duration,nb_read_frames,avg_frame_rate:format=duration', '-of', 'compact', path,
                    ], { windowsHide: true, encoding: 'utf8' }));
                }
            }
        }
        await execute('test.cleanup()');
        console.log('PASS');
    } finally {
        clearTimeout(timeout);
        socket?.close();
        chrome.kill();
    }
}

run().catch(error => { console.error(error); process.exitCode = 1; }).finally(() => server.close());
