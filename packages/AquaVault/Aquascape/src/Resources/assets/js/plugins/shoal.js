/**
 * The outline of a tetra along its length: distance from the middle, top, bottom and half its thickness, in the units
 * its skin was painted in. The skin shows 2.62 of those units across and half as many down.
 */
const OUTLINE = [
    [0.995, 0.012, -0.014, 0.01], [0.95, 0.06, -0.062, 0.05], [0.88, 0.109, -0.109, 0.082], [0.78, 0.154, -0.156, 0.106],
    [0.64, 0.191, -0.197, 0.12], [0.48, 0.211, -0.223, 0.124], [0.3, 0.211, -0.227, 0.118], [0.12, 0.195, -0.209, 0.106],
    [-0.06, 0.17, -0.176, 0.09], [-0.24, 0.139, -0.139, 0.073], [-0.42, 0.105, -0.103, 0.053], [-0.58, 0.079, -0.077, 0.035],
    [-0.7, 0.066, -0.064, 0.02], [-0.8, 0.044, -0.042, 0.006],
];

/**
 * How long a fish is from nose to tail, in the units of its outline.
 */
const LENGTH = 2.26;

/**
 * Bend the fish into its swimming stroke and its turn, then turn and tip it towards where it is going.
 */
const VERTEX = `
    attribute vec3 place;
    attribute vec3 facing;
    uniform vec2 canvas;
    uniform vec2 middle;
    uniform float scale;
    uniform float yaw;
    uniform float pitch;
    uniform float stroke;
    uniform float effort;
    uniform float curl;
    varying vec2 skinAt;
    varying vec3 normal;

    void main() {
        float along = (1.0 - place.x) / 2.26;
        float sway = (0.012 + 0.2 * along * along) * effort * sin(stroke - along * 4.4) + curl * along * along;
        vec3 at = vec3(place.x, place.y + sway, place.z);

        at.xz = vec2(at.x * cos(pitch) - at.z * sin(pitch), at.x * sin(pitch) + at.z * cos(pitch));

        vec2 flat_ = vec2(at.x * cos(yaw) - at.y * sin(yaw), at.x * sin(yaw) + at.y * cos(yaw));
        float up = at.z + flat_.y * 0.09;

        normal = vec3(facing.x * cos(yaw) - facing.y * sin(yaw), facing.x * sin(yaw) + facing.y * cos(yaw), facing.z);
        skinAt = vec2(place.x / 2.62 + 0.5, 0.5 - place.z / 1.31);

        vec2 pixel = middle + vec2(flat_.x, -up) * scale;

        gl_Position = vec4(pixel.x / canvas.x * 2.0 - 1.0, 1.0 - pixel.y / canvas.y * 2.0, flat_.y * 0.3, 1.0);
    }
`;

/**
 * Paint the skin, with light from above, a glint as the fish turns, and the water dulling fish that are further back.
 */
const FRAGMENT = `
    precision mediump float;
    uniform sampler2D skin;
    uniform float haze;
    uniform float fade;
    uniform float isBody;
    varying vec2 skinAt;
    varying vec3 normal;

    void main() {
        vec4 colour = texture2D(skin, skinAt);

        if (isBody > 0.5) {
            vec3 n = normalize(normal);
            vec3 base = colour.rgb / max(colour.a, 0.01);
            float light = 0.9 + 0.16 * n.z + 0.1 * abs(n.y);
            float glint = pow(max(dot(n, normalize(vec3(0.25, -0.75, 0.6))), 0.0), 14.0) * 0.28;

            colour = vec4(base * light + glint, 1.0);
        }

        colour.rgb = mix(colour.rgb, vec3(0.70, 0.84, 0.77) * colour.a, haze);

        gl_FragColor = colour * fade;
    }
`;

/**
 * Get a number between two others.
 */
const between = (low, high) => low + Math.random() * (high - low);

