// Original, programmatic fashion portraits. These never read the user's camera.
const samples = new Map();
const palettes = [
    ['#79b8ff', '#d8ff42', '#153bd6', '#fcad79', '#da684b', '#111328'],
    ['#ffc4d6', '#fa4b24', '#f7efe3', '#aa573c', '#713431', '#301120'],
    ['#ff713d', '#fff7cc', '#27243c', '#ffc49d', '#e08273', '#781e22'],
    ['#cee993', '#1247db', '#ffa3cb', '#e69161', '#a45039', '#261720'],
    ['#9f82f5', '#fcb931', '#0b4ab6', '#824031', '#53252a', '#141124'],
    ['#f3cf4b', '#fb7039', '#512770', '#f4a480', '#bc6758', '#382345'],
];

export function sample(index = 0) {
    const n = index % palettes.length;
    if (samples.has(n)) return samples.get(n);
    const [sky, lime, jacket, skin, shade, hair] = palettes[n];
    const dark = '#101225', white = '#fff9e8';
    const canvas = document.createElement('canvas');
    canvas.width = 840; canvas.height = 1020;
    const c = canvas.getContext('2d');
    c.scale(.75, .75);
    c.lineJoin = c.lineCap = 'round';
    function path(d, fill, stroke, width = 5) {
        const p = new Path2D(d);
        if (fill) { c.fillStyle = fill; c.fill(p); }
        if (stroke) { c.strokeStyle = stroke; c.lineWidth = width; c.stroke(p); }
    }
    function dot(x, y, r, color) {
        c.fillStyle = color; c.beginPath(); c.arc(x,y,r,0,Math.PI*2); c.fill();
    }
    function glint(x, y, r, color = white) {
        c.save(); c.translate(x,y); c.scale(r/40,r/40);
        path('M0 -48 Q3 -2 37 0 Q3 4 0 48 Q-4 4 -37 0 Q-3 -2 0 -48',color); c.restore();
    }
    const gradient = c.createLinearGradient(0,0,250,1360);
    gradient.addColorStop(0, sky); gradient.addColorStop(1, white);
    c.fillStyle = gradient; c.fillRect(0,0,1120,1360);
    dot(n%2 ? 815 : 318,540,380,white+'66');
    for (let i=0;i<18;i++) glint((i*209+34)%1120,(i*451)%1137,8+i%4*5);
    if (n%2) { c.translate(1120,0); c.scale(-1,1); }
    c.translate(550,610); c.rotate([-.14,.18,.06,-.21,.15,-.05][n]); c.translate(-550,-610);
    const long = n%3 !== 1;
    if (long) {
        path('M327 428 Q411 169 675 271 Q831 307 843 504 C864 774 1143 529 1094 885 Q1076 807 970 806 C1239 941 1130 1378 835 1263 L255 1092 C-163 917 308 742 293 560Z',hair,dark);
        path('M808 438 Q838 648 975 642 Q1090 642 1106 746 Q1044 647 955 708 Q796 768 808 438','#7984d2'+'66');
        path('M698 315 C970 401 767 662 1070 594 M844 503 C888 665 1061 535 1117 628 M315 468 C248 824 -43 678 130 993',null,hair,7);
    } else {
        for(let i=0;i<22;i++) dot(545+220*Math.cos(i*1.3),465+195*Math.sin(i*1.3),80+i%4*13,hair);
    }
    // Neck, ribbed collar, colour-block track jacket.
    path('M428 673 L396 888 L610 1049 L783 887 Q674 849 673 622Z',skin,dark);
    path('M444 688 L667 649 L747 891 L560 925 L473 817Z',shade);
    path('M405 787 Q491 947 703 835 L834 895 L965 1360 L102 1360 L253 923Z',dark);
    path('M404 854 Q644 1017 754 851 M506 912 L601 1072 L705 930',null,white,6);
    dot(601,1075,17,white);
    path('M-175 1460 Q-36 924 252 870 L224 754 L422 811 L602 1157 L736 828 L934 735 L894 875 Q1171 938 1330 1475Z',jacket,dark,9);
    path('M-136 1368 Q-2 995 262 912 L365 1011 L312 1033 L160 996 L323 1078 L124 1137Z M728 1014 L924 909 L1007 949 L857 999 L1050 973 L941 1022 L1180 1055 L851 1071 L987 1156Z',dark+'cc');
    path('M-76 1386 Q87 983 362 935 L403 969 Q146 1023 69 1422Z M835 877 Q1104 927 1210 1240 L1122 1240 Q1035 997 798 965Z',lime);
    path('M266 804 L428 869 L561 1090 L314 942Z M729 849 L924 755 L856 883 L661 1066Z',lime,dark);
    path('M260 854 L592 1154 L594 1397 M878 838 L616 1154 L618 1397',null,white,10);
    glint(788,1151,70,lime);
    // Face and individual features.
    path('M330 436 Q356 284 550 295 Q755 316 757 533 Q793 687 643 744 Q540 893 417 758 Q333 698 330 436Z',skin,dark);
    path('M677 398 L743 538 Q780 687 641 744 L559 801 Q701 684 675 583Z',shade);
    path('M681 570 Q748 479 771 564 Q788 638 685 647',skin,dark);
    path('M715 578 Q766 535 738 603 L711 613Z',shade);
    path('M487 514 Q488 582 456 624 Q479 650 510 637',shade,dark,4);
    path('M508 601 L491 617 L508 621Z',white);
    for(let i=0;i<18;i++) dot(400+(i*137)%232,592+(i*119)%33,2+ i%3,shade);
    path('M456 676 Q475 662 499 673 Q518 646 589 656 Q528 756 456 676','#c4283f',dark,3);
    path('M470 677 Q507 679 570 662 Q530 705 470 677',white);
    path('M498 699 Q513 706 535 694',null,'#ff926d',5);
    path('M345 460 Q399 419 470 477 Q384 458 345 460 M527 469 Q627 378 666 442 Q604 424 527 469',hair);
    if (long) {
        path('M410 336 C482 542 766 326 757 567 C874 328 669 196 510 250 Q302 224 279 502 Q393 469 410 336',hair);
        path('M486 282 Q635 221 756 392 L677 349 L706 376 Q598 297 486 282 M311 454 Q317 358 397 324 L367 366 L398 349Z','#fff7fa30');
        path('M427 321 Q444 434 587 412 M657 352 Q738 422 702 507',null,hair,6);
    }
    if (n%3 !== 2) {
        path('M281 481 Q428 462 488 498 L512 498 Q577 455 729 455 L727 493 Q706 499 699 542 C684 618 555 636 535 539 Q512 516 485 541 C462 629 350 605 331 554 L304 515 L282 512Z',lime,dark);
        path('M322 501 Q405 484 464 515 Q445 621 356 566Z M545 514 Q618 468 692 484 L675 547 Q595 625 545 514Z',dark);
        path('M343 501 L378 499 L435 567 L409 576Z M575 507 L608 495 L660 555 L631 570Z M619 489 L631 487 L673 536 L667 544Z','#ffffff47');
        glint(676,475,43);
    } else {
        path('M352 509 Q399 448 466 515 Q416 488 352 509 M546 510 Q621 438 678 488 Q585 485 546 510',hair);
        dot(417,515,19,dark); dot(594,506,19,dark); dot(421,507,6,white); dot(599,499,6,white);
    }
    dot(715,630,11,lime);
    path('M716 633 Q771 764 708 759 Q653 752 690 661',null,white,11);
    glint(712,752,51);
    samples.set(n,canvas);
    return canvas;
}
