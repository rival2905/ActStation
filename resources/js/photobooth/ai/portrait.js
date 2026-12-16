import { backgrounds } from './options.js';

function scene(c, name) {
    const i = backgrounds.indexOf(name);
    const palettes = [
        ['#13253d', '#c1f5fe'], ['#070f1b', '#8883cf'], ['#1a1128', '#c64b53'],
        ['#1e2945', '#0b172b'], ['#f8f5ed', '#757c8b'], ['#080d32', '#f41d91'],
        ['#e87354', '#ffd99e'], ['#050925', '#452380'], ['#2f211b', '#f3d294'],
        ['#eae1d9', '#eac3b7'], ['#1a1211', '#ae8849'], ['#27144d', '#b064dd'], ['#7eafd7', '#fff5c1'],
    ];
    const [a, b] = palettes[i - 3];
    const grad = c.createLinearGradient(0, 0, 0, 850);
    grad.addColorStop(0, a);
    grad.addColorStop(1, b);
    const box = (x,y,w,h,color) => { c.fillStyle = color; c.fillRect(x,y,w,h); };
    const disk = (x,y,r,color) => {
        c.fillStyle = color;
        c.beginPath(); c.arc(x, y, r, 0, 2 * Math.PI); c.fill();
    };
    const label = (text,x,y,size,color) => {
        c.textAlign = 'center'; c.fillStyle = color; c.font = 'bold ' + size + 'px Georgia'; c.fillText(text,x,y);
    };
    box(0,0,1000,1000,grad);
    if ([3,5].includes(i)) {
        for (let row = 0; row < 13; row++) {
            for (let n = 0; n < 82; n++) {
                const x = n * 12.5;
                box(x, 350 + row * 27 - 0.0003 * (x-500) ** 2, 10, 24, (row*n)%5 ? a : '#efedea');
            }
        }
        box(0,700,1000,300,i === 3 ? '#38835b' : '#b36b45');
        c.strokeStyle = '#ffffffba'; c.lineWidth = 7;
        c.beginPath(); c.ellipse(500,880,420,116,0,0,2*Math.PI); c.stroke();
        box(496,700,8,300,'#ffffffba');
        for (let x = 0; x < 1000; x += 37) disk(x,220 + 0.0002 * (x-500) ** 2,12,'#fff');
    } else if (i === 6) {
        for (let y = 0; y < 10; y++) for (let x = 0; x < 5; x++) {
            const color = (x+y)%2 ? '#fff' : '#bcf660';
            box(x * 200, y * 100, 198, 98, (x+y)%2 ? a : '#11223c');
            label('ActStation',x*200 + 100,y*100 + 59,26,color);
        }
    } else if (i === 8 || i === 15) {
        for (let x = 0; x < 1000; x += 91) {
            const y = 165 + (x * 7) % 312;
            box(x,y,88,1000-y,'#071128');
            if (i === 8) box(x+6,y+6,8,1000-y,x%2 ? '#fa57cf' : '#38e6f8');
            for (let n = 0; n < 40; n++) box(x + 16 + (n%3) * 22,y + 20 + Math.floor(n/3)*51,14,26,n%5 ? '#eee984aa' : '#fff4');
        }
        if (i === 15) {
            box(50,140,900,610,'#101929'); box(70,160,860,570,'#dbfb66');
            label('YOUR MOMENT',500,265,96,'#121629');
        }
    } else if (i === 9) {
        disk(749,378,152,'#ffeeac');
        box(0,460,1000,350,'#498394'); box(0,810,1000,190,'#fbe1bc');
        for (let j = 0; j < 97; j++) box(j * 137 % 1000,470 + j * 57 % 348,46,4,'#ffedbc88');
    } else if (i === 10) {
        for (let j = 1; j < 460; j++) disk(j * 131 % 1000, (j*j*27)%1000, j%4, '#fff9');
        disk(830,274,140,'#a57af6'); disk(860,261,117,'#623da1');
        c.strokeStyle = '#ffeacb'; c.lineWidth = 13;
        c.beginPath(); c.ellipse(830,274,201,37,-0.5,0,2*Math.PI); c.stroke();
    } else {
        if (i === 11 || i === 13) {
            c.strokeStyle = '#f6d195'; c.lineWidth = 8;
            for (let x = -108; x < 1000; x += 310) c.strokeRect(x,35,279,810);
            box(0,850,1000,150,'#211411');
        }
        if (i === 12) label('MUSE',500,246,310,'#222');
        if (i === 7) { disk(450,380,370,'#fff5'); box(0,842,1000,158,'#fafafa55'); }
        if ([4,13,14].includes(i)) {
            for (let j = 0; j < 6; j++) {
                const x = j * 175 + 60;
                disk(x,60,26,'#fff');
                c.beginPath(); c.moveTo(x,60); c.lineTo(630 - x * 0.65,800); c.lineTo(950-x*0.65,800);
                c.fillStyle = j%2 && i===14 ? '#f4d2ff66' : '#fff4'; c.fill();
            }
            for (let j = 0; j < 96; j++) disk(j*171%1000,630 + (j*j)%315,7,j%2 ? '#ffd87e' : '#fff');
            if (i === 4) [770,630,850].forEach((y,j) => { box(20+j*320,y,316,380,'#b29658'); box(20+j*320,y,316,18,'#ffe28a'); });
        }
    }
}

export function composite(photo, mask, { background = 'Hapus', color = '#dae2eb', smooth = 2, shadow, outline }) {
    const { width: w, height: h } = photo;
    const make = () => Object.assign(document.createElement('canvas'), {width:w, height:h});
    const layer = make();
    const subject = layer.getContext('2d');
    subject.filter = 'blur(' + Math.min(10, Math.max(0, smooth)) + 'px)';
    subject.drawImage(mask,0,0,w,h);
    subject.filter = 'none';
    subject.globalCompositeOperation = 'source-in';
    subject.drawImage(photo,0,0);
    const output = make();
    const c = output.getContext('2d');
    c.save();
    if (background === 'Warna') {
        c.fillStyle = color;
        c.fillRect(0,0,w,h);
    } else if (background === 'Buram') {
        c.filter = 'blur(' + Math.round(Math.min(w,h)*0.023) + 'px)';
        c.drawImage(photo,-w*0.1,-h*0.1,w*1.2,h*1.2);
    } else if (typeof background !== 'string') {
        const s = Math.max(w/background.width,h/background.height);
        c.drawImage(background,(w-background.width*s)/2,(h-background.height*s)/2,background.width*s,background.height*s);
    } else if (background !== 'Hapus') {
        c.scale(w/1000,h/1000);
        scene(c, background);
    }
    c.restore();
    const r = Math.max(2, Math.min(w,h)*0.009);
    if (outline) {
        const stroke = make();
        const ink = stroke.getContext('2d');
        for (let j=0;j<16;j++) ink.drawImage(layer,r*Math.cos(Math.PI*j/8),r*Math.sin(Math.PI*j/8));
        ink.globalCompositeOperation = 'source-in';
        ink.fillStyle = '#fff'; ink.fillRect(0,0,w,h);
        c.drawImage(stroke,0,0);
        stroke.width = 0;
    }
    if (shadow) {
        c.shadowColor = '#030b1f80';
        c.shadowOffsetY = r*2;
        c.shadowBlur = r*3;
    }
    c.drawImage(layer,0,0);
    layer.width = 0;
    return output;
}
