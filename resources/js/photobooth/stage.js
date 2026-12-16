import {all,el,settings,canvas,report,fail,clearError,closeSheet} from './ui.js';
import {render,sample} from './templates/index.js';

export function setupStage(state,{editor,getPhotos,chooseCard,capture,invalidate}){
    const front=el('strip-preview'), back=canvas(), space=el('world'), art=el('artboard');
    const {eventTitle:title,eventMeta:meta}=el('photobooth').dataset;
    const reduce=matchMedia('(prefers-reduced-motion: reduce)');
    const lite=(navigator.deviceMemory||8)<=4||(navigator.hardwareConcurrency||8)<=4;
    const logos={}, scenes=el('scene');
    let world, mode='flat', pointer=0, pending=0, last=0, t=0, raf, timeline, dirty=true, epoch=performance.now(), painted=-1;
    for(const key of ['logo','sponsor','background']){
        if(!settings[key])continue;
        const img=new Image();
        img.onload=()=>{logos[key]=img;change()};
        img.onerror=()=>fail('Gambar event tidak tersedia.');
        img.src=settings[key];
    }
    function brand(dest){
        const ctx=dest.getContext('2d'), w=dest.width,h=dest.height;
        ctx.save();
        if(logos.background){
            ctx.globalAlpha=.16;ctx.drawImage(logos.background,0,0,w,h);ctx.globalAlpha=1;
        }
        if(settings.color){
            ctx.strokeStyle=settings.color;
            ctx.lineWidth=Math.min(w,h)*.018;ctx.strokeRect(0,0,w,h);
        }
        for(const key of ['logo','sponsor']){
            const img=logos[key];if(!img)continue;
            const position=key==='sponsor'?settings.placement:settings.placement==='top-left'?'top-right':'top-left';
            const scale=Math.min(w*.18/img.width,h*.08/img.height);
            const width=img.width*scale,height=img.height*scale;
            const x=position.endsWith('right')?w-width-w*.035:w*.035;
            const y=position.startsWith('top')?h*.03:h-height-h*.092;
            ctx.fillStyle='#fff';ctx.fillRect(x-6,y-6,width+12,height+12);
            ctx.drawImage(img,x,y,width,height);
        }
        ctx.restore();
    }
    function draw(time,orbit=false){
        const {frame,count,edits,caption,fields,logo,effect,intensity,compare}=state;
        const options={frame,count,photos:getPhotos(),edits,caption,title,meta,fields:fields[frame.id],logo,effect,intensity,time,pointer,compare};
        if(dirty || (mode!=='diorama' && (!world || orbit || Math.abs(time-painted)>=1/(lite?8:16)))){
            render(front,options);
            const ctx=front.getContext('2d');
            ctx.save();
            // Keep the non-official fan label outside the editable area.
            if(frame.card){
                ctx.beginPath();ctx.rect(0,0,front.width,front.height-45);ctx.clip();
            }
            editor.draw(front);brand(front);
            ctx.restore();
            painted=time;
        }
        if(mode==='card'&&dirty){render(back,{...options,back:true});brand(back)}
        if(world){
            if(mode==='diorama'&&dirty)world.updatePhoto(options.photos[0]||sample(0));
            world.draw(time,{pointer,orbit,countdown:el('countdown').hidden?'':el('countdown').textContent,reducedMotion:reduce.matches&&!orbit});
        }
        dirty=false;
        return world?space:front;
    }
    function tick(now){
        raf=0;
        if(timeline||document.hidden||el('export').open||el('preview-dialog').open)return;
        const effect=state.effect==='Auto'?state.frame.effect:state.effect;
        const moving=world||((effect!=='Off'&&state.intensity>0)||['music-player','breaking-news','friendship-report','memory-receipt'].includes(state.frame.id));
        if(!dirty&&(!moving||reduce.matches))return;
        const interval=world?(lite?50:1000/60):(lite?80:1000/30);
        if(dirty||now-last>=interval-1){
            t=reduce.matches?1.25:(now-epoch)/1000;
            draw(t);last=now;
        }
        if(moving&&!reduce.matches)request();
    }
    function request(){if(!raf)raf=requestAnimationFrame(tick)}
    function change(){dirty=true;request()}
    function display(){
        front.hidden=!!world||!!timeline;
        space.hidden=!world||!!timeline;
        el('timeline').hidden=!timeline;
        el('print').hidden=mode!=='machine';
        el('flip').hidden=mode!=='card';
        scenes.hidden=mode!=='diorama';
        art.dataset.mode=mode;
        all('[data-mode]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.mode===mode));
        change();
    }
    function reset(){
        pending++;
        world?.dispose();world=null;
        mode='flat';display();
    }
    function fallback(){
        reset();
        fail('WebGL 2 tidak tersedia. Kamu tetap bisa memakai studio ringan.');
    }
    async function switchMode(next){
        invalidate();clearError();closeSheet();reset();
        if(next==='flat')return;
        if(next==='card'&&!state.frame.card&&!chooseCard())return fail('Tidak ada kartu di koleksi event ini.');
        const token=++pending;
        report('Menyiapkan tampilan 3D…');
        try{
            const {createWorld,scenes:names}=await import('./three/index.js');
            if(token!==pending)return;
            if(!scenes.length)scenes.replaceChildren(...names.map(name=>new Option(name,name)));
            space.width=lite?640:960;space.height=lite?720:1080;
            mode=next;dirty=true;draw(0);
            world=createWorld(space,{mode,scene:scenes.value,front,back,photo:getPhotos()[0]||sample(0),
                onCapture:capture,onError:fallback});
            epoch=performance.now();
            display();draw(0);
            report(mode==='machine'?'Putar mesin, tekan rana atau cetak lalu tarik kertas.':mode==='diorama'?'Pose pertama di ruang 3D. Potong latar di Edit untuk siluet.':'Geser kartu untuk memutar. Ketuk Balik untuk melihat sisi lain.');
        }catch{if(token===pending)fallback()}
    }
    for(const b of all('[data-mode]'))b.onclick=()=>switchMode(b.dataset.mode);
    scenes.onchange=()=>switchMode('diorama');
    el('print').onclick=()=>{world?.print();change()};
    el('flip').onclick=()=>{world?.flip();change()};
    el('fullscreen-preview').onclick=()=>{
        const source=timeline||getDesign(), dest=el('fullscreen-canvas');
        dest.width=source.width;dest.height=source.height;
        dest.getContext('2d').drawImage(source,0,0);
        el('preview-dialog').showModal();
    };
    for(const id of ['export','preview-dialog'])el(id).addEventListener('close',change);
    art.addEventListener('pointermove',e=>{
        if(reduce.matches)return;
        const rect=art.getBoundingClientRect();
        pointer=Math.max(-1,Math.min(1,2*(e.clientX-rect.left)/rect.width-1));request();
    });
    for(const event of ['pointerup','pointermove','wheel'])space.addEventListener(event,()=>{if(reduce.matches)change()});
    reduce.addEventListener('change',change);
    const tilt=el('tilt');
    tilt.hidden=!window.DeviceOrientationEvent || !matchMedia('(pointer:coarse)').matches;
    function orient(e){
        if(document.hidden || reduce.matches || e.gamma==null)return;
        pointer=Math.max(-1,Math.min(1,e.gamma/35));
        request();
    }
    function stopTilt(){
        window.removeEventListener('deviceorientation',orient);
        tilt.checked=false;pointer=0;
    }
    tilt.onchange=async()=>{
        if(!tilt.checked)return stopTilt();
        try{
            if(DeviceOrientationEvent.requestPermission && await DeviceOrientationEvent.requestPermission()!=='granted')throw Error();
            if(tilt.checked)window.addEventListener('deviceorientation',orient);
        }catch{stopTilt();fail('Sensor tidak tersedia. Geser dengan jari untuk memutar.')}
    };
    document.addEventListener('visibilitychange',change);
    function getDesign(time,orbit=false){
        if(time===undefined&&!dirty)return world?space:front;
        return draw(time??t,orbit);
    }
    return {getDesign,change,reset,
        sync(){if(mode==='card'&&!state.frame.card)reset();else change()},
        shutter(){
            world?.flash();world?.print();
            if(!reduce.matches)el('live').animate([{filter:'brightness(4)'},{filter:'brightness(1)'}],250);
        },
        setTimeline(c){timeline=c;el('timeline').replaceChildren(...(c?[c]:[]));display()},
        dispose(){stopTilt();reset();cancelAnimationFrame(raf);raf=0}
    };
}
