import {el, decodePhoto} from './ui.js';

export function setupCamera({state, report, fail, clearError, save, closeSheet, shutter, showCamera}) {
    const video = el('camera-preview'), overlay = el('overlay'), live = el('live');
    const consent = el('camera-consent'), cameraButton = el('camera-toggle'), captureButton = el('capture-photo');
    const device = el('device'), fileInput = el('photo-file'), chooseButton = el('choose-photo');
    let facing = 'user', audio, stream, operation = 0, mode = 'idle', arStop, arToken=0, pickerSlot=0, vision;
    function update(){
        const active = ['live','countdown'].includes(mode);
        live.hidden = el('live-actions').hidden = !active;
        cameraButton.disabled = mode==='idle' && !consent.checked;
        cameraButton.textContent = mode==='starting'?'Batalkan kamera':active?'Matikan kamera':'Nyalakan kamera';
        captureButton.disabled = el('capture-all').disabled = mode!=='live';
        captureButton.textContent = (state.photos[state.activeSlot]?'Ulangi ':'Ambil foto ')+(state.activeSlot+1);
        el('flip-camera').disabled = device.disabled = mode==='countdown';
        el('fullscreen-camera').disabled = !active && !document.fullscreenElement;
        overlay.style.transform = video.style.transform = el('mirror-camera').checked?'scaleX(-1)':'none';
        el('grid').hidden = !el('show-grid').checked;
        if(active) live.style.aspectRatio = video.videoWidth+'/'+video.videoHeight;
    }
    function endAR(){
        arToken++;
        arStop?.();
        arStop = null;
        overlay.width = 1;
    }
    async function filter(){
        endAR();
        if(!el('ar').value || !stream || !video.videoWidth) return;
        const token=arToken;
        report('Menyiapkan filter wajah lokal…');
        try {
            const ai = vision = await import('./ai/index.js');
            if(token!==arToken) return;
            const stop=await ai.startAR(video,overlay,el('ar').value,fail);
            if(token!==arToken) stop();
            else { arStop=stop; report('Filter aktif di perangkatmu.'); }
        } catch { if(token===arToken) fail('Filter tidak tersedia. Kamera tetap bisa digunakan.'); }
    }
    el('ar').onchange = filter;
    device.onchange = () => {if(stream) startCamera()};
    el('show-grid').onchange = update;
    async function list(){
        try {
            const all=await navigator.mediaDevices.enumerateDevices();
            if(!stream)return;
            const current=device.value;
            device.replaceChildren(new Option('Kamera otomatis',''), ...all.filter(d=>d.kind==='videoinput' && d.deviceId).map((d,i)=>new Option(d.label||'Kamera '+(i+1),d.deviceId)));
            device.value=current;
        } catch { /* Device labels are optional. */ }
    }
    function cancelPending() {
        operation++;
        el('countdown').hidden = true;
        if (mode === 'countdown') mode = stream ? 'live' : 'idle';
        if (mode === 'reading') mode = 'idle';
    }

    function stopCamera() {
        cancelPending();
        endAR();
        const oldStream = stream;
        stream = null;
        video.srcObject = null;
        if (oldStream) oldStream.getTracks().forEach((track) => track.stop());
        mode = 'idle';
        update();
    }

    function waitForVideo(token) {
        return new Promise((resolve, reject) => {
            const start = performance.now();
            function poll() {
                if (token !== operation) return resolve(false);
                if (video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0) return resolve(true);
                if (performance.now() - start > 10000) return reject(new Error('Kamera belum memberi gambar. Matikan kamera lalu coba lagi, atau gunakan galeri.'));
                setTimeout(poll, 100);
            }
            poll();
        });
    }

    async function startCamera() {
        clearError();
        if (!consent.checked) return fail('Centang persetujuan sebelum menyalakan kamera.');
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            fail('Kamera tidak tersedia. Gunakan HTTPS / localhost dan browser yang mendukung kamera, atau pilih foto dari galeri.');
            return;
        }
        stopCamera();
        const token = operation;
        mode = 'starting';
        update();
        report('Menunggu izin kamera. Kamu bisa membatalkan atau memilih foto dari galeri.');
        let acquired = null;
        try {
            acquired = await navigator.mediaDevices.getUserMedia({ video: { ...(device.value ? {deviceId: {exact:device.value}} : {facingMode: { ideal: facing }}), width: { ideal: 1280 }, height: { ideal: 832 } }, audio: false });
            if (token !== operation || document.hidden || !consent.checked) {
                acquired.getTracks().forEach((track) => track.stop());
                return;
            }
            stream = acquired;
            stream.getVideoTracks().forEach((track) => track.addEventListener('ended', () => {
                if (stream !== acquired) return;
                stopCamera();
                report('Kamera berhenti. Foto yang sudah diambil tetap tersedia.');
            }, { once: true }));
            video.srcObject = stream;
            await video.play();
            if (token !== operation || !await waitForVideo(token)) return;
            mode = 'live';
            list(); filter(); closeSheet();
            update();
            report('Kamera siap. Ambil satu foto atau isi semua slot kosong.');
        } catch (cause) {
            if (acquired && acquired !== stream) acquired.getTracks().forEach((track) => track.stop());
            if (token !== operation) return;
            stopCamera();
            const messages = {
                NotAllowedError: 'Izin kamera ditolak atau diblokir. Izinkan kamera melalui pengaturan browser, atau gunakan galeri.',
                NotFoundError: 'Kamera tidak ditemukan. Pilih foto dari galeri.',
                NotReadableError: 'Kamera sedang dipakai aplikasi lain atau tidak dapat dibuka. Tutup aplikasi itu atau gunakan galeri.',
                OverconstrainedError: 'Kamera tidak mendukung pengaturan ini. Gunakan galeri atau browser lain.',
                SecurityError: 'Browser memblokir kamera. Gunakan HTTPS / localhost, atau pilih foto dari galeri.'
            };
            fail(messages[cause.name] || cause.message || 'Kamera gagal dibuka. Gunakan galeri atau coba lagi.');
            report('Foto yang sudah ada tetap aman di sesi ini.');
        }
    }


    function still(){
        const result=document.createElement('canvas');
        const scale=Math.min(1,1600/Math.max(video.videoWidth,video.videoHeight));
        result.width=Math.round(video.videoWidth*scale); result.height=Math.round(video.videoHeight*scale);
        const ctx=result.getContext('2d');
        if(el('mirror-camera').checked){ctx.translate(result.width,0);ctx.scale(-1,1)}
        ctx.drawImage(video,0,0,result.width,result.height);
        if(arStop)ctx.drawImage(overlay,0,0,result.width,result.height);
        shutter();
        return result;
    }
    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function beep(frequency) {
        if (!el('sound-on').checked || !audio || audio.state !== 'running') return;
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();
        const time = audio.currentTime;
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0.09, time);
        gain.gain.exponentialRampToValueAtTime(0.001, time + 0.13);
        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(time);
        oscillator.stop(time + 0.14);
    }

    async function capture(all = false) {
        if (mode !== 'live' || !stream) return;
        const {photos,count,activeSlot}=state;
        const targets = all ? photos.slice(0, count).flatMap((photo, i) => photo ? [] : [i]) : [activeSlot];
        if (!targets.length) return report('Semua slot sudah terisi. Pilih slot untuk foto ulang.');
        clearError();
        try {
            const Audio = window.AudioContext || window.webkitAudioContext;
            if (Audio && el('sound-on').checked) {
                audio ??= new Audio();
                audio.resume().catch(() => {});
            }
        } catch { /* Capture remains available without sound. */ }
        const token = ++operation;
        const seconds = Number(el('timer-seconds').value);
        mode = 'countdown';
        update();
        try {
            for (const target of targets) {
                for (let left = seconds; left > 0; left--) {
                    if (token !== operation || document.hidden) return;
                    el('countdown').textContent = String(left);
                    el('countdown').hidden = false;
                    el('countdown').animate?.([{opacity:0},{opacity:1,offset:.25},{opacity:1}],{duration:850});
                    report(`Foto ${target + 1} dalam ${left} detik.`);
                    beep(480);
                    await sleep(1000);
                }
                if (token !== operation || document.hidden) return;
                if (video.readyState < 2 || !video.videoWidth || !video.videoHeight || !stream?.getVideoTracks().some((track) => track.readyState === 'live')) {
                    throw new Error('Gambar kamera belum siap. Coba lagi atau pilih foto dari galeri.');
                }
                beep(900);
                el('countdown').hidden = true;
                save(target, still());
                if (target !== targets.at(-1)) await sleep(650);
            }
        } catch (cause) {
            if (token === operation) fail(cause.message || 'Foto gagal diambil. Foto sebelumnya tetap tersedia.');
        } finally {
            if (token === operation) {
                mode = stream ? 'live' : 'idle';
                el('countdown').hidden = true;
                update();
            }
        }
    }


    async function readFile(){
        const files=[...fileInput.files]; fileInput.value='';
        if(!files.length) return;
        stopCamera();
        const token=operation;
        const targets=[pickerSlot,...state.photos.slice(0,state.count).flatMap((p,i)=>!p&&i!==pickerSlot?[i]:[])];
        mode='reading'; clearError();
        for(const [i,file] of files.slice(0,targets.length).entries()){
            try{
                const photo=await decodePhoto(file,()=>token===operation);
                if(!photo || token!==operation)return;
                save(targets[i],photo);
            }catch(error){ if(token===operation)fail(error.message); }
        }
        if(token===operation){
            mode='idle'; update(); closeSheet();
            if(files.length>targets.length)report('Hanya slot terpilih dan slot kosong yang diisi.');
        }
    }
    cameraButton.addEventListener('click', () => {
        if (mode === 'starting' || mode === 'live' || mode === 'countdown') {
            stopCamera();
            report('Kamera dimatikan. Foto yang sudah diambil tetap tersedia.');
        } else startCamera();
    });
    consent.addEventListener('change', () => {
        if (!consent.checked) { stopCamera(); report('Persetujuan kamera dicabut. Kamera dimatikan; galeri tetap dapat digunakan.'); }
        update();
    });
    captureButton.addEventListener('click', () => capture());
    el('capture-all').addEventListener('click', () => capture(true));
    el('fullscreen-camera').addEventListener('click', async () => {
        try {
            const panel = el('booth-panel-2');
            if (document.fullscreenElement === panel) await document.exitFullscreen();
            else if (panel.requestFullscreen) await panel.requestFullscreen();
            else if (video.webkitEnterFullscreen) video.webkitEnterFullscreen();
            else fail('Layar penuh kamera tidak didukung browser ini. Kamera tetap bisa dipakai.');
        } catch { fail('Layar penuh tidak dapat dibuka. Kamera tetap bisa dipakai.'); }
    });
    document.addEventListener('fullscreenchange', () => {
        el('fullscreen-camera').textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Kamera layar penuh';
        update();
    });
    el('flip-camera').addEventListener('click', () => {
        device.value = '';
        facing = facing === 'user' ? 'environment' : 'user';
        el('flip-camera').textContent = facing === 'user' ? 'Pakai kamera belakang' : 'Pakai kamera depan';
        if (stream || mode === 'starting') startCamera();
        else report(facing === 'user' ? 'Kamera depan dipilih.' : 'Kamera belakang dipilih.');
    });
    el('mirror-camera').addEventListener('change', update);
    el('timer-seconds').addEventListener('change', update);

    chooseButton.addEventListener('click', () => {
        stopCamera();
        clearError();
        pickerSlot = state.activeSlot;
        report(`Pilih foto untuk slot ${pickerSlot + 1}. Kamera dimatikan. Membatalkan pilihan tidak mengubah foto.`);
        fileInput.click();
    });
    fileInput.addEventListener('change', readFile);

    function guide(){
        const ideas=el('group').checked?['Tukar gaya dengan teman sebelah','Bikin satu hati bersama','Berdiri berjenjang, lihat ke lensa','Semua tunjuk orang paling ekspresif']:['Lirik ke bahu kiri','Pose seperti sampul majalah','Bentuk bingkai dengan kedua tangan','Tatap kamera seperti menang final'];
        el('guide').textContent=ideas[Math.floor(Math.random()*ideas.length)];
        report(el('guide').textContent);
    }
    el('challenge').onclick=el('group').onchange=guide;
    el('camera-settings').onclick=()=>showCamera(el('camera').hidden);
    el('camera-stop').onclick=()=>{stopCamera();report('Kamera dimatikan.')};
    update();
    return { update, stopCamera, take(){if(mode==='live') capture();else if(mode==='idle')showCamera(true)}, dispose(){stopCamera();audio?.close();audio=null;vision?.dispose()} };
}
