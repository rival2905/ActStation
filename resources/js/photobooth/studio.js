import {el,all,canvas,settings,setupUI,tab,showCamera,closeSheet,report,fail,clearError,decodePhoto} from './ui.js';
import {catalog,initial,setupLibrary} from './library.js';
import {sample,boxes} from './templates/index.js';
import {setupEditor} from './editor/index.js';
import {setupMotion} from './motion/index.js';
import {setupCamera} from './camera.js';
import {setupStage} from './stage.js';
import {setupDelivery} from './delivery.js';
import {setupBackground} from './background.js';

const neutral=()=>({x:0,y:0,zoom:1});
const state={...initial(),photos:Array(6).fill(null),originals:Array(6).fill(null),activeSlot:0,
    edits:Array.from({length:6},neutral),layers:[],compare:.5,fields:{},caption:settings.caption||'',logo:null};
const complete=()=>state.photos.slice(0,state.count).every(Boolean);
const {eventTitle:title}=el('photobooth').dataset;
setupUI();

const past=[], future=[];
function snapshot(){
    return {...state,photos:state.photos.slice(), originals:state.originals.slice(),
        ...structuredClone({layers:state.layers,edits:state.edits,fields:state.fields})};
}
function buttons(){
    el('undo').disabled=!past.length;
    el('redo').disabled=!future.length;
}
function checkpoint(){
    past.push(snapshot());future.length=0;
    // Limit retained bitmap memory even when many high-resolution photos are replaced.
    while(past.length>1){
        const images=new Set(past.flatMap(s=>[...s.originals,...s.photos,s.logo]));
        const pixels=[...images].reduce((n,img)=>n+(img?img.width*img.height:0),0);
        if(past.length<=24&&pixels<32e6)break;
        past.shift();
    }
    buttons();
}
function restore(from,to){
    if(!from.length)return;
    camera.stopCamera();to.push(snapshot());
    Object.assign(state,from.pop());sync();buttons();report('Desain diperbarui.');
}
el('undo').onclick=()=>restore(past,future);
el('redo').onclick=()=>restore(future,past);
document.addEventListener('keydown',e=>{
    if(e.target.closest('input,textarea,select,dialog')||!(e.ctrlKey||e.metaKey))return;
    if(['z','y'].includes(e.key.toLowerCase())){
        e.preventDefault();el(e.shiftKey||e.key.toLowerCase()==='y'?'redo':'undo').click();
    }
});

const editor=setupEditor(el('adjustments'),el('layer-controls'),el('strip-preview'),{
    state,boxes:()=>boxes(state.frame,state.count),checkpoint,change,selectSlot,
});
const getPhotos=()=>state.photos.slice(0,state.count).map((photo,i)=>photo&&editor.adjust(photo,state.edits[i]));
const library=setupLibrary(state,choose);
const camera=setupCamera({state,report,fail,clearError,save,closeSheet,showCamera,shutter:()=>stage.shutter()});
const stage=setupStage(state,{editor,getPhotos,capture:()=>camera.take(),invalidate:()=>change(),
    chooseCard(){
        const card=catalog.find(f=>f.card);
        if(!card)return false;
        choose(card);return true;
    }});
