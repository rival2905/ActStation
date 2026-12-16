// Build first. Install playwright-core and @ffprobe-installer/ffprobe under storage/app/studio-qa.
// No live server, account, camera, microphone, external network or persistent test fixtures.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');
const root = path.resolve(__dirname, '..');
const output = path.join(root, 'storage/app/studio-qa');
const { chromium } = require(path.join(output, 'node_modules/playwright-core'));
const ffprobe = require(path.join(output, 'node_modules/@ffprobe-installer/ffprobe')).path;
const origin = 'http://localhost:8000';
const demoPath = '/panel/photobooth/demo';
const errors = [];
const requests = [];
const viewports = [[320,568],[360,800],[390,844],[393,852],[430,932],[768,1024],[1366,768],[1440,900],[1920,1080]];
const executablePath = process.env.CHROME_PATH || (process.platform === 'win32'
    ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : 'google-chrome');

function demo() {
    assert(!fs.existsSync(path.join(root, 'bootstrap/cache/config.php')), 'Remove cached runtime configuration before testing.');
    assert(!fs.existsSync(path.join(root, 'public/hot')), 'Use the production Vite build, not the dev server.');
    const php = String.raw`
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        if (!$app->environment("testing") || DB::connection()->getDatabaseName() !== "db_actstation_test"
            || DB::selectOne("SELECT DATABASE() AS db")->db !== "db_actstation_test") exit(2);
        URL::forceRootUrl("http://localhost:8000");
        $request = Illuminate\Http\Request::create("http://localhost:8000/panel/photobooth/demo");
        $request->setUserResolver(fn () => (object) ["is_active" => true]);
        $response = app(App\Modules\Event\Http\Controllers\EventPhotoboothController::class)->demo($request);
        echo json_encode([
            "body" => $response->getContent(),
            "headers" => [
                "content-type" => "text/html; charset=utf-8",
                "content-security-policy" => $response->headers->get("Content-Security-Policy"),
                "permissions-policy" => $response->headers->get("Permissions-Policy"),
            ],
        ], JSON_THROW_ON_ERROR);
    `;
    const env = {
        ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'mysql', DB_DATABASE: 'db_actstation_test', DB_URL: '',
        APP_URL: origin, ASSET_URL: origin, CACHE_STORE: 'array', SESSION_DRIVER: 'array',
        APP_KEY: 'base64:' + randomBytes(32).toString('base64'), N8N_EMAIL_ENABLED: 'false',
    };
    const response = JSON.parse(execFileSync('php', ['-r', php], {env, cwd:root, windowsHide:true, encoding:'utf8'}));
    assert.match(response.body, /\/build\/assets\/studio-/);
    assert.equal(response.headers['permissions-policy'], 'camera=(self), microphone=()');
    return response;
}

async function localOnly(context, response) {
    const paths = new Set([
        '/assets/css/event-photobooth.css',
        '/assets/studio-models/face_landmarker.task', '/assets/studio-models/selfie_segmenter.tflite',
        ...['', '-export', '-frames'].map(suffix => '/assets/js/event-photobooth'+suffix+'.js'),
    ]);
    await context.route('**/*', async route => {
        const req = route.request();
        const {origin: host, pathname} = new URL(req.url());
        requests.push(req.method() + ' ' + pathname);
        if (host === origin && req.method() === 'GET') {
            if (pathname === demoPath && req.isNavigationRequest()) return route.fulfill(response);
            if (pathname === '/favicon.ico') return route.fulfill({ status: 204 });
            if (paths.has(pathname) || /^\/build\/assets\/[\w.-]+\.(js|css|svg|wasm|task|tflite|woff2)$/.test(pathname)) {
                return route.fulfill({ path: path.join(root, 'public', pathname) });
            }
        }
        errors.push('Unexpected request ' + req.method() + ' ' + pathname);
        await route.abort('blockedbyclient');
    });
}

