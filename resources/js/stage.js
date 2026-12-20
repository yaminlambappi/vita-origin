// The Vita-Origin stage. One bundle of threads is drawn behind (and, where a scene
// asks for it, in front of) the page. Each section names the form the threads
// take while it is in view; crossing a section boundary re-forms them.
//
// Forms: knot (a torus-knot ribbon), bus (lanes routed to elements on the page),
// ruled (a two-family ruled tower), signal (harmonic waves), spine (a quiet
// bundle at the edge) and pinch (a cable cinched through elements on the page).

export const FORMS = {knot: 0, bus: 1, ruled: 2, signal: 3, spine: 4, pinch: 5};

const VERTEX = `
attribute vec2 a_param;
uniform vec2 u_res;
uniform float u_dpr;
uniform float u_time;
uniform float u_threads;
uniform float u_mix;
uniform float u_isPoint;
uniform float u_pointSize;

uniform float u_formA;
uniform vec4 u_placeA;
uniform mat3 u_rotA;
uniform vec4 u_shapeA;
uniform vec4 u_extraA;
uniform vec2 u_cutA;
uniform vec2 u_anchorsA[8];
uniform float u_countA;

uniform float u_formB;
uniform vec4 u_placeB;
uniform mat3 u_rotB;
uniform vec4 u_shapeB;
uniform vec4 u_extraB;
uniform vec2 u_cutB;
uniform vec2 u_anchorsB[8];
uniform float u_countB;

varying float v_depth;
varying float v_k;
varying float v_s;
varying float v_alpha;
varying float v_glow;
varying float v_dissolve;
varying float v_gap;

const float TAU = 6.28318530718;
const float PI = 3.14159265359;

float hash(float n) { return fract(sin(n * 127.1 + 311.7) * 43758.5453); }

vec2 anchor(float which, int n) { return which < 0.5 ? u_anchorsA[n] : u_anchorsB[n]; }

vec2 pick(float which, float index) {
    vec2 r = anchor(which, 0);
    for (int n = 0; n < 8; n++) {
        if (float(n) == index) r = anchor(which, n);
    }
    return r;
}

vec3 project(vec3 P, mat3 rot, vec4 place) {
    vec3 q = rot * P;
    float persp = 4.2 / (4.2 - q.z);
    vec2 xy = q.xy * persp * place.z;
    xy.x *= u_res.y / u_res.x;
    return vec3(xy + place.xy, q.z);
}

vec3 knotPoint(float t, float p, float q) {
    float c = 1.0 + 0.45 * cos(q * t);
    return vec3(c * cos(p * t), c * sin(p * t), 0.45 * sin(q * t));
}

vec3 formKnot(float s, float k, vec4 place, mat3 rot, vec4 shape, vec2 cut) {
    float p = shape.x;
    float q = shape.y;
    float t = s * TAU;
    vec3 C = knotPoint(t, p, q);
    vec3 T = normalize(knotPoint(t + 0.002, p, q) - knotPoint(t - 0.002, p, q));
    vec3 core = vec3(cos(p * t), sin(p * t), 0.0);
    vec3 N = normalize(C - core);
    vec3 W = normalize(cross(T, N));
    float tw = shape.z * t + u_time * 0.21;
    vec3 across = cos(tw) * W + sin(tw) * N;
    vec3 normal = -sin(tw) * W + cos(tw) * N;
    float off = k - 0.5;
    float width = shape.w * (0.62 + 0.38 * sin(q * t + 0.6));
    float fray = 0.0;
    if (cut.y > 0.0) {
        float d = abs(fract(s - cut.x + 0.5) - 0.5);
        fray = 1.0 - smoothstep(cut.y, cut.y + 0.09, d);
    }
    float stratum = floor(k * 5.0 - 0.0001);
    float layer = stratum / 4.0 - 0.5;
    float strand = hash(floor(k * u_threads + 0.5)) - 0.5;
    float explode = place.w;
    vec3 P = C + across * (off * width * (1.0 + explode * 0.6) + layer * explode * 0.22)
        + normal * layer * explode * 0.62
        + (across * off * width * 2.4 + normal * strand * 0.5) * fray;
    return project(P, rot, place);
}

vec3 formRuled(float s, float k, vec4 place, mat3 rot, vec4 shape) {
    float i = floor(k * (u_threads - 1.0) + 0.5);
    float fam = mod(i, 2.0) > 0.5 ? 1.0 : -1.0;
    float theta = floor(i * 0.5) / (u_threads * 0.5) * TAU + u_time * 0.035;
    float sections = max(shape.x, 1.0);
    float seg = min(floor(s * sections), sections - 1.0);
    float u = s * sections - seg;
    float tw = shape.y * fam;
    float j0 = seg / sections;
    float j1 = (seg + 1.0) / sections;
    float rA = mix(1.0, shape.z, j0);
    float rB = mix(1.0, shape.z, j1);
    vec3 A = vec3(cos(theta + seg * tw) * rA, mix(-shape.w, shape.w, j0), sin(theta + seg * tw) * rA);
    vec3 B = vec3(cos(theta + (seg + 1.0) * tw) * rB, mix(-shape.w, shape.w, j1), sin(theta + (seg + 1.0) * tw) * rB);
    return project(mix(A, B, u), rot, place);
}

vec3 formBus(float s, float k, vec4 place, vec4 shape, float which, float count) {
    float pxY = 2.0 * u_dpr / u_res.y;
    float x = mix(-1.06, 1.06, s);
    float lanes = max(count, 1.0);
    float lane = min(floor(k * lanes), lanes - 1.0);
    float j = fract(k * lanes) - 0.5;
    float laneY = count > 0.5 ? pick(which, lane).y : mix(0.45, -0.45, lane / max(lanes - 1.0, 1.0));
    float bundle = place.y + (k - 0.5) * shape.w * pxY;
    float line = laneY + j * shape.z * pxY;
    float fan = smoothstep(shape.x, shape.y, x);
    float y = mix(bundle, line, fan);
    y += 0.0022 * sin(x * 15.0 + u_time * 0.8 + k * 11.0) * (1.0 - 0.7 * fan);
    return vec3(x, y, 0.0);
}

// Fourier partial sums of a square wave: thread k carries 1 + k * (terms - 1)
// odd harmonics, so the bundle fans from a pure sine to a ringing square.
vec3 formSignal(float s, float k, vec4 place, vec4 shape) {
    float pxY = 2.0 * u_dpr / u_res.y;
    float x = mix(-1.06, 1.06, s);
    float most = max(shape.x, 1.0);
    float terms = mix(1.0 + k * (most - 1.0), most, shape.w);
    float arg = shape.z * PI * (x - place.x) + u_time * 0.22;
    float sum = 0.0;
    for (int n = 1; n <= 16; n++) {
        float fn = float(n);
        float weight = clamp(terms - fn + 1.0, 0.0, 1.0);
        float h = 2.0 * fn - 1.0;
        sum += weight * sin(h * arg) / h;
    }
    float y = place.y + shape.y * 1.27324 * sum + (k - 0.5) * 2.0 * pxY;
    return vec3(x, y, 0.0);
}

vec3 formSpine(float s, float k, vec4 place, vec4 shape) {
    float pxX = 2.0 * u_dpr / u_res.x;
    float y = mix(1.06, -1.06, s);
    float x = shape.x + (k - 0.5) * shape.y * pxX + shape.z * pxX * sin(y * 4.0 + u_time * 0.35 + k * 3.0);
    return vec3(x, y, 0.0);
}

vec3 formPinch(float s, float k, vec4 place, vec4 shape, float which, float count) {
    float pxX = 2.0 * u_dpr / u_res.x;
    float pxY = 2.0 * u_dpr / u_res.y;
    bool vertical = shape.x > 0.5;
    float along = vertical ? mix(1.06, -1.06, s) : mix(-1.06, 1.06, s);
    float prevPos = vertical ? 1.3 : -1.3;
    float nextPos = vertical ? -1.3 : 1.3;
    float entry = vertical ? place.x : place.y;
    float prevCross = entry;
    float nextCross = entry;
    bool found = false;
    for (int n = 0; n < 8; n++) {
        if (float(n) >= count) break;
        vec2 a = anchor(which, n);
        float pos = vertical ? a.y : a.x;
        float cross = vertical ? a.x : a.y;
        bool passed = vertical ? (pos >= along) : (pos <= along);
        if (!found) {
            if (passed) {
                prevPos = pos;
                prevCross = cross;
                nextCross = cross;
            } else {
                nextPos = pos;
                nextCross = cross;
                found = true;
            }
        }
    }
    float u = clamp((along - prevPos) / (nextPos - prevPos), 0.0, 1.0);
    float center = mix(prevCross, nextCross, u * u * (3.0 - 2.0 * u));
    float spread = (k - 0.5) * (2.5 + shape.y * sin(PI * u));
    float wobble = sin(along * 18.0 + u_time * 0.9 + k * 7.0) * sin(PI * u) * 1.5;
    if (vertical) return vec3(center + (spread + wobble) * pxX, along, 0.0);
    return vec3(along, center + (spread + wobble) * pxY, 0.0);
}

vec3 scene(float which, float form, float s, float k, vec4 place, mat3 rot, vec4 shape, vec2 cut, float count) {
    if (form < 0.5) return formKnot(s, k, place, rot, shape, cut);
    if (form < 1.5) return formBus(s, k, place, shape, which, count);
    if (form < 2.5) return formRuled(s, k, place, rot, shape);
    if (form < 3.5) return formSignal(s, k, place, shape);
    if (form < 4.5) return formSpine(s, k, place, shape);
    return formPinch(s, k, place, shape, which, count);
}

float laneGlow(float form, float k, float count, float hover) {
    if (hover < -0.5 || form < 0.5 || form > 1.5) return 0.0;
    float lanes = max(count, 1.0);
    float lane = min(floor(k * lanes), lanes - 1.0);
    return abs(lane - hover) < 0.5 ? 1.0 : 0.0;
}

void main() {
    float s = a_param.x;
    float k = a_param.y;
    float thread = floor(k * (u_threads - 1.0) + 0.5);
    if (u_isPoint > 0.5) {
        float speed = 0.012 + 0.03 * hash(thread * 3.1 + a_param.x * 17.0);
        s = fract(a_param.x + u_time * speed);
    }
    vec3 A = scene(0.0, u_formA, s, k, u_placeA, u_rotA, u_shapeA, u_cutA, u_countA);
    vec3 B = scene(1.0, u_formB, s, k, u_placeB, u_rotB, u_shapeB, u_cutB, u_countB);
    float m = clamp(u_mix * 1.35 - hash(thread * 1.37) * 0.35, 0.0, 1.0);
    m = m * m * (3.0 - 2.0 * m);
    vec3 P = mix(A, B, m);
    gl_Position = vec4(P.xy, 0.0, 1.0);
    vec4 extra = mix(u_extraA, u_extraB, m);
    float glow = mix(laneGlow(u_formA, k, u_countA, u_extraA.z), laneGlow(u_formB, k, u_countB, u_extraB.z), m);
    gl_PointSize = u_pointSize * (1.0 + glow * 0.8);
    v_depth = P.z;
    v_k = k;
    v_s = s;
    v_alpha = u_isPoint > 0.5 ? extra.y : extra.x;
    v_glow = glow;
    v_dissolve = extra.w;
    vec2 cut = m < 0.5 ? u_cutA : u_cutB;
    float gap = 0.0;
    if (cut.y > 0.0 && (m < 0.5 ? u_formA : u_formB) < 0.5) {
        gap = abs(fract(s - cut.x + 0.5) - 0.5) < cut.y ? 1.0 : 0.0;
    }
    v_gap = gap;
}`;

