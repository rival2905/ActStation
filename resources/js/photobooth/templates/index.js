import {cards} from './cards.js';
import {stories} from './stories.js';
import {lifestyle,slots} from './lifestyle.js';
import {paint,mono} from './paint.js';
import {composite} from './effects.js';
import {sample} from './sample.js';
export {sample};
export {effects} from './effects.js';

const legacy=window.ActStationBoothFrames;
const sizes={
    '2:5':[720,1800], '4:5':[1080,1350], '1:1':[1080,1080],
    '16:9':[1920,1080], '9:16':[1080,1920],
};

function metadata(frame) {
    const [width,height]=sizes[frame.ratio];
    return {...frame,width,height,thumbnail:frame.id,exports:['png','story','gif','video']};
}

export const frames=[
    ...legacy.frames.map(f=>metadata({...f,ratio:'2:5',fields:{},effect:'Off'})),
    ...[...stories,...cards,...lifestyle].map(f=>{
        const [background,accent,ink]=f.palette;
        return metadata({ratio:'4:5',layouts:[f.slots?.length],pattern:f.id,...f,
            background,accent,ink,collection:'studio'});
    }),
];

export function boxes(frame, count) {
    const n=frame.layouts.includes(count)?count:frame.layouts[0];
    const coords=frame.collection==='studio'
        ? frame.slots || slots(frame,n)
        : legacy.photoBoxes(n,frame.composition);
    return coords.map(([x,y,w,h,angle=0])=>({x,y,w,h,angle}));
}

function footer({f,options,w,h,text,box,b,k}) {
    const height=h===1350?83:Math.min(90,h*.066);
    const msg=options.caption || options.title || '';
    box(0,h-height,w,height,b);
    if (f.card) {
        text('ACTSTATION    /    FAN ART • BUKAN PENGHARGAAN RESMI',w/2,h-26,23,k,w-68,mono);
        text(options.caption||'',w/2,h-60,26,k,w-70,mono);
    } else {
        text(msg,36,h-height*.5,26,k,w-284,mono,600,'left');
        text('ACTSTATION',w-35,h-height*.5,24,k,188,mono,900,'right');
    }
}

export function render(canvas, options={}) {
    const frame=options.frame || frames[0];
    const width=options.thumbnail?160:frame.width;
    const height=Math.round(width*frame.height/frame.width);
    if(canvas.width!==width) canvas.width=width;
    if(canvas.height!==height) canvas.height=height;
    const c=canvas.getContext('2d');
    const bounds=boxes(frame,options.count);
    const effect=options.effect && options.effect!=='Auto'?options.effect:frame.effect;
    const intensity=Math.max(0,Math.min(1,options.intensity??.68));
    const p=paint(c,{...options,frame},bounds);
    c.save();
    try {
        c.setTransform(width/frame.width,0,0,height/frame.height,0,0);
        const studio=frame.collection==='studio';
        if(studio) {
            p.box(0,0,frame.width,frame.height,frame.background);
            frame.draw(p);
        } else {
            const photos=bounds.map((_,i)=>options.photos?.[i] || sample(i));
            legacy.render(canvas,{...options,photos,frameId:frame.id});
        }
        composite(canvas,p,effect,intensity);
        if(studio) footer(p);
    } finally {
        c.restore();
    }
    return canvas;
}
