/**
 * Academics Wing — Procedural 3D Digital Knowledge Book & Department Symbols
 * Uses Three.js procedural BufferGeometry, MeshStandardMaterial & MeshPhysicalMaterial.
 */
(function (global) {
  'use strict';

  function createCurvedPageGeometry(width, height, archHeight, segsX, side) {
    const geo = new THREE.PlaneGeometry(width, height, segsX, 1);
    const pos = geo.attributes.position;
    for (let i = 0; i < pos.count; i++) {
      const localX = pos.getX(i);
      const u = side > 0 ? (localX + width * 0.5) / width : 1 - (localX + width * 0.5) / width;
      const arch = Math.sin(u * Math.PI * 0.92) * archHeight + u * 0.04;
      const xShift = side > 0 ? localX + width * 0.5 : localX - width * 0.5;
      pos.setX(i, xShift);
      pos.setZ(i, arch);
    }
    geo.computeVertexNormals();
    return geo;
  }

  function createBookSystem() {
    const disposables = [];
    function track(obj) {
      if (obj) disposables.push(obj);
      return obj;
    }

    const root = new THREE.Group();
    const bookGroup = new THREE.Group();
    bookGroup.rotation.x = -0.62;
    bookGroup.rotation.y = -0.22;
    root.add(bookGroup);

    const coverW = 1.68;
    const coverH = 2.22;
    const coverT = 0.07;
    const pageW = 1.54;
    const pageH = 2.08;

    const coverMat = track(new THREE.MeshStandardMaterial({
      color: 0x101D35,
      roughness: 0.42,
      metalness: 0.28
    }));
    const goldMat = track(new THREE.MeshStandardMaterial({
      color: 0xD8B56A,
      roughness: 0.28,
      metalness: 0.85,
      emissive: 0x3A2B0E,
      emissiveIntensity: 0.28
    }));
    const paperMat = track(new THREE.MeshStandardMaterial({
      color: 0xF8F7F2,
      roughness: 0.72,
      metalness: 0.04,
      side: THREE.DoubleSide
    }));
    const edgeGoldMat = track(new THREE.MeshStandardMaterial({
      color: 0xE6C67E,
      roughness: 0.34,
      metalness: 0.72
    }));

    // Central spine
    const spineGeo = track(new THREE.BoxGeometry(0.24, coverH + 0.02, coverT + 0.04));
    const spineMesh = new THREE.Mesh(spineGeo, coverMat);
    spineMesh.position.set(0, 0, -0.04);
    bookGroup.add(spineMesh);

    // Gold decorative spine bands
    const bandGeo = track(new THREE.BoxGeometry(0.255, 0.055, coverT + 0.06));
    [-0.78, -0.32, 0.32, 0.78].forEach(function (y) {
      const band = new THREE.Mesh(bandGeo, goldMat);
      band.position.set(0, y, -0.04);
      bookGroup.add(band);
    });

    // Left & Right hinged covers
    const leftPivot = new THREE.Group();
    leftPivot.position.set(-0.08, 0, 0);
    const rightPivot = new THREE.Group();
    rightPivot.position.set(0.08, 0, 0);
    bookGroup.add(leftPivot, rightPivot);

    const coverGeo = track(new THREE.BoxGeometry(coverW, coverH, coverT));
    const leftCover = new THREE.Mesh(coverGeo, coverMat);
    leftCover.position.set(-coverW * 0.5, 0, -coverT * 0.5);
    leftPivot.add(leftCover);

    const rightCover = new THREE.Mesh(coverGeo, coverMat);
    rightCover.position.set(coverW * 0.5, 0, -coverT * 0.5);
    rightPivot.add(rightCover);

    // Subtle gold corner clasps
    const claspGeo = track(new THREE.BoxGeometry(0.18, 0.18, coverT + 0.015));
    [[-coverW + 0.08, coverH * 0.5 - 0.08], [-coverW + 0.08, -coverH * 0.5 + 0.08]].forEach(function (p) {
      const c = new THREE.Mesh(claspGeo, goldMat);
      c.position.set(p[0], p[1], -coverT * 0.5);
      leftPivot.add(c);
    });
    [[coverW - 0.08, coverH * 0.5 - 0.08], [coverW - 0.08, -coverH * 0.5 + 0.08]].forEach(function (p) {
      const c = new THREE.Mesh(claspGeo, goldMat);
      c.position.set(p[0], p[1], -coverT * 0.5);
      rightPivot.add(c);
    });

    // Thick page blocks with gilded gold edges
    const blockGeo = track(new THREE.BoxGeometry(pageW, pageH, 0.16));
    const leftBlock = new THREE.Mesh(blockGeo, edgeGoldMat);
    leftBlock.position.set(-pageW * 0.5 - 0.02, 0, 0.085);
    leftPivot.add(leftBlock);

    const rightBlock = new THREE.Mesh(blockGeo, edgeGoldMat);
    rightBlock.position.set(pageW * 0.5 + 0.02, 0, 0.085);
    rightPivot.add(rightBlock);

    // Curved top ivory pages
    const leftArchGeo = track(createCurvedPageGeometry(pageW, pageH - 0.04, 0.18, 18, -1));
    const leftArch = new THREE.Mesh(leftArchGeo, paperMat);
    leftArch.position.set(-0.01, 0, 0.165);
    leftPivot.add(leftArch);

    const rightArchGeo = track(createCurvedPageGeometry(pageW, pageH - 0.04, 0.18, 18, 1));
    const rightArch = new THREE.Mesh(rightArchGeo, paperMat);
    rightArch.position.set(0.01, 0, 0.165);
    rightPivot.add(rightArch);

    // Animated turning pages (3 subtle thin sheets)
    const turnGeo = track(createCurvedPageGeometry(pageW - 0.04, pageH - 0.08, 0.12, 16, 1));
    const turningPages = [];
    for (let i = 0; i < 3; i++) {
      const pivot = new THREE.Group();
      pivot.position.set(0, 0, 0.185 + i * 0.01);
      const sheet = new THREE.Mesh(turnGeo, paperMat);
      pivot.add(sheet);
      bookGroup.add(pivot);
      turningPages.push({ pivot: pivot, phase: i * 2.1 });
    }

    // Soft glowing halo ring beneath book
    const haloGeo = track(new THREE.RingGeometry(1.72, 1.88, 64));
    const haloMat = track(new THREE.MeshBasicMaterial({
      color: 0xD8B56A,
      transparent: true,
      opacity: 0.28,
      side: THREE.DoubleSide
    }));
    const halo = new THREE.Mesh(haloGeo, haloMat);
    halo.rotation.x = Math.PI * 0.5;
    halo.position.set(0, -1.25, 0);
    root.add(halo);

    // =====================================================
    // BCA 3D SYMBOL CLUSTER (Coding Brackets + Database + Nodes)
    // =====================================================
    const bcaSymbols = new THREE.Group();
    bcaSymbols.position.set(0, 1.35, 0.35);
    bcaSymbols.scale.setScalar(0.001);
    bcaSymbols.visible = false;
    root.add(bcaSymbols);

    const cyanMat = track(new THREE.MeshStandardMaterial({
      color: 0x56C7E8,
      roughness: 0.25,
      metalness: 0.72,
      emissive: 0x165E8A,
      emissiveIntensity: 0.55,
      transparent: true,
      opacity: 0
    }));
    const blueRingMat = track(new THREE.MeshBasicMaterial({
      color: 0x56C7E8,
      transparent: true,
      opacity: 0
    }));

    function makeBar(w, h, d, x, y, rz) {
      const g = track(new THREE.BoxGeometry(w, h, d));
      const m = new THREE.Mesh(g, cyanMat);
      m.position.set(x, y, 0);
      m.rotation.z = rz;
      return m;
    }

    // Left bracket "<"
    bcaSymbols.add(makeBar(0.46, 0.085, 0.085, -0.78, 0.14, 0.62));
    bcaSymbols.add(makeBar(0.46, 0.085, 0.085, -0.78, -0.14, -0.62));
    // Center slash "/"
    bcaSymbols.add(makeBar(0.68, 0.075, 0.08, 0, 0, 1.24));
    // Right bracket ">"
    bcaSymbols.add(makeBar(0.46, 0.085, 0.085, 0.78, 0.14, -0.62));
    bcaSymbols.add(makeBar(0.46, 0.085, 0.085, 0.78, -0.14, 0.62));

    // Mini 3-tier Database Cylinder
    const dbGeo = track(new THREE.CylinderGeometry(0.24, 0.24, 0.09, 24));
    [-0.14, 0, 0.14].forEach(function (y) {
      const disc = new THREE.Mesh(dbGeo, cyanMat);
      disc.position.set(0, -0.58 + y, -0.18);
      bcaSymbols.add(disc);
    });

    // Orbiting tech ring
    const bcaOrbitGeo = track(new THREE.TorusGeometry(1.18, 0.015, 10, 64));
    const bcaOrbit = new THREE.Mesh(bcaOrbitGeo, blueRingMat);
    bcaOrbit.rotation.x = Math.PI * 0.42;
    bcaSymbols.add(bcaOrbit);

    // =====================================================
    // NURSING 3D SYMBOL CLUSTER (Rotating DNA Double Helix)
    // =====================================================
    const nursingSymbols = new THREE.Group();
    nursingSymbols.position.set(0, 1.38, 0.3);
    nursingSymbols.scale.setScalar(0.001);
    nursingSymbols.visible = false;
    root.add(nursingSymbols);

    const tealMat = track(new THREE.MeshStandardMaterial({
      color: 0x36B5A0,
      roughness: 0.28,
      metalness: 0.55,
      emissive: 0x0E5248,
      emissiveIntensity: 0.55,
      transparent: true,
      opacity: 0
    }));
    const dnaGoldMat = track(new THREE.MeshStandardMaterial({
      color: 0xF2D99C,
      roughness: 0.3,
      metalness: 0.75,
      emissive: 0x3B2D0E,
      emissiveIntensity: 0.35,
      transparent: true,
      opacity: 0
    }));
    const tealRingMat = track(new THREE.MeshBasicMaterial({
      color: 0x36B5A0,
      transparent: true,
      opacity: 0
    }));

    const dnaHelix = new THREE.Group();
    dnaHelix.rotation.z = 0.28;
    const nodeGeo = track(new THREE.SphereGeometry(0.068, 12, 12));
    const rungGeo = track(new THREE.CylinderGeometry(0.018, 0.018, 0.62, 8));
    rungGeo.rotateZ(Math.PI * 0.5);

    const pairs = 11;
    for (let i = 0; i < pairs; i++) {
      const y = (i - (pairs - 1) * 0.5) * 0.16;
      const angle = i * 0.58;
      const x1 = Math.cos(angle) * 0.31;
      const z1 = Math.sin(angle) * 0.31;

      const s1 = new THREE.Mesh(nodeGeo, tealMat);
      s1.position.set(x1, y, z1);
      const s2 = new THREE.Mesh(nodeGeo, dnaGoldMat);
      s2.position.set(-x1, y, -z1);
      const rung = new THREE.Mesh(rungGeo, tealMat);
      rung.position.set(0, y, 0);
      rung.rotation.y = -angle;

      dnaHelix.add(s1, s2, rung);
    }
    nursingSymbols.add(dnaHelix);

    const nurseOrbitGeo = track(new THREE.TorusGeometry(1.12, 0.016, 10, 64));
    const nurseOrbit = new THREE.Mesh(nurseOrbitGeo, tealRingMat);
    nurseOrbit.rotation.x = Math.PI * 0.45;
    nursingSymbols.add(nurseOrbit);

    let openProgress = 0.15;
    let activeMode = 'default';
    let targetHaloColor = new THREE.Color(0xD8B56A);
    const curHaloColor = new THREE.Color(0xD8B56A);

    function applyOpenProgress() {
      const angle = 0.22 + openProgress * 0.92;
      leftPivot.rotation.y = 0.18 + (1 - openProgress) * 0.95;
      rightPivot.rotation.y = -0.18 - (1 - openProgress) * 0.95;
      bookGroup.rotation.x = -0.45 - angle * 0.22;
    }
    applyOpenProgress();

    function setOpenProgress(v) {
      openProgress = Math.max(0, Math.min(1, v));
      applyOpenProgress();
    }

    function setMode(mode) {
      activeMode = mode || 'default';
      if (activeMode === 'bca') {
        targetHaloColor.setHex(0x56C7E8);
      } else if (activeMode === 'nursing') {
        targetHaloColor.setHex(0x36B5A0);
      } else {
        targetHaloColor.setHex(0xD8B56A);
      }
    }

    function update(t, dt, pointer) {
      const px = pointer ? pointer.x : 0;
      const py = pointer ? pointer.y : 0;

      // Gentle vertical float & smooth cursor tilt
      root.position.y = Math.sin(t * 0.95) * 0.14;
      bookGroup.rotation.y += ((-0.22 + px * 0.14) - bookGroup.rotation.y) * Math.min(1, dt * 4);
      bookGroup.rotation.x += ((-0.62 + py * 0.08) - bookGroup.rotation.x) * Math.min(1, dt * 4);

      // Smoothly turn pages across the open book
      turningPages.forEach(function (tp) {
        const wave = (Math.sin(t * 0.55 + tp.phase) + 1) * 0.5;
        tp.pivot.rotation.y = -0.12 - wave * 2.55 * openProgress;
      });

      // Transition halo color
      curHaloColor.lerp(targetHaloColor, Math.min(1, dt * 4.5));
      haloMat.color.copy(curHaloColor);
      halo.rotation.z = t * 0.12;

      // Smoothly scale & fade BCA / Nursing 3D symbols
      const bcaTarget = activeMode === 'bca' ? 1 : 0;
      const nurseTarget = activeMode === 'nursing' ? 1 : 0;

      cyanMat.opacity += (bcaTarget - cyanMat.opacity) * Math.min(1, dt * 5);
      blueRingMat.opacity = cyanMat.opacity * 0.45;
      bcaSymbols.scale.setScalar(0.001 + cyanMat.opacity * 0.999);
      bcaSymbols.visible = cyanMat.opacity > 0.015;
      if (bcaSymbols.visible) {
        bcaSymbols.position.y = 1.35 + Math.sin(t * 1.4) * 0.08;
        bcaOrbit.rotation.z = t * 0.55;
      }

      tealMat.opacity += (nurseTarget - tealMat.opacity) * Math.min(1, dt * 5);
      dnaGoldMat.opacity = tealMat.opacity;
      tealRingMat.opacity = tealMat.opacity * 0.45;
      nursingSymbols.scale.setScalar(0.001 + tealMat.opacity * 0.999);
      nursingSymbols.visible = tealMat.opacity > 0.015;
      if (nursingSymbols.visible) {
        dnaHelix.rotation.y = t * 0.72;
        nursingSymbols.position.y = 1.38 + Math.cos(t * 1.2) * 0.07;
        nurseOrbit.rotation.z = -t * 0.48;
      }
    }

    function dispose() {
      disposables.forEach(function (d) {
        if (d && typeof d.dispose === 'function') d.dispose();
      });
      disposables.length = 0;
    }

    return {
      group: root,
      update: update,
      setOpenProgress: setOpenProgress,
      setMode: setMode,
      dispose: dispose
    };
  }

  global.NDAcademicsBook = { createBookSystem: createBookSystem };
})(window);