/**
 * Bring an angle into the half turn either side of zero.
 */
const wrap = (angle) => Math.atan2(Math.sin(angle), Math.cos(angle));

/**
 * Get how far a number is between two others, eased at both ends.
 */
const ease = (low, high, value) => {
    const share = Math.max(0, Math.min(1, (value - low) / (high - low)));

    return share * share * (3 - 2 * share);
};

/**
 * Draws fish as solid shapes. Every tank on the page shares one, because a browser allows only a few of these.
 */
class Painter {
    /**
     * Set up the drawing surface, or leave it unusable where the browser has no 3D drawing.
     */
    constructor() {
        this.surface = document.createElement("canvas");

        this.gl = this.surface.getContext("webgl", { alpha: true, antialias: true, premultipliedAlpha: true });

        this.skins = new Map();

        if (! this.gl) {
            return;
        }

        const gl = this.gl;

        const program = gl.createProgram();

        [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, FRAGMENT]].forEach(([type, source]) => {
            const shader = gl.createShader(type);

            gl.shaderSource(shader, source);

            gl.compileShader(shader);

            gl.attachShader(program, shader);
        });

        gl.linkProgram(program);

        gl.useProgram(program);

        this.uniforms = Object.fromEntries(
            ["canvas", "middle", "scale", "yaw", "pitch", "stroke", "effort", "curl", "haze", "fade", "isBody"]
                .map((name) => [name, gl.getUniformLocation(program, name)]),
        );

        this.shape(program);

        gl.enable(gl.DEPTH_TEST);

        gl.enable(gl.BLEND);

        gl.cullFace(gl.FRONT);

        gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    }

    /**
     * Build the body as a ring of points at each step along the outline, and the fins as one thin sheet through it.
     */
    shape(program) {
        const gl = this.gl;

        const around = 20;

        const steps = 44;

        const points = [];

        const corners = [];

        for (let step = 0; step <= steps; step++) {
            const place = (step / steps) * (OUTLINE.length - 1);

            const index = Math.min(Math.floor(place), OUTLINE.length - 2);

            const share = place - index;

            const [x, top, bottom, thick] = OUTLINE[index].map((value, part) => {
                const [before, from, to, after] = [index - 1, index, index + 1, index + 2]
                    .map((at) => OUTLINE[Math.max(0, Math.min(OUTLINE.length - 1, at))][part]);

                return 0.5 * (2 * from + (to - before) * share + (2 * before - 5 * from + 4 * to - after) * share ** 2 + (3 * from - before - 3 * to + after) * share ** 3);
            });

            for (let turn = 0; turn < around; turn++) {
                const angle = (turn / around) * Math.PI * 2;

                const [side, rise] = [Math.cos(angle), Math.sin(angle)];

                points.push(x, side * thick, (top + bottom) / 2 + (rise * (top - bottom)) / 2, x > 0.7 ? (x - 0.7) * 2 : 0, side, rise);

                if (step < steps) {
                    const [here, next] = [step * around, (step + 1) * around];

                    const beside = (turn + 1) % around;

                    corners.push(here + turn, here + beside, next + turn, here + beside, next + beside, next + turn);
                }
            }
        }

        this.bodyCount = corners.length;

        const start = points.length / 6;

        for (let column = 0; column <= steps; column++) {
            const x = 1.3 - (column / steps) * 2.6;

            points.push(x, 0, 0.64, 0, 1, 0, x, 0, -0.64, 0, 1, 0);

            if (column < steps) {
                const corner = start + column * 2;

                corners.push(corner, corner + 1, corner + 2, corner + 1, corner + 3, corner + 2);
            }
        }

        this.finCount = corners.length - this.bodyCount;

        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());

        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(points), gl.STATIC_DRAW);

        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());

        gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(corners), gl.STATIC_DRAW);

        ["place", "facing"].forEach((name, index) => {
            const location = gl.getAttribLocation(program, name);

            gl.enableVertexAttribArray(location);

            gl.vertexAttribPointer(location, 3, gl.FLOAT, false, 24, index * 12);
        });
    }

    /**
     * Load a kind of fish's skin once, however many tanks use it.
     */
    load(source) {
        if (! this.skins.has(source)) {
            this.skins.set(source, new Promise((resolve, reject) => {
                const picture = new Image();

                picture.onload = () => {
                    const gl = this.gl;

                    const skin = gl.createTexture();

                    gl.bindTexture(gl.TEXTURE_2D, skin);

                    gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);

                    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, picture);

                    gl.generateMipmap(gl.TEXTURE_2D);

                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);

                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);

                    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

                    resolve(skin);
                };

                picture.onerror = reject;

                picture.src = source;
            }));
        }

        return this.skins.get(source);
    }

    /**
     * Draw fish onto a tank's canvas, each as { fish, fade }, the furthest first.
     */
    paint(canvas, group, box, unit, density) {
        const context = canvas.getContext("2d");

        context.clearRect(0, 0, canvas.width, canvas.height);

        if (! group.length || ! canvas.width || ! canvas.height) {
            return;
        }

        const gl = this.gl;

        if (this.surface.width < canvas.width || this.surface.height < canvas.height) {
            this.surface.width = Math.max(this.surface.width, canvas.width);

            this.surface.height = Math.max(this.surface.height, canvas.height);
        }

        gl.viewport(0, this.surface.height - canvas.height, canvas.width, canvas.height);

        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);

        gl.uniform2f(this.uniforms.canvas, canvas.width, canvas.height);

        group.forEach(({ fish, fade }) => {
            const { x, y, scale } = fish.placeIn(box, unit);

            gl.clear(gl.DEPTH_BUFFER_BIT);

            gl.bindTexture(gl.TEXTURE_2D, fish.skin);

            gl.uniform2f(this.uniforms.middle, x * density, y * density);

            gl.uniform1f(this.uniforms.scale, scale * density);

            gl.uniform1f(this.uniforms.yaw, fish.heading);

            gl.uniform1f(this.uniforms.pitch, fish.pitch);

            gl.uniform1f(this.uniforms.stroke, fish.stroke);

            gl.uniform1f(this.uniforms.effort, fish.effort);

            gl.uniform1f(this.uniforms.curl, fish.turning * -0.07);

            gl.uniform1f(this.uniforms.haze, fish.depth * 0.26);

            gl.uniform1f(this.uniforms.fade, fade);

            gl.enable(gl.CULL_FACE);

            gl.uniform1f(this.uniforms.isBody, 1);

            gl.drawElements(gl.TRIANGLES, this.bodyCount, gl.UNSIGNED_SHORT, 0);

            gl.disable(gl.CULL_FACE);

            gl.uniform1f(this.uniforms.isBody, 0);

            gl.drawElements(gl.TRIANGLES, this.finCount, gl.UNSIGNED_SHORT, this.bodyCount * 2);
        });

        context.drawImage(this.surface, 0, 0, canvas.width, canvas.height, 0, 0, canvas.width, canvas.height);
    }
}

let sharedPainter = null;

/**
 * Get the one painter every tank uses.
 */
const painter = () => sharedPainter ??= new Painter();

/**
 * One fish. It swims in a box one unit wide, high and deep, where a depth of 0 is the front glass.
 */
class Fish {
    /**
     * Put a fish somewhere in the tank.
     */
    constructor(skin, size) {
        this.skin = skin;
        this.size = size * between(0.86, 1.1);
        this.x = between(0.1, 0.9);
        this.y = between(0.1, 0.9);
        this.depth = between(0.05, 0.95);
        this.heading = Math.random() < 0.5 ? between(-0.3, 0.3) : Math.PI + between(-0.3, 0.3);
        this.turning = 0;
        this.speed = 0.04;
        this.climb = 0;
        this.pitch = 0;
        this.stroke = between(0, 6);
        this.effort = 0.6;
        this.wait = 0;
        this.choose();
    }

