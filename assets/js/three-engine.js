/**
 * Centralized Three.js Background Engine
 * Supports page-specific 3D scenes, device-aware particle counts,
 * offscreen pause, reduced-motion fallback, WebGL check, and full disposal.
 */
(function (global) {
  'use strict';

  let renderer = null;
  let scene = null;
  let camera = null;
  let rafId = null;
  let activeMode = null;
  let pointer = { x: 0, y: 0 };
  let isVisible = true;
  let disposables = [];
  let updateCallback = null;

  function supportsWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  function isReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function clearScene() {
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    disposables.forEach(function (obj) {
      if (obj && typeof obj.dispose === 'function') {
        obj.dispose();
      }
    });
    disposables = [];
    if (scene) {
      while (scene.children.length > 0) {
        scene.remove(scene.children[0]);
      }
    }
    updateCallback = null;
  }

  function buildHomeScene() {
    const isMobile = window.innerWidth < 768;
    const count = isMobile ? 55 : 115;

    const positions = new Float32Array(count * 3);
    const velocities = [];
    for (let i = 0; i < count; i++) {
      positions[i * 3] = (Math.random() - 0.5) * 18;
      positions[i * 3 + 1] = (Math.random() - 0.5) * 11;
      positions[i * 3 + 2] = (Math.random() - 0.5) * 8;
      velocities.push({
        x: (Math.random() - 0.5) * 0.008,
        y: (Math.random() - 0.5) * 0.008
      });
    }

    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const pMat = new THREE.PointsMaterial({
      color: 0xD8B56A,
      size: isMobile ? 0.075 : 0.065,
      transparent: true,
      opacity: 0.72
    });
    const points = new THREE.Points(pGeo, pMat);
    scene.add(points);
    disposables.push(pGeo, pMat);

    // Floating Academic Geometric Polyhedra
    const icoGeo = new THREE.IcosahedronGeometry(1.5, 0);
    const icoMat = new THREE.MeshBasicMaterial({
      color: 0xD8B56A,
      wireframe: true,
      transparent: true,
      opacity: 0.16
    });
    const ico = new THREE.Mesh(icoGeo, icoMat);
    ico.position.set(4.2, 1.2, -2);
    scene.add(ico);

    const octGeo = new THREE.OctahedronGeometry(1.05, 0);
    const octMat = new THREE.MeshBasicMaterial({
      color: 0x2867A5,
      wireframe: true,
      transparent: true,
      opacity: 0.24
    });
    const oct = new THREE.Mesh(octGeo, octMat);
    oct.position.set(-4.6, -1.6, -1.5);
    scene.add(oct);
    disposables.push(icoGeo, icoMat, octGeo, octMat);

    // Subtle connection lines on desktop
    let lineGeo = null;
    let lineMat = null;
    let lines = null;
    if (!isMobile) {
      lineGeo = new THREE.BufferGeometry();
      lineMat = new THREE.LineBasicMaterial({
        color: 0x2867A5,
        transparent: true,
        opacity: 0.16
      });
      lines = new THREE.LineSegments(lineGeo, lineMat);
      scene.add(lines);
      disposables.push(lineGeo, lineMat);
    }

    updateCallback = function (t) {
      const posAttr = pGeo.getAttribute('position');
      for (let i = 0; i < count; i++) {
        let x = posAttr.getX(i) + velocities[i].x;
        let y = posAttr.getY(i) + velocities[i].y;
        if (x > 9 || x < -9) velocities[i].x *= -1;
        if (y > 5.5 || y < -5.5) velocities[i].y *= -1;
        posAttr.setXY(i, x, y);
      }
      posAttr.needsUpdate = true;

      if (lines) {
        const segs = [];
        for (let i = 0; i < count; i++) {
          for (let j = i + 1; j < count; j++) {
            const dx = posAttr.getX(i) - posAttr.getX(j);
            const dy = posAttr.getY(i) - posAttr.getY(j);
            const dist = dx * dx + dy * dy;
            if (dist < 4.4) {
              segs.push(
                posAttr.getX(i), posAttr.getY(i), posAttr.getZ(i),
                posAttr.getX(j), posAttr.getY(j), posAttr.getZ(j)
              );
            }
          }
        }
        lineGeo.setAttribute('position', new THREE.Float32BufferAttribute(segs, 3));
      }

      ico.rotation.y = t * 0.18 + pointer.x * 0.25;
      ico.rotation.x = t * 0.11 + pointer.y * 0.2;
      oct.rotation.y = -t * 0.22;
      oct.rotation.z = t * 0.14;
      camera.position.x += (pointer.x * 0.45 - camera.position.x) * 0.03;
      camera.position.y += (pointer.y * 0.3 - camera.position.y) * 0.03;
    };
  }

  function buildAboutScene() {
    const isMobile = window.innerWidth < 768;
    const count = isMobile ? 45 : 90;
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      positions[i * 3] = (Math.random() - 0.5) * 16;
      positions[i * 3 + 1] = (Math.random() - 0.5) * 10;
      positions[i * 3 + 2] = (Math.random() - 0.5) * 6;
    }
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const mat = new THREE.PointsMaterial({ color: 0xD8B56A, size: 0.055, transparent: true, opacity: 0.45 });
    const dust = new THREE.Points(geo, mat);
    scene.add(dust);
    disposables.push(geo, mat);

    updateCallback = function (t) {
      dust.rotation.y = t * 0.035 + pointer.x * 0.1;
      dust.position.y = Math.sin(t * 0.4) * 0.15;
    };
  }

  function buildAcademicsScene() {
    const torusGeo = new THREE.TorusKnotGeometry(1.6, 0.35, 80, 12);
    const torusMat = new THREE.MeshBasicMaterial({
      color: 0xD8B56A,
      wireframe: true,
      transparent: true,
      opacity: 0.13
    });
    const knot = new THREE.Mesh(torusGeo, torusMat);
    knot.position.set(3.8, 0.4, -2.5);
    scene.add(knot);
    disposables.push(torusGeo, torusMat);

    updateCallback = function (t) {
      knot.rotation.x = t * 0.12 + pointer.y * 0.18;
      knot.rotation.y = t * 0.16 + pointer.x * 0.18;
    };
  }

  function buildBcaScene() {
    const isMobile = window.innerWidth < 768;
    const grid = new THREE.GridHelper(24, isMobile ? 16 : 28, 0x3B82F6, 0x183F72);
    grid.position.y = -3.4;
    grid.material.transparent = true;
    grid.material.opacity = 0.24;
    scene.add(grid);

    const cubeGeo = new THREE.BoxGeometry(1.3, 1.3, 1.3);
    const cubeMat = new THREE.MeshBasicMaterial({ color: 0x60A5FA, wireframe: true, transparent: true, opacity: 0.22 });
    const cube = new THREE.Mesh(cubeGeo, cubeMat);
    cube.position.set(3.9, 1.0, -1.8);
    scene.add(cube);

    const count = isMobile ? 40 : 85;
    const pos = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 16;
      pos[i * 3 + 1] = (Math.random() - 0.5) * 9;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 6;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0x60A5FA, size: 0.06, transparent: true, opacity: 0.55 });
    const nodes = new THREE.Points(pGeo, pMat);
    scene.add(nodes);
    disposables.push(grid.geometry, grid.material, cubeGeo, cubeMat, pGeo, pMat);

    updateCallback = function (t) {
      cube.rotation.x = t * 0.25;
      cube.rotation.y = t * 0.32 + pointer.x * 0.3;
      nodes.rotation.y = t * 0.04;
      grid.position.z = (t * 0.6) % 1;
    };
  }

  function buildNursingScene() {
    const isMobile = window.innerWidth < 768;
    const count = isMobile ? 40 : 85;
    const pos = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 15;
      pos[i * 3 + 1] = (Math.random() - 0.5) * 9;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 6;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0x5EEAD4, size: 0.075, transparent: true, opacity: 0.42 });
    const orbs = new THREE.Points(pGeo, pMat);
    scene.add(orbs);

    const sphereGeo = new THREE.SphereGeometry(1.75, 20, 14);
    const sphereMat = new THREE.MeshBasicMaterial({ color: 0x5EEAD4, wireframe: true, transparent: true, opacity: 0.1 });
    const sphere = new THREE.Mesh(sphereGeo, sphereMat);
    sphere.position.set(4.1, 0.5, -2.2);
    scene.add(sphere);
    disposables.push(pGeo, pMat, sphereGeo, sphereMat);

    updateCallback = function (t) {
      orbs.position.y = Math.sin(t * 0.55) * 0.22;
      orbs.rotation.y = t * 0.03;
      sphere.rotation.y = t * 0.12 + pointer.x * 0.18;
      sphere.scale.setScalar(1 + Math.sin(t * 1.1) * 0.03);
    };
  }

  function buildVisionMissionScene() {
    const isMobile = window.innerWidth < 768;
    const count = isMobile ? 45 : 95;
    const pos = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 16;
      pos[i * 3 + 1] = (Math.random() - 0.5) * 10;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 6;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0xEAD196, size: 0.06, transparent: true, opacity: 0.55 });
    const stars = new THREE.Points(pGeo, pMat);
    scene.add(stars);

    // Orbital Compass / Astrolabe Rings
    const group = new THREE.Group();
    group.position.set(3.8, 0.3, -2.0);
    const r1Geo = new THREE.TorusGeometry(2.1, 0.02, 12, 72);
    const r1Mat = new THREE.MeshBasicMaterial({ color: 0xD8B56A, transparent: true, opacity: 0.36 });
    const r1 = new THREE.Mesh(r1Geo, r1Mat);

    const r2Geo = new THREE.TorusGeometry(1.55, 0.018, 12, 64);
    const r2Mat = new THREE.MeshBasicMaterial({ color: 0x60A5FA, transparent: true, opacity: 0.28 });
    const r2 = new THREE.Mesh(r2Geo, r2Mat);
    r2.rotation.x = Math.PI / 3;

    const coreGeo = new THREE.OctahedronGeometry(0.65, 0);
    const coreMat = new THREE.MeshBasicMaterial({ color: 0xD8B56A, wireframe: true, transparent: true, opacity: 0.3 });
    const core = new THREE.Mesh(coreGeo, coreMat);

    group.add(r1, r2, core);
    scene.add(group);
    disposables.push(pGeo, pMat, r1Geo, r1Mat, r2Geo, r2Mat, coreGeo, coreMat);

    updateCallback = function (t) {
      r1.rotation.y = t * 0.22 + pointer.x * 0.25;
      r1.rotation.x = Math.sin(t * 0.35) * 0.35 + pointer.y * 0.15;
      r2.rotation.z = -t * 0.28;
      r2.rotation.y = t * 0.16;
      core.rotation.y = t * 0.35;
      stars.rotation.y = t * 0.02;
    };
  }

  function buildManagementScene() {
    const isMobile = window.innerWidth < 768;
    const count = isMobile ? 40 : 80;
    const pos = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 16;
      pos[i * 3 + 1] = (Math.random() - 0.5) * 10;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 6;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0xD8B56A, size: 0.058, transparent: true, opacity: 0.45 });
    const dust = new THREE.Points(pGeo, pMat);
    scene.add(dust);

    const dodecaGeo = new THREE.DodecahedronGeometry(1.75, 0);
    const dodecaMat = new THREE.MeshBasicMaterial({ color: 0xD8B56A, wireframe: true, transparent: true, opacity: 0.16 });
    const dodeca = new THREE.Mesh(dodecaGeo, dodecaMat);
    dodeca.position.set(4.1, 0.35, -2.2);
    scene.add(dodeca);

    const haloGeo = new THREE.TorusGeometry(2.3, 0.016, 10, 64);
    const haloMat = new THREE.MeshBasicMaterial({ color: 0x2867A5, transparent: true, opacity: 0.28 });
    const halo = new THREE.Mesh(haloGeo, haloMat);
    halo.position.copy(dodeca.position);
    halo.rotation.x = 1.1;
    scene.add(halo);
    disposables.push(pGeo, pMat, dodecaGeo, dodecaMat, haloGeo, haloMat);

    updateCallback = function (t) {
      dodeca.rotation.y = t * 0.14 + pointer.x * 0.22;
      dodeca.rotation.x = t * 0.08 + pointer.y * 0.15;
      halo.rotation.z = -t * 0.12;
      dust.rotation.y = t * 0.025;
    };
  }

  function buildPrincipalScene() {
    const isMobile = window.innerWidth < 768;
    const segsX = isMobile ? 16 : 26;
    const segsY = isMobile ? 10 : 16;
    const planeGeo = new THREE.PlaneGeometry(18, 9, segsX, segsY);
    const planeMat = new THREE.MeshBasicMaterial({
      color: 0xD8B56A,
      wireframe: true,
      transparent: true,
      opacity: 0.12
    });
    const wave = new THREE.Mesh(planeGeo, planeMat);
    wave.rotation.x = -1.15;
    wave.position.set(0, -2.6, -2.5);
    scene.add(wave);

    const count = isMobile ? 35 : 70;
    const pos = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      pos[i * 3] = (Math.random() - 0.5) * 15;
      pos[i * 3 + 1] = (Math.random() - 0.5) * 9;
      pos[i * 3 + 2] = (Math.random() - 0.5) * 5;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0xEAD196, size: 0.055, transparent: true, opacity: 0.45 });
    const motes = new THREE.Points(pGeo, pMat);
    scene.add(motes);
    disposables.push(planeGeo, planeMat, pGeo, pMat);

    const baseAttr = planeGeo.getAttribute('position');
    const origZ = new Float32Array(baseAttr.count);
    for (let i = 0; i < baseAttr.count; i++) origZ[i] = baseAttr.getZ(i);

    updateCallback = function (t) {
      for (let i = 0; i < baseAttr.count; i++) {
        const x = baseAttr.getX(i);
        const y = baseAttr.getY(i);
        baseAttr.setZ(i, origZ[i] + Math.sin(x * 0.45 + t * 0.9) * 0.35 + Math.cos(y * 0.55 + t * 0.7) * 0.25);
      }
      baseAttr.needsUpdate = true;
      motes.rotation.y = t * 0.02 + pointer.x * 0.06;
    };
  }

  function buildFacultyScene() {
    const isMobile = window.innerWidth < 768;
    const count = isMobile ? 42 : 76;
    const pos = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
      const r = 3.2 + Math.random() * 4.5;
      const theta = Math.random() * Math.PI * 2;
      const phi = (Math.random() - 0.5) * Math.PI;
      pos[i * 3] = r * Math.cos(theta) * Math.cos(phi);
      pos[i * 3 + 1] = r * Math.sin(phi) * 0.7;
      pos[i * 3 + 2] = r * Math.sin(theta) * Math.cos(phi) - 2.0;
    }
    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
    const pMat = new THREE.PointsMaterial({ color: 0xD8B56A, size: 0.085, transparent: true, opacity: 0.65 });
    const nodes = new THREE.Points(pGeo, pMat);
    scene.add(nodes);

    const sphereGeo = new THREE.IcosahedronGeometry(2.6, 1);
    const sphereMat = new THREE.MeshBasicMaterial({ color: 0x3B82F6, wireframe: true, transparent: true, opacity: 0.11 });
    const cage = new THREE.Mesh(sphereGeo, sphereMat);
    cage.position.set(3.5, 0.2, -2.5);
    scene.add(cage);
    disposables.push(pGeo, pMat, sphereGeo, sphereMat);

    updateCallback = function (t) {
      nodes.rotation.y = t * 0.05 + pointer.x * 0.12;
      cage.rotation.y = -t * 0.12 + pointer.x * 0.2;
      cage.rotation.x = t * 0.07 + pointer.y * 0.15;
    };
  }

  function animate(now) {
    rafId = requestAnimationFrame(animate);
    if (!isVisible || document.hidden || !renderer || !scene || !camera) return;
    if (updateCallback) updateCallback(now * 0.001);
    renderer.render(scene, camera);
  }

  function handleResize() {
    if (!renderer || !camera) return;
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
  }

  function init(mode) {
    const canvas = document.getElementById('three-bg-canvas');
    if (mode === 'bca' || mode === 'academics' || !canvas || typeof THREE === 'undefined' || !supportsWebGL() || isReducedMotion()) {
      clearScene();
      activeMode = null;
      if (canvas) canvas.style.display = 'none';
      return;
    }
    canvas.style.display = 'block';

    if (!renderer) {
      renderer = new THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: false, powerPreference: 'high-performance' });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
      renderer.setSize(window.innerWidth, window.innerHeight);
      scene = new THREE.Scene();
      camera = new THREE.PerspectiveCamera(55, window.innerWidth / window.innerHeight, 0.1, 60);
      camera.position.z = 7.5;

      window.addEventListener('resize', handleResize, { passive: true });
      window.addEventListener('mousemove', function (e) {
        pointer.x = (e.clientX / window.innerWidth) * 2 - 1;
        pointer.y = -(e.clientY / window.innerHeight) * 2 + 1;
      }, { passive: true });
    }

    if (activeMode === mode && rafId) return;
    clearScene();
    activeMode = mode;

    const builders = {
      home: buildHomeScene,
      about: buildAboutScene,
      'vision-mission': buildVisionMissionScene,
      management: buildManagementScene,
      principal: buildPrincipalScene,
      academics: buildAcademicsScene,
      bca: buildBcaScene,
      nursing: buildNursingScene,
      gnm: buildNursingScene,
      'pb-bsc-nursing': buildNursingScene,
      'bsc-nursing': buildNursingScene,
      'msc-nursing': buildNursingScene,
      faculty: buildFacultyScene
    };
    const fn = builders[mode] || buildAboutScene;
    fn();

    // Pause WebGL rendering when scrolled well below dark hero on subpages if desired,
    // while keeping Home subtle canvas active
    isVisible = true;
    rafId = requestAnimationFrame(animate);
  }

  function dispose() {
    clearScene();
    activeMode = null;
  }

  global.NDThreeEngine = { init: init, dispose: dispose };
})(window);
