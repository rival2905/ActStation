import {burst, mix, mono, paper} from './paint.js';

export const effects = [
    'Auto', 'Off', 'Holographic rainbow', 'Chrome reflection', 'Foil gold', 'Foil silver',
    'Glitter', 'Confetti', 'Light leak', 'Film grain', 'Dust particles', 'VHS', 'Camera timestamp',
    'Neon glow', 'Paper texture', 'Torn paper', 'Emboss', 'Liquid distortion', 'Glass reflection',
    'Animated gradient', 'Moving shine', 'Lens flare', 'Soft bloom',
];

const rainbow = ['#ff69c9','#ffca55','#97fd6c','#62e9ef','#a979fc','#ff69c9'];
const silver = ['#2b4158','#fff','#80a0bd','#435269','#fff','#aecbea'];
const gold = ['#d2822c','#ffd65a','#ac5e19','#fff9b8','#916118','#ffdc70'];
const random = n => Math.abs(Math.sin(n*229.231+76)*681.2539)%1;
const textures = new Map();
function texture(paper) {
    if(textures.has(paper)) return textures.get(paper);
    const tile=document.createElement('canvas');
    tile.width=tile.height=256;
    const c=tile.getContext('2d');
    const image=c.createImageData(256,256);
    for(let i=0;i<image.data.length;i+=4){
        const value=Math.floor(random(i)*256);
        image.data[i]=image.data[i+1]=image.data[i+2]=value;
        image.data[i+3]=255;
    }
    c.putImageData(image,0,0);
    if(paper) {
        c.fillStyle='#6c321440';
        for(let i=0;i<420;i++) c.fillRect(256*random(i),256*random(i+92),random(i+27)*16,1);
    }
    textures.set(paper,tile);
    return tile;
}

function ripples(canvas,c,time,intensity) {
    // Work in backing pixels to avoid copying a full-resolution scratch buffer.
    c.setTransform(1,0,0,1,0,0);
    const {width:w,height:h}=canvas;
    const step=Math.ceil(h/72);
    for(let y=0;y<h;y+=step) {
        const shift=Math.sin(time*2+y/h*19)*w*.021*intensity;
        c.drawImage(canvas,0,y,w,step,shift,y,w,step);
    }
}

