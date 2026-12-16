import {burst, mix, display, mono, serif, script, ink, paper} from './paint.js';

const strip='2:5', wide='16:9', square='1:1', story='9:16', page='4:5';
const styles = [
    ['Seoul Four','Korean Photobooth',strip,'#fff6f2','#ac396f',ink,'Soft bloom',[4,3],'SEOUL • GOOD DAY'],
    ['Kiss Club','Japanese Purikura',page,'#ffdcee','#e81c88','#74124d','Glitter',[4,6],'Sweet!'],
    ['Dot Com','Y2K',square,'#a49bff','#ceff3a',ink,'Chrome reflection',[2],'online.now'],
    ['Negative Space','Retro Film',strip,'#1b1b1b','#ffc079',paper,'Film grain',[5,6,4],'COLOR   400'],
    ['Half Frame','Analog Camera',wide,'#212028','#ff542e',paper,'Camera timestamp',[2],'35 MM   /   HALF FRAME'],
    ['Pocket Prints','Polaroid',page,'#adcfdf','#d04433',ink,'Light leak',[3],'one fine day'],
    ['Clippings','Scrapbook',story,'#f8d38b','#395ca5',ink,'Torn paper',[5],'Good times'],
    ['Quiet Hours','Minimalist',square,'#ede9dc','#bd3925',ink,'Dust particles',[1],'In between.'],
    ['Opus','Luxury',page,'#201b1a','#edcc89',paper,'Foil gold',[1],'O P U S'],
    ['Prism','Holographic',page,'#52359f','#a9ffea',paper,'Holographic rainbow',[2],'AFTERIMAGE'],
    ['Alloy','Chrome',square,'#111d39','#bacfe8',paper,'Foil silver',[1],'ALLOY'],
    ['Poolside','Glass',story,'#155e81','#affafc',paper,'Glass reflection',[3],'Blue hour'],
    ['Night Shift','Neon',wide,'#220249','#f023fd',paper,'Neon glow',[3],'N I G H T   S H I F T'],
    ['Transmission','Cyberpunk',page,'#142907','#d9ff1d',paper,'VHS',[3],'SIGNAL_01'],
    ['Extra Heart','Pixel Art',strip,'#342070','#ff6987',paper,'Animated gradient',[3,5],'READY?'],
    ['Splash Page','Comic',page,'#ffea4a','#d82d27',ink,'Emboss',[3],'WOW!'],
    ['Underground','Streetwear',story,'#292927','#fff452',paper,'Film grain',[2],'UNDERGROUND'],
    ['Folio','Magazine',wide,'#fab499','#ad3e30',ink,'Paper texture',[2],'Folio'],
    ['Tassel','Graduation',page,'#192a45','#ebcc87',paper,'Foil gold',[1],'Class of 2026'],
    ['Wish List','Birthday',square,'#ffd0c4','#9441dc','#381347','Confetti',[4],'Make a wish'],
    ['Our Vows','Wedding',story,'#fffaed','#907045','#54432d','Soft bloom',[2],'Together'],
    ['Two Of Us','Couple',strip,'#f1bbbc','#ad2139','#641d2e','Moving shine',[2],'you & me'],
    ['Sidekicks','Best Friends',square,'#eb5d31','#ffe754','#2b1423','Glitter',[2],'BESTIES'],
    ['House Party','Family',wide,'#e8f3df','#305d38',ink,'Paper texture',[6,4],'Full house'],
    ['Margin Notes','School',page,'#e0e6ff','#aa211f','#213d79','Paper texture',[4],'Kelas kita'],
    ['Quad','Campus',square,'#602024','#ffd382',paper,'Emboss',[4],'CAMPUS'],
    ['On The Road','Travel',wide,'#027275','#ffe997',paper,'Lens flare',[1],'Greetings from...'],
    ['Tenun','Nusantara',strip,'#8a2921','#edbb68',paper,'Foil gold',[3,4],'Satu Indonesia'],
    ['Open Air','Festival',story,'#2444ff','#ff9ac1',paper,'Liquid distortion',[4],'OPEN AIR'],
    ['Sprint','Sports',wide,'#133a28','#d0ff32',paper,'Moving shine',[3],'FULL SPEED'],
    ['Final Boss','Esports',story,'#160f38','#54f5dc',paper,'Neon glow',[2],'GAME ON'],
    ['Victory Lap','Victory',square,'#183aa8','#ffcc49',paper,'Confetti',[3],'VICTORY!'],
];

