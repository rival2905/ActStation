import {burst, mix, display, mono, script, paper, ink} from './paint.js';

// These collectible designs never consume official records, awards or athlete data.
const editions = [
    ['Rookie','Sports','#0d2259','#fc9934',[68,208,944,722], 'diagonal'],
    ['Matchday','Sports','#1c215b','#deff56',[24,140,854,849], 'sideline'],
    ['All-Star','Sports','#5b178e','#67f2ff',[73,173,934,805], 'constellation'],
    ['Champion','Championship','#042e28','#ffdd86',[98,194,884,789], 'wreath'],
    ['MVP','Victory','#4f101e','#ffca7b',[0,0,1080,990], 'crown'],
    ['Legendary','Luxury','#13101e','#fbd484',[40,52,1000,954], 'prism'],
    ['Limited Event','Holographic','#1e1950','#6effcd',[148,165,795,800], 'numbered'],
    ['Supporter','Supporter','#084870','#ff7d4a',[57,205,966,720], 'scarf'],
    ['Crew','Festival','#243634','#c8fb4c',[113,245,853,707], 'lanyard'],
    ['Coach','Sports','#16363b','#88edda',[204,158,832,832], 'strategy'],
    ['Community','Best Friends','#4a1761','#ffc0e8',[100,158,880,798], 'orbit'],
];

export const cards = editions.map(([type,category,background,accent,slot,pattern]) => ({
    id:'player-'+type.toLowerCase().replace(' ','-'), name:type+' Edition', category, pattern,
    palette:[background,accent,paper], slots:[slot], card:true, effect:'Holographic rainbow', draw,
    fields:{Nama:'PLAYER NAME', Nomor:'07', Posisi:'Posisi', Cabang:'Cabang olahraga',
        Tim:'Nama tim', Event:'Nama event', Musim:'Musim', Seri:'AS • 0001', Paraf:'Your mark'},
}));

function draw(p) {
    const {f,w,h,a,b,k,c,options,text,line,spin,box,circle,barcode,photo,values:v,stars,ribbon,t} = p;
    const metal=mix(c,[a,paper,a,paper,a,b,a],40,100,928,1170);
    const title=f.name.toUpperCase();
    box(0,0,w,h,metal); box(13,13,w-26,h-26,b);
    c.save(); c.beginPath(); c.rect(16,16,w-32,h-32); c.clip();
    for(let i=-18;i<45;i++) line([34*i,0,403+i*34,1350],a+'24',1+i%6);
    const logo=(x,y,size)=>{
        circle(x,y,size/2+7,b); circle(x,y,size/2,paper);
        const logo=options.logo;
        if(logo?.width && logo?.height) {
            const scale=.72*size/Math.max(logo.width,logo.height);
            const dw=scale*logo.width,dh=scale*logo.height;
            c.drawImage(logo,x-dw/2,y-dh/2,dw,dh);
        } else {
            text('A',x-6,y+5,size*.83,b,size*.75,display,'italic 900');
        }
    };
    if(options.back) {
        logo(540,155,170);
        text(title,540,333,92,a,934,display);
        Object.entries(v).forEach(([label,value],i)=>{
            const y=443+i*86;
            line([92,y+37,988,y+37],a+'93',2);
            text(label.toUpperCase(),92,y,30,a,238,mono,700,'left');
            text(value,988,y,44,k,648,label==='Paraf'?script:mono,700,'right');
        });
        barcode(385,1197,310,42,k);
    } else {
        photo(0,5,metal,['orbit','constellation'].includes(f.pattern)?485:2);
        switch(f.pattern) {
        case 'diagonal':
            for(let i=0;i<4;i++) line([440+i*108,999,1113,580+i*80],a,54);
            ribbon('01    /    START',235,903,405,82,b,k,-.12); break;
        case 'sideline':
            spin(967,557,-Math.PI/2,()=>text('MATCHDAY',967,557,164,a,821,display)); break;
        case 'constellation':
            for(let i=0;i<8;i++) {
                const x=526+435*Math.cos(t*.15+i*.785), y=569+386*Math.sin(t*.15+i*.785);
                burst(c,x,y,44,metal,5,.44);
            }
            break;
        case 'wreath':
            for(let i=0;i<16;i++) for(const sign of [-1,1]) {
                const x=540+sign*(491-i*i*.96),y=487+i*32;
                spin(x,y,sign*(.54-i*.06),()=>box(x-14,y-46,28,91,metal,14));
            }
            break;
        case 'crown':
            line([550,952,485,741,647,821,760,639,859,789,1013,704,965,949],a,22);
            [485,760,1013].forEach((x,i)=>circle(x,[741,639,704][i],23,a)); break;
        case 'prism':
            for(let i=0;i<4;i++) {
                const d=i*32;
                line([0,358+d,106+d,547,0,810+d],metal,20);
                line([1080,680-d,974-d,491,1080,154-d],metal,20);
            }
            stars(763,793,88,paper); stars(821,716,34,a); break;
        case 'numbered':
            spin(77,555,-Math.PI/2,()=>barcode(-301,526,756,58,a));
            spin(1009,555,Math.PI/2,()=>text(v.Seri,1009,555,69,k,755,mono)); break;
        case 'scarf':
            for(let i=0;i<22;i++) box(55+i*44,149,44,70,i%2 ? a:k);
            ribbon(v.Tim,540,870,1280,121,a,b,-.105); break;
        case 'lanyard':
            for(let i=0;i<27;i++) {circle(58,233+i*28,7,a); circle(1022,233+i*28,7,a);}
            box(387,148,306,46,ink,23); box(422,174,244,13,k,10); break;
        case 'strategy':
            for(let i=0;i<4;i++) {
                const y=275+i*164;
                text(i%2?'×':'○',113,y,111,a,129,mono); line([113,y+55,113,y+100],a,3);
            }
            break;
        case 'orbit':
            c.save(); c.strokeStyle=a; c.lineWidth=12;
            c.beginPath(); c.ellipse(540,574,546,183,-.44,0,Math.PI); c.stroke(); c.restore();
            stars(921,531,70); stars(237,813,50,paper); break;
        }
        box(0,712,w,634,mix(c,[b+'00',b,b],0,718,0,1189));
        const full=f.pattern==='prism'||f.pattern==='crown';
        if (full) box(0,0,w,250,mix(c,[b,b+'00'],0,0,0,246));
        text(title,532,96,94,a,721,display);
        logo(117,100,115);
        text(v.Nomor,958,98,100,k,153,display,'italic 900');
        spin(722,904,-.147,()=>text(v.Paraf,722,904,85,paper,529,script));
        text(v.Nama,540,1038,119,k,954,display,'italic 900');
        text([v.Tim,v.Cabang,v.Posisi].filter(Boolean).join('   /   '),540,1142,37,a,916,mono);
        text([v.Event,v.Musim,v.Seri].filter(Boolean).join('  •  '),540,1216,27,k,956,mono);
    }
    c.restore();
}