async function open(page, query = '') {
    await page.goto(origin + demoPath + query);
    await page.waitForFunction(() => document.querySelectorAll('[data-frame]').length >= 100
        && document.querySelector('#frame-name').textContent.length > 0);
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
}
const shot = (p, name) => p.screenshot({path:path.join(output, 'studio-'+name+'.png'), animations:'disabled'});
const tab = (p, name) => p.click('[data-tab="'+name+'"]');
const selected = (p, name) => p.click('[data-frame="'+name+'"]');
const waitPose = (p, value) => p.waitForFunction(text => document.querySelector('#photo-count').textContent === text, value);

async function layouts(p) {
    for (const [width,height] of viewports) {
        await p.setViewportSize({width,height});
        await open(p);
        await shot(p, width+'x'+height);
        const result = await p.evaluate(() => {
            const art = document.querySelector('#strip-preview').getBoundingClientRect();
            const over = ['html','body','#photobooth','.topbar','#booth-panel-2','.session','.modes','.tools']
                .filter(s => {
                    const element = document.querySelector(s);
                    return element && element.clientWidth && element.scrollWidth > element.clientWidth + 1;
                });
            return {over, w: Math.round(art.width), h: Math.round(art.height),
                visible: art.left >= -1 && art.right <= innerWidth + 1 && art.top >= 0 && art.bottom <= innerHeight+1};
        });
        console.log(width+'x'+height, result);
        if (result.over.length || result.w < 100 || !result.visible) errors.push('Layout '+width+' '+JSON.stringify(result));
        if(width===390) {
            await tab(p,'catalog');
            await p.waitForSelector('#frame-search:visible');
            await shot(p,'mobile-library');
            await selected(p, 'memory-dump');
            await waitPose(p,'0 / 4');
            await tab(p,'photos');
            await p.click('#demo-poses');
            await waitPose(p,'4 / 4');
            await shot(p,'mobile-dump');
        }
    }
    assert(!requests.some(url => /\.(task|wasm|tflite)$/.test(url)), 'AI models loaded on startup');
}

async function capture(p) {
    await p.setViewportSize({width:1440,height:900});
    await open(p,'?template=court-lime&poses=3');
    await waitPose(p,'0 / 3');
    assert.equal(await p.isChecked('#camera-consent'), true);
    assert.equal(await p.evaluate(() => window.mediaChecks.calls.length), 0);
    await p.click('#camera-settings');
    await p.uncheck('#camera-consent');
    assert(await p.isDisabled('#camera-toggle'));
    await p.check('#camera-consent');
    for (const [cause, message] of [['NotAllowedError',/ditolak/], ['NotFoundError',/tidak ditemukan/]]) {
        await p.evaluate(reason => window.mediaChecks.reject = reason, cause);
        await p.click('#camera-toggle');
        await p.waitForSelector('#booth-error:visible');
        assert.match(await p.textContent('#booth-error'),message);
    }
    await p.evaluate(() => window.mediaChecks.reject = null);
    await p.selectOption('#timer-seconds','0');
    await p.click('#camera-toggle');
    await p.waitForSelector('#capture-photo:enabled:visible');
    await p.check('#show-grid');
    await p.uncheck('#mirror-camera');
    assert(await p.isVisible('#grid'));
    await p.click('#fullscreen-camera');
    await p.waitForFunction(() => document.fullscreenElement?.id==='booth-panel-2');
    await p.evaluate(() => document.exitFullscreen());
    await p.click('#capture-all');
    await waitPose(p,'3 / 3');
    await p.waitForSelector('#capture-photo:enabled');
    await shot(p,'camera');
    await p.click('[data-slot="1"]');
    const before = await p.locator('[data-slot="1"] canvas').evaluate(c => c.toDataURL());
    await p.click('#capture-photo');
    await p.waitForFunction(data => document.querySelector('[data-slot="1"] canvas').toDataURL() !== data,before);
    await p.click('#camera-stop');
    const checks = await p.evaluate(() => ({
        calls:window.mediaChecks.calls.map(c => c.audio), tracks:window.mediaChecks.tracks.map(t=>t.readyState),
        stopped:document.querySelector('#camera-preview').srcObject === null,
    }));
    assert.deepEqual(checks, {calls:[false,false,false], tracks:['ended'], stopped:true});
    console.log('Camera synthetic permission, denial, missing device, burst, fullscreen, retake, cleanup', checks);
}