export const lifestyle = styles.map(([name,category,ratio,b,a,k,effect,layouts,title])=>({
    id:name.toLowerCase().replaceAll(' ','-'), name,category,ratio,palette:[b,a,k],effect,layouts,
    fields:{Judul:title},draw,pattern:category,
}));

function grid(x,y,w,h,n,cols,gap=20) {
    const rows=Math.ceil(n/cols);
    const sw=(w-gap*(cols-1))/cols, sh=(h-gap*(rows-1))/rows;
    return Array.from({length:n},(_,i)=>[x+i%cols*(sw+gap),y+Math.floor(i/cols)*(sh+gap),sw,sh]);
}

export function slots(f,n) {
    switch(f.category) {
    case 'Korean Photobooth': return grid(51,173,618,1464,n,1,22);
    case 'Japanese Purikura': return grid(71,220,938,965,n,2,46);
    case 'Y2K': return [[92,152,704,621],[529,529,466,327]];
    case 'Retro Film': return grid(73,113,574,1558,n,1,14);
    case 'Analog Camera': return grid(66,116,1788,813,n,2,24);
    case 'Polaroid': return [[96,102,590,565,-.11],[375,327,571,541,.12],[110,655,510,477,-.08]];
    case 'Scrapbook': return [[87,128,487,574,-.10],[593,190,426,439,.08],[165,717,804,570,-.033],[73,1320,477,425,.082],[602,1303,377,467,-.061]];
    case 'Minimalist': return [[358,111,640,765]];
    case 'Luxury': return [[117,234,846,966]];
    case 'Holographic': return [[70,299,521,873,-.064],[551,162,448,902,.064]];
    case 'Chrome': return [[131,46,818,834]];
    case 'Glass': return [[43,59,829,617],[225,621,812,615],[43,1183,830,585]];
    case 'Neon': return grid(108,193,1704,734,n,3,60);
    case 'Cyberpunk': return [[85,221,875,610],[82,866,469,348],[585,900,376,314]];
    case 'Pixel Art': return grid(66,205,588,1425,n,1,40);
    case 'Comic': return [[60,75,961,477,-.02],[67,596,459,626,.055],[559,561,453,657,-.024]];
    case 'Streetwear': return [[51,209,868,769],[210,966,823,792]];
    case 'Magazine': return [[650,37,672,944],[1362,321,514,653]];
    case 'Graduation': return [[83,76,914,922]];
    case 'Birthday': return grid(54,57,972,917,n,2,39);
    case 'Wedding': return [[138,122,804,720],[140,1047,800,715]];
    case 'Couple': return [[59,116,602,643],[59,945,602,642]];
    case 'Best Friends': return [[45,204,518,718,-.074],[537,125,492,721,.067]];
    case 'Family': return grid(73,151,1774,810,n,n/2,30);
    case 'School': return [[124,218,450,437,-.12],[586,249,381,407,.082],[122,745,352,418,.085],[531,707,438,471,-.1]];
    case 'Campus': return grid(48,225,984,741,n,2,12);
    case 'Travel': return [[58,49,1804,920]];
    case 'Nusantara': return grid(97,187,526,1437,n,1,46);
    case 'Festival': return [[27,49,1026,861],[39,1064,458,660],[527,1081,511,294],[527,1402,511,318]];
    case 'Sports': return [[48,79,974,887],[1071,81,801,414],[1071,548,801,419]];
    case 'Esports': return [[107,145,866,750],[107,992,866,742]];
    case 'Victory': return [[334,63,481,668],[80,533,335,395,-.116],[678,517,339,413,.103]];
    }
}

