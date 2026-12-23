import {
    Color,
    DoubleSide,
    Group,
    InstancedMesh,
    LatheGeometry,
    Mesh,
    MeshPhysicalMaterial,
    Object3D,
    PlaneGeometry,
    ShaderMaterial,
    SphereGeometry,
    SRGBColorSpace,
    Texture,
    Vector2,
} from 'three';

// Turn the cutout's silhouette into a closed radial profile. The same artwork
// supplies the projected front texture and the no-GPU poster.
function packageMesh(image, compact) {
    const probe = document.createElement('canvas');
    const width = (probe.width = 240);
    const height = (probe.height = 384);
    const ctx = probe.getContext('2d');
    ctx.drawImage(image, 0, 0, width, height);
    const pixels = ctx.getImageData(0, 0, width, height).data;
    const aspect = image.naturalWidth / image.naturalHeight;
    const profile = [];
    let center = 0;
    for (let y = height - 1; y >= 0; y -= compact ? 3 : 2) {
        const opaque = (x) => pixels[(y * width + x) * 4 + 3] > 123;
        let start = 0,
            end = width - 1;
        while (start < width && !opaque(start)) start++;
        while (end > start && !opaque(end)) end--;
        if (end - start < width * 0.09) continue;
        center += (start + end + 1) / (2 * width);
        profile.push(new Vector2(((end - start) * aspect) / (2 * width), 0.5 - (y + 0.5) / height));
    }
    if (!profile.length) throw new Error('Missing package silhouette');
    center /= profile.length;
    profile.unshift(new Vector2(0, profile[0].y));
    profile.push(new Vector2(0, profile.at(-1).y));
    const geometry = new LatheGeometry(profile, compact ? 48 : 96);
    const { position, uv } = geometry.attributes;
    for (let i = 0; i < position.count; i++) {
        uv.setXY(i, center + position.getX(i) / aspect, position.getY(i) + 0.5);
    }
    const map = new Texture(image);
    map.colorSpace = SRGBColorSpace;
    map.needsUpdate = true;
    const material = new MeshPhysicalMaterial({
        map,
        clearcoat: 0.42,
        clearcoatRoughness: 0.24,
        roughness: 0.54,
        alphaTest: 0.25,
    });
    return new Mesh(geometry, material);
}

// The moving sheet winds behind the shoulder and in front of the base.
// Surface derivatives drive reflected streaks and refracted studio light.
function ribbon(uniforms, compact) {
    const geometry = new PlaneGeometry(1, 1, compact ? 96 : 200, compact ? 8 : 16);
    const material = new ShaderMaterial({
        uniforms,
        side: DoubleSide,
        transparent: true,
        depthWrite: false,
        vertexShader: `
            uniform float time, travel, direction;
            varying vec2 st;
            varying vec3 vPosition;
            void main() {
                st = uv;
                float a = (uv.x-.5)*5.3 + .36 + travel*.85;
                float wave = time*1.3+uv.x*14.;
                float w = (uv.y-.5) * (.092+.044*sin(wave*.6)) * sin(uv.x*3.14159);
                float r = .39 + .034*sin(wave) + w*sin(a*3.+time) + .009*cos(uv.y*12.+wave);
                vec3 p = vec3(direction*r*sin(a), -.29+.125*a + .048*sin(2.*a+time*.68)
                    + w*cos(a*2.8+time*.8) + .006*sin(uv.y*19.+wave), .69*r*cos(a));
                vec4 eye = modelViewMatrix * vec4(p,1.);
                vPosition = eye.xyz;
                gl_Position = projectionMatrix * eye;
            }`,
        fragmentShader: `
            varying vec2 st;
            varying vec3 vPosition;
            uniform vec3 tint;
            uniform float time;
            uniform sampler2D studio;
            void main(){
                vec3 n = normalize(cross(dFdx(vPosition), dFdy(vPosition)));
                vec3 ray = refract(vec3(0.,0.,-1.),n,.75);
                vec3 light = texture2D(studio, vec2(.77,.4) + ray.xy*.55 + vec2(.08*sin(st.x*14.+time),0.)).rgb;
                float edge = pow(1.-abs(n.z),2.);
                float rim = smoothstep(.42,.5,abs(st.y-.5));
                float shine = pow(max(0., dot(n,normalize(vec3(-.4,.2,.9)))),12.);
                vec3 color = mix(light*tint,vec3(1.),min(1.,edge+shine+rim*.76));
                float alpha = (.36+edge*.38+rim*.43+shine*.2)*smoothstep(0.,.23,min(st.x,1.-st.x));
                gl_FragColor = vec4(color, alpha);
                #include <colorspace_fragment>
            }`,
    });
    return new Mesh(geometry, material);
}

