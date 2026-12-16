import {el,decodePhoto,fail,report,clearError,closeSheet} from './ui.js';
import {filters,backgrounds} from './ai/options.js';

export function setupBackground(state,{checkpoint,syncSlot}){
    const select=el('background'),file=el('bg-file'),apply=el('segment');
    let ai,token=0;
    el('ar').append(...filters.map(n=>new Option(n,n)));
    select.append(...[...backgrounds,'Gambar sendiri'].map(n=>new Option(n,n)));
    select.onchange=()=>{
        file.hidden=select.value!=='Gambar sendiri';
        el('bg-color').hidden=select.value!=='Warna';
    };
    apply.onclick=async()=>{
        const i=state.activeSlot,original=state.originals[i],current=++token;
        if(!original)return;
        clearError();apply.disabled=true;
        report('Memproses latar di perangkatmu…');
        try{
            let background=select.value;
            if(background==='Gambar sendiri'){
                if(!file.files.length)throw new Error('Pilih gambar latar dahulu.');
                background=await decodePhoto(file.files[0]);
            }
            ai=await import('./ai/index.js');
            const photo=await ai.cutout(original,{background,refine:el('refine').checked?refine:null,color:el('bg-color').value,smooth:+el('smooth').value,
                shadow:el('shadow').checked,outline:el('outline').checked});
            if(!photo)return report('Perubahan latar dibatalkan.');
            if(token!==current||state.originals[i]!==original)return;
            checkpoint();state.photos[i]=photo;syncSlot();closeSheet();
            report('Latar diperbarui. Pilih Foto asli untuk mengembalikan.');
        }catch(e){fail(e.message||'Model tidak tersedia. Foto asli tetap aman.')}
        finally{apply.disabled=false}
    };
    el('restore').onclick=()=>{
        token++;checkpoint();state.photos[state.activeSlot]=state.originals[state.activeSlot];syncSlot();
    };
    return {dispose(){token++;ai?.dispose()}};
}

function refine(photo,source){
    const dialog=el('mask-editor'),preview=el('mask-canvas'),mask=document.createElement('canvas');
    const scale=Math.min(1,1024/Math.max(photo.width,photo.height));
    mask.width=preview.width=Math.max(1,Math.round(photo.width*scale));
    mask.height=preview.height=Math.max(1,Math.round(photo.height*scale));
    const ink=mask.getContext('2d'), ctx=preview.getContext('2d');
    ink.drawImage(source,0,0,mask.width,mask.height);
    function paint(){
        ctx.globalCompositeOperation='copy';
        ctx.drawImage(mask,0,0);
        ctx.globalCompositeOperation='source-in';
        ctx.drawImage(photo,0,0,mask.width,mask.height);
        ctx.globalCompositeOperation='destination-over';
        ctx.globalAlpha=.22;
        ctx.drawImage(photo,0,0,mask.width,mask.height);
        ctx.globalAlpha=1;
    }
    function stroke(e){
        if(!preview.hasPointerCapture(e.pointerId))return;
        const rect=preview.getBoundingClientRect();
        const x=(e.clientX-rect.left)*preview.width/rect.width;
        const y=(e.clientY-rect.top)*preview.height/rect.height;
        ink.lineWidth=+el('brush-size').value*Math.min(mask.width,mask.height)/100;
        ink.globalCompositeOperation=el('brush').value==='erase'?'destination-out':'source-over';
        ink.lineCap='round';
        ink.lineTo(x,y);ink.lineTo(x+.01,y);ink.stroke();
        ink.beginPath();ink.moveTo(x,y);paint();
    }
    preview.onpointerdown=e=>{preview.setPointerCapture(e.pointerId);ink.beginPath();stroke(e)};
    preview.onpointermove=stroke;
    paint();dialog.returnValue='';dialog.showModal();
    return new Promise(resolve=>dialog.onclose=()=>{
        dialog.onclose=preview.onpointerdown=preview.onpointermove=null;
        preview.width=0;
        resolve(dialog.returnValue==='save'?mask:null);
    });
}
