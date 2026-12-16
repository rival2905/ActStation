// Use outer eye corners to estimate local scale and roll. No face data survives this draw.
export function decorate(c, points, filter, now) {
    const w = c.canvas.width, h = c.canvas.height;
    const a = points[33], b = points[263];
    const angle = Math.atan2((b.y-a.y)*h,(b.x-a.x)*w);
    const scale = Math.hypot((b.x-a.x)*w,(b.y-a.y)*h)/200;
    if (!scale) return;
    const gold = '#ffd744', lime = '#d3ff64', blue = '#536bff', pink = '#ff5186', ink = '#111931';
    const poly = (coords, fill, line, width = 4) => {
        c.beginPath(); coords.forEach(([x,y])=>c.lineTo(x,y)); c.closePath();
        if (fill) { c.fillStyle = fill; c.fill(); }
        if (line) { c.lineWidth = width; c.strokeStyle = line; c.stroke(); }
    };
    const dot = (x,y,r,color) => {
        c.beginPath(); c.arc(x,y,r,0,Math.PI*2); c.fillStyle = color; c.fill();
    };
    const sparkle = (x,y,r,color) => {
        poly([[x-r,y],[x-r/4,y-r/4],[x,y-r*1.5],[x+r/4,y-r/4],[x+r,y],[x+r/4,y+r/4],[x,y+r*1.5],[x-r/4,y+r/4]],color);
    };
    c.save();
    c.lineJoin = 'round';
    if (filter === 'Neon Outline') {
        const oval = [10,338,297,332,284,251,389,356,454,323,361,288,397,365,379,378,400,377,152,148,176,149,150,136,172,58,132,93,234,127,162,21,54,103,67,109];
        c.shadowColor = '#27fefa'; c.shadowBlur = 14*scale;
        const edge = oval.map(i=>[points[i].x*w, points[i].y*h]);
        poly(edge,null,'#12dbfa',7*scale);
        poly(edge,null,'#fff',2*scale);
        c.restore();
        return;
    }
    c.translate((a.x+b.x)*w/2,(a.y+b.y)*h/2);
    c.rotate(angle); c.scale(scale,scale);
    switch (filter) {
        case 'Crown':
            poly([[-99,-111],[-136,-209],[-56,-165],[0,-245],[56,-165],[136,-209],[99,-111]],gold,'#ef9325',8);
            for (const x of [-136,0,136]) dot(x,x ? -209 : -245,15,gold);
            sparkle(0,-158,19,'white');
            break;
        case 'Sunglasses':
            poly([[-148,-35],[148,-35],[146,-8],[-146,-8]],ink);
            for (const x of [-71,71]) {
                c.beginPath(); c.roundRect(x-62,-31,124,83,30); c.fillStyle = ink; c.fill();
                c.strokeStyle = lime; c.lineWidth=6; c.stroke();
                poly([[x-34,17],[x-11,-17],[x+6,-17],[x-17,17]],'#fff8');
            }
            break;
        case 'Graduation Cap':
            poly([[-100,-97],[-100,-176],[100,-176],[100,-97],[0,-125]],ink);
            poly([[-194,-178],[0,-245],[194,-178],[0,-125]],'#23345a',ink);
            poly([[0,-178],[145,-145],[145,-36]],null,gold,6);
            dot(145,-38,13,gold);
            break;
        case 'Medal':
            poly([[-140,149],[-106,150],[0,270],[106,150],[140,149],[0,331]],blue,'white');
            dot(0,306,58,'#da8026'); dot(0,304,48,gold); sparkle(0,304,24,'white');
            break;
        case 'Wings':
            for (const side of [-1,1]) for (let j=0;j<5;j++) {
                c.beginPath(); c.ellipse((240-10*j)*side,60+j*42,112-14*j,30,side*(-0.88+0.18*j),0,Math.PI*2);
                c.fillStyle = '#fff'; c.fill(); c.strokeStyle='#9db8ec'; c.lineWidth=5; c.stroke();
            }
            break;
        case 'Sparkles':
        case 'Confetti':
            for (let j=0;j<22;j++) {
                const x = (j%2 ? -1 : 1)*(150+j*69%131);
                const y = (j*111 + now*0.056)%510 - 256;
                const color = [blue,gold,lime,pink,'white'][j%5];
                if (filter === 'Confetti') {
                    c.fillStyle = color; c.fillRect(x,y,13*Math.sin(j+now/280),23);
                } else sparkle(x,y,13+Math.sin(j+now/300)*8,j%3 ? gold : 'white');
            }
            break;
        case 'Face Paint':
            for (const x of [-1,1]) for (let j=0;j<3;j++) {
                c.fillStyle=[pink,'#fff',blue][j]; c.fillRect(69*x,45+j*13,47*x,12);
            }
            break;
        case 'Team Colors':
            for (const x of [-1,1]) {
                sparkle(96*x,63,26,x<0 ? blue : lime);
                sparkle(68*x,80,13,'white');
            }
            break;
        case 'Headband':
            poly([[-147,-115],[147,-115],[149,-61],[-149,-61]],lime,ink);
            c.fillStyle=ink; c.fillRect(-148,-96,296,10);
            break;
        case 'Party Hat':
            poly([[-111,-101],[-41,-311],[91,-126]],pink,'white');
            dot(-41,-311,23,gold);
            for(let i=0;i<3;i++) sparkle(-19+i*12,-222+i*38,13,lime);
    }
    c.restore();
}
