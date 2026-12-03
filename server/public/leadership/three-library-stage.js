import * as THREE from '/leadership/vendor/three-library-vendor.min.js';

function createWoodTexture() {
    const c = document.createElement('canvas');
    c.width = 256;
    c.height = 256;
    const ctx = c.getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 256, 0);
    grad.addColorStop(0, '#2a120b');
    grad.addColorStop(0.5, '#3f1c11');
    grad.addColorStop(1, '#260f08');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 256, 256);

    for (let i = 0; i < 90; i++) {
        const x = Math.random() * 256;
        const w = 1 + Math.random() * 4;
        ctx.fillStyle = i % 2 === 0 ? 'rgba(18, 6, 3, 0.25)' : 'rgba(116, 58, 28, 0.14)';
        ctx.fillRect(x, 0, w, 256);
    }
    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    return tex;
}

function createParchmentTexture(isLeft) {
    const c = document.createElement('canvas');
    c.width = 512;
    c.height = 512;
    const ctx = c.getContext('2d');

    const grad = ctx.createLinearGradient(isLeft ? 512 : 0, 0, isLeft ? 0 : 512, 0);
    grad.addColorStop(0, '#c89b55');
    grad.addColorStop(0.09, '#f2dfba');
    grad.addColorStop(0.32, '#fff7e6');
    grad.addColorStop(0.85, '#faecd0');
    grad.addColorStop(1, '#e6cc9a');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 512, 512);

    // Viền khung mạ vàng tinh tế trên trang sách
    ctx.strokeStyle = 'rgba(186, 134, 46, 0.45)';
    ctx.lineWidth = 3;
    ctx.strokeRect(34, 34, 444, 444);
    ctx.strokeStyle = 'rgba(148, 28, 36, 0.25)';
    ctx.lineWidth = 1.5;
    ctx.strokeRect(44, 44, 424, 424);

    // Chữ chương & dòng chữ thanh mảnh cổ điển
    ctx.fillStyle = 'rgba(125, 22, 30, 0.55)';
    ctx.font = 'bold 20px Georgia, serif';
    ctx.textAlign = 'center';
    ctx.fillText(isLeft ? 'NHÀ SÁCH PHÚC THỊNH' : 'TINH HOA TRI THỨC', 256, 84);

    ctx.fillStyle = 'rgba(92, 58, 26, 0.34)';
    for (let y = 122; y <= 430; y += 22) {
        const lineW = 310 + ((y * 17) % 52);
        const startX = (512 - lineW) / 2;
        ctx.fillRect(startX, y, lineW, 3);
    }

    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