async function artwork(p) {
    const shot = await p.locator('#strip-preview').screenshot();
    await selected(p,'magazine-cover');
    await waitPose(p,'1 / 1');
    await p.click('#remove-photo');
    await waitPose(p,'0 / 1');
    const [picker] = await Promise.all([p.waitForEvent('filechooser'),p.click('#choose-photo')]);
    await picker.setFiles({name:'local-test.png',mimeType:'image/png',buffer:shot});
    await waitPose(p,'1 / 1');
    await p.fill('#frame-caption','QA_PRIVATE');
    await p.click('#undo');
    assert.equal(await p.inputValue('#frame-caption'),'');
    await p.click('#redo');
    assert.equal(await p.inputValue('#frame-caption'),'QA_PRIVATE');
    await tab(p,'edit');
    const range = p.locator('#adjustments input[type=range]:visible').first();
    const start = await range.inputValue();
    await range.press('ArrowRight');
    assert.notEqual(await range.inputValue(),start);
    await p.selectOption('#effect','Holographic rainbow');
    await p.click('#fullscreen-preview');
    assert(await p.isVisible('#fullscreen-canvas'));
    await p.keyboard.press('Escape');
    await p.click('[data-action=turn]');
    await p.selectOption('#look-filter','warm');
    await tab(p,'layers');
    await p.click('[data-action=text]');
    await p.fill('#layer-text','Studio test');
    await p.click('[data-action=Kilau]');
    await p.click('[data-action=copy]');
    assert.equal(await p.locator('#layer-choice option').count(),3);
    await p.click('[data-action=down]');
    await p.click('[data-action=delete]');
    await p.check('[data-key=locked]');
    assert(await p.isDisabled('#photo-rotation'));
    await p.uncheck('[data-key=locked]');
    await p.locator('#photo-rotation').press('ArrowRight');
    await tab(p,'edit');
    await selected(p,'court-lime');
    await waitPose(p,'3 / 3');
    await p.click('#favorite');
    assert.equal(await p.getAttribute('#favorite','aria-pressed'),'true');
    await p.selectOption('#effect','Off');
    console.log('Gallery, caption undo/redo, edit, material, text and sticker layers, fullscreen preview, poses preserved');
}

async function download(p, selector, name) {
    const [item] = await Promise.all([p.waitForEvent('download',{timeout:45000}),p.click(selector)]);
    const destination = path.join(output,'studio-'+name+path.extname(item.suggestedFilename()));
    await item.saveAs(destination);
    return { destination, data:fs.readFileSync(destination) };
}
function png(data,w,h) {
    assert.equal(data.subarray(0,8).toString('hex'),'89504e470d0a1a0a');
    assert.deepEqual([data.readUInt32BE(16),data.readUInt32BE(20)],[w,h]);
    assert(data.length>5000);
}
function probe(destination,width,height) {
    const info=JSON.parse(execFileSync(ffprobe, [
        '-v','error','-count_frames','-select_streams','v:0',
        '-show_entries','stream=codec_name,width,height,nb_read_frames,avg_frame_rate:format=duration','-of','json',destination,
    ],{windowsHide:true,encoding:'utf8'}));
    const {streams:[stream],format} = info;
    console.log('ffprobe',path.basename(destination),stream,format);
    assert.deepEqual([stream.width,stream.height],[width,height]);
    assert(+stream.nb_read_frames > 24);
    if(format.duration)assert(Math.abs(Number(format.duration)-6)<0.8);
}