    /**
     * Pick somewhere new to go, near the point of interest when there is one, and how fast to go there.
     */
    choose(interest = null) {
        const isCurious = interest && Math.random() < 0.7;

        this.goal = isCurious
            ? { x: interest.x + between(-0.16, 0.16), y: interest.y + between(-0.16, 0.16), depth: between(0.05, 0.5) }
            : { x: between(0.02, 0.98), y: between(0.02, 0.98), depth: between(0, 1) };

        this.pace = Math.random() < 0.1 ? between(0.15, 0.2) : between(0.045, 0.095);

        this.wait = Math.random() < 0.3 ? between(0.8, 2.4) : 0;

        this.patience = between(5, 11);
    }

    /**
     * Hurry away from the middle of the tank.
     */
    startle() {
        this.goal = { x: this.x < 0.5 ? between(0, 0.2) : between(0.8, 1), y: between(0, 1), depth: between(0, 1) };

        this.pace = between(0.24, 0.34);

        this.wait = 0;

        this.patience = between(0.9, 1.5);
    }

    /**
     * Swim for a moment. Speed, turning and climbing all build up and die away, so nothing about it is sudden.
     */
    swim(seconds, interest) {
        const towards = (value, target, rate) => value + (target - value) * (1 - Math.exp(-rate * seconds));

        this.patience -= seconds;

        this.wait = Math.max(0, this.wait - seconds);

        const dx = this.goal.x - this.x;

        const deep = (this.goal.depth - this.depth) * 0.13;

        if (Math.hypot(dx, deep) < 0.07 || this.patience < 0) {
            this.choose(interest);
        }

        const pace = this.wait > 0 ? 0.014 : this.pace;

        this.speed = towards(this.speed, pace, pace > this.speed ? 1.5 : 0.8);

        const off = wrap(Math.atan2(deep, dx) - this.heading);

        const limit = 1.35 + this.speed * 5;

        this.turning = towards(this.turning, Math.max(-limit, Math.min(limit, off * 2.1)), 3.4);

        this.heading = wrap(this.heading + this.turning * seconds);

        this.climb = towards(this.climb, Math.max(-1, Math.min(1, (this.goal.y - this.y) * 3)), 1.1);

        this.x = Math.max(0, Math.min(1, this.x + Math.cos(this.heading) * this.speed * seconds));

        this.depth = Math.max(0, Math.min(1, this.depth + (Math.sin(this.heading) * this.speed * seconds) / 0.2));

        this.y = Math.max(0, Math.min(1, this.y + this.climb * (this.speed * 0.75 + 0.008) * seconds));

        this.pitch = towards(this.pitch, -this.climb * 0.26 * Math.min(1, this.speed * 14), 2.4);

        this.effort = towards(this.effort, 0.42 + Math.min(0.75, this.speed * 4 + Math.abs(this.turning) * 0.16), 2.6);

        this.stroke = (this.stroke + seconds * (4.6 + this.speed * 52)) % (Math.PI * 2);
    }

    /**
     * Drift away from any fish that is too close, mostly up or down, the way a loose shoal keeps its spacing.
     */
    giveRoom(shoal, seconds) {
        shoal.forEach((other) => {
            const dx = (this.x - other.x) / 0.26;

            const dy = (this.y - other.y) / 0.2;

            const gap = Math.hypot(dx, dy);

            if (other === this || gap >= 1) {
                return;
            }

            const push = (1 - gap) ** 2 * 0.1 * seconds;

            this.y = Math.max(0, Math.min(1, this.y + (dy < 0 ? -push : push)));

            this.x = Math.max(0, Math.min(1, this.x + (dx < 0 ? -push : push) * 0.35));
        });
    }

