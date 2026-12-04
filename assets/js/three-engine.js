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
    if (!canvas || typeof THREE === 'undefined' || !supportsWebGL() || isReducedMotion()) {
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
      academics: buildAcademicsScene,
      bca: buildBcaScene,
      nursing: buildNursingScene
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
