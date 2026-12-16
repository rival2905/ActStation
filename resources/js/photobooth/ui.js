export const el=id=>document.getElementById(id);
export const all=selector=>[...document.querySelectorAll(selector)];
export const {decodePhoto}=window.ActStationBoothMedia;
export const canvas=()=>document.createElement('canvas');
export const settings=JSON.parse(el('photobooth').dataset.studio);
export function report(message){
    el('booth-status').textContent=message;
    if(el('export').open) el('export-note').textContent=message;
}
export function clearError(){el('booth-error').hidden=true}
export function fail(message){
    el('booth-error').textContent=message;
    el('booth-error').hidden=false;
    if(el('export').open) el('export-note').textContent=message;
}
export function preferences(key, value){
    try{
        if(value!==undefined) localStorage.setItem('studio.'+key, JSON.stringify(value));
        return JSON.parse(localStorage.getItem('studio.'+key));
    }catch{return null}
}
export function closeSheet(){
    delete document.body.dataset.sheet;
}
export function tab(name){
    const catalog=name==='catalog';
    document.body.dataset.sheet=catalog?'library':'inspector';
    all('[data-tab]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.tab===name));
    if(catalog)return;
    all('[data-panel]').forEach(p=>p.hidden=p.id!==name);
    el('effects').hidden=!['photos','edit'].includes(name);
    el('pane').scrollTop=0;
}
export function showCamera(open){
    if(open)tab('photos');
    el('camera').hidden=!open;
    el('camera-settings').setAttribute('aria-expanded',open);
}
export function setupUI(){
    const icons={
        undo:'M9 5 3 11l6 6M3 11h12a6 6 0 0 1 6 6v2',
        redo:'M15 5l6 6-6 6M21 11H9a6 6 0 0 0-6 6v2',
        camera:'M3 7h4l2-3h6l2 3h4v13H3ZM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
        gallery:'M3 3h18v18H3ZM3 16l5-5 5 5 3-3 5 5M17 8a1 1 0 1 1-2 0 1 1 0 1 1 2 0',
        heart:'M12 21S2 14 2 8.5C2 3 9 1 12 7c3-6 10-4 10 1.5C22 14 12 21 12 21Z',
        movie:'M3 4h18v16H3ZM3 10h18M7 4l3 6m3-6 3 6',
        search:'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
        download:'M12 2v13m-5-5 5 5 5-5M4 16v5h16v-5',
        lock:'M5 10h14v11H5ZM8 10V7a4 4 0 0 1 8 0v3M12 14v3',
        layers:'M2 7l10-5 10 5-10 5ZM2 12l10 5 10-5M2 17l10 5 10-5',
        frame:'M3 3h7v10H3ZM14 3h7v6h-7ZM3 17h7v4H3ZM14 13h7v8h-7Z',
        tune:'M3 7h4m4 0h10M3 17h10m4 0h4M7 5h4v4H7ZM13 15h4v4h-4Z',
        box:'M12 2 3 7v10l9 5 9-5V7ZM3 7l9 5 9-5M12 12v10',
        spark:'M10 3l2 7 7 2-7 2-2 7-2-7-6-2 6-2ZM19 2v6m-3-3h6',
        trash:'M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7',
        copy:'M9 9h12v12H9ZM5 15H3V3h12v2',
        down:'M5 9l7 7 7-7',expand:'M3 9V3h6m6 0h6v6m0 6v6h-6M9 21H3v-6',
        shuffle:'M3 6h3c6 0 6 12 12 12h3m-3-3 3 3-3 3M3 18h3c2 0 3-1 4-3m4-6c1-2 2-3 4-3h3m-3-3 3 3-3 3',
    };
    for(const b of all('[data-icon]')){
        b.insertAdjacentHTML('afterbegin','<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+icons[b.dataset.icon]+'"/></svg>');
    }
    for(const b of all('[data-close]'))b.onclick=closeSheet;
    for(const b of all('[data-tab]'))b.onclick=()=>{
        if(document.body.dataset.sheet && b.getAttribute('aria-pressed')==='true' && matchMedia('(max-width:960px)').matches) closeSheet();
        else tab(b.dataset.tab);
    };
    for(const panel of [el('library'),el('pane')]){
        let start;
        panel.addEventListener('touchstart',e=>{
            start=panel.scrollTop===0 && !e.target.closest('input,select,.scroll') ? e.touches[0].clientY : null;
        },{passive:true});
        panel.addEventListener('touchend',e=>{
            if(start!=null && e.changedTouches[0].clientY-start>70)closeSheet();
        },{passive:true});
    }
    el('privacy').onclick=()=>el('privacy-dialog').showModal();
    el('artboard').addEventListener('pointerdown',e=>{
        // Keep the canvas bounds stable during a pinch, swipe or layer drag.
        if(e.target===el('artboard')||document.body.dataset.sheet==='library')closeSheet();
    });
    el('quick').onclick=()=>tab('photos');
    tab('photos'); closeSheet();
}