const motion=setupMotion(el('motion-controls'),{
    getDesign:stage.getDesign,getPhotos,getTitle:()=>state.caption||title,getAccent:()=>settings.color||state.frame.accent,
    status:report,error:fail,setTimeline:stage.setTimeline,changed:()=>delivery.invalidate(),
});
const delivery=setupDelivery(state,{complete,getDesign:stage.getDesign,title,stopCamera:camera.stopCamera,motion});
const background=setupBackground(state,{checkpoint,syncSlot});
function change(){
    delivery.invalidate();motion.pause();stage.change();
}
function choose(frame,requested){
    camera.stopCamera();clearError();checkpoint();
    state.frame=frame;
    state.count=frame.layouts.includes(requested)?requested:frame.layouts.includes(state.count)?state.count:frame.layouts[0];
    state.activeSlot=Math.min(state.count-1,state.activeSlot);
    sync();report(frame.name+' · '+state.count+' pose. Foto sesi tetap tersedia.');
}
function save(index,photo){
    checkpoint();
    state.originals[index]=state.photos[index]=photo;
    state.edits[index]=neutral();
    const next=state.photos.slice(0,state.count).findIndex(p=>!p);
    state.activeSlot=next<0?index:next;
    syncSlot();
    report(complete()?'Foto lengkap. Edit atau ekspor hasilmu.':'Lanjutkan ke pose '+(state.activeSlot+1)+'.');
}
function selectSlot(i){
    if(i<0||i>=state.count)return;
    state.activeSlot=i;clearError();syncSlot();
}
function reorder(from,to){
    if(from===to||from<0||to<0||to>=state.count||from>=state.count)return;
    checkpoint();
    for(const list of [state.photos,state.originals,state.edits])list.splice(to,0,...list.splice(from,1));
    state.activeSlot=to;syncSlot();
}
let dragged;
function slots(){
    const list=el('photo-slots');
    if(list.children.length!==state.count){
        list.replaceChildren();
        for(let i=0;i<state.count;i++){
            const b=document.createElement('button'),thumb=canvas();
            thumb.width=thumb.height=108;
            b.className='slot';b.dataset.slot=i;b.draggable=true;
            b.append(String(i+1).padStart(2,'0'),thumb);
            b.onclick=()=>selectSlot(i);
            b.ondragstart=e=>{dragged=i;e.dataTransfer.setData('text/plain',String(i))};
            b.ondragend=()=>dragged=undefined;
            b.ondragover=e=>e.preventDefault();
            b.ondrop=e=>{e.preventDefault();if(dragged!==undefined)reorder(dragged,i)};
            list.append(b);
        }
    }
    for(const [i,b] of [...list.children].entries()){
        const photo=state.photos[i],thumb=b.lastElementChild;
        b.setAttribute('aria-pressed',i===state.activeSlot);
        b.setAttribute('aria-label','Pose '+(i+1)+(photo?' terisi':' kosong'));
        thumb.hidden=!photo;
        const ctx=thumb.getContext('2d');
        ctx.clearRect(0,0,108,108);
        if(photo){
            const side=Math.min(photo.width,photo.height);
            ctx.drawImage(photo,(photo.width-side)/2,(photo.height-side)/2,side,side,0,0,108,108);
        }
    }
}
function syncSlot(){
    const {activeSlot:i,count,photos}=state;
    const empty=!photos[i];
    slots();
    el('photo-count').textContent=photos.slice(0,count).filter(Boolean).length+' / '+count;
    el('remove-photo').disabled=empty;
    el('duplicate').disabled=empty||complete();
    el('earlier').disabled=i===0;el('later').disabled=i===count-1;
    el('need-photo').hidden=!empty;
    el('adjustments').hidden=el('background-tools').hidden=empty;
    el('restore').disabled=state.originals[i]===state.photos[i];
    el('pose-tools').hidden=count<2;
    el('demo-poses').disabled=complete();
    camera.update();editor.sync();change();
}
function bindValue(input,set){
    let active=false;
    input.oninput=()=>{
        if(!active)checkpoint();
        active=true;set(input.value);change();
    };
    input.onchange=input.onblur=()=>active=false;
}
function sync(){
    const {frame}=state;
    library.sync();
    el('personal').replaceChildren();
    for(const [key,value] of Object.entries(frame.fields||{})){
        const label=document.createElement('label'), input=document.createElement('input');
        input.maxLength=80;input.value=state.fields[frame.id]?.[key]??value;
        bindValue(input,v=>{state.fields[frame.id]??={};state.fields[frame.id][key]=v});
        label.append(key,input);el('personal').append(label);
    }
    el('logo-field').hidden=el('fan').hidden=!frame.card;
    el('frame-caption').value=state.caption;
    el('effect').value=state.effect;
    el('intensity').value=state.intensity*100;
    el('photobooth').style.setProperty('--accent',settings.color||frame.accent);
    stage.sync();syncSlot();
}
bindValue(el('frame-caption'),v=>state.caption=v);
bindValue(el('intensity'),v=>{state.intensity=v/100;library.remember()});
el('effect').onchange=e=>{checkpoint();state.effect=e.target.value;library.remember();change()};
el('team-logo').onchange=async e=>{
    const file=e.target.files[0];e.target.value='';if(!file)return;
    try{const image=await decodePhoto(file);checkpoint();state.logo=image;change()}
    catch(error){fail(error.message)}
};
el('pose-count').onchange=e=>choose(state.frame,+e.target.value);
el('demo-poses').onclick=()=>{
    camera.stopCamera();clearError();checkpoint();
    for(let i=0;i<state.count;i++)if(!state.photos[i])state.originals[i]=state.photos[i]=sample(i);
    syncSlot();closeSheet();report('Pose demo aktif. Ganti lewat kamera atau galeri.');
};
el('earlier').onclick=()=>reorder(state.activeSlot,state.activeSlot-1);
el('later').onclick=()=>reorder(state.activeSlot,state.activeSlot+1);
el('remove-photo').onclick=()=>{
    const i=state.activeSlot;camera.stopCamera();checkpoint();
    state.originals[i]=state.photos[i]=null;state.edits[i]=neutral();syncSlot();report('Pose dihapus.');
};
el('duplicate').onclick=()=>{
    const i=state.activeSlot,j=state.photos.slice(0,state.count).findIndex(p=>!p);
    if(j<0||!state.photos[i])return;
    checkpoint();
    state.photos[j]=state.photos[i];state.originals[j]=state.originals[i];
    state.edits[j]={...state.edits[i]};selectSlot(j);
};
for(const button of all('[data-tab]'))button.addEventListener('click',()=>{
    if(button.dataset.tab!=='photos')camera.stopCamera();
    if(button.dataset.tab!=='motion')motion.pause();
});
document.addEventListener('visibilitychange',()=>{
    if(document.hidden){camera.dispose();motion.pause();delivery.invalidate()}
});
window.addEventListener('pagehide',e=>{
    camera.dispose();delivery.dispose();stage.dispose();background.dispose();
    if(!e.persisted){editor.dispose();motion.dispose()}
});
window.addEventListener('pageshow',()=>stage.change());
sync();report('Ilustrasi contoh · Tambahkan fotomu untuk mulai.');
