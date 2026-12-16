import qrcode from 'qrcode-generator';
import {el, report, fail, clearError, decodePhoto,settings} from './ui.js';

export function setupDelivery(state,{complete,getDesign,title,stopCamera,motion}){
    const output=window.ActStationBoothExport,context=c=>c.getContext('2d');
    const downloads=new Map(), prepared=new Map(), collage=[];
    const formats=['strip','story','gif','video'];
    let collageToken=0,collageBusy=false,collageCanvas,exportAbort,previewUrl,revision=0,exportOperation=0,exporting=false;
    const dialog=el('export');
    const snapshot=document.createElement('canvas');
    function update(){
        for(const kind of formats)el('download-'+kind).disabled=!complete()||exporting;
        el('share-output').disabled=el('preview-output').disabled=!complete()||exporting;
        el('cancel-export').hidden=!exporting;
        el('combine-open').disabled=exporting;
    }
    function stopExport() {
        exportOperation++;
        exportAbort?.abort();
        exportAbort = null;
        exporting = false;
    }


    function invalidate(){
        stopExport();revision++;prepared.clear();update();
    }
    function toPng(canvas) {
        return new Promise((resolve, reject) => canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error('Browser gagal membuat PNG.')), 'image/png'));
    }

    function saveFile(file) {
        const url = URL.createObjectURL(file);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = file.name;
        document.body.append(anchor);
        anchor.click();
        anchor.remove();
        downloads.set(url, setTimeout(() => { URL.revokeObjectURL(url); downloads.delete(url); }, 60000));
    }


    async function createFile(kind,signal){
        if(kind==='video'||kind==='gif')return motion.file(kind,signal);
        const image=snapshot;
        const blob=await toPng(kind==='story'?output.story(image,title,state.frame):image);
        return new File([blob],'actstation-'+state.frame.id+(kind==='story'?'-story':'')+'.png',{type:'image/png'});
    }
    function canShareFile(file) {
        try { return Boolean(navigator.share && navigator.canShare?.({ files: [file] })); }
        catch { return false; }
    }

    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        for (const id of ['output-image', 'output-video']) {
            const media = el(id);
            media.pause?.();
            media.removeAttribute('src');
            media.hidden = true;
        }
        el('fullscreen-canvas').hidden = false;
    }

    function showOutput(file) {
        clearPreview();
        const media = el(file.type.startsWith('video/') ? 'output-video' : 'output-image');
        previewUrl = URL.createObjectURL(file);
        el('fullscreen-canvas').hidden = true;
        media.src = previewUrl;
        media.hidden = false;
        el('preview-dialog').showModal();
    }

    async function exportFile(kind, share = false, previewOnly = false) {
        if (exporting || !complete() || !formats.includes(kind)) return;
        clearError();
        const cached = prepared.get(kind);
        if (cached && previewOnly) return showOutput(cached);
        if (cached && share && canShareFile(cached)) {
            try {
                await navigator.share({ files: [cached], title: 'ActStation Studio', text: el('social').value });
                report('File diteruskan ke menu berbagi.');
            } catch (cause) {
                if (cause.name !== 'AbortError') fail('Berbagi tidak tersedia. Gunakan tombol unduh.');
            }
            return;
        }
        if (cached) {
            saveFile(cached);
            report(share ? 'Berbagi file tidak didukung browser ini. File diunduh.' : 'File siap. Periksa unduhan perangkatmu.');
            return;
        }
        const token = ++exportOperation;
        const version = revision;
        exportAbort = new AbortController();
        exporting = true;
        update();
        report(kind === 'video' ? 'Merekam animasi. Biarkan tab ini tetap terbuka…' : 'Menyiapkan hasil di perangkatmu…');
        try {
            const file = await createFile(kind, exportAbort.signal);
            if (token !== exportOperation || version !== revision || document.hidden) return;
            prepared.set(kind, file);
            if (previewOnly) {
                showOutput(file);
                report('Pratinjau siap. Hasil belum diunduh.');
            } else if (share && canShareFile(file)) {
                report('File siap. Tekan Bagikan sekali lagi untuk membuka menu berbagi perangkat.');
            } else {
                saveFile(file);
                report(share ? 'Berbagi file tidak didukung browser ini. File diunduh.' : 'File siap. Periksa unduhan perangkatmu.');
            }
        } catch (cause) {
            if (token === exportOperation && cause.name !== 'AbortError') fail(cause.message || 'Ekspor gagal. Foto tetap tersedia; coba format lain.');
        } finally {
            if (token === exportOperation) { exportAbort = null; exporting = false; update(); }
        }
    }


    function combineMessage(message, isError = false) {
        const target = el(isError ? 'combine-error' : 'combine-status');
        if (!target) return isError ? fail(message) : report(message);
        target.textContent = message;
        target.hidden = !message;
    }

    function renderCollage() {
        const items = collage.map((source, index) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'button secondary';
            item.disabled = collageBusy;
            item.textContent = `Hapus strip ${index + 1}`;
            item.addEventListener('click', () => { collage.splice(index, 1); renderCollage(); });
            return item;
        });
        el('combine-items').replaceChildren(...items);
        el('combine-add-current').disabled = collageBusy || !complete() || collage.length >= 3;
        el('combine-file').disabled = collageBusy || collage.length >= 3;
        el('combine-download').disabled = collageBusy || collage.length < 2;
        const dest = el('combine-preview');
        collageCanvas = collage.length >= 2 ? output.collage(collage, el('combine-layout').value) : null;
        dest.hidden = !collageCanvas;
        if (collageCanvas) {
            dest.width = collageCanvas.width;
            dest.height = collageCanvas.height;
            context(dest).drawImage(collageCanvas, 0, 0);
        }
        combineMessage(`${collage.length} strip dipilih. Tambahkan 2–3 strip untuk mengunduh kolase.`);
    }

    function clearCollage() {
        ++collageToken;
        collageBusy = false;
        collage.length = 0;
        combineMessage('', true);
        renderCollage();
    }

    async function importCollage() {
        const input = el('combine-file');
        const files = [...input.files];
        input.value = '';
        const room = 3 - collage.length;
        const token = ++collageToken;
        const valid = () => token === collageToken && el('combine-dialog').open;
        collageBusy = true;
        combineMessage('', true);
        renderCollage();
        let failure = files.length > room ? 'Maksimal tiga strip; berkas selebihnya tidak dimasukkan.' : '';
        try {
            for (const file of files.slice(0, room)) {
                try {
                    const result = await decodePhoto(file, valid);
                    if (!valid()) return;
                    if (result) collage.push(result);
                } catch (cause) { failure = cause.message; }
            }
        } finally {
            if (valid()) {
                collageBusy = false;
                renderCollage();
                if (failure) combineMessage(failure, true);
            }
        }
    }


    el('preview-dialog').addEventListener('close', clearPreview);
    el('preview-output').addEventListener('click', () => exportFile(el('share-format').value, false, true));
    for (const kind of formats) el(`download-${kind}`).addEventListener('click', () => exportFile(kind));
    el('share-output').addEventListener('click', () => exportFile(el('share-format').value, true));
    el('combine-open').addEventListener('click', () => { stopCamera(); renderCollage(); el('combine-dialog').showModal(); });
    el('combine-add-current').addEventListener('click', () => {
        if (!complete() || collage.length >= 3) return;
        const preview=snapshot;
        const copy = document.createElement('canvas');
        copy.width = preview.width;
        copy.height = preview.height;
        context(copy).drawImage(preview, 0, 0);
        collage.push(copy);
        renderCollage();
    });
    el('combine-file').addEventListener('change', importCollage);
    el('combine-layout').addEventListener('change', renderCollage);
    el('combine-clear').addEventListener('click', clearCollage);
    el('combine-dialog').addEventListener('close', () => { ++collageToken; collageBusy = false; });
    el('combine-download').addEventListener('click', async () => {
        if (!collageCanvas || collageBusy) return;
        const snapshot = collageCanvas;
        try {
            const blob = await toPng(snapshot);
            if (el('combine-dialog').open && collageCanvas === snapshot && !document.hidden) {
                saveFile(new File([blob], 'actstation-photobooth-kolase.png', { type: 'image/png' }));
                combineMessage('Kolase siap. Periksa unduhan perangkatmu.');
            }
        } catch (cause) { combineMessage(cause.message || 'Kolase gagal dibuat.', true); }
    });


    el('cancel-export').onclick=()=>{stopExport();update();report('Ekspor dibatalkan.')};
    dialog.addEventListener('close',()=>{stopExport();snapshot.width=0;prepared.clear()});
    const captions=['Satu momen, banyak cerita.','Versi favorit hari ini.','Simpan hari ini untuk nanti.','Tim yang sama, cerita baru.'];
    let index=0;
    function preset(){
        el('social').value=captions[index++%captions.length]+' #ActStationStudio '+(settings.hashtag||'#EveryMoment');
    }
    preset();
    el('preset').onclick=preset;
    const link=()=>{
        const url=new URL(el('photobooth').dataset.publicBooth||location.pathname,location.origin);
        url.searchParams.set('template',state.frame.id);
        url.searchParams.set('poses',state.count);
        return url.href;
    };
    el('open-export').onclick=()=>{
        stopCamera();motion.pause();clearError();
        const design=getDesign();
        // Freeze the same visible frame for PNG, story and collage while Reels
        // paints other timeline positions into the shared renderer.
        snapshot.width=design.width;snapshot.height=design.height;
        context(snapshot).drawImage(design,0,0);
        el('download-strip').textContent='PNG · '+design.width+' × '+design.height;
        el('export-note').textContent=complete()?'Pilih hasil yang ingin kamu simpan.':'Isi semua pose untuk mengunduh. Kamu sudah bisa berbagi link template.';
        el('remix').href=link();
        el('remix').target='_blank';el('remix').rel='noopener';
        el('qr-result').hidden=true;
        prepared.clear();update();dialog.showModal();
    };
    async function copy(text){
        try{await navigator.clipboard.writeText(text);report('Disalin.')}
        catch{window.prompt('Salin teks ini',text)}
    }
    el('copy-link').onclick=()=>copy(link());
    el('copy-caption').onclick=()=>copy(el('social').value);
    el('qr').onclick=()=>{
        const qr=qrcode(0,'M'); qr.addData(link());qr.make();
        const target=el('qr-result');
        target.innerHTML=qr.createSvgTag(5,20);
        target.hidden=false;
        const a=document.createElement('button');
        a.textContent='Unduh QR';
        a.onclick=()=>saveFile(new File([target.firstElementChild.outerHTML],'studio-'+state.frame.id+'.svg',{type:'image/svg+xml'}));
        target.append(a);
    };
    el('new-session').onclick=()=>{
        if(confirm('Mulai lagi dengan template ini? Semua foto dan edit dalam sesi ini akan hilang.'))location.reload();
    };
    return {invalidate,busy:()=>exporting,dispose(){
        stopExport();clearPreview();
        downloads.forEach((timer,url)=>{clearTimeout(timer);URL.revokeObjectURL(url)});
        downloads.clear();prepared.clear();
    }};
}
