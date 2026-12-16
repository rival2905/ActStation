import { sample } from './sample.js';

export const mono = 'Consolas, monospace';
export const serif = 'Georgia, serif';
export const display = 'Impact, "Arial Black", sans-serif';
export const script = '"Segoe Script", cursive';
export const paper = '#fffaf0', ink = '#141425';

export function mix(c, colors, x, y, x2, y2) {
    const gradient = c.createLinearGradient(x,y,x2,y2);
    colors.forEach((v,i) => gradient.addColorStop(i/(colors.length-1),v));
    return gradient;
}

export function burst(c,x,y,r,fill,points = 4,inner = .24) {
    c.beginPath();
    for (let i=0; i<points*2; i++) {
        const a = Math.PI*i/points;
        const d = i%2 ? inner*r : r;
        c.lineTo(x+d*Math.sin(a),y-d*Math.cos(a));
    }
    c.closePath(); c.fillStyle=fill; c.fill();
}

export function paint(c, options, boxes) {
    const {frame:f,photos = [], edits = [], time:t = 0, fields} = options;
    const {width:w, height:h, accent:a, background:b, ink:k} = f;
    const values = {...f.fields, ...fields};
    const text = (value,x,y,size,color=k,width=w-100,family='Arial, sans-serif',weight=900,align='center') => {
        c.save();
        c.fillStyle = color;
        c.textAlign = align; c.textBaseline = 'middle';
        c.font = weight+' '+size+'px '+family;
        c.fillText(String(value),x,y,width);
        c.restore();
    };
    const box = (x,y,width,height,color,r=0) => {
        c.fillStyle=color;
        if (r) { c.beginPath(); c.roundRect(x,y,width,height,r); c.fill(); }
        else c.fillRect(x,y,width,height);
    };
    const line = (coords,color,width=4) => {
        c.beginPath();
        for(let i=0;i<coords.length;i+=2) c.lineTo(coords[i],coords[i+1]);
        c.strokeStyle=color; c.lineWidth=width; c.stroke();
    };
    const spin = (x,y,angle,draw) => {
        c.save(); c.translate(x,y); c.rotate(angle); c.translate(-x,-y); draw(); c.restore();
    };
    const circle = (x,y,r,color) => {
        c.beginPath(); c.arc(x,y,r,0,Math.PI*2); c.fillStyle=color; c.fill();
    };
    const barcode = (x,y,width,height,color=k) => {
        for(let i=0;i<72;i+=2) box(x+width*i/72,y,width*(.3+Math.abs(Math.cos(i*3.21))*1.35)/72,height,color);
    };
    const photo = (i,stroke=0,color=paper,r=0) => {
        const {x,y,w:pw,h:ph,angle=0} = boxes[i];
        spin(x+pw/2,y+ph/2,angle,()=>{
            if(stroke) box(x-stroke,y-stroke,pw+2*stroke,ph+2*stroke,color,r+stroke);
            c.beginPath(); c.roundRect(x,y,pw,ph,r); c.clip();
            box(x,y,pw,ph,mix(c,[b,a],x,y,x+pw,y+ph));
            const source=photos[i] || sample(i);
            const edit=edits[i] || {};
            const scale=Math.max(pw/source.width,ph/source.height)*(edit.zoom || 1);
            const dw=source.width*scale, dh=source.height*scale;
            c.drawImage(source,x+(pw-dw)*(1-(edit.x||0))/2,y+(ph-dh)*(1-(edit.y||0))/2,dw,dh);
        });
    };
    const stars = (x,y,r,color=a) => burst(c,x,y,r,color);
    const ribbon = (label,x,y,width,height,color,fg,rotation=0,family=display) => {
        spin(x,y,rotation,()=>{
            box(x-width/2,y-height/2,width,height,color);
            text(label,x,y+2,height*.69,fg,width-24,family);
        });
    };
    return {options, f, w, h, a, b, k, c, t, values, boxes, text, line, spin, box, circle, barcode, photo, stars, ribbon};
}
