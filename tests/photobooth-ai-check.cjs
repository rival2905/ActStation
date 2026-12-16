// node tests/photobooth-ai-check.cjs · requires local Chrome and playwright-core in storage/app/studio-qa
const { chromium } = require('../storage/app/studio-qa/node_modules/playwright-core');
const { readFileSync, writeFileSync, existsSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const assert = require('node:assert/strict');

async function run() {
    const { build } = await import('vite');
    const { localVision } = await import('../resources/js/photobooth/ai/local-vision.js');
    const result = await build({
        plugins: [localVision()],
        configFile: false, envDir: false, publicDir: false, logLevel: 'warn',
        build: { write: false, rolldownOptions: {
            input: 'resources/js/photobooth/ai/index.js', preserveEntrySignatures: 'strict',
        } },
    });
    const assets = new Map(result.output.map(chunk => ['/' + chunk.fileName,chunk.code || chunk.source]));
    const entry = '/' + result.output.find(entry => entry.isEntry).fileName;
    const browser = await chromium.launch({ channel:'chrome', headless:true, args:['--enable-unsafe-swiftshader'] });
    try {
        const page = await browser.newPage();
        const errors = [];
        const requests = [];
        let offline = true;
        page.on('pageerror',error => errors.push(error.message));
        page.on('console',msg=>{
            if(!offline && msg.type()==='error' && !msg.text().startsWith('INFO: Created TensorFlow Lite')) errors.push(msg.text());
        });
        await page.route('**/*',route => {
            const request = route.request();
            const { origin, pathname } = new URL(request.url());
            if (origin !== 'http://localhost' || request.method() !== 'GET') {
                errors.push('Unexpected request');
                return route.abort();
            }
            requests.push(pathname);
            if (pathname === '/') return route.fulfill({
                contentType: 'text/html', body: '<!doctype html><video muted autoplay playsinline></video><canvas></canvas>',
                headers: {'Content-Security-Policy': "default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; connect-src 'self'; media-src 'self' blob:"},
            });
            if (assets.has(pathname)) return route.fulfill({
                contentType: pathname.endsWith('.wasm') ? 'application/wasm' : 'text/javascript',
                body: Buffer.from(assets.get(pathname)),
            });
            if (['/assets/studio-models/selfie_segmenter.tflite', '/assets/studio-models/face_landmarker.task', '/assets/img/team/1.jpg'].includes(pathname)) {
                if (offline && pathname.includes('studio-models')) return route.fulfill({status:503, body:''});
                return route.fulfill({body: readFileSync(join(__dirname, '../public', pathname)),contentType:pathname.endsWith('.jpg')?'image/jpeg':'application/octet-stream'});
            }
            return route.abort();
        });
        await page.goto('http://localhost/');
        await page.evaluate(async url => { window.ai = await import(url); }, entry);
        assert.equal(requests.filter(path=>path.includes('studio-models')).length,0);
        const fallback = await page.evaluate(() => ai.cutout(document.createElement('canvas'), {}).catch(error=>error.message));
        assert.match(fallback,/Model lokal/);
        console.log('PASS lazy loading and model failure');
        if (process.argv.includes('--offline')) return;
        for(const model of ['face_landmarker.task','selfie_segmenter.tflite']) {
            assert(existsSync(join(__dirname, '../public/assets/studio-models/', model)), 'Missing '+model);
        }
        offline = false;
        requests.length = 0;
        const info = await page.evaluate(async () => {
            const image = new Image();
            image.src = '/assets/img/team/1.jpg';
            await image.decode();
            const source = document.createElement('canvas');
            source.width=source.height=512;
            const context=source.getContext('2d');
            const paint = () => {
                context.fillStyle = '#66b';
                context.fillRect(0,0,512,512);
                context.drawImage(image,64,64,384,384);
            };
            paint();
            const start=performance.now();
            const portrait = await ai.cutout(source,{background:'Hapus',smooth:2});
            const removed = performance.now() - start;
            const samples = document.createElement('canvas');
            samples.width=5*192;
            samples.height=6*192;
            const sheet = samples.getContext('2d');
            let item = 0;
            function add(source,overlay) {
                const x = item%5*192, y = Math.floor(item/5)*192;
                sheet.drawImage(source,x,y,192,192);
                if(overlay) sheet.drawImage(overlay,x,y,192,192);
                item++;
            }
            const rgba=portrait.getContext('2d').getImageData(0,0,512,512).data;
            if (!rgba.some((v,i)=>i%4===3&&v>220)|| !rgba.some((v,i)=>i%4===3&&v<20)) throw Error('Incomplete alpha');
            for (const background of [...ai.backgrounds, source]) {
                const output = await ai.cutout(source, {background,outline:true,shadow:true,color:'#ff0088',smooth:1});
                if (!output.width || !output.height) throw Error('Empty composite');
                add(output);
                output.width=0;
            }
            const video=document.querySelector('video');
            const loop=setInterval(paint,55);
            video.srcObject=source.captureStream(15);
            await video.play();
            const overlay = document.querySelector('canvas');
            const filters=[];
            let error;
            for(const filter of ai.filters) {
                const stop = await ai.startAR(video,overlay,filter,reason=>error=reason);
                for(let i=0;i<25;i++){
                    await new Promise(resolve=>setTimeout(resolve,80));
                    if(error)throw Error(error);
                    if (overlay.getContext('2d').getImageData(0,0,512,512).data.some(x=>x>128)){
                        filters.push(filter);
                        add(source,overlay);
                        break;
                    }
                }
                stop();
            }
            clearInterval(loop);
            video.srcObject.getTracks().forEach(track=>track.stop());
            ai.dispose();
            return {removed, backgrounds:ai.backgrounds.length, filters,sheet:samples.toDataURL()};
        });
        const sheet = join(tmpdir(),'studio-ai-check.png');
        writeFileSync(sheet,Buffer.from(info.sheet.split(',')[1],'base64'));
        info.sheet = sheet;
        console.log(info, requests);
        assert.equal(info.filters.length,12);
        assert.deepEqual(errors,[]);
        assert.equal(requests.filter(path=>path.includes('studio-models')).length,2);
    } finally { await browser.close(); }
}
run().catch(error=>{console.error(error); process.exitCode=1;});