const FRAGMENT = `
precision mediump float;
uniform vec4 u_bands[8];
uniform float u_bandCount;
uniform float u_defaultInk;
uniform float u_side;
uniform float u_split;
uniform float u_pointPass;
varying float v_depth;
varying float v_k;
varying float v_s;
varying float v_alpha;
varying float v_glow;
varying float v_dissolve;
varying float v_gap;

float hash(float n) { return fract(sin(n * 127.1 + 311.7) * 43758.5453); }

void main() {
    if (u_side > 0.5 && v_depth <= u_split) discard;
    if (u_side > -0.5 && u_side < 0.5 && v_depth > u_split) discard;
    if (v_gap > 0.5) discard;
    if (v_dissolve > 0.002) {
        float cell = floor(v_s * 150.0) + floor(v_k * 64.0 + 0.5) * 157.0;
        if (hash(cell) < v_dissolve) discard;
    }
    float y = gl_FragCoord.y;
    float ink = u_defaultInk;
    for (int i = 0; i < 8; i++) {
        if (float(i) >= u_bandCount) break;
        vec4 b = u_bands[i];
        if (y >= b.x && y < b.y) ink = b.z;
    }
    vec3 inkLine = mix(vec3(0.788, 0.933, 0.098), vec3(0.894, 0.910, 0.855), v_k);
    vec3 paperLine = mix(vec3(0.788, 0.933, 0.098), vec3(0.894, 0.910, 0.855), v_k);
    vec3 color = mix(paperLine, inkLine, ink);
    float fade = mix(0.22, 1.0, smoothstep(-1.4, 1.3, v_depth));
    float a = v_alpha * fade * mix(0.3, 0.4, ink) * (1.0 + v_glow * 1.35);
    if (u_pointPass > 0.5) {
        vec2 c = gl_PointCoord - 0.5;
        if (dot(c, c) > 0.25) discard;
        color = mix(vec3(0.788, 0.933, 0.098), vec3(0.93, 0.95, 0.88), ink);
        a = v_alpha * (0.8 + 0.2 * v_glow);
    }
    a = clamp(a, 0.0, 1.0);
    gl_FragColor = vec4(color * a, a);
}`;