function draw(p) {
    const {f,w,h,a,b,k,c,t,boxes,text,line,spin,box,circle,barcode,photo,values:{Judul:title},stars,ribbon}=p;
    const all=(...args)=>boxes.forEach((_,i)=>photo(i,...args));
    const head=(y=96,size=100,font=display,color=k)=>text(title,w/2,y,size,color,w-96,font);
    const metal=mix(c,[a,paper,a,b,paper,a],0,0,w,h);
    switch(f.category) {
    case 'Korean Photobooth':
        head(94,44,serif); all(0,k,9); text('♡   ♡   ♡',360,1693,43,a); break;
    case 'Japanese Purikura':
        for(let i=0;i<128;i++) circle(49*i%1080,259*i%1320,8,paper);
        all(14,paper,83);
        for(let i=0;i<16;i++) stars(74+i%2*923,186+i*65,24+i%3*11,i%2?a:k);
        spin(540,120,-.07,()=>head(125,127,script,a)); text('♥',540,713,114,a); break;
    case 'Y2K':
        boxes.forEach(({x,y,w,h},i)=>{
            box(x-10,y-72,w+20,h+82,paper,14); box(x,y-62,w,53,ink);
            text(i?'IMG_002':'IMG_001',x+15,y-33,25,paper,300,mono,500,'left');
            text('—   □   ×',x+w-10,y-33,25,paper,211,mono,500,'right'); photo(i);
        });
        stars(912,149,93,a); head(934,107,mono); break;
    case 'Retro Film':
        head(59,38,mono,a); all();
        for(let i=0;i<32;i++) for(const x of [15,667]) box(x,49+i*52,36,29,paper,4);
        boxes.forEach(({x,y,w,h},i)=>text('▶ 0'+(i+1),x+w-70,y+h-34,23,a,104,mono)); break;
    case 'Analog Camera':
        head(67,39,mono); all();
        for(const x of [98,1006]) {
            line([x,236,x,154,x+82,154],paper); line([x+746,892,x+827,892,x+827,810],paper);
            circle(x+781,200,21,a);
        }
        break;
    case 'Polaroid':
        boxes.forEach(({x,y,w,h,angle},i)=>{
            spin(x+w/2,y+h/2,angle,()=>{
                box(x-13,y-10,w+52,h+113,'#111b3266'); box(x-26,y-26,w+52,h+115,paper);
            });
            photo(i);
        });
        spin(790,1088,-.21,()=>text(title,815,1085,59,k,344,script)); break;
    case 'Scrapbook':
        all(19,paper);
        for(const {x,y,w} of boxes) ribbon('',x+w/2,y,194,61,'#ff693aaf',paper,-.19);
        ribbon(title,486,714,814,109,a,paper,.144,script); break;
    case 'Minimalist':
        all(); text(title,67,935,104,k,913,serif,'italic bold','left');
        box(62,126,106,10,a); text('01 — 01',67,183,28,k,222,mono,500,'left'); break;
    case 'Luxury':
        for(let i=0;i<7;i++) {
            const d=i*12;
            line([34+d,222,34+d,1190,191,1232],metal,3);
            line([1046-d,222,1046-d,1190,889,1232],metal,3);
        }
        head(132,110,serif,metal); all(5,a,324); break;
    case 'Holographic':
        box(0,0,w,h,metal); all(12,paper,26); ribbon(title,519,1106,893,135,b,paper,-.11); break;
    case 'Chrome':
        for(let i=0;i<9;i++) {circle(540,469,557-i*18,metal);circle(540,469,545-i*18,b);}
        all(9,metal,410); head(905,176,display,ink); head(897,176,display,paper); break;
    case 'Glass':
        all(16,'#ffffffa8',72); ribbon(title,539,1223,w+45,124,'#ffffffbd',b,.067,serif); break;
    case 'Neon':
        c.shadowColor=a; c.shadowBlur=33*c.getTransform().a;
        all(8,a,250); head(103,90,mono); break;
    case 'Cyberpunk':
        barcode(84,63,224,118,a); text(title,979,130,108,a,623,display,900,'right'); all(5,a);
        spin(1012,606,Math.PI/2,()=>text('ACT - TRANSMISSION // 001',1012,606,29,a,715,mono)); break;
    case 'Pixel Art':
        head(112,62,mono); all(6,k);
        boxes.forEach(({x,y})=>{
            ['0110110','1111111','0111110','0011100','0001000'].forEach((s,j)=>[...s].forEach((d,i)=>{
                if(d==='1') box(x+i*12-40,y+j*12-32,12,12,a);
            }));
        }); break;
    case 'Comic':
        for(let col=0;col<32;col++) for(let row=0;row<38;row++) circle(col*36,row*36,9,'#dd5f285c');
        all(12,k); burst(c,521,601,221,a,13,.62);
        spin(520,601,-.14,()=>text(title,520,609,103,paper,320,display,'italic bold')); break;
    case 'Streetwear':
        all(); head(113,143,display,a); barcode(70,1102,94,641,a);
        spin(991,525,Math.PI/2,()=>text('STUDIO   /   001',991,527,79,paper,653,mono)); break;
    case 'Magazine':
        all(); text(title,59,393,270,k,559,serif,'italic bold','left');
        text('01   /   02',61,875,33,k,472,mono,400,'left'); barcode(1422,192,379,68,a); break;
    case 'Graduation':
        all(10,a,404);
        line([78,158,317,44,555,158,317,263,78,158],a,14);
        line([78,153,78,355],a,14); stars(78,355,41);
        head(1110,107,serif,a); break;
    case 'Birthday':
        all(13,paper,205); ribbon(title,541,516,950,143,a,paper,-.114,script); break;
    case 'Wedding':
        all(6,a,269); head(952,109,script);
        for(let i=0;i<2;i++) {circle(494+i*83,122,74,a);circle(494+i*83,122,65,b);} break;
    case 'Couple':
        all(15,paper,10); head(859,83,script,a); text('♥',362,1654,68,a); break;
    case 'Best Friends':
        for(let j=0;j<20;j++) line([540,539,540+861*Math.cos(j*.314),539+861*Math.sin(j*.314)],a,66);
        all(15,k); ribbon(title,540,872,858,157,k,a,-.1); break;
    case 'Family':
        head(82,82,serif,a); all(12,paper,61);
        for(const {x,y,w} of boxes) circle(x+w/2,y,14,a); break;
    case 'School':
        for(let i=0;i<35;i++) box(0,40*i,w,2,'#213d7944');
        box(70,0,4,h,a); head(112,85,script); all(13,paper);
        text('A+',942,668,95,a,173,script); break;
    case 'Campus':
        head(130,188,serif,a); all(6,a); stars(540,592,95,a); break;
    case 'Travel':
        all(6,paper); ribbon(title,612,826,1265,182,a,b,-.074,script);
        for(let i=0;i<44;i++) circle(70+i*42,51,13,b); break;
    case 'Nusantara':
        all(7,a); head(112,58,serif);
        for(let i=0;i<32;i++) for(const x of [46,674]) {
            burst(c,x,112+48*i,41,a,4,.54); burst(c,x,112+48*i,21,b,4,.61);
        }
        break;
    case 'Festival':
        all(); ribbon(title,540,950,w+30,192,a,b,-.076);
        for(let i=0;i<6;i++) stars(97+179*i,1772,44+12*Math.sin(i+t)); break;
    case 'Sports':
        all(); ribbon(title,1214,525,1077,118,a,b,-.055);
        for(let i=0;i<4;i++) line([84+i*83,897,242+i*83,612],a,52); break;
    case 'Esports':
        all(8,a,92); ribbon(title,540,935,1209,190,b,a,-.05);
        for(let i=0;i<2;i++) ribbon('P'+(i+1),129,175+i*1490,195,108,a,b); break;
    case 'Victory':
        all(12,a); head(176,178,display,a);
        burst(c,539,792,132,a,20,.86); text('01',540,806,111,b,174,display); break;
    }
}