async function media(p) {
    await tab(p,'motion');
    await p.selectOption('#reel-duration','6');
    await p.selectOption('#reel-ratio','9:16');
    await p.click('#reel-play');
    await p.waitForFunction(()=>Number(document.querySelector('#reel-seek').value)>.35);
    await p.click('#reel-play');
    await shot(p,'timeline');
    await p.click('#reel-close');
    await p.click('#open-export');
    await shot(p,'export');
    const url = new URL(await p.getAttribute('#remix','href'));
    assert.equal(url.origin,origin);
    assert.deepEqual([...url.searchParams],[['template','court-lime'],['poses','3']]);
    await p.click('#qr');
    const qr = await download(p,'#qr-result button','qr');
    assert.match(qr.data.toString(), /<svg.*<path/s);
    assert(!qr.data.toString().includes('QA_PRIVATE'));
    const strip = await download(p,'#download-strip','strip');
    png(strip.data,720,1800);
    const story = await download(p,'#download-story','story');
    png(story.data,1080,1920);
    // Simulate only the OS share receiver. Never forward a file outside the page.
    await p.evaluate(()=>{
        Object.defineProperty(navigator,'canShare',{value:o=>!!o.files.length});
        Object.defineProperty(navigator,'share',{value:async o=>{window.shareProbe=o.files[0].size}});
    });
    await p.click('#share-output');
    assert.equal(await p.evaluate(()=>window.shareProbe),strip.data.length);
    await p.click('#combine-open');
    await p.click('#combine-add-current');
    await p.click('#combine-add-current');
    await p.selectOption('#combine-layout','tilted');
    const collage=await download(p,'#combine-download','collage');
    png(collage.data,1080,1440);
    await p.keyboard.press('Escape');
    console.log('QR SVG, PNG strip and story, simulated native share, combined strips',strip.data.length,story.data.length,collage.data.length);
    await p.click('#download-video');
    await p.click('#cancel-export');
    await p.waitForSelector('#download-gif:enabled');
    const gif=await download(p,'#download-gif','loop');
    assert.equal(gif.data.subarray(0,6).toString(),'GIF89a');
    assert.equal(gif.data.at(-1),59);
    probe(gif.destination,270,480);
    const video=await download(p,'#download-video','reel');
    assert(video.data.subarray(4,8).toString()==='ftyp' || video.data.readUInt32BE(0)===0x1a45dfa3);
    probe(video.destination,1080,1920);
    await p.selectOption('#share-format','video');
    await p.click('#preview-output');
    await p.waitForFunction(()=>document.querySelector('#output-video').readyState>=2);
    const playback=await p.locator('#output-video').evaluate(async v=>{
        v.muted=true;
        const tmp=document.createElement('canvas');
        tmp.width=64;tmp.height=96;
        const c=tmp.getContext('2d',{willReadFrequently:true});
        const samples=new Set();
        await v.play();
        for(let i=0;i<4;i++){
            await new Promise(resolve=>setTimeout(resolve,350));
            c.drawImage(v,0,0,tmp.width,tmp.height);
            samples.add(tmp.toDataURL());
        }
        v.pause();
        return {width:v.videoWidth,height:v.videoHeight,frames:samples.size,time:v.currentTime};
    });
    assert.deepEqual([playback.width,playback.height],[1080,1920]);
    assert(playback.frames>1 && playback.time>0);
    console.log('Player nonblank/moving',playback);
    await p.keyboard.press('Escape');
    await p.keyboard.press('Escape');
    await open(p,url.search);
    await waitPose(p,'0 / 3');
    assert.equal(await p.inputValue('#frame-caption'),'');
    assert.equal(await p.getAttribute('#favorite','aria-pressed'),'true');
}