export function composite(canvas, p, effect, intensity) {
    if(effect==='Off'||!intensity) return;
    const {c,w,h,a,t,options,box,circle,line,text}=p;
    const x=w*(.5+.46*Math.sin(t*1.17+(options.pointer||0)*2.9));
    const y=h*(.5+.47*Math.cos(t*.78));
    const fill=(color,alpha,mode='source-over')=>{
        c.globalCompositeOperation=mode; c.globalAlpha=intensity*alpha;
        box(0,0,w,h,color);
    };
    const halo=(cx,cy,r,color)=>{
        const grad=c.createRadialGradient(cx,cy,0,cx,cy,r);
        grad.addColorStop(0,color); grad.addColorStop(1,'#ffffff00');
        fill(grad,.86,'screen');
    };
    const shine=()=>{
        const fade=['#ffffff00','#ffffff22','#fff','#ffffff22','#ffffff00'];
        fill(mix(c,fade,x-w*.46,h*.44,x+w*.46,h*.58),.49,'screen');
    };
    c.save(); c.globalAlpha=intensity;
    switch(effect) {
    case 'Holographic rainbow':
        fill(mix(c,rainbow,x-w*.72,0,x+w*.63,h*.49),.56,'overlay');
        fill(mix(c,rainbow,x+w*.69,0,x-w*.87,h),.19,'screen');
        shine();
        for(let i=0;i<35;i++) burst(c,random(i)*w,random(i+38)*h,14*(1+Math.sin(t*3+i)),paper);
        break;
    case 'Chrome reflection': case 'Foil silver': case 'Foil gold': {
        const palette=effect==='Foil gold'?gold:silver;
        const chrome=effect==='Chrome reflection';
        const gradient=mix(c,palette,chrome?0:x-w*.72,y-h*.35,chrome?w*.1:x+w*.72,y+h*.36);
        fill(gradient,.64,'overlay');
        if (!chrome) {
            c.globalCompositeOperation='source-over'; c.strokeStyle=gradient;
            c.lineWidth=24; c.strokeRect(16,16,w-32,h-32);
        }
        shine(); break;
    }
    case 'Dust particles': case 'Confetti': case 'Glitter':
        for(let i=0;i<95;i++) {
            const u=random(i)*w+Math.sin(i+t)*35;
            const v=h*((random(i+1)+t*(.06+.1*random(i+5)))%1);
            const r=random(i+8)*12;
            if(effect==='Confetti') line([u,v,u+Math.sin(t*4+i)*r*2,v+Math.cos(t*2+i)*12],rainbow[i%5],7);
            if(effect==='Dust particles') circle(u,v,r*.45,'#fff4cfaa');
            if(effect==='Glitter') burst(c,u,v,(13+r)*(.55+.45*Math.sin(i+t*4)),paper);
        }
        break;
    case 'Light leak': halo(w*.06,h*(.23+y/h*.65),w*.61,'#ff5723'); halo(w,y,w*.45,'#ffc371'); break;
    case 'Paper texture': case 'Film grain': {
        const fibrous=effect==='Paper texture';
        const dx=Math.floor(t*14)*137%256;
        c.translate(-dx,0);
        c.fillStyle=c.createPattern(texture(fibrous),'repeat');
        c.globalAlpha=intensity*(fibrous?.26:.21);
        c.globalCompositeOperation='soft-light';
        c.fillRect(0,0,w+256,h);
        c.globalAlpha=intensity*.09; c.globalCompositeOperation='source-over'; c.fillRect(0,0,w+256,h);
        break;
    }
    case 'VHS':
        for(let i=0;i<h;i+=6) box(0,i,w,2,'#16102655');
        box(0,t*190%h,w,55,'#ffffff25');
        for(let i=0;i<76;i++) box(random(i)*w,random(i+4+Math.floor(t*17))*h,31,3,'#ffffff5d');
        break;
    case 'Camera timestamp': {
        const date=options.timestamp || new Date();
        const stamp=date.toLocaleDateString('id-ID')+'   '+date.toLocaleTimeString('id-ID');
        text('REC   '+stamp,w-50,h-118,33,'#ff9d43',w*.6,mono,700,'right');
        if(Math.cos(t*4)>0) circle(w*.083,h*.09,19,'#f03821');
        break;
    }
    case 'Neon glow':
        c.shadowColor=a; c.shadowBlur=42*c.getTransform().a;
        c.lineWidth=8+4*Math.sin(t*2); c.strokeStyle=paper;
        for(let i=0;i<3;i++) c.strokeRect(29,29,w-58,h-58);
        halo(x,h,w*.36,a); break;
    case 'Torn paper':
        for(const side of [0,w]){
            c.beginPath(); c.moveTo(side,0);
            for(let i=0;i<=65;i++) c.lineTo(side+(side?-1:1)*(13+random(i+side)*38),h*i/65);
            c.lineTo(side,h); c.fillStyle=paper; c.fill();
        }
        halo(x,0,w*.35,'#fff4de88'); break;
    case 'Emboss':
        c.globalAlpha=.33*intensity; c.globalCompositeOperation='difference';
        c.drawImage(canvas,5+Math.sin(t)*4,5,w,h);
        c.globalCompositeOperation='screen';
        c.drawImage(canvas,-4,-3,w,h);
        break;
    case 'Liquid distortion': ripples(canvas,c,t,intensity); break;
    case 'Glass reflection':
        line([x-w*.42,h,x+w*.45,0],'#ffffff28',w*.21);
        line([x-w*.63,h,x+w*.24,0],'#ffffff36',w*.043); shine(); break;
    case 'Animated gradient':
        fill(mix(c,rainbow,x-w*.76,y,x+w*.73,h-y),.33,'screen'); break;
    case 'Moving shine': shine(); break;
    case 'Lens flare':
        halo(x,h*.19,w*.22,paper);
        line([0,h*.19,w,h*.19],'#fff8dc5e',8);
        for(let i=1;i<=6;i++) circle(x+(w/2-x)*.28*i,(.19+.082*i)*h,11+i*10,rainbow[i%5]+'3f');
        break;
    case 'Soft bloom':
        c.globalCompositeOperation='screen'; c.globalAlpha=intensity*(.28+.07*Math.sin(t));
        c.filter='blur('+Math.floor(c.getTransform().a*27)+'px)';
        c.drawImage(canvas,0,0,w,h);
        break;
    }
    c.restore();
}