export const DEFAULTS = {
    knot: {place: [0.25, 0, 0.62, 0], turn: [0.35, -0.55, 0.2, 0.045], shape: [3, 5, 3, 0.34], tone: [1, 0]},
    bus: {place: [0, 0, 1, 0], turn: [0, 0, 0, 0], shape: [-0.95, -0.78, 4, 10], tone: [0.45, 0.45]},
    ruled: {place: [0.3, 0, 0.5, 0], turn: [0.3, 0.32, 0.1, 0], shape: [2, 2.3, 0.5, 1.3], tone: [1, 0]},
    signal: {place: [0, 0, 1, 0], turn: [0, 0, 0, 0], shape: [6, 0.2, 3, 0], tone: [1, 0.45]},
    spine: {place: [0, 0, 1, 0], turn: [0, 0, 0, 0], shape: [-0.94, 18, 3, 0], tone: [0.45, 0]},
    pinch: {place: [0, 0, 1, 0], turn: [0, 0, 0, 0], shape: [0, 56, 0, 0], tone: [0.55, 0.4]},
};

export function rotation(yaw, pitch, roll) {
    const cy = Math.cos(yaw), sy = Math.sin(yaw);
    const cp = Math.cos(pitch), sp = Math.sin(pitch);
    const cr = Math.cos(roll), sr = Math.sin(roll);
    // Rows of Rz * Rx * Ry, written out column-major for uniformMatrix3fv.
    const r00 = cr * cy - sr * sp * sy, r01 = -sr * cp, r02 = -cr * sy - sr * sp * cy;
    const r10 = sr * cy + cr * sp * sy, r11 = cr * cp, r12 = -sr * sy + cr * sp * cy;
    const r20 = cp * sy, r21 = -sp, r22 = cp * cy;
    return new Float32Array([r00, r10, r20, r01, r11, r21, r02, r12, r22]);
}