function spray(uniforms, compact) {
    const drops = new InstancedMesh(
        new SphereGeometry(1, compact ? 10 : 18, compact ? 8 : 14),
        new ShaderMaterial({
            uniforms,
            transparent: true,
            depthWrite: false,
            vertexShader: `
            varying vec3 vNormal;
            void main(){
                vNormal = normalMatrix * mat3(instanceMatrix) * normal;
                gl_Position = projectionMatrix * modelViewMatrix * instanceMatrix * vec4(position, 1.);
            }`,
            fragmentShader: `
            uniform sampler2D studio;
            uniform vec3 tint;
            varying vec3 vNormal;
            void main(){
                vec3 n=normalize(vNormal);
                vec3 r=refract(vec3(0.,0.,-1.),n,.75);
                vec3 image=texture2D(studio,vec2(.76,.5)+r.xy).rgb;
                float edge=pow(1.-abs(n.z),1.3);
                float spark=pow(max(0.,dot(n,normalize(vec3(-.46,.5,.8)))),40.);
                vec3 color=mix(image*tint,vec3(.025,.18,.35),edge)+spark*1.8+smoothstep(.55,.9,edge);
                gl_FragColor=vec4(color,.76+.24*edge);
                #include <colorspace_fragment>
            }`,
        }),
        compact ? 18 : 42,
    );
    drops.frustumCulled = false;
    const bead = new Object3D();
    drops.userData.animate = (time, travel) => {
        for (let i = 0; i < drops.count; i++) {
            const a = i * 2.4 + time * 0.16 + travel * 0.7;
            const size = 0.003 + 0.019 * Math.pow(Math.abs(Math.sin(i * 54)), 8);
            bead.scale.set(size, size * (1.16 + 0.17 * Math.sin(a)), size);
            bead.rotation.z = a;
            bead.position.set(
                Math.cos(a) * (0.33 + 0.12 * Math.sin(i)),
                0.4 * Math.sin(i * 67.5) + 0.06 * Math.sin(a * 3),
                Math.sin(a) * 0.24,
            );
            if (Math.abs(bead.position.x) < 0.18) bead.position.z = -0.25;
            bead.updateMatrix();
            drops.setMatrixAt(i, bead.matrix);
        }
        drops.instanceMatrix.needsUpdate = true;
    };
    return drops;
}

export function createDrink(image, family, studio, compact) {
    const root = new Group();
    const bottle = packageMesh(image, compact);
    const direction = family === 'electrolyte' ? -1 : 1;
    const uniforms = {
        studio: { value: studio },
        time: { value: 0 },
        travel: { value: 0 },
        direction: { value: direction },
        tint: { value: new Color({ water: 0x9de1ff, electrolyte: 0x39ffbd, juice: 0xff9319 }[family]) },
    };
    const drops = spray(uniforms, compact);
    root.add(bottle, ribbon(uniforms, compact), drops);

    root.userData.animate = (time, travel, pointer, angle) => {
        uniforms.time.value = time;
        uniforms.travel.value = travel;
        bottle.rotation.set(
            0.055 * Math.cos(time * 0.82) + pointer.y * 0.14,
            0.12 * Math.sin(time * 0.7) + travel * 0.84 + pointer.x * 0.32,
            -angle + 0.046 * Math.sin(time * 0.88) + travel * 0.34,
            'ZXY',
        );
        bottle.position.y = 0.012 * Math.sin(time * 1.2);
        drops.userData.animate(time, travel);
    };
    return root;
}

// A shallow travelling surface joins the bottom of one chapter to the next.
// The crest and reflection field follow scroll in either direction.
export function createSurface(studio, compact) {
    const uniforms = {
        studio: { value: studio },
        phase: { value: 0 },
        strength: { value: 0 },
        tint: { value: new Color() },
    };
    const material = new ShaderMaterial({
        uniforms,
        transparent: true,
        side: DoubleSide,
        depthWrite: false,
        vertexShader: `
            varying vec2 st;
            varying vec3 point;
            uniform float phase;
            void main() {
                st=uv;
                vec3 p=position;
                float d=length((uv-vec2(.45,.5))*vec2(1.,.57));
                float ripple=sin(58.*d-9.*phase)*exp(-3.*d);
                p.z+=.25*uv.y;
                p.y=.08*sin(uv.x*7.+4.*phase)+.053*sin(uv.x*13.-2.*phase)
                    +.14*(uv.y-.5)+.05*ripple+.006*sin(uv.y*35.+phase*4.);
                point=p;
                gl_Position=projectionMatrix*modelViewMatrix*vec4(p,1.);
            }`,
        fragmentShader: `
            varying vec2 st;
            varying vec3 point;
            uniform vec3 tint;
            uniform float strength;
            uniform sampler2D studio;
            void main() {
                vec3 n=normalize(cross(dFdx(point),dFdy(point)));
                vec3 r=refract(vec3(0.,0.,-1.),n,.75);
                vec3 col=texture2D(studio,vec2(.4+.58*st.x,.4)+r.xy*.45).rgb;
                float shine=pow(abs(n.y),3.);
                float mask=sin(st.x*3.14159)*sin(st.y*3.14159);
                gl_FragColor=vec4(mix(col*tint,vec3(1.),shine),.64*mask*strength);
                #include <colorspace_fragment>
            }`,
    });
    const surface = new Mesh(new PlaneGeometry(1.15, 1, compact ? 58 : 120, compact ? 20 : 44), material);
    surface.userData.update = (position, color, time) => {
        surface.position.y = 0.5 - position;
        uniforms.strength.value = Math.sin(position * Math.PI) ** 2;
        uniforms.phase.value = position + 0.12 * time;
        uniforms.tint.value.set(color);
    };
    return surface;
}
