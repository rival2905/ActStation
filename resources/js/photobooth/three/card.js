import * as T from 'three';
import { group, box, plane, glow, sparkles, clamp, paint, silver } from './shapes.js';

// Thin-film reflection based on viewing angle and a micro-etched diagonal pattern.
function foil(texture) {
    return new T.ShaderMaterial({
        uniforms: {
            art: { value: texture },
            time: { value: 0 },
            tilt: { value: 0 },
        },
        vertexShader: `
            varying vec2 coord;
            varying vec3 eye;
            void main() {
                coord = uv;
                vec4 projected = modelViewMatrix * vec4(position, 1.);
                eye = normalize(-projected.xyz) * mat3(modelViewMatrix);
                gl_Position = projectionMatrix * projected;
            }
        `,
        fragmentShader: `
            uniform sampler2D art;
            uniform float time, tilt;
            varying vec2 coord;
            varying vec3 eye;
            void main() {
                vec2 p = abs(coord - .5);
                vec2 q = max(p - vec2(.455, .47), 0.);
                if(length(q * vec2(.667, 1.)) > .03) discard;
                vec3 color = texture2D(art, coord).rgb;
                float d = coord.x - .56 * coord.y + eye.x * .44 + .18 * tilt;
                float wave = d * 6. + .37 * time;
                vec3 prism = .5 + .5 * cos(wave + vec3(0., 2.1, 4.2));
                float edge = smoothstep(.27, .499, max(p.x, p.y));
                float shine = pow(max(0., cos(d * 3.3 - time * 1.42)), 32.);
                float dust = fract(sin(dot(floor(coord * 220.), vec2(37.123, 17.77))) * 43758.);
                float sparkle = step(.984, dust) * pow(abs(sin(45. * d + 2. * time)), 7.);
                color += prism * (.11 * edge + .23 * shine + sparkle * edge);
                color += vec3(.086 * shine);
                gl_FragColor = vec4(color, 1.);
                #include <colorspace_fragment>
            }
        `,
    });
}

export function card(root, front, back) {
    const holder = group(root);
    const edge = paint(silver, .9, .178);
    const ratio = front.image.width / front.image.height;
    const height = Math.min(4.54, 4.68 / ratio);
    const width = height * ratio;
    const body = box(holder, edge, 0, 0, 0, width + .035, height + .035, .087, .043);
    const faces = [foil(front), foil(back || front)];
    const a = plane(holder, faces[0], 0, 0, .045, width, height);
    const b = plane(holder, faces[1], 0, 0, -.045, width, height);
    b.rotation.y = Math.PI;
    const aura = glow(root, 0x3e92ff, 0, 0, -1.21, 8, .58);
    const stars = sparkles(root, 131, 3, 0xffefa3, .125);
    const glint = glow(holder, 0xfffaff, 0, 0, .08, 1);
    let flip = 0, offset = 0, start;
    function turn() {
        flip = flip ? 0 : Math.PI;
    }
    return {
        size: [Math.max(3.8, width * 1.187), Math.max(4, height * 1.213)],
        targets: [a, b, body],
        flip: turn,
        up(hit, moved) { if (hit && !moved) turn(); },
        update(t, dt, { pointer, reducedMotion, orbit }) {
            if (start === undefined || t < start) start = t;
            const progress = reducedMotion ? 1 : clamp((t - start) / 1.45, 0, 1);
            const reveal = 1 - Math.pow(1 - progress, 3);
            offset = reducedMotion ? flip : T.MathUtils.damp(offset, flip, 7.4, dt);
            holder.rotation.y = offset + (reveal - 1) * 4.88 + (orbit ? Math.sin(t * 1.9) * .34 : 0);
            holder.rotation.z = (1 - reveal) * -.645;
            holder.position.y = (reveal - 1) * 1.38;
            holder.scale.setScalar(.66 + .34 * reveal);
            aura.material.opacity = .52 + (1 - reveal) * .41;
            stars.rotation.y = t * .195 + reveal;
            stars.rotation.z = t * .113;
            stars.scale.setScalar(.56 + reveal * .49);
            glint.position.set(width * (.438 * Math.sin(t * 1.37)), height * .5, offset > 1.57 ? -.083 : .083);
            glint.material.opacity = .2 + .58 * Math.pow(Math.cos(t * 1.34), 6);
            for (const material of faces) {
                material.uniforms.time.value = t;
                material.uniforms.tilt.value = pointer;
            }
        },
    };
}