function compile(gl, type, source) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (gl.getShaderParameter(shader, gl.COMPILE_STATUS)) return shader;
    console.error(gl.getShaderInfoLog(shader));
    gl.deleteShader(shader);
    return null;
}

export function createRenderer(canvas, {threads = 64, samples = 520, packets = 140} = {}) {
    const gl = canvas.getContext('webgl', {alpha: true, antialias: true, premultipliedAlpha: true, powerPreference: 'low-power', preserveDrawingBuffer: false});
    if (!gl) return null;
    const vertex = compile(gl, gl.VERTEX_SHADER, VERTEX);
    const fragment = compile(gl, gl.FRAGMENT_SHADER, FRAGMENT);
    if (!vertex || !fragment) return null;
    const program = gl.createProgram();
    gl.attachShader(program, vertex);
    gl.attachShader(program, fragment);
    gl.linkProgram(program);
    gl.deleteShader(vertex);
    gl.deleteShader(fragment);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        console.error(gl.getProgramInfoLog(program));
        gl.deleteProgram(program);
        return null;
    }
    gl.useProgram(program);

    const params = new Float32Array(threads * samples * 2);
    const indices = new Uint16Array(threads * (samples - 1) * 2);
    let p = 0, n = 0;
    for (let i = 0; i < threads; i++) {
        for (let j = 0; j < samples; j++) {
            params[p++] = j / (samples - 1);
            params[p++] = i / (threads - 1);
            if (j < samples - 1) {
                indices[n++] = i * samples + j;
                indices[n++] = i * samples + j + 1;
            }
        }
    }
    const packetParams = new Float32Array(packets * 2);
    for (let i = 0; i < packets; i++) {
        packetParams[i * 2] = (i * 0.618034) % 1;
        packetParams[i * 2 + 1] = Math.floor(((i * 7919) % threads)) / (threads - 1);
    }
    const lineBuffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, lineBuffer);
    gl.bufferData(gl.ARRAY_BUFFER, params, gl.STATIC_DRAW);
    const packetBuffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, packetBuffer);
    gl.bufferData(gl.ARRAY_BUFFER, packetParams, gl.STATIC_DRAW);
    const indexBuffer = gl.createBuffer();
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, indexBuffer);
    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, indices, gl.STATIC_DRAW);
    const attribute = gl.getAttribLocation(program, 'a_param');
    gl.enableVertexAttribArray(attribute);

    const names = ['u_res', 'u_dpr', 'u_time', 'u_threads', 'u_mix', 'u_isPoint', 'u_pointPass', 'u_pointSize', 'u_bands', 'u_bandCount', 'u_defaultInk', 'u_side', 'u_split'];
    for (const side of ['A', 'B']) {
        for (const name of ['form', 'place', 'rot', 'shape', 'extra', 'cut', 'anchors', 'count']) names.push(`u_${name}${side}`);
    }
    const u = Object.fromEntries(names.map((name) => [name, gl.getUniformLocation(program, name)]));
    gl.uniform1f(u.u_threads, threads);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    gl.clearColor(0, 0, 0, 0);

    function setScene(side, scene) {
        gl.uniform1f(u[`u_form${side}`], scene.form);
        gl.uniform4fv(u[`u_place${side}`], scene.place);
        gl.uniformMatrix3fv(u[`u_rot${side}`], false, scene.rot);
        gl.uniform4fv(u[`u_shape${side}`], scene.shape);
        gl.uniform4fv(u[`u_extra${side}`], scene.extra);
        gl.uniform2fv(u[`u_cut${side}`], scene.cut);
        gl.uniform2fv(u[`u_anchors${side}`], scene.anchors);
        gl.uniform1f(u[`u_count${side}`], scene.count);
    }

    return {
        gl,
        threads,
        resize(ratio) {
            const w = Math.max(1, Math.round(canvas.clientWidth * ratio));
            const h = Math.max(1, Math.round(canvas.clientHeight * ratio));
            if (canvas.width !== w || canvas.height !== h) {
                canvas.width = w;
                canvas.height = h;
            }
            gl.viewport(0, 0, canvas.width, canvas.height);
        },
        draw(state) {
            gl.clear(gl.COLOR_BUFFER_BIT);
            if (state.skip) return;
            gl.uniform2f(u.u_res, canvas.width, canvas.height);
            gl.uniform1f(u.u_dpr, canvas.width / Math.max(1, canvas.clientWidth));
            gl.uniform1f(u.u_time, state.time);
            gl.uniform1f(u.u_mix, state.mix);
            gl.uniform4fv(u.u_bands, state.bands);
            gl.uniform1f(u.u_bandCount, state.bandCount);
            gl.uniform1f(u.u_defaultInk, state.defaultInk);
            gl.uniform1f(u.u_side, state.side);
            gl.uniform1f(u.u_split, state.split);
            setScene('A', state.a);
            setScene('B', state.b);
            gl.uniform1f(u.u_isPoint, 0);
            gl.uniform1f(u.u_pointPass, 0);
            gl.bindBuffer(gl.ARRAY_BUFFER, lineBuffer);
            gl.vertexAttribPointer(attribute, 2, gl.FLOAT, false, 0, 0);
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, indexBuffer);
            gl.drawElements(gl.LINES, indices.length, gl.UNSIGNED_SHORT, 0);
            if (state.packets) {
                gl.uniform1f(u.u_isPoint, 1);
                gl.uniform1f(u.u_pointPass, 1);
                gl.uniform1f(u.u_pointSize, 2.6 * (canvas.width / Math.max(1, canvas.clientWidth)));
                gl.bindBuffer(gl.ARRAY_BUFFER, packetBuffer);
                gl.vertexAttribPointer(attribute, 2, gl.FLOAT, false, 0, 0);
                gl.drawArrays(gl.POINTS, 0, packets);
            }
        },
        dispose() {
            gl.deleteBuffer(lineBuffer);
            gl.deleteBuffer(packetBuffer);
            gl.deleteBuffer(indexBuffer);
            gl.deleteProgram(program);
        },
    };
}

// Static scene object for one-off renders (lab plates and the director alike).
export function sceneState(form, {place, turn = [0, 0, 0, 0], shape, tone = [1, 0], hover = -1, dissolve = 0, cut = [0, 0], anchors = [], time = 0} = {}) {
    const base = DEFAULTS[form] || DEFAULTS.spine;
    const t = turn || base.turn;
    const list = new Float32Array(16);
    anchors.slice(0, 8).forEach(([x, y], i) => { list[i * 2] = x; list[i * 2 + 1] = y; });
    return {
        form: FORMS[form] ?? FORMS.spine,
        place: new Float32Array(place || base.place),
        rot: rotation(t[0] + time * (t[3] || 0), t[1], t[2]),
        shape: new Float32Array(shape || base.shape),
        extra: new Float32Array([(tone || base.tone)[0], (tone || base.tone)[1] ?? 0, hover, dissolve]),
        cut: new Float32Array(cut),
        anchors: list,
        count: Math.min(anchors.length, 8),
    };
}