function createLeatherBookTexture(bgHex, accentHex) {
    const c = document.createElement('canvas');
    c.width = 256;
    c.height = 384;
    const ctx = c.getContext('2d');
    ctx.fillStyle = bgHex;
    ctx.fillRect(0, 0, 256, 384);

    ctx.strokeStyle = accentHex;
    ctx.lineWidth = 5;
    ctx.strokeRect(18, 18, 220, 348);
    ctx.lineWidth = 1.8;
    ctx.strokeRect(28, 28, 200, 328);

    // Gân gáy sách & họa tiết ánh kim trung tâm
    ctx.fillStyle = 'rgba(255, 228, 155, 0.22)';
    for (const bandY of [76, 192, 308]) {
        ctx.fillRect(0, bandY - 3, 28, 6);
    }

    ctx.beginPath();
    ctx.arc(128, 178, 36, 0, Math.PI * 2);
    ctx.strokeStyle = accentHex;
    ctx.lineWidth = 2.5;
    ctx.stroke();

    ctx.fillStyle = accentHex;
    ctx.beginPath();
    ctx.arc(128, 178, 8, 0, Math.PI * 2);
    ctx.fill();

    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

function createGlowDotTexture() {
    const c = document.createElement('canvas');
    c.width = 64;
    c.height = 64;
    const ctx = c.getContext('2d');
    const g = ctx.createRadialGradient(32, 32, 0, 32, 32, 32);
    g.addColorStop(0, 'rgba(255, 248, 215, 1)');
    g.addColorStop(0.3, 'rgba(255, 214, 118, 0.85)');
    g.addColorStop(0.7, 'rgba(220, 145, 42, 0.24)');
    g.addColorStop(1, 'rgba(220, 145, 42, 0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, 64, 64);
    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

function buildLibraryShelfBay(woodMat, goldMat, width, height, depth, shelvesCount, spineColors, spineInstanceMatrices, spineInstanceColors, offsetObj) {
    const bay = new THREE.Group();
    const plankGeo = new THREE.BoxGeometry(width, 0.14, depth);
    const sideGeo = new THREE.BoxGeometry(0.18, height, depth + 0.08);
    const backGeo = new THREE.BoxGeometry(width, height, 0.1);
    const crownGeo = new THREE.BoxGeometry(width + 0.34, 0.22, depth + 0.22);
    const trimGeo = new THREE.BoxGeometry(width + 0.06, 0.035, 0.04);

    const back = new THREE.Mesh(backGeo, woodMat);
    back.position.set(0, 0, -depth / 2);
    bay.add(back);

    const leftWall = new THREE.Mesh(sideGeo, woodMat);
    leftWall.position.set(-width / 2, 0, 0);
    bay.add(leftWall);

    const rightWall = new THREE.Mesh(sideGeo, woodMat);
    rightWall.position.set(width / 2, 0, 0);
    bay.add(rightWall);

    const crown = new THREE.Mesh(crownGeo, woodMat);
    crown.position.set(0, height / 2 + 0.08, 0.06);
    bay.add(crown);

    const crownTrim = new THREE.Mesh(trimGeo, goldMat);
    crownTrim.position.set(0, height / 2 - 0.02, depth / 2 + 0.09);
    bay.add(crownTrim);

    const dummy = new THREE.Object3D();
    const clr = new THREE.Color();
    const bayWorld = new THREE.Matrix4();
    bay.position.copy(offsetObj.pos);
    bay.rotation.copy(offsetObj.rot);
    bay.updateMatrixWorld(true);

    const stepY = height / shelvesCount;
    for (let s = 0; s <= shelvesCount; s++) {
        const sy = -height / 2 + s * stepY;
        const plank = new THREE.Mesh(plankGeo, woodMat);
        plank.position.set(0, sy, 0);
        bay.add(plank);

        const shelfTrim = new THREE.Mesh(trimGeo, goldMat);
        shelfTrim.position.set(0, sy + 0.055, depth / 2 + 0.01);
        bay.add(shelfTrim);

        if (s < shelvesCount) {
            let cursorX = -width / 2 + 0.22;
            while (cursorX < width / 2 - 0.22) {
                const bw = 0.095 + Math.random() * 0.075;
                const bh = stepY * (0.64 + Math.random() * 0.24);
                const bd = depth * (0.68 + Math.random() * 0.14);
                const tiltZ = Math.random() > 0.86 ? (Math.random() - 0.5) * 0.14 : 0;

                dummy.position.set(cursorX + bw * 0.5, sy + 0.07 + bh * 0.5, 0.08);
                dummy.rotation.set(0, 0, tiltZ);
                dummy.scale.set(bw, bh, bd);
                dummy.updateMatrix();
                bayWorld.multiplyMatrices(bay.matrixWorld, dummy.matrix);
                spineInstanceMatrices.push(bayWorld.clone());

                const hex = spineColors[Math.floor(Math.random() * spineColors.length)];
                clr.set(hex).offsetHSL((Math.random() - 0.5) * 0.02, 0, (Math.random() - 0.5) * 0.06);
                spineInstanceColors.push(clr.clone());

                cursorX += bw + 0.018;
            }
        }
    }

    return bay;
}

function sculptBookWingGeometry(width, height, isRight) {
    const geo = new THREE.PlaneGeometry(width, height, 24, 8);
    const pos = geo.attributes.position;
    for (let i = 0; i < pos.count; i++) {
        const px = pos.getX(i);
        // u in [0, 1] từ gáy sách ra mép ngoài
        const u = isRight ? (px + width * 0.5) / width : (width * 0.5 - px) / width;
        // Tạo độ cong trang sách mở tự nhiên (vồng lên ở giữa, hạ nhẹ ở mép ngoài)
        const archZ = Math.sin(u * Math.PI) * 0.19 - u * 0.04;
        pos.setZ(i, archZ);
    }
    geo.computeVertexNormals();
    return geo;
}

function createBeveledFloatingBook(coverTex, fallbackHex, goldMat, pageCreamMat) {
    const grp = new THREE.Group();
    const coverMat = coverTex
        ? new THREE.MeshStandardMaterial({ map: coverTex, roughness: 0.42, metalness: 0.15 })
        : new THREE.MeshStandardMaterial({ color: fallbackHex, roughness: 0.46, metalness: 0.22 });

    const pageBlock = new THREE.Mesh(new THREE.BoxGeometry(0.46, 0.66, 0.085), pageCreamMat);
    grp.add(pageBlock);

    const frontCover = new THREE.Mesh(new THREE.BoxGeometry(0.49, 0.69, 0.018), coverMat);
    frontCover.position.z = 0.05;
    grp.add(frontCover);

    const backCover = new THREE.Mesh(new THREE.BoxGeometry(0.49, 0.69, 0.018), coverMat);
    backCover.position.z = -0.05;
    grp.add(backCover);

    const spineMat = new THREE.MeshStandardMaterial({ color: 0x690d16, roughness: 0.36, metalness: 0.35 });
    const spine = new THREE.Mesh(new THREE.BoxGeometry(0.025, 0.69, 0.118), spineMat);
    spine.position.x = -0.245;
    grp.add(spine);

    const spineTrim = new THREE.Mesh(new THREE.BoxGeometry(0.03, 0.04, 0.122), goldMat);
    spineTrim.position.set(-0.245, 0.22, 0);
    grp.add(spineTrim);

    const spineTrim2 = spineTrim.clone();
    spineTrim2.position.y = -0.22;
    grp.add(spineTrim2);

    return grp;
}

export async function mountLuxuryLibraryStage({ root, canvas, fallbackEl, tier }) {
    const isMobile = tier === 'mobile';
    const isTablet = tier === 'tablet';

    const renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: !isMobile,
        alpha: true,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.5 : 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.NoToneMapping;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x280509);
    scene.fog = new THREE.FogExp2(0x2b0509, 0.068);

    const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 45);
    const baseCamZ = isMobile ? 5.95 : 5.15;
    const baseCamY = isMobile ? 0.06 : 0.05;
    camera.position.set(0, baseCamY, baseCamZ + 0.9);

    // Ánh sáng điện ảnh: đỏ đô trầm + vàng ánh kim ấm từ đỉnh vòm & cuốn sách mở
    const ambient = new THREE.AmbientLight(0xffe0b2, 0.95);
    scene.add(ambient);

    const crownLight = new THREE.SpotLight(0xffcf73, 44, 24, Math.PI * 0.34, 0.65, 1.4);
    crownLight.position.set(0.1, 5.4, 2.2);
    crownLight.target.position.set(0, -0.3, -1.8);
    scene.add(crownLight, crownLight.target);

    const bookGlowLight = new THREE.PointLight(0xffc966, 16, 8.5, 1.6);
    bookGlowLight.position.set(0.05, -1.25, 1.8);
    scene.add(bookGlowLight);

    const backRimLight = new THREE.DirectionalLight(0xffdca0, 1.35);
    backRimLight.position.set(-2.5, 3.5, -4);
    scene.add(backRimLight);

    // Vật liệu dùng chung
    const woodTex = createWoodTexture();
    const woodMat = new THREE.MeshStandardMaterial({ map: woodTex, roughness: 0.72, metalness: 0.08 });
    const goldMat = new THREE.MeshStandardMaterial({ color: 0xdfb154, roughness: 0.28, metalness: 0.82 });
    const burgundyMat = new THREE.MeshStandardMaterial({ color: 0x5c0a12, roughness: 0.5, metalness: 0.18 });
    const pageCreamMat = new THREE.MeshStandardMaterial({ color: 0xf7ecd3, roughness: 0.85, metalness: 0.04 });

    // Nhóm hậu cảnh thư viện 3D sâu
    const libraryGroup = new THREE.Group();
    scene.add(libraryGroup);

    const spineColors = ['#7a1019', '#991b22', '#4c090e', '#c68d2d', '#e4b85b', '#4d2b18', '#68381c', '#dfd0b4'];
    const spineMatrices = [];
    const spineClrList = [];

    const shelfSpecs = isMobile
        ? [
              { pos: new THREE.Vector3(-2.65, 0.2, -4.4), rot: new THREE.Euler(0, 0.42, 0), w: 2.6, h: 6.2, s: 5 },
              { pos: new THREE.Vector3(2.65, 0.2, -4.4), rot: new THREE.Euler(0, -0.42, 0), w: 2.6, h: 6.2, s: 5 },
              { pos: new THREE.Vector3(0, 0.35, -6.2), rot: new THREE.Euler(0, 0, 0), w: 4.4, h: 6.5, s: 5 },
          ]
        : [
              { pos: new THREE.Vector3(-4.15, 0.2, -3.4), rot: new THREE.Euler(0, 0.62, 0), w: 2.9, h: 6.8, s: 6 },
              { pos: new THREE.Vector3(4.15, 0.2, -3.4), rot: new THREE.Euler(0, -0.62, 0), w: 2.9, h: 6.8, s: 6 },
              { pos: new THREE.Vector3(-2.25, 0.35, -6.2), rot: new THREE.Euler(0, 0.26, 0), w: 3.1, h: 7.0, s: 6 },
              { pos: new THREE.Vector3(2.25, 0.35, -6.2), rot: new THREE.Euler(0, -0.26, 0), w: 3.1, h: 7.0, s: 6 },
              { pos: new THREE.Vector3(0, 0.45, -7.6), rot: new THREE.Euler(0, 0, 0), w: 3.6, h: 7.2, s: 6 },
          ];

    for (const sp of shelfSpecs) {
        const bay = buildLibraryShelfBay(
            woodMat,
            goldMat,
            sp.w,
            sp.h,
            0.75,
            sp.s,
            spineColors,
            spineMatrices,
            spineClrList,
            { pos: sp.pos, rot: sp.rot }
        );
        libraryGroup.add(bay);
    }

    // InstancedMesh cho hàng trăm gáy sách hậu cảnh -> chỉ 1 draw call
    const spineGeo = new THREE.BoxGeometry(1, 1, 1);
    const spineMat = new THREE.MeshStandardMaterial({ roughness: 0.56, metalness: 0.14 });
    const instancedBooks = new THREE.InstancedMesh(spineGeo, spineMat, spineMatrices.length);
    for (let i = 0; i < spineMatrices.length; i++) {
        instancedBooks.setMatrixAt(i, spineMatrices[i]);
        instancedBooks.setColorAt(i, spineClrList[i]);
    }
    instancedBooks.instanceMatrix.needsUpdate = true;
    if (instancedBooks.instanceColor) instancedBooks.instanceColor.needsUpdate = true;
    libraryGroup.add(instancedBooks);

    // Khung vòm vàng ánh kim chính giữa thư viện
    const archRing = new THREE.Mesh(
        new THREE.TorusGeometry(2.75, 0.042, 14, 72, Math.PI),
        goldMat
    );
    archRing.position.set(0, 0.65, -2.55);
    libraryGroup.add(archRing);

    const innerArchRing = new THREE.Mesh(
        new THREE.TorusGeometry(2.5, 0.02, 10, 64, Math.PI),
        goldMat
    );
    innerArchRing.position.set(0, 0.65, -2.58);
    libraryGroup.add(innerArchRing);

    // Cột gỗ & phào chỉ hai bên
    for (const pillarX of [-2.75, 2.75]) {
        const pillar = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.16, 4.4, 16), woodMat);
        pillar.position.set(pillarX, -1.55, -2.55);
        libraryGroup.add(pillar);

        const cap = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.14, 0.16, 16), goldMat);
        cap.position.set(pillarX, 0.66, -2.55);
        libraryGroup.add(cap);
    }

    // Mặt sàn gỗ nâu trầm phản chiếu ấm
    const floor = new THREE.Mesh(
        new THREE.PlaneGeometry(18, 16),
        new THREE.MeshStandardMaterial({ color: 0x260f09, roughness: 0.42, metalness: 0.2 })
    );
    floor.rotation.x = -Math.PI * 0.5;
    floor.position.set(0, -2.2, -2);
    libraryGroup.add(floor);

    // Mặt trời hào quang & tia sáng vàng chiếu từ vòm xuống hai nhân vật
    const rayShaderMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
        side: THREE.DoubleSide,
        uniforms: {
            uTime: { value: 0 },
            uFocusDir: { value: 0 },
            uFocusSec: { value: 0 },
        },
        vertexShader: `
            varying vec2 vUv;
            void main() {
                vUv = uv;
                gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            }
        `,
        fragmentShader: `
            varying vec2 vUv;
            uniform float uTime;
            uniform float uFocusDir;
            uniform float uFocusSec;
            void main() {
                float radial = 1.0 - smoothstep(0.0, 0.56, distance(vUv, vec2(0.5, 0.52)));
                float beamX = 1.0 - smoothstep(0.0, 0.44, abs(vUv.x - (0.48 - uFocusDir * 0.12 + uFocusSec * 0.14)));
                float beam = beamX * smoothstep(0.05, 0.95, vUv.y);
                float shimmer = 0.9 + 0.1 * sin(uTime * 1.4 + vUv.x * 6.0);
                vec3 gold = vec3(1.0, 0.82, 0.45);
                float alpha = (radial * 0.42 + beam * 0.24) * shimmer;
                gl_FragColor = vec4(gold, alpha);
            }
        `,
    });
    const backGlowPlane = new THREE.Mesh(new THREE.PlaneGeometry(7.6, 5.8), rayShaderMat);
    backGlowPlane.position.set(0, 0.2, -1.65);
    scene.add(backGlowPlane);

    // Tải ảnh gốc hai nhân vật (PHONG NHÃ trung tâm + CÁT TƯỜNG đứng bên cạnh)
    const loader = new THREE.TextureLoader();
    const loadTex = (url) =>
        new Promise((resolve) => {
            loader.load(
                url,
                (tex) => {
                    tex.colorSpace = THREE.SRGBColorSpace;
                    tex.minFilter = THREE.LinearFilter;
                    tex.magFilter = THREE.LinearFilter;
                    tex.wrapS = THREE.ClampToEdgeWrapping;
                    tex.wrapT = THREE.ClampToEdgeWrapping;
                    tex.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
                    resolve(tex);
                },
                undefined,
                () => resolve(null)
            );
        });

    let duoTex = await loadTex('/leadership/leadership-duo.webp');
    if (!duoTex) {
        duoTex = await loadTex('/leadership/leadership-duo.png');
    }
    if (!duoTex) {
        renderer.dispose();
        throw new Error('Portrait texture failed to load');
    }

    const duoUniforms = {
        uMap: { value: duoTex },
        uTexel: { value: new THREE.Vector2(1 / (duoTex.image.width || 797), 1 / (duoTex.image.height || 698)) },
        uFocusDir: { value: 0 },
        uFocusSec: { value: 0 },
        uReveal: { value: 0 },
    };

    const duoMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: true,
        uniforms: duoUniforms,
        vertexShader: `
            varying vec2 vUv;
            void main() {
                vUv = uv;
                gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            }
        `,
        fragmentShader: `
            varying vec2 vUv;
            uniform sampler2D uMap;
            uniform vec2 uTexel;
            uniform float uFocusDir;
            uniform float uFocusSec;
            uniform float uReveal;
            void main() {
                vec4 tex = texture2D(uMap, vUv);
                float featherBottom = smoothstep(0.01, 0.11, vUv.y);
                float alpha = tex.a * featherBottom * clamp(uReveal * 1.45, 0.0, 1.0);
                if (alpha < 0.02) discard;

                // Phát hiện cạnh silhouette để tạo viền sáng vàng điện ảnh tự nhiên quanh tóc & vai
                float aL = texture2D(uMap, vUv + vec2(-uTexel.x * 3.0, 0.0)).a;
                float aR = texture2D(uMap, vUv + vec2(uTexel.x * 3.0, 0.0)).a;
                float aU = texture2D(uMap, vUv + vec2(0.0, uTexel.y * 3.0)).a;
                float edge = clamp(1.0 - min(min(aL, aR), aU), 0.0, 1.0) * step(0.18, tex.a);

                vec3 col = tex.rgb;
                // Ánh sáng vàng ấm nhẹ phản chiếu từ cuốn sách mở ở phía dưới (gần cạnh đáy)
                float bottomBounce = smoothstep(0.45, 0.08, vUv.y) * 0.07;
                col += vec3(0.28, 0.19, 0.07) * bottomBounce;
                col += vec3(0.95, 0.74, 0.34) * edge * 0.26;

                // Spotlight tập trung nhẹ khi rê chuột vào PHONG NHÃ (u ~ 0.36) hoặc CÁT TƯỜNG (u ~ 0.72)
                float anyFocus = max(uFocusDir, uFocusSec);
                if (anyFocus > 0.001) {
                    float dDir = smoothstep(0.44, 0.08, abs(vUv.x - 0.36));
                    float dSec = smoothstep(0.42, 0.08, abs(vUv.x - 0.73));
                    float spotWeight = uFocusDir * dDir + uFocusSec * dSec;
                    float dimFactor = mix(1.0, mix(0.78, 1.10, clamp(spotWeight, 0.0, 1.0)), anyFocus);
                    col *= dimFactor;
                    col += vec3(0.05, 0.035, 0.01) * spotWeight * anyFocus;
                }

                gl_FragColor = vec4(col, alpha);
            }
        `,
    });

    const aspectDuo = (duoTex.image.width || 797) / (duoTex.image.height || 698);
    const duoHeight = isMobile ? 2.68 : 3.42;
    const duoWidth = duoHeight * aspectDuo;
    const duoMesh = new THREE.Mesh(new THREE.PlaneGeometry(duoWidth, duoHeight), duoMat);
    // Dịch nhẹ sang phải trên desktop để PHONG NHÃ nằm ở vị trí trung tâm, cân đối gọn trên mobile
    const baseDuoX = isMobile ? 0.08 : 0.28;
    const baseDuoY = isMobile ? -0.04 : -0.05;
    duoMesh.position.set(baseDuoX, baseDuoY - 0.22, 0.0);
    scene.add(duoMesh);

    // Hào quang tách lớp nhẹ phía sau hai nhân vật tạo chiều sâu tách bạch với kệ gỗ hậu cảnh
    const shadowMat = new THREE.MeshBasicMaterial({
        map: createGlowDotTexture(),
        color: 0x160306,
        transparent: true,
        opacity: 0.72,
        depthWrite: false,
    });
    const dropShadow = new THREE.Mesh(new THREE.PlaneGeometry(4.8, 3.8), shadowMat);
    dropShadow.position.set(0.06, -0.25, -0.28);
    scene.add(dropShadow);

    // CUỐN SÁCH LỚN ĐANG MỞ 3D Ở TIỀN CẢNH DƯỚI
    const openBookGroup = new THREE.Group();
    const baseBookY = isMobile ? -1.16 : -1.28;
    openBookGroup.position.set(0.0, baseBookY, 1.42);
    openBookGroup.rotation.set(0.38, 0, 0);
    scene.add(openBookGroup);

    const wingW = isMobile ? 1.24 : 1.72;
    const wingH = isMobile ? 0.84 : 1.1;

    const leftCoverPivot = new THREE.Group();
    const leftCoverMesh = new THREE.Mesh(new THREE.BoxGeometry(wingW + 0.1, 0.055, wingH + 0.1), burgundyMat);
    leftCoverMesh.position.set(-(wingW + 0.1) * 0.5 - 0.02, -0.04, 0);
    leftCoverPivot.add(leftCoverMesh);

    const leftGoldRim = new THREE.Mesh(new THREE.BoxGeometry(wingW + 0.12, 0.06, 0.03), goldMat);
    leftGoldRim.position.set(-(wingW + 0.1) * 0.5 - 0.02, -0.04, (wingH + 0.09) * 0.5);
    leftCoverPivot.add(leftGoldRim);
    openBookGroup.add(leftCoverPivot);

    const rightCoverPivot = new THREE.Group();
    const rightCoverMesh = new THREE.Mesh(new THREE.BoxGeometry(wingW + 0.1, 0.055, wingH + 0.1), burgundyMat);
    rightCoverMesh.position.set((wingW + 0.1) * 0.5 + 0.02, -0.04, 0);
    rightCoverPivot.add(rightCoverMesh);

    const rightGoldRim = leftGoldRim.clone();
    rightGoldRim.position.set((wingW + 0.1) * 0.5 + 0.02, -0.04, (wingH + 0.09) * 0.5);
    rightCoverPivot.add(rightGoldRim);
    openBookGroup.add(rightCoverPivot);

    const spineCenter = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, wingH + 0.12, 12), goldMat);
    spineCenter.rotation.x = Math.PI * 0.5;
    spineCenter.position.set(0, -0.045, 0);
    openBookGroup.add(spineCenter);

    // Hai khối trang giấy cong vàng kem nằm trên bìa mở
    const leftTex = createParchmentTexture(true);
    const rightTex = createParchmentTexture(false);
    const leftPageWingMat = new THREE.MeshStandardMaterial({
        map: leftTex,
        emissive: new THREE.Color(0x5a3d14),
        emissiveIntensity: 0.35,
        roughness: 0.72,
        side: THREE.DoubleSide,
    });
    const rightPageWingMat = new THREE.MeshStandardMaterial({
        map: rightTex,
        emissive: new THREE.Color(0x5a3d14),
        emissiveIntensity: 0.35,
        roughness: 0.72,
        side: THREE.DoubleSide,
    });

    const leftWingGeo = sculptBookWingGeometry(wingW, wingH, false);
    const leftWing = new THREE.Mesh(leftWingGeo, leftPageWingMat);
    leftWing.rotation.x = -Math.PI * 0.5;
    leftWing.position.set(-wingW * 0.5 - 0.01, 0.0, 0);
    leftCoverPivot.add(leftWing);

    const rightWingGeo = sculptBookWingGeometry(wingW, wingH, true);
    const rightWing = new THREE.Mesh(rightWingGeo, rightPageWingMat);
    rightWing.rotation.x = -Math.PI * 0.5;
    rightWing.position.set(wingW * 0.5 + 0.01, 0.0, 0);
    rightCoverPivot.add(rightWing);

    // Trang sách lật động thực sự bằng biến dạng vertex mượt theo thời gian
    const turnGeo = new THREE.PlaneGeometry(wingW * 0.96, wingH * 0.96, 20, 8);
    turnGeo.translate((wingW * 0.96) * 0.5, 0, 0);
    const turnBasePos = turnGeo.attributes.position.array.slice();
    const turnMat = new THREE.MeshStandardMaterial({
        map: rightTex,
        emissive: new THREE.Color(0x6e4a18),
        emissiveIntensity: 0.42,
        roughness: 0.65,
        side: THREE.DoubleSide,
        transparent: true,
        opacity: 0.96,
    });
    const turningLeaf1 = new THREE.Mesh(turnGeo, turnMat);
    turningLeaf1.rotation.x = -Math.PI * 0.5;
    turningLeaf1.position.set(0, 0.025, 0);
    openBookGroup.add(turningLeaf1);

    const turnGeo2 = turnGeo.clone();
    const turningLeaf2 = new THREE.Mesh(turnGeo2, turnMat);
    turningLeaf2.rotation.x = -Math.PI * 0.5;
    turningLeaf2.position.set(0, 0.022, 0);
    openBookGroup.add(turningLeaf2);

    // Luồng sáng vàng hắt lên từ cuốn sách mở (nằm phía sau lớp mặt nhân vật để không phủ sương lên khuôn mặt)
    const bookBeamMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
        side: THREE.DoubleSide,
        uniforms: { uTime: { value: 0 }, uOpen: { value: 0 } },
        vertexShader: `
            varying vec2 vUv;
            void main() {
                vUv = uv;
                gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            }
        `,
        fragmentShader: `
            varying vec2 vUv;
            uniform float uTime;
            uniform float uOpen;
            void main() {
                float bottomStrong = smoothstep(1.0, 0.0, vUv.y);
                float sideFade = 1.0 - smoothstep(0.08, 0.48, abs(vUv.x - 0.5));
                float pulse = 0.88 + 0.12 * sin(uTime * 2.1);
                float alpha = bottomStrong * bottomStrong * sideFade * 0.34 * pulse * uOpen;
                gl_FragColor = vec4(1.0, 0.84, 0.46, alpha);
            }
        `,
    });
    const bookBeamPlane = new THREE.Mesh(new THREE.PlaneGeometry(3.8, 2.5), bookBeamMat);
    bookBeamPlane.position.set(0.0, -0.35, -0.26);
    scene.add(bookBeamPlane);

    // CÁC QUYỂN SÁCH NHỎ BAY LƠ LỬNG ĐA TRỤC (nằm gọn trong khung hình & ngoài vùng khuôn mặt hai nhân vật)
    const floatingSpecsDesktop = [
        { x: -1.44, y: 1.14, z: 0.38, rx: 0.24, ry: 0.48, rz: -0.22, s: 0.74, tex: '/covers/about/book-03.webp', clr: 0x8d151d, sp: 0.72, ph: 0.0 },
        { x: -1.48, y: -0.16, z: 0.68, rx: -0.18, ry: 0.56, rz: 0.18, s: 0.68, tex: '/covers/about/book-09.webp', clr: 0xc28a2e, sp: 0.85, ph: 1.7 },
        { x: 1.45, y: 1.12, z: 0.35, rx: 0.18, ry: -0.52, rz: 0.24, s: 0.74, tex: '/covers/about/book-02.webp', clr: 0x621017, sp: 0.68, ph: 3.1 },
        { x: 1.46, y: -0.18, z: 0.65, rx: -0.16, ry: -0.48, rz: -0.18, s: 0.66, tex: '/covers/about/book-06.webp', clr: 0x4b2a19, sp: 0.78, ph: 4.5 },
        { x: -1.02, y: 1.56, z: -0.95, rx: 0.32, ry: 0.35, rz: 0.12, s: 0.58, tex: null, clr: 0x991b22, sp: 0.62, ph: 2.2 },
        { x: 1.12, y: 1.52, z: -0.92, rx: 0.28, ry: -0.38, rz: -0.15, s: 0.58, tex: null, clr: 0xd19933, sp: 0.65, ph: 5.1 },
    ];
    const floatingSpecs = isMobile
        ? floatingSpecsDesktop.slice(0, 2).map((sp, i) => ({ ...sp, x: i === 0 ? -1.18 : 1.22, y: 1.22, z: 0.32, s: 0.52 }))
        : (isTablet ? floatingSpecsDesktop.slice(0, 4) : floatingSpecsDesktop);

    const floatingBooks = [];
    for (let i = 0; i < floatingSpecs.length; i++) {
        const sp = floatingSpecs[i];
        let tex = null;
        if (sp.tex) {
            tex = await loadTex(sp.tex);
        }
        const fallbackLeather = !tex ? createLeatherBookTexture(i % 2 === 0 ? '#741119' : '#532c19', '#e5b858') : null;
        const bookObj = createBeveledFloatingBook(tex || fallbackLeather, sp.clr, goldMat, pageCreamMat);
        bookObj.position.set(sp.x, sp.y, sp.z);
        bookObj.rotation.set(sp.rx, sp.ry, sp.rz);
        bookObj.scale.setScalar(sp.s);
        scene.add(bookObj);
        floatingBooks.push({ mesh: bookObj, spec: sp });
    }

    // BỤI SÁNG VÀNG NHỎ CHUYỂN ĐỘNG TRONG KHÔNG GIAN 3D
    const particleCount = isMobile ? 38 : (isTablet ? 82 : 145);
    const pPositions = new Float32Array(particleCount * 3);
    const pMeta = [];
    for (let i = 0; i < particleCount; i++) {
        const px = (Math.random() - 0.5) * 6.8;
        const py = (Math.random() - 0.5) * 4.4;
        const pz = -3.8 + Math.random() * 5.8;
        pPositions[i * 3] = px;
        pPositions[i * 3 + 1] = py;
        pPositions[i * 3 + 2] = pz;
        pMeta.push({ x: px, y: py, z: pz, speed: 0.16 + Math.random() * 0.28, amp: 0.08 + Math.random() * 0.18, ph: Math.random() * Math.PI * 2 });
    }
    const particleGeo = new THREE.BufferGeometry();
    const posAttr = new THREE.Float32BufferAttribute(pPositions, 3);
    posAttr.setUsage(THREE.DynamicDrawUsage);
    particleGeo.setAttribute('position', posAttr);
    const particleMat = new THREE.PointsMaterial({
        map: createGlowDotTexture(),
        color: 0xffdf8d,
        size: isMobile ? 0.13 : 0.15,
        transparent: true,
        opacity: 0.85,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
    });
    const particles = new THREE.Points(particleGeo, particleMat);
    scene.add(particles);

    // Resize & pixel aspect
    function resize() {
        const rect = canvas.getBoundingClientRect();
        if (rect.width < 10 || rect.height < 10) return;
        renderer.setSize(rect.width, rect.height, false);
        camera.aspect = rect.width / rect.height;
        camera.updateProjectionMatrix();
    }
    resize();
    const ro = new ResizeObserver(resize);
    ro.observe(canvas);

    // Tương tác Parallax, Scroll Entrance & Spotlight
    const state = {
        px: 0,
        py: 0,
        targetPx: 0,
        targetPy: 0,
        focusDir: 0,
        focusSec: 0,
        targetDir: 0,
        targetSec: 0,
        revealed: root.classList.contains('is-revealed'),
        enterProgress: root.classList.contains('is-revealed') ? 0.15 : 0,
        visible: true,
        paused: document.hidden,
    };

    const controller = {
        setParallax(nx, ny) {
            state.targetPx = nx;
            state.targetPy = ny;
        },
        setFocus(role) {
            state.targetDir = role === 'director' ? 1 : 0;
            state.targetSec = role === 'secretary' ? 1 : 0;
        },
        setRevealed() {
            state.revealed = true;
        },
        setVisible(isVis) {
            state.visible = isVis;
        },
        destroy() {
            ro.disconnect();
            renderer.dispose();
        },
    };

    function updateTurningLeaf(geo, baseArray, angle, curlStrength) {
        const pos = geo.attributes.position;
        const cosA = Math.cos(angle);
        const sinA = Math.sin(angle);
        for (let i = 0; i < pos.count; i++) {
            const bx = baseArray[i * 3];
            const by = baseArray[i * 3 + 1];
            const u = Math.min(1, Math.max(0, bx / (wingW * 0.96)));
            // Độ cong mềm tự nhiên của trang giấy khi đang lật giữa không trung
            const lift = Math.sin(angle) * Math.sin(u * Math.PI) * 0.24 * curlStrength;
            const localX = bx * cosA;
            const localZ = -bx * sinA + lift;
            pos.setXYZ(i, localX, by, localZ);
        }
        pos.needsUpdate = true;
        geo.computeVertexNormals();
    }

    const clock = new THREE.Clock();
    let raf = 0;
    let firstFrameDrawn = false;

    function animate() {
        raf = window.requestAnimationFrame(animate);
        if (!state.visible || document.hidden) {
            clock.getDelta();
            return;
        }
        const dt = Math.min(0.05, clock.getDelta());
        const elapsed = clock.elapsedTime;

        // Smooth scroll entrance
        if (state.revealed && state.enterProgress < 1) {
            state.enterProgress = Math.min(1, state.enterProgress + dt * 1.9);
        }
        const ease = 1 - Math.pow(1 - state.enterProgress, 3);

        // Smooth mouse parallax & spotlight interpolation
        state.px += (state.targetPx - state.px) * 0.065;
        state.py += (state.targetPy - state.py) * 0.065;
        state.focusDir += (state.targetDir - state.focusDir) * 0.09;
        state.focusSec += (state.targetSec - state.focusSec) * 0.09;

        // Parallax camera
        const camZ = THREE.MathUtils.lerp(baseCamZ + 0.9, baseCamZ, ease);
        camera.position.x = state.px * 0.34;
        camera.position.y = baseCamY - state.py * 0.16;
        camera.position.z = camZ;
        camera.lookAt(state.px * -0.06, -0.08 + state.py * 0.06, -0.4);

        // Hậu cảnh dịch nhẹ tạo chiều sâu ngược chiều chuột
        libraryGroup.position.x = -state.px * 0.12;
        libraryGroup.position.y = state.py * 0.07;

        // Nhân vật chính tiến vào khung ánh sáng khi scroll đến section (đạt độ đục 100% nhanh để giữ nét mặt rõ ràng)
        duoUniforms.uReveal.value = Math.min(1, ease * 2.2);
        duoUniforms.uFocusDir.value = state.focusDir;
        duoUniforms.uFocusSec.value = state.focusSec;
        duoMesh.position.y = THREE.MathUtils.lerp(baseDuoY - 0.34, baseDuoY, ease) + state.py * 0.02;
        duoMesh.position.x = baseDuoX + state.px * 0.05;

        // Cập nhật shader ánh sáng
        rayShaderMat.uniforms.uTime.value = elapsed;
        rayShaderMat.uniforms.uFocusDir.value = state.focusDir;
        rayShaderMat.uniforms.uFocusSec.value = state.focusSec;
        crownLight.position.x = 0.1 - state.focusDir * 0.85 + state.focusSec * 0.95;

        // Cuốn sách lớn mở ra & lật trang tự nhiên
        const wingAngle = THREE.MathUtils.lerp(0.85, 0.0, ease);
        leftCoverPivot.rotation.z = -wingAngle;
        rightCoverPivot.rotation.z = wingAngle;
        openBookGroup.position.x = state.px * 0.14;
        openBookGroup.position.y = THREE.MathUtils.lerp(baseBookY - 0.25, baseBookY, ease) - state.py * 0.04;
        bookBeamMat.uniforms.uTime.value = elapsed;
        bookBeamMat.uniforms.uOpen.value = ease;
        bookGlowLight.intensity = (14 + Math.sin(elapsed * 2.1) * 2.5) * ease;

        // Lật 2 trang nối tiếp mềm mại
        const cycle1 = (elapsed * 0.28) % 1;
        const a1 = THREE.MathUtils.lerp(0.08, Math.PI - 0.08, 0.5 - 0.5 * Math.cos(cycle1 * Math.PI));
        updateTurningLeaf(turnGeo, turnBasePos, a1, Math.sin(cycle1 * Math.PI));

        const cycle2 = (elapsed * 0.28 + 0.5) % 1;
        const a2 = THREE.MathUtils.lerp(0.08, Math.PI - 0.08, 0.5 - 0.5 * Math.cos(cycle2 * Math.PI));
        updateTurningLeaf(turnGeo2, turnBasePos, a2, Math.sin(cycle2 * Math.PI));

        // Sách bay xoay chậm đa trục quanh nhân vật
        for (const fb of floatingBooks) {
            const sp = fb.spec;
            fb.mesh.position.x = sp.x + Math.sin(elapsed * sp.sp * 0.7 + sp.ph) * 0.08 + state.px * (0.14 + sp.z * 0.08);
            fb.mesh.position.y = sp.y + Math.sin(elapsed * sp.sp + sp.ph) * 0.14 - state.py * 0.06;
            fb.mesh.rotation.x = sp.rx + Math.sin(elapsed * 0.55 + sp.ph) * 0.12;
            fb.mesh.rotation.y = sp.ry + Math.cos(elapsed * 0.45 + sp.ph) * 0.18;
            fb.mesh.rotation.z = sp.rz + Math.sin(elapsed * 0.4 + sp.ph) * 0.08;
        }

        // Bụi sáng bay nhẹ trong không gian
        const pa = posAttr.array;
        for (let i = 0; i < particleCount; i++) {
            const m = pMeta[i];
            pa[i * 3] = m.x + Math.sin(elapsed * m.speed + m.ph) * m.amp + state.px * (m.z * 0.05);
            pa[i * 3 + 1] = ((m.y + elapsed * m.speed * 0.22 + 2.2) % 4.4) - 2.2;
        }
        posAttr.needsUpdate = true;

        renderer.render(scene, camera);

        if (!firstFrameDrawn) {
            firstFrameDrawn = true;
            root.setAttribute('data-renderer', 'webgl');
            canvas.classList.add('is-active');
            if (fallbackEl) {
                fallbackEl.classList.add('is-hidden');
            }
        }
    }

    canvas.addEventListener('webglcontextlost', (ev) => {
        ev.preventDefault();
        root.setAttribute('data-renderer', 'fallback');
        canvas.classList.remove('is-active');
        if (fallbackEl) fallbackEl.classList.remove('is-hidden');
    });

    animate();
    return controller;
}
