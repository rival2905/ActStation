/**
 * Continent Friends: cream rabbit explorer, sage coat, peach scarf and tiny compass.
 * Self-hosted THREE r128 only. No fetch, storage, analytics or idle render loop.
 * DOM: native #continent-mascot button > #continent-mascot-canvas;
 * #continent-mascot-fallback is its sibling; #continent-motion-toggle is a button.
 */
(() => {
    'use strict';

    function init() {
        const button = document.getElementById('continent-mascot');
        const canvas = document.getElementById('continent-mascot-canvas');
        const fallback = document.getElementById('continent-mascot-fallback');
        const toggle = document.getElementById('continent-motion-toggle');
        if (!button || !canvas || !fallback || !toggle || button.dataset.state === 'ready') return;

        const THREE = window.THREE;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        const connection = navigator.connection;
        const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
        let enabled = toggle.getAttribute('aria-pressed') !== 'false';
        let failed = !THREE;
        let lost = false;
        let inView = true;
        let pageActive = true;
        let renderer;
        let scene;
        let camera;
        let head;
        let leftEar;
        let rightEar;
        let openMouth;
        let closedMouth;
        let eyes = [];
        let frame = 0;
        let reaction = '';
        let reactionStart = 0;
        let reactionIndex = 0;
        let gazeX = 0;
        let gazeY = 0;
        let targetX = 0;
        let targetY = 0;
        let gazeUntil = 0;

        button.type = 'button';
        toggle.type = 'button';
        canvas.setAttribute('aria-hidden', 'true');
        const restricted = () => reduced.matches || Boolean(connection?.saveData);
        const active = () => enabled && !restricted() && !failed && !lost;
        const visible = () => active() && inView && pageActive && !document.hidden;

        function stop() {
            cancelAnimationFrame(frame);
            frame = 0;
            reaction = '';
            delete button.dataset.reaction;
            targetX = targetY = gazeX = gazeY = 0;
        }

        function updateUI() {
            const show = active() && button.dataset.state === 'ready';
            button.hidden = !show;
            fallback.toggleAttribute('hidden', show);
            toggle.hidden = false;
            toggle.disabled = restricted() || failed || lost;
            toggle.setAttribute('aria-pressed', String(show));
            toggle.textContent = failed || lost ? 'Animasi tidak tersedia'
                : restricted() ? 'Animasi nonaktif sesuai perangkat'
                    : show ? 'Matikan animasi' : 'Aktifkan animasi';
        }

        function fail() {
            failed = true;
            stop();
            delete button.dataset.state;
            if (renderer) renderer.dispose();
            updateUI();
        }

        function build() {
            renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'low-power' });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
            renderer.outputEncoding = THREE.sRGBEncoding;
            renderer.toneMapping = THREE.ACESFilmicToneMapping;
            renderer.toneMappingExposure = 1;
            renderer.setClearColor(0x000000, 0);
            scene = new THREE.Scene();
            camera = new THREE.OrthographicCamera(-2.3, 2.3, 3.5, -1.1, 0.1, 30);
            camera.position.set(0, 1.2, 8);
            camera.lookAt(0, 1.2, 0);
            scene.add(new THREE.HemisphereLight(0xfff6ea, 0xa8bda9, 0.7));
            const key = new THREE.DirectionalLight(0xffedda, 1.35);
            key.position.set(-3, 6, 7);
            scene.add(key);
            const rim = new THREE.DirectionalLight(0xcde7ee, 1.1);
            rim.position.set(4, 3, -3);
            scene.add(rim);

            const material = color => new THREE.MeshStandardMaterial({
                color: new THREE.Color(color).convertSRGBToLinear(), roughness: 0.88, metalness: 0, flatShading: true,
            });
            const cream = material(0xffe7c9);
            const muzzle = material(0xfff2df);
            const sage = material(0x7da590);
            const darkSage = material(0x547f70);
            const peach = material(0xe99d8b);
            const pink = material(0xefb2a4);
            const ink = material(0x374844);
            const gold = material(0xe8c47c);
            const leather = material(0xb88b67);
            const white = material(0xfffcf2);
            const sphere = new THREE.SphereGeometry(1, 20, 14);
            const softSphere = new THREE.SphereGeometry(1, 28, 20);
            const pebble = new THREE.IcosahedronGeometry(1, 1);

            function ellipsoid(parent, mat, position, scale, geometry = sphere) {
                const mesh = new THREE.Mesh(geometry, mat);
                mesh.position.set(...position);
                mesh.scale.set(...scale);
                parent.add(mesh);
                return mesh;
            }

            // Small floating meadow plinth grounds the full bust; transparent canvas stays page-owned.
            const island = new THREE.Mesh(new THREE.CylinderGeometry(1.12, 0.95, 0.18, 32), sage);
            island.position.set(0, -0.62, 0);
            scene.add(island);
            ellipsoid(scene, darkSage, [0, -0.52, 0], [1.06, 0.055, 0.73]);
            ellipsoid(scene, cream, [-0.87, -0.49, 0.3], [0.16, 0.09, 0.12], pebble);
            ellipsoid(scene, gold, [0.86, -0.48, 0.27], [0.13, 0.1, 0.12], pebble);
            const stem = ellipsoid(scene, darkSage, [-0.85, -0.25, -0.12], [0.026, 0.24, 0.026]);
            stem.rotation.z = -0.18;
            ellipsoid(scene, sage, [-0.95, -0.13, -0.12], [0.13, 0.055, 0.055]).rotation.z = -0.5;
            ellipsoid(scene, sage, [-0.75, -0.06, -0.12], [0.13, 0.055, 0.055]).rotation.z = 0.6;
            ellipsoid(scene, sage, [0, 0.1, 0], [0.68, 0.73, 0.43]);
            ellipsoid(scene, darkSage, [0, -0.42, 0.06], [0.61, 0.1, 0.4]);
            for (const side of [-1, 1]) {
                ellipsoid(scene, sage, [side * 0.59, 0.07, 0.02], [0.23, 0.43, 0.27]).rotation.z = side * 0.22;
                ellipsoid(scene, cream, [side * 0.6, -0.17, 0.26], [0.19, 0.2, 0.19]);
            }
            // Diagonal satchel strap, pocket and compass, all modeled rather than texture labels.
            ellipsoid(scene, leather, [0.14, 0.08, 0.428], [0.055, 0.49, 0.035]).rotation.z = -0.49;
            ellipsoid(scene, leather, [0.38, -0.24, 0.4], [0.22, 0.18, 0.11]);
            ellipsoid(scene, gold, [0.38, -0.22, 0.512], [0.035, 0.045, 0.02]);
            ellipsoid(scene, gold, [-0.29, 0.11, 0.434], [0.135, 0.135, 0.035]);
            ellipsoid(scene, muzzle, [-0.29, 0.11, 0.466], [0.104, 0.104, 0.016]);
            const needle = new THREE.Mesh(new THREE.ConeGeometry(0.032, 0.12, 3), peach);
            needle.position.set(-0.29, 0.135, 0.49);
            needle.rotation.z = -0.5;
            scene.add(needle);
            ellipsoid(scene, peach, [0, 0.58, 0.04], [0.51, 0.19, 0.43]);
            ellipsoid(scene, peach, [0.17, 0.35, 0.4], [0.14, 0.31, 0.055]).rotation.z = 0.28;
            ellipsoid(scene, pink, [0.05, 0.49, 0.47], [0.15, 0.12, 0.08]);

            head = new THREE.Group();
            head.position.set(0, 1.39, 0.03);
            scene.add(head);
            ellipsoid(head, cream, [0, 0, 0], [0.83, 0.77, 0.64], softSphere);
            function ear(side) {
                const group = new THREE.Group();
                group.position.set(side * 0.41, 0.5, -0.11);
                group.rotation.z = side * -0.18;
                ellipsoid(group, cream, [0, 0.62, 0], [0.245, 0.79, 0.2]);
                ellipsoid(group, pink, [0, 0.64, 0.164], [0.132, 0.57, 0.055]);
                head.add(group);
                return group;
            }
            leftEar = ear(-1);
            rightEar = ear(1);
            // A folded ear tip and tiny botanical pin give the explorer a distinct silhouette.
            ellipsoid(rightEar, cream, [0.02, 1.28, 0.045], [0.23, 0.16, 0.2]).rotation.z = -0.23;
            ellipsoid(head, darkSage, [-0.56, 0.57, 0.2], [0.23, 0.085, 0.07]).rotation.z = 0.48;
            ellipsoid(head, gold, [-0.5, 0.52, 0.27], [0.045, 0.045, 0.025]);
            ellipsoid(head, muzzle, [-0.18, -0.23, 0.558], [0.3, 0.23, 0.13]);
            ellipsoid(head, muzzle, [0.18, -0.23, 0.558], [0.3, 0.23, 0.13]);
            for (const side of [-1, 1]) {
                ellipsoid(head, pink, [side * 0.56, -0.18, 0.484], [0.15, 0.085, 0.037]);
                const eye = new THREE.Group();
                eye.position.set(side * 0.31, 0.065, 0.566);
                head.add(eye);
                ellipsoid(eye, white, [0, 0, 0], [0.158, 0.185, 0.055]);
                const pupil = ellipsoid(eye, ink, [0, -0.005, 0.052], [0.093, 0.126, 0.04], softSphere);
                ellipsoid(pupil, white, [-0.28, 0.35, 0.84], [0.24, 0.2, 0.2]);
                eyes.push({ eye, pupil });
            }
            ellipsoid(head, peach, [0, -0.17, 0.711], [0.105, 0.07, 0.055]);
            const smileCurve = new THREE.CatmullRomCurve3([
                new THREE.Vector3(-0.12, -0.33, 0.687),
                new THREE.Vector3(0, -0.38, 0.707),
                new THREE.Vector3(0.12, -0.33, 0.687),
            ]);
            closedMouth = new THREE.Mesh(new THREE.TubeGeometry(smileCurve, 12, 0.017, 6, false), ink);
            head.add(closedMouth);
            openMouth = new THREE.Group();
            openMouth.position.set(0, -0.355, 0.699);
            ellipsoid(openMouth, ink, [0, 0, 0], [0.115, 0.14, 0.033]);
            ellipsoid(openMouth, pink, [0, -0.067, 0.029], [0.067, 0.04, 0.012]);
            openMouth.visible = false;
            head.add(openMouth);
            resize();
        }

        function resize() {
            if (!renderer || lost || failed) return;
            // Parent owns size; hidden button still has a same-sized visible fallback sibling.
            const box = canvas.getBoundingClientRect();
            const fallbackBox = fallback.getBoundingClientRect();
            const width = clamp(Math.round(box.width || fallbackBox.width || 280), 1, 960);
            const height = clamp(Math.round(box.height || fallbackBox.height || 280), 1, 960);
            renderer.setSize(width, height, false);
            const halfHeight = Math.max(2.2, 1.5 * height / width);
            const halfWidth = halfHeight * width / height;
            camera.left = -halfWidth;
            camera.right = halfWidth;
            camera.top = halfHeight;
            camera.bottom = -halfHeight;
            camera.updateProjectionMatrix();
        }

        function pose(now) {
            const elapsed = reaction ? (now - reactionStart) / 1150 : 1;
            const pulse = elapsed < 1 ? Math.pow(Math.sin(Math.PI * elapsed), 2) : 0;
            head.rotation.set(-gazeY * 0.07, gazeX * 0.13, 0);
            head.position.y = 1.39;
            leftEar.rotation.z = 0.18;
            rightEar.rotation.z = -0.18;
            openMouth.visible = reaction === 'surprise' && pulse > 0.035;
            openMouth.scale.y = 0.45 + pulse * 0.85;
            closedMouth.visible = !openMouth.visible;
            closedMouth.scale.x = reaction === 'happy' ? 1 + pulse * 0.3 : 1;
            eyes.forEach(({ eye, pupil }, index) => {
                eye.scale.y = reaction === 'wink' && index === 1 ? 1 - pulse * 0.92 : 1;
                pupil.position.x = gazeX * 0.042;
                pupil.position.y = -0.005 + gazeY * 0.043;
            });
            if (reaction === 'surprise') {
                leftEar.rotation.z -= pulse * 0.14;
                rightEar.rotation.z += pulse * 0.14;
                head.position.y += pulse * 0.055;
            } else if (reaction === 'happy') {
                head.rotation.x += Math.sin(elapsed * Math.PI * 4) * pulse * 0.12;
                head.position.y += pulse * 0.08;
            } else if (reaction === 'wink') {
                head.rotation.z = -pulse * 0.12;
                rightEar.rotation.z -= pulse * 0.15;
            }
            if (elapsed >= 1 && reaction) {
                reaction = '';
                delete button.dataset.reaction;
            }
        }

        function draw(now) {
            frame = 0;
            if (!visible() || !renderer) return;
            gazeX += (targetX - gazeX) * 0.18;
            gazeY += (targetY - gazeY) * 0.18;
            if (now >= gazeUntil) {
                gazeX = targetX;
                gazeY = targetY;
            }
            pose(now);
            try {
                renderer.render(scene, camera);
                if (button.dataset.state !== 'ready') {
                    button.dataset.state = 'ready';
                    updateUI();
                }
            } catch {
                fail();
                return;
            }
            if (reaction || (now < gazeUntil && (Math.abs(targetX - gazeX) + Math.abs(targetY - gazeY) > 0.001))) requestDraw();
        }

        function requestDraw() {
            if (!frame && visible()) frame = requestAnimationFrame(draw);
        }

        function sync() {
            if (!active() || document.hidden || !pageActive || !inView) stop();
            if (active() && !renderer) {
                try { build(); } catch { fail(); return; }
            }
            updateUI();
            if (visible()) {
                resize();
                requestDraw();
            }
        }

        window.addEventListener('pointermove', event => {
            if (!visible() || event.pointerType === 'touch') return;
            const box = button.getBoundingClientRect();
            targetX = clamp((event.clientX - box.left - box.width * 0.5) / Math.max(box.width, 1), -1, 1);
            targetY = clamp((box.top + box.height * 0.45 - event.clientY) / Math.max(box.height, 1), -1, 1);
            gazeUntil = performance.now() + 600;
            requestDraw();
        }, { passive: true });
        document.addEventListener('pointerleave', () => {
            if (!visible()) return;
            targetX = targetY = 0;
            gazeUntil = performance.now() + 600;
            requestDraw();
        }, { passive: true });
        button.addEventListener('click', () => {
            if (!visible() || reaction) return;
            reaction = ['surprise', 'happy', 'wink'][reactionIndex++ % 3];
            reactionStart = performance.now();
            button.dataset.reaction = reaction;
            requestDraw();
        });
        toggle.addEventListener('click', () => {
            if (restricted() || failed || lost) return;
            enabled = !enabled;
            sync();
        });
        document.addEventListener('visibilitychange', sync);
        window.addEventListener('pagehide', () => { pageActive = false; stop(); });
        window.addEventListener('pageshow', () => { pageActive = true; sync(); });
        window.addEventListener('resize', () => { if (visible()) { resize(); requestDraw(); } }, { passive: true });
        if (reduced.addEventListener) reduced.addEventListener('change', sync);
        else reduced.addListener(sync);
        connection?.addEventListener?.('change', sync);
        canvas.addEventListener('webglcontextlost', event => {
            event.preventDefault();
            lost = true;
            stop();
            delete button.dataset.state;
            updateUI();
        });
        canvas.addEventListener('webglcontextrestored', () => { lost = false; sync(); });
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(entries => {
                inView = entries[0].isIntersecting;
                sync();
            }, { rootMargin: '40px' });
            // Observe stable wrapper, not button hidden by off/reduced-motion modes.
            observer.observe(button.parentElement);
        }
        if ('ResizeObserver' in window) {
            new ResizeObserver(() => {
                if (visible()) { resize(); requestDraw(); }
            }).observe(button.parentElement);
        }
        sync();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
})();