async function gallery(p) {
    await p.emulateMedia({reducedMotion:'reduce'});
    await open(p);
    await p.click('#toggle-filters');
    await p.selectOption('#pose-filter','6');
    await p.selectOption('#ratio-filter','4:5');
    await p.fill('#frame-search','Kiss');
    assert.equal(await p.locator('[data-frame]:visible').count(),1);
    await p.click('#random');
    await waitPose(p,'0 / 6');
    await p.click('#demo-poses');
    await p.click('#remove-photo');
    await p.click('[data-slot="1"]');
    await p.click('#duplicate');
    await waitPose(p,'6 / 6');
    await p.dragAndDrop('[data-slot="2"]','[data-slot="4"]');
    assert.equal(await p.getAttribute('[data-slot="4"]','aria-pressed'),'true');
    await open(p);
    const result = await p.evaluate(async () => {
        const frameButtons=[...document.querySelectorAll('[data-frame]')];
        const canvas=document.querySelector('#strip-preview');
        const sampled=new Set();
        const small=document.createElement('canvas');
        small.width=45;small.height=60;
        const c=small.getContext('2d',{willReadFrequently:true});
        const draw=()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
        const start=performance.now();
        let count=0;
        for(const button of frameButtons){
            button.click();
            if(button.getAttribute('aria-pressed')!=='true') throw new Error(button.dataset.frame);
            const poses=document.querySelector('#pose-count');
            for (const opt of [...poses.options]) {
                poses.value=opt.value;
                poses.dispatchEvent(new Event('change'));
                await draw();
                if(document.querySelectorAll('.slot').length!==Number(opt.value))throw new Error(button.dataset.frame);
                c.drawImage(canvas,0,0,small.width,small.height);
                sampled.add(small.toDataURL());
                count++;
            }
        }
        return {count,frames:frameButtons.length,unique:sampled.size,ms:Math.round(performance.now()-start)};
    });
    console.log('All layouts with reduced motion',result);
    assert.deepEqual([result.frames,result.count,result.unique],[100,154,154]);
    // Heap samples after explicit GC track retained JS memory only, excluding GPU allocations.
    const cdp = await p.context().newCDPSession(p);
    const samples = [];
    for (let i=0;i<3;i++) {
        for (const name of ['memory-dump','player-rookie','magazine-cover','court-lime']) {
            await selected(p,name);
        }
        await cdp.send('HeapProfiler.collectGarbage');
        const {usedSize} = await cdp.send('Runtime.getHeapUsage');
        samples.push(Math.round(usedSize/1024));
    }
    await cdp.detach();
    console.log('Three rounds of four template changes (post-GC JS heap KiB)', samples);
    await open(p,'?template=player-legendary&poses=1');
    await p.click('#demo-poses');
    await shot(p,'player');
    await p.evaluate(()=>{
        const original=HTMLCanvasElement.prototype.getContext;
        HTMLCanvasElement.prototype.getContext=function(type,...args){
            return type.startsWith('webgl') ? null : original.call(this,type,...args);
        };
    });
    await p.click('[data-mode=machine]');
    await p.waitForSelector('#booth-error:visible');
    assert.match(await p.textContent('#booth-error'),/WebGL/);
    assert(await p.isVisible('#strip-preview'));
    console.log('WebGL unavailable fallback');
}

