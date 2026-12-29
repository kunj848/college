/**
 * Nursing Interactive 3D Educational Viewer Engine
 * Supports OrbitControls, GLTFLoader hook, Camera Transitions, Hotspots,
 * Touch/Pointer rotation, Reset View, Offscreen Pause, WebGL Fallback & Full Disposal.
 */
(function (global) {
  'use strict';

  let renderer = null;
  let scene = null;
  let camera = null;
  let controls = null;
  let envRT = null;
  let rootGroup = null;
  let rafId = null;
  let isVisible = true;
  let observer = null;
  let stageEl = null;
  let canvasEl = null;
  let resizeHandler = null;
  let disposables = [];
  let animTick = null;
  let activeSession = 0;
  let contextLostHandler = null;

  const defaultCamPos = { x: 0, y: 1.2, z: 6.2 };

  const hotspotAngles = [
    { x: 0, y: 1.2, z: 6.2 },
    { x: 3.4, y: 1.6, z: 4.9 },
    { x: -3.2, y: 0.9, z: 5.0 }
  ];

  function supportsWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  function track(obj) {
    if (obj) disposables.push(obj);
    return obj;
  }

  function buildStethoscopeAndKit(group) {
    const tealMat = track(new THREE.MeshStandardMaterial({ color: 0x0D9488, roughness: 0.35, metalness: 0.2 }));
    const goldMat = track(new THREE.MeshStandardMaterial({ color: 0xD8B56A, roughness: 0.25, metalness: 0.78 }));
    const whiteMat = track(new THREE.MeshStandardMaterial({ color: 0xF8F7F2, roughness: 0.4, metalness: 0.1 }));

    // Acoustic Stethoscope Ring + Chestpiece
    const tubeGeo = track(new THREE.TorusGeometry(1.15, 0.08, 16, 64, Math.PI * 1.45));
    const tube = new THREE.Mesh(tubeGeo, tealMat);
    tube.rotation.z = -0.35;
    tube.position.set(-0.6, 0.25, 0);

    const chestGeo = track(new THREE.CylinderGeometry(0.32, 0.32, 0.14, 32));
    const chest = new THREE.Mesh(chestGeo, goldMat);
    chest.rotation.x = Math.PI / 2;
    chest.position.set(0.45, -0.4, 0.15);

    // Medical Kit Box + Cross Emblem
    const kitGeo = track(new THREE.BoxGeometry(1.5, 1.05, 0.75));
    const kit = new THREE.Mesh(kitGeo, whiteMat);
    kit.position.set(0.95, -0.1, -0.5);
    kit.rotation.y = -0.32;

    const crossV = new THREE.Mesh(track(new THREE.BoxGeometry(0.18, 0.55, 0.08)), tealMat);
    const crossH = new THREE.Mesh(track(new THREE.BoxGeometry(0.55, 0.18, 0.08)), tealMat);
    crossV.position.set(0, 0, 0.39);
    crossH.position.set(0, 0, 0.39);
    kit.add(crossV, crossH);

    // Orbital Safety Halo
    const haloGeo = track(new THREE.TorusGeometry(2.1, 0.02, 10, 72));
    const halo = new THREE.Mesh(haloGeo, goldMat);
    halo.rotation.x = 1.2;

    group.add(tube, chest, kit, halo);
    animTick = function (t) {
      group.rotation.y = Math.sin(t * 0.35) * 0.28;
      halo.rotation.z = t * 0.22;
    };
  }

  function buildLeadershipLayers(group) {
    const tealMat = track(new THREE.MeshStandardMaterial({ color: 0x0D9488, roughness: 0.3, metalness: 0.25, transparent: true, opacity: 0.85 }));
    const blueMat = track(new THREE.MeshStandardMaterial({ color: 0x2867A5, roughness: 0.3, metalness: 0.3, transparent: true, opacity: 0.82 }));
    const goldMat = track(new THREE.MeshStandardMaterial({ color: 0xD8B56A, roughness: 0.25, metalness: 0.75 }));

    const slabs = [];
    for (let i = 0; i < 3; i++) {
      const geo = track(new THREE.BoxGeometry(2.3 - i * 0.35, 0.14, 1.6 - i * 0.25));
      const mesh = new THREE.Mesh(geo, i === 1 ? tealMat : blueMat);
      mesh.position.y = (i - 1) * 0.75;
      group.add(mesh);
      slabs.push(mesh);
    }

    const beacon = new THREE.Mesh(track(new THREE.OctahedronGeometry(0.45, 0)), goldMat);
    beacon.position.y = 1.35;
    const ring = new THREE.Mesh(track(new THREE.TorusGeometry(1.95, 0.025, 12, 72)), goldMat);
    ring.rotation.x = 1.1;
    group.add(beacon, ring);

    animTick = function (t) {
      slabs.forEach(function (s, idx) {
        s.rotation.y = t * 0.16 * (idx % 2 === 0 ? 1 : -1);
      });
      beacon.rotation.y = t * 0.6;
      beacon.position.y = 1.35 + Math.sin(t * 1.6) * 0.08;
      ring.rotation.z = t * 0.18;
    };
  }

  function buildCardiopulmonaryConsole(group) {
    const tealMat = track(new THREE.MeshStandardMaterial({ color: 0x0D9488, roughness: 0.28, metalness: 0.25 }));
    const mintMat = track(new THREE.MeshStandardMaterial({ color: 0x5EEAD4, roughness: 0.3, metalness: 0.2, wireframe: true }));
    const goldMat = track(new THREE.MeshStandardMaterial({ color: 0xD8B56A, roughness: 0.25, metalness: 0.75 }));

    // Pulsing conceptual vital-core + dual respiratory rings + clinical lattice
    const core = new THREE.Mesh(track(new THREE.IcosahedronGeometry(0.9, 1)), tealMat);
    const cage = new THREE.Mesh(track(new THREE.IcosahedronGeometry(1.25, 1)), mintMat);

    const lungRingL = new THREE.Mesh(track(new THREE.TorusGeometry(0.85, 0.045, 14, 48)), goldMat);
    lungRingL.position.set(-1.1, 0, 0);
    lungRingL.rotation.y = 0.45;

    const lungRingR = new THREE.Mesh(track(new THREE.TorusGeometry(0.85, 0.045, 14, 48)), goldMat);
    lungRingR.position.set(1.1, 0, 0);
    lungRingR.rotation.y = -0.45;

    const orbit = new THREE.Mesh(track(new THREE.TorusGeometry(2.2, 0.02, 10, 72)), goldMat);
    orbit.rotation.x = Math.PI / 2.4;

    group.add(core, cage, lungRingL, lungRingR, orbit);
    animTick = function (t) {
      const pulse = 1 + Math.pow(Math.max(0, Math.sin(t * 2.4)), 6) * 0.14;
      core.scale.setScalar(pulse);
      cage.rotation.y = t * 0.25;
      lungRingL.scale.setScalar(1 + Math.sin(t * 1.1) * 0.06);
      lungRingR.scale.setScalar(1 + Math.sin(t * 1.1) * 0.06);
      orbit.rotation.z = t * 0.2;
    };
  }

  function buildResearchHelix(group) {
    const goldMat = track(new THREE.MeshStandardMaterial({ color: 0xD8B56A, roughness: 0.25, metalness: 0.75 }));
    const tealMat = track(new THREE.MeshStandardMaterial({ color: 0x0D9488, roughness: 0.3, metalness: 0.3 }));
    const nodeGeo = track(new THREE.SphereGeometry(0.11, 16, 16));
    const linkGeo = track(new THREE.CylinderGeometry(0.02, 0.02, 1.3, 8));

    const helix = new THREE.Group();
    for (let i = -5; i <= 5; i++) {
      const angle = i * 0.55;
      const y = i * 0.28;
      const n1 = new THREE.Mesh(nodeGeo, goldMat);
      n1.position.set(Math.cos(angle) * 0.65, y, Math.sin(angle) * 0.65);

      const n2 = new THREE.Mesh(nodeGeo, tealMat);
      n2.position.set(-Math.cos(angle) * 0.65, y, -Math.sin(angle) * 0.65);

      const bar = new THREE.Mesh(linkGeo, tealMat);
      bar.position.y = y;
      bar.rotation.z = Math.PI / 2;
      bar.rotation.y = -angle;

      helix.add(n1, n2, bar);
    }
    const halo = new THREE.Mesh(track(new THREE.TorusGeometry(2.05, 0.02, 12, 72)), goldMat);
    halo.rotation.x = 1.25;
    group.add(helix, halo);

    animTick = function (t) {
      helix.rotation.y = t * 0.35;
      halo.rotation.z = -t * 0.16;
    };
  }

  function focusHotspot(index) {
    if (!camera || !controls) return;
    const target = hotspotAngles[index] || defaultCamPos;
    if (typeof gsap !== 'undefined') {
      gsap.to(camera.position, {
        x: target.x,
        y: target.y,
        z: target.z,
        duration: 0.85,
        ease: 'power3.out',
        onUpdate: function () {
          controls.update();
        }
      });
    } else {
      camera.position.set(target.x, target.y, target.z);
      controls.update();
    }
  }

  function resetCamera() {
    if (!camera || !controls) return;
    if (typeof gsap !== 'undefined') {
      gsap.to(camera.position, {
        x: defaultCamPos.x,
        y: defaultCamPos.y,
        z: defaultCamPos.z,
        duration: 0.8,
        ease: 'power3.out'
      });
      gsap.to(controls.target, {
        x: 0,
        y: 0,
        z: 0,
        duration: 0.8,
        ease: 'power3.out',
        onUpdate: function () {
          controls.update();
        }
      });
    } else {
      camera.position.set(defaultCamPos.x, defaultCamPos.y, defaultCamPos.z);
      controls.target.set(0, 0, 0);
      controls.update();
    }
  }

  function renderLoop(now) {
    rafId = requestAnimationFrame(renderLoop);
    if (!isVisible || document.hidden || !renderer || !scene || !camera) return;
    if (animTick) animTick(now * 0.001);
    if (controls) controls.update();
    renderer.render(scene, camera);
  }

  function collectGLTFDisposables(rootObj) {
    const items = [];
    if (!rootObj) return items;
    rootObj.traverse(function (node) {
      if (node.geometry) items.push(node.geometry);
      if (node.material) {
        const mats = Array.isArray(node.material) ? node.material : [node.material];
        mats.forEach(function (m) {
          ['map', 'emissiveMap', 'normalMap', 'roughnessMap', 'metalnessMap'].forEach(function (k) {
            if (m[k] && typeof m[k].dispose === 'function') items.push(m[k]);
          });
          items.push(m);
        });
      }
    });
    return items;
  }

  function init(root) {
    dispose();
    const session = ++activeSession;
    const scope = root || document;
    const stage = scope.querySelector('[data-nursing-3d-stage]');
    const canvas = scope.querySelector('[data-nursing-3d-canvas]');
    if (!stage || !canvas) return;

    stageEl = stage;
    canvasEl = canvas;
    stage.classList.remove('is-webgl-active');

    const glbUrl = (stage.getAttribute('data-nursing-glb-url') || '').trim();
    const statusBadge = stage.querySelector('[data-nursing-stage-status]');
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Flowchart Check: 3D Model (.glb) + WebGL + GLTFLoader availability
    if (reduced || !glbUrl || typeof THREE === 'undefined' || typeof THREE.GLTFLoader === 'undefined' || !supportsWebGL()) {
      if (statusBadge) statusBadge.textContent = 'Clinical Care Preview';
      return; // Unavailable -> Keep Image
    }

    const w = canvas.clientWidth || 480;
    const h = canvas.clientHeight || 300;

    try {
      renderer = new THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
    } catch (e) {
      if (statusBadge) statusBadge.textContent = 'Clinical Care Preview';
      return;
    }

    if (global.NDThreeStudio) {
      global.NDThreeStudio.configureRenderer(renderer, 1.75, true);
    } else {
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
      if ('outputEncoding' in renderer && typeof THREE.sRGBEncoding !== 'undefined') {
        renderer.outputEncoding = THREE.sRGBEncoding;
      }
      if (typeof THREE.ACESFilmicToneMapping !== 'undefined') {
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.15;
      }
    }
    renderer.setSize(w, h, false);

    scene = new THREE.Scene();
    camera = new THREE.PerspectiveCamera(42, w / h, 0.1, 50);
    camera.position.set(defaultCamPos.x, defaultCamPos.y, defaultCamPos.z);

    if (global.NDThreeStudio) {
      envRT = global.NDThreeStudio.createRoomEnvironment(renderer, scene);
      global.NDThreeStudio.addStudioLightsAndShadowCatcher(scene, {
        shadowY: -0.95,
        enableShadows: true,
        fillColor: 0x5EEAD4
      }).forEach(function (d) { disposables.push(d); });
    } else {
      if (typeof THREE.PMREMGenerator !== 'undefined') {
        try {
          const pmrem = new THREE.PMREMGenerator(renderer);
          const envScene = new THREE.Scene();
          envScene.background = new THREE.Color(0x08101F);
          const pGeo = new THREE.BoxGeometry(8, 4, 0.2);
          const pMat1 = new THREE.MeshBasicMaterial({ color: 0xFFF2D6 });
          const pMat2 = new THREE.MeshBasicMaterial({ color: 0x5EEAD4 });
          const m1 = new THREE.Mesh(pGeo, pMat1);
          m1.position.set(4, 6, 4);
          const m2 = new THREE.Mesh(pGeo, pMat2);
          m2.position.set(-5, 2, -3);
          envScene.add(m1, m2);
          envRT = pmrem.fromScene(envScene, 0.04);
          scene.environment = envRT.texture;
          pGeo.dispose();
          pMat1.dispose();
          pMat2.dispose();
          pmrem.dispose();
        } catch (e) {}
      }

      const ambient = new THREE.HemisphereLight(0xE2E8F0, 0x08101F, 0.65);
      const dir1 = new THREE.DirectionalLight(0xfff4d8, 1.2);
      dir1.position.set(4, 6, 5);
      const dir2 = new THREE.DirectionalLight(0x5eead4, 0.72);
      dir2.position.set(-4, -2, 3);
      scene.add(ambient, dir1, dir2);
    }

    rootGroup = new THREE.Group();
    scene.add(rootGroup);

    if (typeof THREE.OrbitControls !== 'undefined') {
      controls = new THREE.OrbitControls(camera, canvas);
      controls.enableDamping = true;
      controls.dampingFactor = 0.06;
      controls.enablePan = false;
      controls.minDistance = 3.2;
      controls.maxDistance = 9.5;
    }

    contextLostHandler = function (e) {
      e.preventDefault();
      dispose();
      if (statusBadge) statusBadge.textContent = 'Clinical Care Preview';
    };
    canvas.addEventListener('webglcontextlost', contextLostHandler);

    if (typeof IntersectionObserver !== 'undefined') {
      observer = new IntersectionObserver(function (entries) {
        isVisible = entries[0] ? entries[0].isIntersecting : true;
      }, { threshold: 0.05 });
      observer.observe(stage);
    }

    resizeHandler = function () {
      if (!renderer || !camera || !canvas) return;
      const nw = canvas.clientWidth || 480;
      const nh = canvas.clientHeight || 300;
      camera.aspect = nw / nh;
      camera.updateProjectionMatrix();
      renderer.setSize(nw, nh, false);
    };
    window.addEventListener('resize', resizeHandler, { passive: true });

    const resetBtn = stage.querySelector('[data-nursing-3d-reset]');
    if (resetBtn) {
      resetBtn.addEventListener('click', resetCamera);
    }

    const caption = stage.querySelector('[data-hotspot-caption]');
    stage.querySelectorAll('[data-hotspot-index]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        stage.querySelectorAll('[data-hotspot-index]').forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });
        if (caption) {
          caption.textContent = btn.getAttribute('data-hotspot-detail') || '';
        }
        focusHotspot(parseInt(btn.getAttribute('data-hotspot-index'), 10) || 0);
      });
    });

    if (statusBadge) statusBadge.textContent = 'Loading 3D Clinical Model...';
    const loader = global.NDThreeStudio ? global.NDThreeStudio.createGLTFLoader() : new THREE.GLTFLoader();
    loader.load(
      glbUrl,
      function (gltf) {
        if (session !== activeSession || !scene || !rootGroup) {
          collectGLTFDisposables(gltf.scene).forEach(function (d) { if (d && d.dispose) d.dispose(); });
          return;
        }
        const loaded = gltf.scene;
        collectGLTFDisposables(loaded).forEach(function (d) { disposables.push(d); });
        if (global.NDThreeStudio) {
          global.NDThreeStudio.enableModelShadows(loaded, true, true);
        }

        const box = new THREE.Box3().setFromObject(loaded);
        const size = box.getSize(new THREE.Vector3());
        const center = box.getCenter(new THREE.Vector3());
        const maxDim = Math.max(size.x, size.y, size.z) || 1;
        const normScale = 4.2 / maxDim;
        loaded.scale.setScalar(normScale);
        loaded.position.set(-center.x * normScale, -center.y * normScale, -center.z * normScale);
        rootGroup.add(loaded);

        const vitalCore = loaded.getObjectByName('VitalPulseCore');
        const haloRing = loaded.getObjectByName('NursingHaloRing');
        animTick = function (t) {
          rootGroup.rotation.y = Math.sin(t * 0.35) * 0.22;
          rootGroup.position.y = Math.sin(t * 1.1) * 0.04;
          if (vitalCore) {
            const pulse = 1 + Math.pow(Math.max(0, Math.sin(t * 2.4)), 6) * 0.24;
            vitalCore.scale.setScalar(pulse);
            vitalCore.rotation.y = t * 0.85;
          }
          if (haloRing) haloRing.rotation.z = -t * 0.3;
        };

        resizeHandler();
        renderer.render(scene, camera);
        stage.classList.add('is-webgl-active');
        if (statusBadge) statusBadge.textContent = '3D Clinical Model • Drag to Rotate';
        rafId = requestAnimationFrame(renderLoop);
      },
      undefined,
      function () {
        if (session !== activeSession) return;
        dispose();
        if (statusBadge) statusBadge.textContent = 'Clinical Care Preview';
      }
    );
  }

  function dispose() {
    activeSession++;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    if (canvasEl && contextLostHandler) {
      canvasEl.removeEventListener('webglcontextlost', contextLostHandler);
      contextLostHandler = null;
    }
    if (stageEl) {
      stageEl.classList.remove('is-webgl-active');
    }
    stageEl = null;
    canvasEl = null;
    if (observer) {
      observer.disconnect();
      observer = null;
    }
    if (resizeHandler) {
      window.removeEventListener('resize', resizeHandler);
      resizeHandler = null;
    }
    if (controls && typeof controls.dispose === 'function') {
      controls.dispose();
      controls = null;
    }
    disposables.forEach(function (item) {
      if (item && typeof item.dispose === 'function') item.dispose();
    });
    disposables = [];
    if (envRT) {
      envRT.dispose();
      envRT = null;
    }
    if (renderer) {
      renderer.dispose();
      renderer = null;
    }
    scene = null;
    camera = null;
    rootGroup = null;
    animTick = null;
  }

  global.NDNursing3DEngine = { init: init, dispose: dispose, resetCamera: resetCamera };
})(window);