    /**
     * Get where the fish is on screen and how large, further back being smaller and nearer the middle.
     */
    placeIn(box, unit) {
        return {
            x: box.left + (0.5 + (this.x - 0.5) * (1 - this.depth * 0.12)) * box.width,
            y: box.top + this.y * (1 - this.depth * 0.1) * box.height,
            scale: (unit * this.size * (1 - this.depth * 0.38)) / LENGTH,
        };
    }
}

export default {
    install(app) {
        /**
         * Fish that live inside a tank picture. The picture goes in the default slot; fish at the back are drawn
         * behind it and fish at the front over it, so plants hide the ones swimming behind them.
         */
        app.component("v-shoal", {
            template: `
                <span class="absolute inset-0 block">
                    <slot name="behind"></slot>

                    <canvas ref="back" class="pointer-events-none absolute" aria-hidden="true"></canvas>

                    <slot></slot>

                    <canvas ref="front" class="pointer-events-none absolute" aria-hidden="true"></canvas>
                </span>
            `,

            props: {
                fish: { type: Array, default: () => [] },

                water: { type: Object, required: true },

                size: { type: Number, default: 0.1 },

                startled: { type: Boolean, default: false },
            },

            data() {
                return {
                    isInView: false,
                };
            },

            created() {
                this.shoal = [];

                this.interest = null;

                this.request = 0;

                this.detail = 1;

                this.slowFrames = 0;
            },

            async mounted() {
                this.pictures = [...this.$el.querySelectorAll("img")];

                if (! painter().gl) {
                    return;
                }

                const skins = await Promise.all(this.fish.map(({ sheet }) => painter().load(sheet)));

                if (! this.$refs.back) {
                    return;
                }

                this.shoal = this.fish.flatMap(({ count, scale }, index) => Array.from(
                    { length: count },
                    () => new Fish(skins[index], this.size * (scale ?? 1)),
                ));

                if (this.startled) {
                    this.shoal.forEach((fish) => fish.startle());
                }

                this.resizer = new ResizeObserver(() => this.measure());

                this.resizer.observe(this.$el);

                this.watcher = new IntersectionObserver(([entry]) => {
                    this.isInView = entry.isIntersecting;

                    this.play();
                });

                this.watcher.observe(this.$el);

                window.addEventListener("pointermove", this.notice, { passive: true });
            },

            beforeUnmount() {
                cancelAnimationFrame(this.request);

                this.resizer?.disconnect();

                this.watcher?.disconnect();

                window.removeEventListener("pointermove", this.notice);
            },

            methods: {
                /**
                 * Find where the water of the picture is on screen, whatever way the picture is fitted into its place.
                 */
                measure() {
                    const picture = this.pictures.at(-1);

                    const width = this.$el.clientWidth;

                    const height = this.$el.clientHeight;

                    if (! picture || ! width || ! height) {
                        return;
                    }

                    if (! picture.naturalWidth) {
                        picture.addEventListener("load", () => this.measure(), { once: true });

                        return;
                    }

                    const style = getComputedStyle(picture);

                    const ratios = [picture.clientWidth / picture.naturalWidth, picture.clientHeight / picture.naturalHeight];

                    const scale = style.objectFit === "cover" ? Math.max(...ratios) : Math.min(...ratios);

                    const [across, down] = style.objectPosition.split(" ").map((part) => parseFloat(part) / 100);

                    const shown = { width: picture.naturalWidth * scale, height: picture.naturalHeight * scale };

                    const left = picture.offsetLeft + (picture.clientWidth - shown.width) * across;

                    const top = picture.offsetTop + (picture.clientHeight - shown.height) * down;

                    this.box = {
                        left: left + this.water.left * shown.width,
                        top: top + this.water.top * shown.height,
                        width: (this.water.right - this.water.left) * shown.width,
                        height: (this.water.bottom - this.water.top) * shown.height,
                    };

                    this.unit = shown.height;

                    this.fitCanvases();

                    this.paint();
                },

                /**
                 * Lay the canvases over the water only, with room for a fish at its edges, as small as they can be.
                 */
                fitCanvases() {
                    const margin = this.unit * this.size * 0.75;

                    const left = Math.max(0, this.box.left - margin);

                    const top = Math.max(0, this.box.top - margin);

                    const width = Math.min(this.$el.clientWidth, this.box.left + this.box.width + margin) - left;

                    const height = Math.min(this.$el.clientHeight, this.box.top + this.box.height + margin) - top;

                    this.pool = { ...this.box, left: this.box.left - left, top: this.box.top - top };

                    const density = Math.max(1, this.detail * Math.min(2, window.devicePixelRatio || 1));

                    [this.$refs.back, this.$refs.front].forEach((canvas) => {
                        Object.assign(canvas.style, { left: `${left}px`, top: `${top}px`, width: `${width}px`, height: `${height}px` });

                        canvas.width = Math.round(width * density);

                        canvas.height = Math.round(height * density);
                    });

                    this.density = density;
                },

                /**
                 * Draw with less detail on a device that cannot keep up, so that the movement stays smooth.
                 */
                keepUp(pace) {
                    this.slowFrames = pace > 0.024 ? this.slowFrames + 1 : 0;

                    if (this.slowFrames < 30 || this.detail <= 0.5) {
                        return;
                    }

                    this.detail *= 0.7;

                    this.slowFrames = 0;

                    this.fitCanvases();
                },

                /**
                 * Let the fish take an interest in a pointer that is over the water.
                 */
                notice(event) {
                    if (! this.box || ! this.isInView) {
                        return;
                    }

                    const frame = this.$el.getBoundingClientRect();

                    const x = (event.clientX - frame.left - this.box.left) / this.box.width;

                    const y = (event.clientY - frame.top - this.box.top) / this.box.height;

                    const isOver = x > -0.1 && x < 1.1 && y > -0.2 && y < 1.2;

                    if (isOver && ! this.interest) {
                        this.shoal.forEach((fish) => fish.choose({ x, y }));
                    }

                    this.interest = isOver ? { x, y } : null;
                },

                /**
                 * Swim while the tank is in view, or keep the fish still for a shopper who asked for less motion.
                 */
                play() {
                    cancelAnimationFrame(this.request);

                    if (! this.isInView || this.$motion.prefersStillness()) {
                        return;
                    }

                    let last = null;

                    let pace = 1 / 60;

                    const step = (now) => {
                        const passed = last === null ? pace : Math.max(0, Math.min(0.05, (now - last) / 1000));

                        last = now;

                        pace += (passed - pace) * 0.2;

                        this.shoal.forEach((fish) => {
                            fish.swim(pace, this.interest);

                            fish.giveRoom(this.shoal, pace);
                        });

                        this.keepUp(pace);

                        this.paint();

                        this.request = requestAnimationFrame(step);
                    };

                    this.request = requestAnimationFrame(step);
                },

                /**
                 * Draw every fish behind the plants, and those near the front over them too, so that a fish coming
                 * forward slips out from behind a leaf instead of jumping in front of it.
                 */
                paint() {
                    if (! this.pool || ! this.$refs.back) {
                        return;
                    }

                    const shoal = [...this.shoal].sort((one, other) => other.depth - one.depth);

                    const front = shoal
                        .map((fish) => ({ fish, fade: 1 - ease(0.4, 0.6, fish.depth) }))
                        .filter(({ fade }) => fade > 0);

                    const back = shoal
                        .filter((fish) => fish.depth > 0.4)
                        .map((fish) => ({ fish, fade: 1 }));

                    painter().paint(this.$refs.back, back, this.pool, this.unit, this.density);

                    painter().paint(this.$refs.front, front, this.pool, this.unit, this.density);
                },
            },
        });
    },
};
