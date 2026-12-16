import {burst, mix, ink, paper, display, mono, script, serif} from './paint.js';

const date = new Date().toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' });
const colors = ['#fe7ed1','#8a89fc','#81ffe3','#fcff72','#ffa98f'];
const portrait = [0,0,1080,1350];

export const stories = [
    {
        id:'magazine-cover', name:'Magazine Cover', category:'Magazine', effect:'Light leak',
        palette:['#161632','#dcff3f',paper], slots:[portrait],
        fields:{Majalah:'SPOTLIGHT', Judul:'Off Duty', Subjudul:'THE STYLE ISSUE', Edisi:'VOL. 01'},
        draw({c,w,h,text,photo,box,barcode,line,stars,spin,values:v,a,k}) {
            photo(0);
            box(0,0,w,h,mix(c,['#11132766','#11132700','#11132700','#101127ee'],0,0,0,h));
            text('I N D E P E N D E N T   •   M O M E N T S   I N   M O T I O N',54,48,20,k,720,mono,700,'left');
            text(v.Edisi,1028,48,25,k,250,mono,700,'right');
            line([50,74,1030,74],k,2);
            text(v.Majalah,540,185,213,k,1020,display);
            stars(944,348,86,a); stars(1004,422,39,k);
            spin(538,1053,-.1,()=>{
                text(v.Judul,538,1063,217,'#080c2466',941,serif,'italic bold');
                text(v.Judul,538,1053,217,a,941,serif,'italic bold');
            });
            text(v.Subjudul,48,1212,50,k,740,display,900,'left');
            barcode(859,1160,173,70,k);
        },
    },
    {
        id:'friendship-id', name:'Friendship ID Card', category:'Best Friends', ratio:'16:9', effect:'Holographic rainbow',
        palette:['#c1cfef','#4746e5',ink], slots:[[78,247,637,621]],
        fields:{Panggilan:'Daya', Grup:'Sunday Club', Sejak:'2026', ID:'BFF 001'},
        draw({c,w,text,box,photo,line,circle,barcode,values:v,k,a,t}) {
            box(0,0,w,190,a); text('FRIENDSHIP   /   ID',70,105,110,paper,1250,display,900,'left');
            text('FOR FUN ONLY',1820,107,36,paper,480,mono,700,'right');
            photo(0,9,k,38); barcode(72,909,642,66);
            [v.Panggilan,v.Grup,v.Sejak,v.ID].forEach((val,i)=>{
                const y=270+184*i;
                text(['NICKNAME','CREW','SINCE','DECORATIVE ID'][i],804,y,36,a,650,mono,700,'left');
                text(val,804,y+80,82,k,650,display,900,'left');
                line([804,y+135,1476,y+135],k,3);
            });
            circle(1660,607,157,k); burst(c,1660,607,150,mix(c,colors,1500,552+80*Math.sin(t),1778,743),28,.94);
            text('BFF',1660,607,92,k,230,serif);
        },
    },
    {
        id:'breaking-news', name:'Breaking News', category:'Comic', ratio:'16:9', effect:'VHS',
        palette:[ink,'#e93331',paper], slots:[[0,0,1920,857]],
        fields:{Judul:'KETEMU LAGI, LUPA PULANG', Ticker:'Rapat darurat untuk menentukan tempat makan berikutnya'},
        draw({c,w,text,box,photo,ribbon,values:v,k,a,b,t}) {
            photo(0);
            ribbon('HIBURAN  /  PARODI',335,107,555,83,a,k);
            ribbon('BREAKING NEWS',398,694,720,102,a,k);
            box(38,745,w-76,159,k); text(v.Judul,w/2,835,103,b,w-132,display);
            const shift = t*210%w;
            for(let i=0;i<2;i++) text(v.Ticker,60+i*w-shift,956,55,k,w-180,mono,700,'left');
            box(0,999,w,9,a);
        },
    },
    {
        id:'wanted-poster', name:'Wanted Poster', category:'Retro Film', effect:'Paper texture',
        palette:['#e4c08c','#8e3927','#3b281c'], slots:[[110,267,860,529]],
        fields:{Nama:'The Midnight Crew', Cerita:'Menghilang saat giliran traktir', 'Hadiah fiktif':'1000 pelukan'},
        draw({w,text,box,photo,values:v,k,a,b}) {
            box(37,30,w-74,1228,k); box(46,39,w-92,1210,b);
            text('WANTED',540,156,203,k,914,serif); photo(0,12,k);
            text(v.Nama,540,900,105,k,886,serif); text(v.Cerita,540,992,47,k,888,serif,400);
            text('PARODI   /   HADIAH FIKTIF',540,1081,31,a,900,mono);
            text(v['Hadiah fiktif'],540,1168,85,a,881,serif);
        },
    },
    {
        id:'memory-receipt', name:'Memory Receipt', category:'Minimalist', ratio:'9:16', effect:'Dust particles',
        palette:['#333c51','#cdff69',paper], slots:[[255,370,570,466]],
        fields:{Tanggal:date, 'Kenangan 1':'Kopi saat hujan','Kenangan 2':'Cerita sampai pagi','Kenangan 3':'Pulang bareng'},
        draw({c,w,text,box,photo,barcode,values:v,k,a,t}) {
            box(54,60,972,108,ink,50); box(96,116,888,1603,k);
            for(let i=0;i<37;i++) {
                c.beginPath(); c.moveTo(96+24*i,1718); c.lineTo(108+24*i,1740); c.lineTo(120+24*i,1718); c.fill();
            }
            text('MEMORY RECEIPT',540,240,79,ink,820,mono);
            text(v.Tanggal,540,317,39,ink,803,mono);
            photo(0,7,ink);
            const dash='-'.repeat(34);
            text(dash,540,894,39,ink,803,mono);
            const items=[v['Kenangan 1'],v['Kenangan 2'],v['Kenangan 3']].filter(s=>s.trim());
            items.forEach((item,i)=>text('0'+(i+1)+'   '+item,149,983+i*112,42,ink,790,mono,700,'left'));
            text(dash,540,1290,39,ink,803,mono);
            text('TOTAL MOMENTS   '+items.length,540,1390,66,ink,800,mono);
            barcode(195,1480,690,120,ink); box(103,125+t*413%1546,w-206,12,'#19324722');
            text('THANK YOU FOR TODAY',540,1660,34,ink,800,mono);
        },
    },
    {
        id:'boarding-pass', name:'Boarding Pass', category:'Travel', ratio:'16:9', effect:'Moving shine',
        palette:['#fcf6df','#0a61e9',ink], slots:[[67,237,624,646]],
        fields:{Nama:'Ari', Tujuan:'Labuan Bajo', Tanggal:date},
        draw({w,text,box,photo,line,values:v,k,a}) {
            box(0,0,w,170,a); text('DREAM PASS     /     NOT A TICKET',69,95,95,paper,w-142,display,900,'left');
            photo(0,6,k,55);
            text(v.Tujuan,743,370,116,k,748,serif,700,'left');
            text('FROM HERE   /   TO A DREAM',743,489,38,a,748,mono,700,'left');
            text(v.Nama,743,687,80,k,748,display,700,'left');
            text(v.Tanggal,743,811,55,k,748,mono,700,'left');
            for(let i=0;i<19;i++) line([1521,202+i*42,1521,225+i*42],k,4);
            for(let i=0;i<121;i++) if((i*153%47)<24) box(1584+i%11*23,389+Math.floor(i/11)*23,21,21,a,5);
            text('DEKORASI',1709,710,36,a,276,mono);
        },
    },
    {
        id:'music-player', name:'Music Player', category:'Y2K', effect:'Chrome reflection',
        palette:['#241637','#ff9879',paper], slots:[[62,172,660,662]],
        fields:{Lagu:'On Repeat', Artis:'The Daydreamers'},
        draw({w,text,box,photo,circle,line,spin,values:v,a,k,b,t}) {
            text('N O W   P L A Y I N G',w/2,86,30,k,800,mono);
            circle(685,500,344,ink);
            for(let r=142;r<344;r+=13) {circle(685,500,r,'#ffffff08');}
            spin(685,500,t,()=>{
                circle(685,500,145,a); circle(685,500,34,b);
                line([770,499,809,510],b,12);
                for(let i=0;i<16;i++) line([820,570+i,968,649+i],'#ffffff33',3);
            });
            photo(0,10,k);
            text(v.Lagu,64,942,89,k,640,display,900,'left');
            text(v.Artis,64,1039,53,a,640,serif,700,'left');
            for(let i=0;i<15;i++) {
                const h=46+118*Math.abs(Math.sin(t*3+i*.54)); box(751+i*18,1018-h/2,11,h,a,5);
            }
            box(64,1174,952,9,'#ffffff44'); box(64,1174,952*((t/12+.31)%1),9,a);
            circle(64+952*((t/12+.31)%1),1178,17,k);
        },
    },
    {
        id:'friendship-report', name:'Friendship Report', category:'Best Friends', effect:'Confetti',
        palette:['#f5e5c4','#ab3586',ink], slots:[[82,240,437,459],[560,240,437,459]],
        fields:{Rating:'A+', Karakter:'Satu otak dua kepala', 'Statistik lucu':'99% ketawa, 1% fokus'},
        draw({text,photo,ribbon,stars,values:v,k,a,t}) {
            text('FRIEND REPORT',540,139,135,k,950,display);
            photo(0,8,k,96); photo(1,8,k,96);
            ribbon('RATING  '+v.Rating,526,742,515,91,a,paper,.08*Math.sin(t));
            text(v.Karakter,540,939,72,k,885,serif);
            text(v['Statistik lucu'],540,1065,52,a,885,mono);
            text('NILAI VERSI KAMU',540,1182,32,k,880,mono);
            stars(148,878,52+15*Math.sin(t),a); stars(956,1168,66,a);
        },
    },
    {
        id:'memory-dump', name:'Memory Dump', category:'Scrapbook', effect:'Torn paper',
        palette:['#cbc5fa','#ff5836',ink], slots:[[93,188,439,518,-.09],[554,140,427,516,.07],[130,715,391,418,.1],[547,675,446,475,-.045]],
        fields:{Catatan:'good days!',Tanggal:date},
        draw({c,text,box,photo,spin,ribbon,values:v,k,a}) {
            for(let i=0;i<40;i++) {box(i*37,0,2,1350,'#6764a251');box(0,i*37,1080,2,'#6764a251');}
            for(let i=0;i<4;i++) photo(i,21);
            ribbon('PHOTO DUMP',300,124,470,88,a,paper,-.11);
            burst(c,544,681,120,'#f5ff65',13,.7); text('OK!',544,690,71,k,155,display);
            spin(585,1164,-.11,()=>text(v.Catatan,585,1164,98,k,825,script));
            text(v.Tanggal,803,79,32,k,440,mono);
        },
    },
    {
        id:'before-after', name:'Before and After', category:'Minimalist', ratio:'1:1', effect:'Moving shine', compare:true,
        palette:[ink,'#ddff32',paper], slots:[[0,0,1080,920],[0,0,1080,920]],
        fields:{Awal:'BEFORE', Akhir:'AFTER'},
        draw({c,w,options,text,box,photo,circle,values:v,k,a,b}) {
            const x=(options.compare??.5)*w;
            photo(0);
            c.save(); c.beginPath(); c.rect(x,0,w,920); c.clip(); photo(1); c.restore();
            box(x-4,0,8,920,a); circle(x,460,53,a); text('‹ ›',x,450,61,b,83);
            text(v.Awal,262,970,53,k,485,display); text(v.Akhir,803,970,53,a,485,display);
        },
    },
    {
        id:'starter-pack', name:'Starter Pack', category:'Streetwear', ratio:'1:1', effect:'Emboss',
        palette:['#f8f1de','#f1562c',ink], slots:[[60,224,538,735],[698,204,300,191,-.08],[661,466,342,196,.12],[700,722,265,217,-.04]],
        fields:{Judul:'Sunday starter pack', Item1:'Ngopi',Item2:'Jalan sore',Item3:'Hunting foto'},
        draw({text,photo,ribbon,values:v,k,a}) {
            text(v.Judul,540,116,114,k,992,display);
            photo(0,7,k,58);
            for(let i=1;i<4;i++) {
                photo(i,16,paper,95); ribbon(v['Item'+i],728,134+259*i,213,65,a,paper,-.07);
            }
        },
    },
    {
        id:'character-card', name:'Character Card', category:'Pixel Art', effect:'Neon glow',
        palette:['#170b3e','#c0ff49',paper], slots:[[81,216,918,730]],
        fields:{Nama:'PIXIE', Skill:'Infinite laughs', Level:'09', Atribut:'LUCK +++'},
        draw({text,box,photo,ribbon,values:v,k,a,b}) {
            text(v.Nama,55,115,113,k,677,display,900,'left'); ribbon('LV.'+v.Level,863,115,304,87,a,b);
            photo(0,15,a);
            for(let i=0;i<15;i++) box(67+i*64,986,53,27,i<11?a:k);
            text(v.Skill,540,1092,64,k,910,mono); text(v.Atribut,540,1195,43,a,915,mono);
        },
    },
];
