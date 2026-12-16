export const adjustments={
    zoom:[1,4,.01,'Perbesar'],x:[-1,1,.01,'Geser horizontal'],y:[-1,1,.01,'Geser vertikal'],
    brightness:[-75,75,1,'Kecerahan'],contrast:[-100,100,1,'Kontras'],saturation:[-100,100,1,'Saturasi'],
    exposure:[-2,2,.05,'Pencahayaan (EV)'],temperature:[-100,100,1,'Suhu warna'],tint:[-100,100,1,'Rona hijau / magenta'],
    sharpness:[0,100,1,'Ketajaman'],blur:[0,16,.5,'Buram'],grain:[0,100,1,'Butiran film'],
    vignette:[0,100,1,'Vinyet'],fade:[0,100,1,'Pudar'],
};
export const defaults={...Object.fromEntries(Object.keys(adjustments).map(key=>[key,0])),zoom:1,
    look:'original',angle:0,flipX:false,flipY:false,ratio:0};

function pixels(ctx,edit){
    const {width,height}=ctx.canvas;
    const {sharpness,temperature,tint,grain,fade,brightness,contrast,saturation,exposure}=edit;
    const image=ctx.getImageData(0,0,width,height),data=image.data;
    const original=sharpness?data.slice():null,stride=width*4;
    const gain=(2**exposure)*(1+contrast/100)*(1-fade/170);
    const lift=brightness*1.28-contrast*1.28+fade*.83;
    const r=temperature*.49+tint*.17,g=tint*-.417,b=temperature*-.49+tint*.17;
    let seed=913;
    for(let i=0;i<data.length;i+=4){
        if(!data[i+3])continue;
        if(sharpness&&i>=stride&&i<data.length-stride&&i%stride&&(i+4)%stride){
            for(let c=i;c<i+3;c++)data[c]+=sharpness/200*(4*original[c]-original[c+4]-original[c-4]-original[c+stride]-original[c-stride]);
        }
        // Deterministic grain stays in place when the same pose is rendered in a reel.
        const noise=grain?(((seed=Math.imul(1664525,seed)+1013904223|0)>>>24)-128)*grain/240:0;
        const y=data[i]*.213+data[i+1]*.715+data[i+2]*.072;
        const offset=lift+noise-gain*y*saturation/100,factor=gain*(1+saturation/100);
        data[i]=data[i]*factor+offset+r;
        data[i+1]=data[i+1]*factor+offset+g;
        data[i+2]=data[i+2]*factor+offset+b;
    }
    ctx.putImageData(image,0,0);
}

function render(source,edit){
    const canvas=document.createElement('canvas');
    const w=source.width,h=source.height,rotate=edit.angle%180;
    const rw=rotate?h:w,rh=rotate?w:h,ratio=+edit.ratio||rw/rh;
    canvas.width=Math.max(1,Math.round(Math.min(rw,rh*ratio)));
    canvas.height=Math.max(1,Math.round(Math.min(rh,rw/ratio)));
    const ctx=canvas.getContext('2d',{willReadFrequently:!!edit.sharpness});
    ctx.save();
    const look=window.ActStationBoothFrames.looks[edit.look]?.filter;
    const filters=[look!=='none'&&look,edit.blur&&'blur('+edit.blur+'px)'].filter(Boolean);
    if(filters.length)ctx.filter=filters.join(' ');
    ctx.translate(canvas.width/2,canvas.height/2);
    ctx.scale(edit.flipX?-1:1,edit.flipY?-1:1);
    ctx.rotate(edit.angle*Math.PI/180);
    ctx.drawImage(source,-w/2,-h/2);
    ctx.restore();
    if(Object.keys(adjustments).some(k=>!['zoom','x','y','vignette','blur'].includes(k)&&edit[k]))pixels(ctx,edit);
    if(edit.vignette){
        ctx.save();
        ctx.scale(canvas.width,canvas.height);
        ctx.globalCompositeOperation='source-atop';
        const tone=ctx.createRadialGradient(.5,.5,.19,.5,.5,.714);
        tone.addColorStop(0,'transparent');
        tone.addColorStop(1,'rgba(0,0,12,'+edit.vignette/100+')');
        ctx.fillStyle=tone;ctx.fillRect(0,0,1,1);ctx.restore();
    }
    return canvas;
}

export function adjustmentsCache(){
    let cache=new WeakMap();
    const keys=Object.keys(defaults).filter(k=>!['x','y','zoom'].includes(k));
    function adjust(source,edit={}){
        if(!source||!keys.some(k=>edit[k]!=null&&edit[k]!==defaults[k]))return source;
        const options={...defaults,...edit};
        const key=keys.map(k=>options[k]).join('|');
        const bucket=cache.get(source)??new Map();
        if(bucket.has(key))return bucket.get(key);
        const canvas=render(source,options);
        bucket.set(key,canvas);
        if(bucket.size>2)bucket.delete(bucket.keys().next().value);
        cache.set(source,bucket);
        return canvas;
    }
    return {adjust,clear(){cache=new WeakMap()}};
}
