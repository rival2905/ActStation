import {el,all,canvas,settings,preferences,report,closeSheet} from './ui.js';
import {frames,render,effects} from './templates/index.js';

const picks=['magazine-cover','memory-dump','player-legendary','kiss-club','seoul-four','music-player','pocket-prints','prism','dot-com','starter-pack','breaking-news','court-lime'];
const rank=f=>picks.includes(f.id)?picks.indexOf(f.id):f.collection==='studio'?20:30;
export const catalog=frames.filter(f=>!settings.templates?.length||settings.templates.includes(f.id)).sort((a,b)=>rank(a)-rank(b));
const saved=preferences('style');
export function initial(){
    const params=new URL(location.href).searchParams;
    const find=id=>catalog.find(f=>f.id===id);
    const frame=find(params.get('template'))||(!settings.preview && !el('photobooth').dataset.publicBooth && find(saved?.id))||find(settings.template)||catalog[0];
    return {frame,count:frame.layouts.includes(+params.get('poses'))?+params.get('poses'):frame.layouts[0],
        intensity:saved?.intensity??.65,effect:effects.includes(saved?.effect)?saved.effect:'Auto'};
}
export function setupLibrary(state,choose){
    const load=key=>[preferences(key)].flat().filter(id=>catalog.some(f=>f.id===id));
    const likes=new Set(load('likes'));
    let recent=load('recent'), shelf='all', filtered=[];
    const buttons=new Map(), category=el('frame-category'), ratio=el('ratio-filter'), poses=el('pose-filter');
    function options(select,label,values){
        select.replaceChildren(new Option(label,''), ...[...new Set(values)].sort().map(v=>new Option(v,v)));
    }
    options(category,'Semua kategori',catalog.map(f=>f.category));
    options(ratio,'Semua rasio',catalog.map(f=>f.ratio));
    options(poses,'Semua pose',catalog.flatMap(f=>f.layouts));
    el('effect').replaceChildren(...effects.map(v=>new Option(v,v)));
    el('save-style').checked=!!saved;
    function remember(){
        const {frame,effect,intensity}=state;
        preferences('style',el('save-style').checked?{id:frame.id,effect,intensity}:null);
    }
    el('save-style').onchange=remember;
    function filter(){
        const q=el('frame-search').value.trim().toLowerCase();
        filtered=catalog.filter(f=>{
            const visible=(!category.value||category.value===f.category)&&(!ratio.value||ratio.value===f.ratio)
                &&(!poses.value||f.layouts.includes(+poses.value))
                &&(f.name+' '+f.category+' '+f.id+(f.card?' player card':'')).toLowerCase().includes(q)
                &&(shelf==='all'||(shelf==='picks'&&picks.includes(f.id))||(shelf==='likes'&&likes.has(f.id))||(shelf==='recent'&&recent.includes(f.id)));
            const b=buttons.get(f.id);
            b.hidden=!visible;
            b.style.order=shelf==='recent'?recent.indexOf(f.id):0;
            return visible;
        });
        el('frame-empty').hidden=filtered.length>0;
        el('total').textContent=filtered.length;
        el('random').disabled=filtered.length<1;
    }
    const observer=new IntersectionObserver(entries=>{
        for(const {target,isIntersecting} of entries){
            if(!isIntersecting)continue;
            const f=catalog.find(item=>item.id===target.dataset.frame);
            render(target.querySelector('canvas'),{frame:f,count:f.layouts[0],thumbnail:true,title:f.name});
            observer.unobserve(target);
        }
    },{rootMargin:'160px'});
    for(const f of catalog){
        const b=document.createElement('button'),thumb=canvas();
        b.dataset.frame=f.id;
        b.className='frame-option';
        const wrap=document.createElement('span');
        wrap.style.backgroundColor=f.background;
        wrap.append(thumb);
        const name=document.createElement('strong'), info=document.createElement('small');
        name.textContent=f.name;
        info.textContent=f.layouts.join('/')+' pose · '+f.ratio;
        if(f.collection==='studio')wrap.dataset.badge='Baru';
        b.append(wrap,name,info);
        b.onclick=()=>{choose(f,+poses.value);closeSheet()};
        el('frame-grid').append(b);buttons.set(f.id,b);observer.observe(b);
    }
    el('toggle-filters').onclick=()=>{
        const open=el('filters').hidden;
        el('filters').hidden=!open;el('toggle-filters').setAttribute('aria-expanded',open);
    };
    for(const input of [el('frame-search'),category,ratio,poses])input.oninput=filter;
    all('[data-shelf]').forEach(b=>b.onclick=()=>{
        shelf=b.dataset.shelf;
        all('[data-shelf]').forEach(btn=>btn.setAttribute('aria-pressed',btn===b));
        filter();
    });
    el('random').onclick=()=>{
        const pool=filtered.length>1?filtered.filter(f=>f!==state.frame):filtered;
        choose(pool[Math.floor(Math.random()*pool.length)],+poses.value);
    };
    el('favorite').onclick=()=>{
        const id=state.frame.id;
        if(likes.has(id))likes.delete(id);else likes.add(id);
        preferences('likes',[...likes]);
        el('favorite').setAttribute('aria-pressed',likes.has(id));
        report(likes.has(id)?'Ditambahkan ke favorit.':'Dihapus dari favorit.');
        filter();
    };
    function sync(){
        const {frame,count}=state;
        recent=[frame.id,...recent.filter(id=>id!==frame.id)].slice(0,12);
        preferences('recent',recent);
        remember();
        el('favorite').setAttribute('aria-pressed',likes.has(frame.id));
        for(const [id,b] of buttons)b.setAttribute('aria-pressed',id===frame.id);
        el('frame-name').textContent=frame.name;
        el('size').textContent=frame.ratio;
        el('pose-count').replaceChildren(...frame.layouts.map(n=>new Option(n+' pose',n)));
        el('pose-count').value=count;
        el('pose-count').disabled=frame.layouts.length===1;
        el('pose-count').parentElement.hidden=frame.layouts.length===1;
        const url=new URL(location.href);
        url.searchParams.set('template',frame.id); url.searchParams.set('poses',count);
        history.replaceState(history.state,'',url);
        filter();
    }
    return {sync,remember};
}