async function localPortrait(p) {
    await p.emulateMedia({reducedMotion:'reduce'});
    await open(p,'?template=player-legendary');
    const [picker]=await Promise.all([p.waitForEvent('filechooser'),p.click('#choose-photo')]);
    await picker.setFiles(path.join(root,'public/assets/img/team/1.jpg'));
    await waitPose(p,'1 / 1');
    await tab(p,'edit');
    await p.click('#background-tools summary');
    await p.check('#outline');
    await p.check('#refine');
    await p.click('#segment');
    const brush=p.locator('#mask-canvas');
    await brush.waitFor({state:'visible',timeout:25000});
    const original=await brush.evaluate(c=>c.toDataURL());
    await brush.click();
    assert.notEqual(await brush.evaluate(c=>c.toDataURL()),original);
    await p.selectOption('#brush','restore');
    await brush.click();
    await p.click('#mask-editor [value=save]');
    await p.waitForSelector('#restore:enabled',{timeout:25000});
    await shot(p,'cutout');
    for(const mode of ['machine','card','diorama']){
        await p.click('[data-mode='+mode+']');
        await p.waitForSelector('[data-mode='+mode+'][aria-pressed=true]',{timeout:25000});
        if(mode==='machine')await p.click('#print');
        if(mode==='diorama')await p.selectOption('#scene','Music Stage');
        await p.waitForFunction(()=>!document.getElementById('world').hidden);
        await p.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
        await shot(p,mode);
        const clipped=await p.locator('#world').evaluate(world=>{
            const sample=document.createElement('canvas');
            sample.width=sample.height=64;
            const ctx=sample.getContext('2d');
            ctx.drawImage(world,0,0,64,64);
            const pixels=ctx.getImageData(0,0,64,64).data;
            let white=0;
            for(let i=0;i<pixels.length;i+=4)if(Math.min(pixels[i],pixels[i+1],pixels[i+2])>249)white++;
            return white/4096;
        });
        console.log(mode, 'white pixel fraction',clipped);
        assert(clipped<.15,'Overexposed WebGL scene '+mode);
        if(mode==='card'){
            await p.click('#flip');
            await p.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
            await shot(p,'card-back');
        }
    }
    await p.click('#open-export');
    const world=await download(p,'#download-strip','diorama-design');
    const dims=await p.locator('#world').evaluate(c=>[c.width,c.height]);
    png(world.data,...dims);
    await p.keyboard.press('Escape');
    await p.click('[data-mode=flat]');
    await p.click('#restore');
    assert(await p.isDisabled('#restore'));
    await p.setViewportSize({width:390,height:844});
    await tab(p,'layers');
    await p.click('[data-action=Kilau]');
    await shot(p,'mobile-sticker');
    const bounds=await p.locator('#strip-preview').boundingBox();
    await p.mouse.move(bounds.x+bounds.width/2,bounds.y+bounds.height/2);
    await p.mouse.down();
    await p.mouse.move(bounds.x+bounds.width*.75,bounds.y+bounds.height*.65,{steps:5});
    await p.mouse.up();
    assert(Number(await p.inputValue('#photo-left'))>.7);
    await p.click('#pane [data-close]');
    await p.setViewportSize({width:1440,height:900});
    console.log('Studio cutout/restore, print, card flip, music stage, PNG and mobile layer tools');
}

async function run() {
    const response=demo();
    const browser=await chromium.launch({
        executablePath, headless:true,
        args:['--enable-unsafe-swiftshader','--use-fake-device-for-media-stream','--disable-background-networking'],
    });
    try {
        const context=await browser.newContext({acceptDownloads:true,serviceWorkers:'block'});
        await context.grantPermissions(['camera'],{origin});
        await localOnly(context,response);
        const page=await context.newPage();
        page.setDefaultTimeout(11000);
        page.on('pageerror',error=>{errors.push(error.message);console.error('Page error',error.message)});
        page.on('console',msg=>{
            if(msg.type()==='error' && !msg.text().startsWith('INFO: Created TensorFlow Lite')){errors.push(msg.text());console.error('Console',msg.text())}
        });
        await page.addInitScript(()=>{
            const checks=window.mediaChecks={calls:[],tracks:[]};
            const camera=navigator.mediaDevices?.getUserMedia?.bind(navigator.mediaDevices);
            if(!camera)return;
            navigator.mediaDevices.getUserMedia=async options=>{
                checks.calls.push(options);
                if(checks.reject)throw new DOMException('Synthetic media error',checks.reject);
                const stream=await camera(options);
                checks.tracks.push(...stream.getTracks());
                return stream;
            };
        });
        try {
            if(process.argv.includes('--portrait')){
                await localPortrait(page);
                assert.deepEqual(errors,[]);
                return;
            }
            await layouts(page);
            await capture(page);
            await artwork(page);
            await media(page);
            await localPortrait(page);
            await gallery(page);
            console.log('HTTP requests (only local GET allowed)',requests.length);
            assert.deepEqual(errors,[]);
            console.log('PASS',browser.version(),output);
        } catch(error) {
            await shot(page,'failure');
            console.error(await page.evaluate(()=>['booth-error','booth-status','export-note'].map(id=>document.getElementById(id)?.textContent)));
            throw error;
        }
    } finally {await browser.close()}
}
run().catch(error=>{ console.error(error.message); console.error(error.stack?.split('\n').filter(line=>line.includes('photobooth-studio-check.cjs')).join('\n')); process.exitCode=1; });
