/**
 * B.C.A. Precision Industrial-Design Three.js Hardware & Fiber-Optic Suite
 * Builds: Studio Turntable Pedestal, Chamfered Unibody Aluminum Ultrabook with 48 Instanced Keycaps,
 * Articulated Display Lid + Live Retina IDE CanvasTexture, Dual Frameless Glass HUD Monitors,
 * Enterprise Relational Data Blade Tower, Geodesic Neural & Cloud Crystal Core,
 * Curved CatmullRomCurve3 Optical Conduits + Traveling Light Pulses, and Studio Micro-Dust.
 */
(function (global) {
  'use strict';

  function createRoundedBoxGeo(w, h, depth, radius) {
    const r = Math.min(radius, w * 0.45, h * 0.45);
    const shape = new THREE.Shape();
    const x = -w / 2;
    const y = -h / 2;

    shape.moveTo(x + r, y);
    shape.lineTo(x + w - r, y);
    shape.quadraticCurveTo(x + w, y, x + w, y + r);
    shape.lineTo(x + w, y + h - r);
    shape.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    shape.lineTo(x + r, y + h);
    shape.quadraticCurveTo(x, y + h, x, y + h - r);
    shape.lineTo(x, y + r);
    shape.quadraticCurveTo(x, y, x + r, y);

    const geo = new THREE.ExtrudeGeometry(shape, {
      depth: depth,
      bevelEnabled: true,
      bevelThickness: 0.018,
      bevelSize: 0.018,
      bevelSegments: 3
    });
    geo.center();
    return geo;
  }

  function createLiveRetinaIdeTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 320;
    const ctx = canvas.getContext('2d');
    const tex = new THREE.CanvasTexture(canvas);
    if ('encoding' in tex && typeof THREE.sRGBEncoding !== 'undefined') {
      tex.encoding = THREE.sRGBEncoding;
    }

    function draw(t) {
      if (!ctx) return;
      // Background & top chrome
      ctx.fillStyle = '#071021';
      ctx.fillRect(0, 0, 512, 320);

      ctx.fillStyle = '#0F1D35';
      ctx.fillRect(0, 0, 512, 32);
      ctx.fillStyle = '#D4AF62';
      ctx.beginPath();
      ctx.arc(20, 16, 4.5, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = '#67B7F7';
      ctx.beginPath();
      ctx.arc(36, 16, 4.5, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = '#94A3B8';
      ctx.font = 'bold 13px monospace';
      ctx.fillText('nd-nakum-bca / core-architecture.ts', 58, 20);

      // Left Explorer Sidebar
      ctx.fillStyle = '#0B162B';
      ctx.fillRect(0, 32, 128, 288);
      ctx.strokeStyle = 'rgba(212, 175, 98, 0.25)';
      ctx.lineWidth = 1;
      ctx.strokeRect(0, 32, 128, 288);

      const files = ['src/', '  algorithms.ts', '  sql-schema.sql', '  web-ui.tsx', '  neural-core.js'];
      ctx.font = '12px monospace';
      files.forEach(function (f, i) {
        ctx.fillStyle = i === 1 ? '#ECD399' : '#94A3B8';
        ctx.fillText(f, 12, 62 + i * 24);
      });

      // Code Editor Pane
      const codeLines = [
        { c: '#67B7F7', txt: 'export class ComputerScienceWing {' },
        { c: '#ECD399', txt: '  readonly languages = ["C++", "Java", "Python"];' },
        { c: '#93C5FD', txt: '  readonly stack = ["HTML5", "JS", "PHP", "SQL"];' },
        { c: '#86EFAC', txt: '  async deployLabModule(id: string) {' },
        { c: '#E2E8F0', txt: '    const node = await Database.connect(id);' },
        { c: '#D4AF62', txt: '    return node.verifyIntegrity();' },
        { c: '#86EFAC', txt: '  }' },
        { c: '#67B7F7', txt: '}' }
      ];
      ctx.font = '13px monospace';
      codeLines.forEach(function (ln, idx) {
        ctx.fillStyle = '#475569';
        ctx.fillText(String(idx + 1), 144, 64 + idx * 24);
        ctx.fillStyle = ln.c;
        ctx.fillText(ln.txt, 168, 64 + idx * 24);
      });

      // Blinking Cursor
      if (Math.floor(t * 2) % 2 === 0) {
        ctx.fillStyle = '#D4AF62';
        ctx.fillRect(398, 172, 8, 15);
      }

      // Live Animated Telemetry Bars at Bottom
      ctx.fillStyle = '#0A1529';
      ctx.fillRect(140, 256, 356, 48);
      ctx.strokeStyle = 'rgba(103, 183, 247, 0.25)';
      ctx.strokeRect(140, 256, 356, 48);

      ctx.fillStyle = '#94A3B8';
      ctx.font = 'bold 11px monospace';
      ctx.fillText('COMPUTE TELEMETRY', 152, 274);

      for (let b = 0; b < 12; b++) {
        const bh = 8 + Math.abs(Math.sin(t * 2.4 + b * 0.55)) * 16;
        ctx.fillStyle = b % 3 === 0 ? '#D4AF62' : '#67B7F7';
        ctx.fillRect(152 + b * 27, 298 - bh, 18, bh);
      }

      tex.needsUpdate = true;
    }

    draw(0);
    return { texture: tex, draw: draw };
  }

  function createVectorPanelTexture(title, rows, accentHex) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 320;
    const ctx = canvas.getContext('2d');
    if (ctx) {
      ctx.fillStyle = '#071122';
      ctx.fillRect(0, 0, 512, 320);

      // Subtle architectural grid
      ctx.strokeStyle = 'rgba(103, 183, 247, 0.09)';
      ctx.lineWidth = 1;
      for (let gx = 0; gx < 512; gx += 32) {
        ctx.beginPath();
        ctx.moveTo(gx, 0);
        ctx.lineTo(gx, 320);
        ctx.stroke();
      }
      for (let gy = 0; gy < 320; gy += 32) {
        ctx.beginPath();
        ctx.moveTo(0, gy);
        ctx.lineTo(512, gy);
        ctx.stroke();
      }

      ctx.strokeStyle = accentHex;
      ctx.lineWidth = 4;
      ctx.strokeRect(8, 8, 496, 304);

      ctx.fillStyle = 'rgba(15, 29, 53, 0.9)';
      ctx.fillRect(10, 10, 492, 48);
      ctx.fillStyle = accentHex;
      ctx.font = 'bold 18px monospace';
      ctx.fillText(title, 26, 40);

      rows.forEach(function (r, idx) {
        const y = 92 + idx * 46;
        ctx.fillStyle = 'rgba(24, 59, 107, 0.34)';
        ctx.fillRect(26, y - 22, 460, 34);
        ctx.fillStyle = idx === 0 ? '#ECD399' : '#E2E8F0';
        ctx.font = 'bold 15px monospace';
        ctx.fillText(r, 40, y);
      });
    }
    const tex = new THREE.CanvasTexture(canvas);
    if ('encoding' in tex && typeof THREE.sRGBEncoding !== 'undefined') {
      tex.encoding = THREE.sRGBEncoding;
    }
    tex.needsUpdate = true;
    return tex;
  }

  function buildSceneAssets(scene, profile) {
    const disposables = [];
    function track(item) {
      if (item) disposables.push(item);
      return item;
    }

    const root = new THREE.Group();
    scene.add(root);

    // Precision PBR Materials
    const aluminumMat = track(new THREE.MeshStandardMaterial({ color: 0x475569, metalness: 0.86, roughness: 0.24 }));
    const obsidianMat = track(new THREE.MeshStandardMaterial({ color: 0x0B1324, metalness: 0.55, roughness: 0.26 }));
    const keycapMat = track(new THREE.MeshStandardMaterial({ color: 0x070C17, metalness: 0.2, roughness: 0.55 }));
    const goldMat = track(new THREE.MeshStandardMaterial({ color: 0xD4AF62, metalness: 0.9, roughness: 0.18 }));
    const sapphireGlassMat = track(new THREE.MeshStandardMaterial({
      color: 0x1E4B85,
      metalness: 0.35,
      roughness: 0.14,
      transparent: true,
      opacity: 0.86
    }));
    const cyanPulseMat = track(new THREE.MeshStandardMaterial({
      color: 0x67B7F7,
      emissive: 0x1D4ED8,
      emissiveIntensity: 0.85,
      roughness: 0.2
    }));
    const goldPulseMat = track(new THREE.MeshStandardMaterial({
      color: 0xECD399,
      emissive: 0x9A762F,
      emissiveIntensity: 0.75,
      roughness: 0.2
    }));

    // 1. Studio Turntable Pedestal + Concentric Precision Rings
    const pedestalGroup = new THREE.Group();
    pedestalGroup.position.set(0, -1.06, 0);
    const disc = new THREE.Mesh(track(new THREE.CylinderGeometry(2.55, 2.7, 0.08, 64)), obsidianMat);
    const outerInlay = new THREE.Mesh(track(new THREE.TorusGeometry(2.52, 0.018, 12, 80)), goldMat);
    outerInlay.rotation.x = Math.PI / 2;
    outerInlay.position.y = 0.045;
    const innerInlay = new THREE.Mesh(track(new THREE.TorusGeometry(1.92, 0.014, 10, 72)), cyanPulseMat);
    innerInlay.rotation.x = Math.PI / 2;
    innerInlay.position.y = 0.045;
    pedestalGroup.add(disc, outerInlay, innerInlay);
    root.add(pedestalGroup);

    // 2. Chamfered Unibody Aluminum Ultrabook + 48 Instanced Keycaps + Articulated Lid
    const laptop = new THREE.Group();
    laptop.position.set(0, -0.82, 0.28);
    laptop.rotation.y = -0.18;

    const chassisGeo = track(createRoundedBoxGeo(2.26, 1.5, 0.075, 0.12));
    const chassis = new THREE.Mesh(chassisGeo, aluminumMat);
    chassis.rotation.x = Math.PI / 2;

    const trimGeo = track(createRoundedBoxGeo(2.28, 1.52, 0.025, 0.12));
    const trim = new THREE.Mesh(trimGeo, goldMat);
    trim.rotation.x = Math.PI / 2;
    trim.position.y = -0.02;

    const wellGeo = track(createRoundedBoxGeo(1.88, 0.78, 0.02, 0.05));
    const keyWell = new THREE.Mesh(wellGeo, obsidianMat);
    keyWell.rotation.x = Math.PI / 2;
    keyWell.position.set(0, 0.045, -0.18);

    const trackpadGeo = track(createRoundedBoxGeo(0.72, 0.42, 0.015, 0.04));
    const trackpad = new THREE.Mesh(trackpadGeo, sapphireGlassMat);
    trackpad.rotation.x = Math.PI / 2;
    trackpad.position.set(0, 0.048, 0.45);

    // 48 Instanced Backlit Keycaps (4 x 12)
    const keyGeo = track(new THREE.BoxGeometry(0.115, 0.02, 0.115));
    const keycaps = new THREE.InstancedMesh(keyGeo, keycapMat, 48);
    const keyDummy = new THREE.Object3D();
    let kIdx = 0;
    for (let row = 0; row < 4; row++) {
      for (let col = 0; col < 12; col++) {
        keyDummy.position.set(-0.78 + col * 0.142, 0.06, -0.44 + row * 0.165);
        keyDummy.updateMatrix();
        keycaps.setMatrixAt(kIdx++, keyDummy.matrix);
      }
    }
    keycaps.instanceMatrix.needsUpdate = true;

    // Articulated Lid + Live Retina IDE Screen
    const liveIde = createLiveRetinaIdeTexture();
    track(liveIde.texture);
    const ideScreenMat = track(new THREE.MeshBasicMaterial({ map: liveIde.texture }));

    const lidGroup = new THREE.Group();
    lidGroup.position.set(0, 0.04, -0.72);
    const targetLidAngle = -0.26;
    lidGroup.rotation.x = profile.reducedMotion ? targetLidAngle : 0.72;

    const lidGeo = track(createRoundedBoxGeo(2.26, 1.4, 0.045, 0.1));
    const lidBody = new THREE.Mesh(lidGeo, aluminumMat);
    lidBody.position.set(0, 0.7, 0);

    const lidRimGeo = track(createRoundedBoxGeo(2.14, 1.28, 0.02, 0.07));
    const lidRim = new THREE.Mesh(lidRimGeo, obsidianMat);
    lidRim.position.set(0, 0.7, 0.025);

    const screenMesh = new THREE.Mesh(track(new THREE.PlaneGeometry(2.04, 1.2)), ideScreenMat);
    screenMesh.position.set(0, 0.7, 0.048);

    lidGroup.add(lidBody, lidRim, screenMesh);
    laptop.add(chassis, trim, keyWell, trackpad, keycaps, lidGroup);
    root.add(laptop);

    // 3. Dual Frameless Beveled Glass Floating HUD Monitors
    const sqlTex = track(createVectorPanelTexture('RDBMS & SQL ENGINE', [
      'SCHEMA   : NORMALIZED 3NF',
      'INDEXING : B-TREE ACTIVE',
      'QUERIES  : PREPARED / SAFE',
      'STATUS   : 99.9% INTEGRITY'
    ], '#D4AF62'));
    const cloudTex = track(createVectorPanelTexture('CLOUD & FULL-STACK', [
      'FRONTEND : HTML5 / JS / CSS3',
      'BACKEND  : PHP 8+ / JAVA / PY',
      'VCS      : GIT WORKFLOWS',
      'LABS     : PROJECT READY'
    ], '#67B7F7'));

    function createHudMonitor(tex, pos, rotY) {
      const grp = new THREE.Group();
      const frame = new THREE.Mesh(track(createRoundedBoxGeo(1.42, 0.9, 0.03, 0.07)), goldMat);
      const glass = new THREE.Mesh(track(createRoundedBoxGeo(1.36, 0.84, 0.02, 0.05)), obsidianMat);
      glass.position.z = 0.012;
      const panel = new THREE.Mesh(track(new THREE.PlaneGeometry(1.28, 0.78)), track(new THREE.MeshBasicMaterial({ map: tex })));
      panel.position.z = 0.036;
      grp.add(frame, glass, panel);
      grp.position.set(pos[0], pos[1], pos[2]);
      grp.rotation.y = rotY;
      return grp;
    }

    const hudLeft = createHudMonitor(sqlTex, [-2.05, 0.85, -0.5], 0.42);
    const hudRight = createHudMonitor(cloudTex, [2.05, 0.08, -0.42], -0.42);
    root.add(hudLeft, hudRight);

    // 4. Enterprise Relational Data Blade Tower (Left)
    const bladeTower = new THREE.Group();
    bladeTower.position.set(-1.75, -0.45, 0.48);
    const towerCore = new THREE.Mesh(track(new THREE.CylinderGeometry(0.42, 0.46, 1.05, 32)), sapphireGlassMat);
    const topCap = new THREE.Mesh(track(new THREE.CylinderGeometry(0.44, 0.44, 0.06, 32)), goldMat);
    topCap.position.y = 0.54;
    const botCap = new THREE.Mesh(track(new THREE.CylinderGeometry(0.48, 0.48, 0.07, 32)), goldMat);
    botCap.position.y = -0.54;
    bladeTower.add(towerCore, topCap, botCap);

    const bladeRings = [];
    const platterGeo = track(new THREE.TorusGeometry(0.45, 0.02, 10, 40));
    for (let i = 0; i < 4; i++) {
      const ringMat = track(new THREE.MeshStandardMaterial({
        color: 0x67B7F7,
        emissive: 0x1D4ED8,
        emissiveIntensity: 0.4,
        roughness: 0.2
      }));
      const r = new THREE.Mesh(platterGeo, ringMat);
      r.rotation.x = Math.PI / 2;
      r.position.y = -0.3 + i * 0.2;
      bladeTower.add(r);
      bladeRings.push({ mesh: r, mat: ringMat, phase: i * 0.9 });
    }
    root.add(bladeTower);

    // 5. Geodesic Neural & Cloud Crystal Core (Upper Right)
    const neuralCore = new THREE.Group();
    neuralCore.position.set(1.52, 1.25, -0.25);
    const innerCrystal = new THREE.Mesh(track(new THREE.IcosahedronGeometry(0.46, 1)), sapphireGlassMat);
    const outerCage = new THREE.Mesh(
      track(new THREE.IcosahedronGeometry(0.6, 1)),
      track(new THREE.MeshBasicMaterial({ color: 0xD4AF62, wireframe: true, transparent: true, opacity: 0.72 }))
    );
    const gimbal1 = new THREE.Mesh(track(new THREE.TorusGeometry(0.76, 0.016, 10, 56)), goldMat);
    const gimbal2 = new THREE.Mesh(track(new THREE.TorusGeometry(0.9, 0.014, 10, 56)), cyanPulseMat);
    gimbal2.rotation.x = Math.PI / 3;
    neuralCore.add(innerCrystal, outerCage, gimbal1, gimbal2);
    root.add(neuralCore);

    // 6. Curved 3D Fiber-Optic Data Conduits (CatmullRomCurve3 + TubeGeometry)
    const conduitSpecs = [
      {
        pts: [new THREE.Vector3(-0.7, -0.78, 0.2), new THREE.Vector3(-1.35, -0.95, 0.55), new THREE.Vector3(-1.75, -0.45, 0.48)],
        mat: cyanPulseMat,
        offset: 0.0
      },
      {
        pts: [new THREE.Vector3(0.7, -0.75, 0.15), new THREE.Vector3(1.5, -0.55, 0.1), new THREE.Vector3(2.05, 0.08, -0.42)],
        mat: goldPulseMat,
        offset: 0.28
      },
      {
        pts: [new THREE.Vector3(0.35, -0.1, -0.4), new THREE.Vector3(0.95, 0.75, -0.55), new THREE.Vector3(1.52, 1.25, -0.25)],
        mat: cyanPulseMat,
        offset: 0.52
      },
      {
        pts: [new THREE.Vector3(-1.75, 0.08, 0.48), new THREE.Vector3(-2.15, 0.45, 0.0), new THREE.Vector3(-2.05, 0.85, -0.5)],
        mat: goldPulseMat,
        offset: 0.76
      }
    ];

    const conduitMat = track(new THREE.MeshStandardMaterial({
      color: 0x334155,
      metalness: 0.7,
      roughness: 0.25,
      transparent: true,
      opacity: 0.65
    }));
    const packetGeo = track(new THREE.SphereGeometry(0.052, 12, 12));
    const opticalPackets = [];

    conduitSpecs.forEach(function (spec) {
      const curve = new THREE.CatmullRomCurve3(spec.pts);
      const tubeGeo = track(new THREE.TubeGeometry(curve, 28, 0.016, 8, false));
      const tube = new THREE.Mesh(tubeGeo, conduitMat);
      root.add(tube);

      const pkt = new THREE.Mesh(packetGeo, spec.mat);
      root.add(pkt);
      opticalPackets.push({ curve: curve, mesh: pkt, offset: spec.offset });
    });

    // 7. Subtle Studio Micro-Dust Particles
    const pCount = profile.sceneParticleCount || 55;
    const pGeo = track(new THREE.OctahedronGeometry(0.028, 0));
    const dust = new THREE.InstancedMesh(pGeo, goldMat, pCount);
    const dustDummy = new THREE.Object3D();
    const dustData = [];
    for (let i = 0; i < pCount; i++) {
      const d = {
        x: (Math.random() - 0.5) * 6.4,
        y: (Math.random() - 0.35) * 3.8,
        z: (Math.random() - 0.5) * 3.6 - 0.3,
        speed: 0.3 + Math.random() * 0.55,
        phase: Math.random() * Math.PI * 2
      };
      dustData.push(d);
      dustDummy.position.set(d.x, d.y, d.z);
      dustDummy.updateMatrix();
      dust.setMatrixAt(i, dustDummy.matrix);
    }
    root.add(dust);

    let lastIdeRedraw = -1;
    let bootStart = null;

    return {
      root: root,
      disposables: disposables,
      update: function (t, pointer, scrollProg) {
        if (bootStart === null) bootStart = t;
        const elapsed = t - bootStart;

        // Smooth articulated laptop lid opening over first 1.4s
        if (!profile.reducedMotion && elapsed < 1.5) {
          const p = Math.min(1, elapsed / 1.35);
          const easeOut = 1 - Math.pow(1 - p, 3);
          lidGroup.rotation.x = 0.72 + (targetLidAngle - 0.72) * easeOut;
        } else {
          lidGroup.rotation.x = targetLidAngle;
        }

        // Redraw Live Retina IDE Screen ~10 fps
        if (t - lastIdeRedraw > 0.1) {
          liveIde.draw(t);
          lastIdeRedraw = t;
        }

        // Gentle studio levitation & rotation
        hudLeft.position.y = 0.85 + Math.cos(t * 0.75) * 0.06;
        hudRight.position.y = 0.08 + Math.sin(t * 0.85) * 0.06;

        bladeTower.rotation.y = t * 0.25;
        bladeRings.forEach(function (br) {
          const glow = 0.35 + 0.55 * (0.5 + 0.5 * Math.sin(t * 2.2 - br.phase));
          br.mat.emissiveIntensity = glow;
        });

        innerCrystal.rotation.y = t * 0.3;
        outerCage.rotation.y = -t * 0.22;
        gimbal1.rotation.x = t * 0.38;
        gimbal1.rotation.y = t * 0.26;
        gimbal2.rotation.z = -t * 0.32;

        opticalPackets.forEach(function (op) {
          const u = (t * 0.32 + op.offset) % 1;
          op.curve.getPointAt(u, op.mesh.position);
        });

        for (let i = 0; i < pCount; i++) {
          const d = dustData[i];
          dustDummy.position.set(d.x, d.y + Math.sin(t * d.speed + d.phase) * 0.14, d.z);
          dustDummy.rotation.set(t * 0.25 + d.phase, t * 0.2, 0);
          dustDummy.updateMatrix();
          dust.setMatrixAt(i, dustDummy.matrix);
        }
        dust.instanceMatrix.needsUpdate = true;

        const targetRotY = (pointer.x * 0.16) + (scrollProg * 0.22);
        const targetRotX = -pointer.y * 0.08;
        root.rotation.y += (targetRotY - root.rotation.y) * 0.05;
        root.rotation.x += (targetRotX - root.rotation.x) * 0.05;
      }
    };
  }

  global.BCAModels = { build: buildSceneAssets };
})(window);
