import {adjustments,defaults,adjustmentsCache} from './photo.js';

const stickers={
    Kilau:'M50 2Q56 42 97 50Q56 57 50 98Q43 57 3 50Q43 42 50 2Z',
    Cinta:'M50 90L12 50C-12 18 28 -5 50 26C73 -5 112 18 88 50Z',
    Mahkota:'M8 25L30 44L50 11L70 44L92 25L82 78H18ZM20 83H80V90H20Z',
    Kilat:'M49 4H83L56 41H80L27 97L41 57H18Z',
    Juara:'M10 23H24V12H76V23H90Q90 52 71 53Q65 65 56 66V78H71V88H29V78H44V66Q35 65 29 53Q10 52 10 23ZM17 30Q17 42 26 45L24 30ZM83 30H76L74 45Q83 42 83 30Z',
    Bunga:'M50 21C66 -13 93 16 77 32C110 29 105 68 79 64C103 83 64 107 50 79C36 107 -3 83 21 64C-5 68 -10 29 23 32C7 16 34 -13 50 21ZM50 37A13 13 0 1 1 50 63A13 13 0 1 1 50 37Z',
    Pesawat:'M5 45L95 8L73 92L48 70L32 85V60L81 20L25 54Z',
    Nada:'M30 23L84 10V65C84 86 52 86 52 69Q52 54 75 57V30L39 40V76C39 96 6 98 6 80Q6 65 30 68Z',
};
const icons=Object.fromEntries(Object.entries(stickers).map(([k,d])=>[k,new Path2D(d)]));
const clamp=(x,a,b)=>Math.min(b,Math.max(a,x));
const rad=Math.PI/180;
const fonts=['Arial','Georgia','Impact','Courier New','cursive','system-ui'];
const ranges=fields=>Object.entries(fields).map(([k,[min,max,step,name]])=>
    `<label>${name}<output></output><input id="photo-${k}" type="range" data-key="${k}" min="${min}" max="${max}" step="${step}"></label>`).join('');
const select=(key,label,choices,id='')=>`<label>${label}<select data-key="${key}" ${id?'id="'+id+'"':''}>${Object.entries(choices).map(([v,t])=>'<option value="'+v+'">'+t+'</option>').join('')}</select></label>`;
const button=(key,label)=>`<button type="button" data-action="${key}">${label}</button>`;
const relative=(x,y,a)=>[x*Math.cos(a)+y*Math.sin(a),y*Math.cos(a)-x*Math.sin(a)];

function paintLayer(ctx,item){
    const {width:w,height:h}=ctx.canvas;
    const side=Math.min(w,h),size=side*item.size/100;
    ctx.save();
    ctx.translate(w*item.left,h*item.top);
    ctx.rotate(item.rotation*rad);
    ctx.globalAlpha=item.opacity/100;
    ctx.fillStyle=item.color;ctx.strokeStyle=item.outline;ctx.lineJoin='round';
    ctx.shadowColor='#0c0c2499';ctx.shadowBlur=side*item.shadow/100;
    let width=size,height=size;
    if(item.icon){
        ctx.scale(size/100,size/100);ctx.translate(-50,-50);
        ctx.lineWidth=item.stroke*2;
        if(item.stroke)ctx.stroke(icons[item.icon]);
        ctx.fill(icons[item.icon],'evenodd');
    }else{
        ctx.font='bold '+size+'px '+item.font+', sans-serif';
        ctx.textBaseline='middle';ctx.textAlign=item.align;
        ctx.lineWidth=item.stroke*size/32;
        if('letterSpacing' in ctx)ctx.letterSpacing=(item.spacing*size/100)+'px';
        width=ctx.measureText(item.text).width;
        const write=value=>{
            if(item.stroke)ctx.strokeText(value,0,0);
            ctx.fillText(value,0,0);
        };
        if(item.curve&&width){
            ctx.textAlign='center';
            const radius=width/(item.curve*rad);
            let x=item.align==='left'?0:(item.align==='right'?-width:-width/2);
            for(const glyph of item.text){
                const advance=ctx.measureText(glyph).width,angle=(x+advance/2)/radius;
                ctx.save();ctx.translate(Math.sin(angle)*radius,radius*(1-Math.cos(angle)));
                ctx.rotate(angle);write(glyph);ctx.restore();x+=advance;
            }
            height+=Math.abs(radius*(1-Math.cos(item.curve*rad/2)))*2;
        }else write(item.text);
    }
    ctx.restore();
    return {width,height};
}

