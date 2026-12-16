(() => {
    'use strict';

    const dribble = document.querySelector('#hoop-dribble');
    const toggle = document.querySelector('#hoop-motion');
    const fallback = document.querySelector('.hoop-stage .hoop-ball');
    const shadow = document.querySelector('.hoop-shadow');
    const canvas = dribble.querySelector('canvas');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const connection = navigator.connection;
    const THREE = window.THREE;
    if (!THREE) return;

    // Compute channels in object space so the recessed rubber and leather turn together.
    const vertexShader = `
        varying vec3 surface;
        void main() {
            surface = position;
            gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.);
        }
    `;
    const fragmentShader = `
        uniform mat3 normalMatrix;
        varying vec3 surface;

        void main() {
            vec3 p = normalize(surface);
            vec3 n = normalMatrix * p;
            float curve = abs(abs(p.x) - .48 - .37 * p.y * p.y);
            float seam = min(curve, min(abs(p.x), abs(p.y)));
            float panel = smoothstep(.016, .029, seam);
            float bevel = smoothstep(.017, .054, seam);

            // Stagger the rows of raised pebbles. Fade the relief below pixel size.
            vec2 uv = vec2(atan(p.z, p.x), asin(clamp(p.y, -1., 1.))) * 38.1972;
            float detail = 1. - smoothstep(.55, 1.1, length(fwidth(uv)));
            uv.x += .5 * mod(floor(uv.y), 2.);
            vec2 cell = fract(uv) - .5;
            float grain = max(0., 1. - 4. * dot(cell, cell)) * detail * bevel;
            float relief = bevel * .022 + grain * .0022;
            vec3 tangent = dFdx(n);
            vec3 bitangent = dFdy(n);
            vec3 dx = cross(bitangent, n);
            vec3 dy = cross(n, tangent);
            vec3 bumped = normalize(n * max(dot(tangent, dx), .000001)
                - dx * dFdx(relief) - dy * dFdy(relief));

            vec3 light = normalize(vec3(-.65, .85, .55));
            float diffuse = max(0., dot(bumped, light));
            float gloss = pow(max(0., dot(bumped, normalize(light + vec3(0.,0.,1.)))), 22.);
            float edge = pow(1. - max(n.z, 0.), 2.);
            float backlight = max(0., dot(bumped, normalize(vec3(.95,.3,-.45))));
            vec3 leather = vec3(.98, .365, .085) * (.89 + .14 * grain);
            vec3 albedo = mix(vec3(.067, .046, .041), leather, panel);
            vec3 color = albedo * (vec3(.33,.23,.25) + vec3(.88,1.,1.) * diffuse);
            color += vec3(.98,.83,.67) * gloss * (.12 + .18 * grain);
            color += vec3(.96,.42,.12) * pow(backlight, 3.) * .8;
            color += mix(vec3(.22,.31,.55), vec3(1.,.73,.32), smoothstep(-.5,.7,n.y)) * edge;
            gl_FragColor = vec4(color, 1.);
        }
    `;

    let renderer, scene, camera, ball;
    let visible = true;
    let enabled = true;
    let frame = 0;
    let started = 0;
    let rotation = 0;
    let failed = false;

    function build() {
        renderer = new THREE.WebGLRenderer({canvas, alpha: true, antialias: true, powerPreference: 'low-power'});
        scene = new THREE.Scene();
        camera = new THREE.OrthographicCamera(-1.04, 1.04, 1.04, -1.04, .1, 6);
        camera.position.z = 3;
        const material = new THREE.ShaderMaterial({
            vertexShader, fragmentShader, extensions: { derivatives: true },
        });
        ball = new THREE.Mesh(new THREE.SphereGeometry(1, 80, 56), material);
        scene.add(ball);
        ball.rotation.set(-.17, .22, -.46, 'ZXY');
        renderer.render(scene, camera);
        if (renderer.info.programs.some(program => program.diagnostics?.runnable === false)) {
            throw new Error('Basketball shader unavailable');
        }
    }

    function stop() {
        cancelAnimationFrame(frame);
        frame = 0;
        canvas.style.transform = '';
        shadow.style.transform = '';
        shadow.style.opacity = '';
    }

    function fail() {
        failed = true;
        stop();
        renderer?.dispose();
        toggle.hidden = dribble.hidden = true;
        fallback.hidden = false;
    }

    function animate(now) {
        // A dribble loses velocity on each impact. Time is measured in seconds.
        const elapsed = Math.max(0, (now - started) / 1000);
        let flight = .64;
        let time = elapsed;
        while (flight > .1 && time >= flight) {
            time -= flight;
            flight *= .57;
        }
        const height = flight > .1 ? 6.6 * time * (flight - time) : 0;
        canvas.style.transform = 'translateY(' + (-100 * height) + '%)';
        shadow.style.transform = 'scale(' + (1 + height * .5) + ')';
        shadow.style.opacity = String(1 - height * .8);
        ball.rotation.y = rotation + Math.PI * (1 - Math.exp(-3.3 * elapsed));
        ball.rotation.x = -.17 + height * .65;
        renderer.render(scene, camera);
        frame = flight > .1 ? requestAnimationFrame(animate) : 0;
    }

    function bounce() {
        if (frame || !enabled || !visible || document.hidden || dribble.hidden) return;
        rotation = ball.rotation.y;
        started = performance.now();
        frame = requestAnimationFrame(animate);
    }

    function sync() {
        stop();
        const restricted = reduced.matches || connection?.saveData;
        toggle.hidden = failed || restricted;
        toggle.setAttribute('aria-pressed', String(enabled));
        toggle.title = enabled ? 'Matikan animasi' : 'Aktifkan animasi';
        dribble.hidden = failed || restricted;
        dribble.disabled = !enabled;
        fallback.hidden = !dribble.hidden;
        if (dribble.hidden || !visible || document.hidden) return;
        try {
            if (!renderer) build();
            ball.rotation.x = -.17;
            renderer.render(scene, camera);
        } catch {
            fail();
        }
    }

    canvas.addEventListener('webglcontextlost', fail);
    dribble.addEventListener('click', bounce);
    toggle.addEventListener('click', () => {
        enabled = !enabled;
        sync();
        bounce();
    });
    document.addEventListener('visibilitychange', sync);
    reduced.addEventListener('change', sync);
    connection?.addEventListener('change', sync);
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            if (visible === entry.isIntersecting) return;
            visible = entry.isIntersecting;
            sync();
        }).observe(dribble.parentElement);
    }
    sync();
    bounce();
})();