export function setupEditor(photoContainer,layersContainer,preview,api){
    const {state,checkpoint,change}=api;
    const controller=new AbortController(),cache=adjustmentsCache();
    const on=(node,event,fn)=>node.addEventListener(event,fn,{signal:controller.signal});
    const lookOptions=Object.fromEntries(Object.entries(window.ActStationBoothFrames.looks).map(([id,o])=>[id,o.name]));
    photoContainer.innerHTML=select('look','Nuansa foto',lookOptions,'look-filter')
        +select('ratio','Potong tengah',{0:'Asli',1:'1:1',0.75:'3:4',1.5:'3:2',0.5625:'9:16',1.777778:'16:9'})
        +button('turn','Putar 90°')+button('flipX','Cermin')+button('flipY','Balik vertikal')
        +ranges(Object.fromEntries(Object.entries(adjustments).slice(0,3)))
        +'<details><summary>Cahaya, warna & tekstur</summary>'+ranges(Object.fromEntries(Object.entries(adjustments).slice(3)))+'</details>'
        +button('reset','Atur ulang pose');
    layersContainer.innerHTML=button('text','+ Teks')
        +'<div class="sticker-tray">'+Object.entries(stickers).map(([name,path])=>button(name,`<svg width="30" height="30" viewBox="0 0 100 100" aria-label="${name}"><title>${name}</title><path d="${path}" fill-rule="evenodd" fill="currentColor"/></svg>`)).join('')+'</div>'
        +'<small>Geser langsung di pratinjau. Cubit untuk memperbesar.</small>'
        +'<div data-layer><label>Lapisan<select id="layer-choice"></select></label>'
        +'<div data-text><label>Teks<input id="layer-text" data-key="text" maxlength="64" type="text" autocomplete="off"></label>'
        +select('font','Huruf',Object.fromEntries(fonts.map(f=>[f,f])))+select('align','Perataan',{left:'Kiri',center:'Tengah',right:'Kanan'})
        +ranges({spacing:[-10,35,1,'Spasi huruf'],curve:[-160,160,1,'Lengkungan']})+'</div>'
        +'<label>Warna<input type="color" data-key="color"></label><label>Warna tepi<input type="color" data-key="outline"></label>'
        +ranges({size:[2,65,.1,'Ukuran'],rotation:[-180,180,1,'Rotasi'],opacity:[0,100,1,'Opasitas'],stroke:[0,12,.1,'Tepi'],shadow:[0,8,.1,'Bayangan'],left:[0,1,.001,'Posisi horizontal'],top:[0,1,.001,'Posisi vertikal']})
        +'<label><input type="checkbox" data-key="locked">Kunci posisi</label>'
        +button('up','Majukan')+button('down','Mundurkan')+button('copy','Duplikat')+button('delete','Hapus lapisan')+'</div>';
    const choice=layersContainer.querySelector('#layer-choice');
    const photoEdit=()=>state.edits[state.activeSlot];
    const layer=()=>state.layers[index];
    let index=0,grouped;
    function populate(node,values){
        for(const input of node.querySelectorAll('[data-key]')){
            const value=values[input.dataset.key];
            if(input.type==='checkbox')input.checked=value;
            else if(input.value!==String(value))input.value=value;
            if(input.type==='range')input.previousElementSibling.value=' '+input.value;
            input.disabled=node===photoContainer?!state.photos[state.activeSlot]:values.locked&&['left','top','rotation','size'].includes(input.dataset.key);
        }
    }
    function sync(){
        index=clamp(index,0,Math.max(0,state.layers.length-1));
        populate(photoContainer,{...defaults,...photoEdit()});
        for(const item of photoContainer.querySelectorAll('button'))item.disabled=!state.photos[state.activeSlot];
        choice.replaceChildren(...state.layers.map((l,i)=>new Option((i+1)+' · '+(l.icon||l.text||'Teks'),i)));
        choice.selectedIndex=index;
        layersContainer.querySelector('[data-layer]').hidden=!layer();
        for(const btn of layersContainer.querySelectorAll('button')){
            const action=btn.dataset.action;
            btn.disabled=action==='up'?index===state.layers.length-1:action==='down'?index===0:
                state.layers.length>=24&&(action==='copy'||action==='text'||Object.hasOwn(stickers,action));
        }
        if(layer()){
            layersContainer.querySelector('[data-text]').hidden=!!layer().icon;
            populate(layersContainer,layer());
        }
    }
    on(choice,'change',()=>{index=choice.selectedIndex;sync()});
    for(const node of [photoContainer,layersContainer]){
        on(node,'input',({target})=>{
            const key=target.dataset.key;
            if(!key)return;
            if(grouped!==target)checkpoint();
            grouped=target;
            const value=target.type==='checkbox'?target.checked:target.type==='range'||key==='ratio'?Number(target.value):target.value;
            (node===photoContainer?photoEdit():layer())[key]=value;
            if(target.type==='range')target.previousElementSibling.value=' '+target.value;
            if(key==='text')choice.options[index].textContent=(index+1)+' · '+value;
            if(key==='locked')sync();
            change();
        });
        for(const event of ['change','focusout','pointerup'])on(node,event,()=>{grouped=null});
    }
    on(photoContainer,'click',event=>{
        const action=event.target.closest('button')?.dataset.action;
        if(!action)return;
        checkpoint();
        const e=photoEdit();
        if(action==='reset')Object.assign(e,defaults);
        else if(action==='turn')e.angle=((e.angle||0)+90)%360;
        else e[action]=!e[action];
        sync();change();
    });
    on(layersContainer,'click',event=>{
        const action=event.target.closest('button')?.dataset.action;
        if(!action)return;
        checkpoint();
        const items=state.layers;
        if(action==='delete')items.splice(index,1);
        else if(action==='up'||action==='down'){
            const [item]=items.splice(index,1);
            index+=action==='up'?1:-1;items.splice(index,0,item);
        }else{
            const item=action==='copy'?{...layer(),left:layer().left>.85 ? .5 : layer().left+.05,locked:false}:{
                icon:action==='text'?null:action,text:'Momen kita',font:'Arial',align:'center',spacing:0,curve:0,
                color:action==='text'?'#ffffff':'#d1ff3f',outline:'#091226',stroke:2,shadow:1,opacity:100,
                left:.5,top:.5,size:action==='text'?8:24,rotation:0,locked:false};
            index=items.push(item)-1;
        }
        sync();change();
        if(action==='text')layersContainer.querySelector('#layer-text').select();
    });
    const bounds=new WeakMap();
    function draw(canvas){
        const ctx=canvas.getContext('2d');
        for(const item of state.layers)bounds.set(item,paintLayer(ctx,item));
    }
    const active=new Map();
    const guides=['vertical','horizontal'].map(()=>{
        const line=document.createElement('div');
        Object.assign(line.style,{position:'fixed',pointerEvents:'none',background:'#d1ff3f',zIndex:99});
        line.hidden=true;document.body.append(line);return line;
    });
    function point(e){
        const r=preview.getBoundingClientRect();
        return [(e.clientX-r.left)*preview.width/r.width,(e.clientY-r.top)*preview.height/r.height];
    }
    function snap(value,axis){
        const line=guides[axis],r=preview.getBoundingClientRect();
        line.hidden=Math.abs(value-.5)>.015;
        if(line.hidden)return clamp(value,0,1);
        Object.assign(line.style,{
            left:(r.left+(axis?0:r.width/2))+'px',top:(r.top+(axis?r.height/2:0))+'px',
            width:(axis?r.width:1)+'px',height:(axis?1:r.height)+'px',
        });
        return .5;
    }
    function pickLayer(x,y){
        return state.layers.findLastIndex(item=>{
            const area=bounds.get(item);
            if(!area||item.locked)return false;
            const [dx,dy]=relative(x-preview.width*item.left,y-preview.height*item.top,item.rotation*rad);
            const start=item.icon||item.align==='center'?-area.width/2:item.align==='right'?-area.width:0;
            return dx>=start-8&&dx<=start+area.width+8&&Math.abs(dy)<area.height/2+8;
        });
    }
    let target,started;
    function gesture(){
        const [[x,y],[u,v]=[x,y]]=active.values();
        return {x,y,span:Math.hypot(x-u,y-v),angle:Math.atan2(y-v,x-u)};
    }
    on(preview,'pointerdown',e=>{
        const [x,y]=point(e);
        preview.setPointerCapture(e.pointerId);
        active.set(e.pointerId,[x,y]);
        if(active.size>1)return;
        started=false;target=null;
        const hit=pickLayer(x,y);
        if(hit>=0){
            index=hit;target={item:layer(),left:layer().left,top:layer().top};sync();return;
        }
        if(state.frame.compare){target={compare:true};return}
        const boxes=api.boxes();
        const slot=boxes.findLastIndex(b=>{
            const [dx,dy]=relative(x-b.x-b.w/2,y-b.y-b.h/2,b.angle||0);
            return Math.abs(dx)<=b.w/2&&Math.abs(dy)<=b.h/2;
        });
        if(slot<0)return;
        if(slot!==state.activeSlot)api.selectSlot(slot);
        if(state.photos[slot])target={box:boxes[slot],edit:photoEdit(),image:cache.adjust(state.photos[slot],photoEdit())};
    });
    on(preview,'pointermove',e=>{
        if(!active.has(e.pointerId)||!target)return;
        const before=gesture();
        active.set(e.pointerId,point(e));
        const after=gesture();
        const dx=after.x-before.x,dy=after.y-before.y;
        const ratio=before.span&&after.span?after.span/before.span:1;
        if(!dx&&!dy&&ratio===1)return;
        if(!started){checkpoint();started=true}
        const {width:w,height:h}=preview,{item,box,edit,image}=target;
        if(item){
            if(active.size>1){
                item.size=clamp(item.size*ratio,2,65);
                item.rotation=((item.rotation+(after.angle-before.angle)/rad+540)%360)-180;
            }else{
                target.left=clamp(target.left+dx/w,0,1);item.left=snap(target.left,0);
                target.top=clamp(target.top+dy/h,0,1);item.top=snap(target.top,1);
            }
            populate(layersContainer,item);
        }else if(target.compare)state.compare=clamp(after.x/w,0,1);
        else{
            edit.zoom=clamp((edit.zoom||1)*ratio,1,4);
            const scale=Math.max(box.w/image.width,box.h/image.height)*edit.zoom;
            const [px,py]=relative(dx,dy,box.angle||0);
            const ow=image.width*scale-box.w,oh=image.height*scale-box.h;
            if(active.size===1){
                edit.x=ow>.5?clamp((edit.x||0)+2*px/ow,-1,1):0;
                edit.y=oh>.5?clamp((edit.y||0)+2*py/oh,-1,1):0;
            }
            populate(photoContainer,{...defaults,...edit});
        }
        change();
    });
    for(const event of ['pointerup','pointercancel','lostpointercapture'])on(preview,event,e=>{
        active.delete(e.pointerId);
        if(!active.size){target=null;guides.forEach(line=>line.hidden=true)}
    });
    sync();
    return {adjust:cache.adjust,sync,draw,dispose(){
        controller.abort();cache.clear();guides.forEach(line=>line.remove());
    }};
}
