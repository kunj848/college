/**
 * B.C.A. Single Three.js WebGL Hero Scene — GLTFLoader Studio Edition
 * Features: Deferred binary glTF 2.0 (.glb) loading, PMREMGenerator reflections,
 * ACESFilmicToneMapping, 3-point lighting, OrbitControls, smooth preset camera transitions,
 * viewport IntersectionObserver pause, WebGL context-loss handling & full GPU disposal.
 */
(function (global) {
  'use strict';

  let renderer = null;
  let scene = null;
  let camera = null;
  let controls = null;
  let envRT = null;
  let sceneBundle = null;
  let glbRoot = null;
  let glbParts = {};
  let glbDisposables = [];
  let stageEl = null;
  let canvasEl = null;
  let rafId = null;
  let interObs = null;
  let resizeObs = null;
  let isVisible = true;
  let isPaused = false;
  let activeSession = 0;
  let pointer = { x: 0, y: 0 };
  let scrollProgress = 0;
  let listeners = [];

  function addListener(target, type, fn, opts) {
    if (!target) return;
    target.addEventListener(type, fn, opts);
    listeners.push({ target: target, type: type, fn: fn, opts: opts });
  }

  function buildStudioEnvironment(glRenderer, targetScene) {
    if (typeof THREE.PMREMGenerator === 'undefined') return null;
    try {
      const pmrem = new THREE.PMREMGenerator(glRenderer);
      const envScene = new THREE.Scene();
      envScene.background = new THREE.Color(0x060E1C);

      const tempGeos = [];
      const tempMats = [];

      function addPanel(w, h, d, colorHex, pos, rot) {
        const g = new THREE.BoxGeometry(w, h, d);
        const m = new THREE.MeshBasicMaterial({ color: colorHex });
        const mesh = new THREE.Mesh(g, m);
        mesh.position.set(pos[0], pos[1], pos[2]);
        if (rot) mesh.rotation.set(rot[0], rot[1], rot[2]);
        envScene.add(mesh);
        tempGeos.push(g);
        tempMats.push(m);
      }

      addPanel(9, 4, 0.2, 0xFFF0C8, [5, 6, 4], [-0.45, -0.55, 0]);
      addPanel(8, 3.5, 0.2, 0x93C5FD, [-6, 3, -3], [0.2, 0.8, 0]);
      addPanel(14, 0.2, 14, 0x1E3A5F, [0, -5, 0], null);

      const rt = pmrem.fromScene(envScene, 0.04);
      targetScene.environment = rt.texture;

      tempGeos.forEach(function (g) { g.dispose(); });
      tempMats.forEach(function (m) { m.dispose(); });
      pmrem.dispose();
      return rt;
    } catch (e) {
      return null;
    }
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

  function activateProceduralFallback(profile) {
    if (!scene || !global.BCAModels) return false;
    sceneBundle = global.BCAModels.build(scene, profile);
    if (stageEl) stageEl.classList.add('is-webgl-active');
    const statusLabel = stageEl ? stageEl.querySelector('[data-bca-stage-status]') : null;
    if (statusLabel) statusLabel.textContent = '3D Workstation • Drag to Rotate';
    return true;
  }

  function init(root, profile) {
    destroy();
    const session = ++activeSession;
    const scope = root || document;
    stageEl = scope.querySelector('[data-bca-hero-stage]');
    canvasEl = scope.querySelector('[data-bca-3d-canvas]');

    const glbUrl = stageEl ? (stageEl.getAttribute('data-bca-glb-url') || '').trim() : '';

    if (!stageEl || !canvasEl || !glbUrl || !profile.enable3DHero || typeof THREE === 'undefined' || typeof THREE.GLTFLoader === 'undefined' || !global.BCAPerformance.supportsWebGL()) {
      const statusEl = stageEl ? stageEl.querySelector('[data-bca-stage-status]') : null;
      if (statusEl) statusEl.textContent = 'Workstation Preview';
      return false;
    }

    try {
      const w = canvasEl.clientWidth || 520;
      const h = canvasEl.clientHeight || 325;

      renderer = new THREE.WebGLRenderer({
        canvas: canvasEl,
        alpha: true,
        antialias: profile.tier !== 'mobile',
        powerPreference: 'high-performance'
      });
      if (global.NDThreeStudio) {
        global.NDThreeStudio.configureRenderer(renderer, profile.maxDpr, profile.tier !== 'mobile');
      } else {
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, profile.maxDpr));
        if ('outputEncoding' in renderer && typeof THREE.sRGBEncoding !== 'undefined') {
          renderer.outputEncoding = THREE.sRGBEncoding;
        }
        if (typeof THREE.ACESFilmicToneMapping !== 'undefined') {
          renderer.toneMapping = THREE.ACESFilmicToneMapping;
          renderer.toneMappingExposure = 1.18;
        }
      }
      renderer.setSize(w, h, false);

      scene = new THREE.Scene();
      camera = new THREE.PerspectiveCamera(42, w / h, 0.1, 45);
      camera.position.set(0.25, 1.35, 5.95);

      if (global.NDThreeStudio) {
        envRT = global.NDThreeStudio.createRoomEnvironment(renderer, scene);
        global.NDThreeStudio.addStudioLightsAndShadowCatcher(scene, {
          shadowY: -0.92,
          enableShadows: profile.tier !== 'mobile',
          fillColor: 0x67B7F7
        }).forEach(function (d) { glbDisposables.push(d); });
      } else {
        envRT = buildStudioEnvironment(renderer, scene);
        const hemi = new THREE.HemisphereLight(0xE2E8F0, 0x08101F, 0.72);
        const keyLight = new THREE.DirectionalLight(0xFFF3D6, 1.28);
        keyLight.position.set(4, 6, 5);
        scene.add(hemi, keyLight);

        if (profile.tier !== 'mobile') {
          const rimLight = new THREE.DirectionalLight(0x67B7F7, 0.9);
          rimLight.position.set(-5, 2.5, -3);
          const accentPt = new THREE.PointLight(0xD8B56A, 0.75, 12);
          accentPt.position.set(0, 0.25, 2.2);
          scene.add(rimLight, accentPt);
        }
      }

      if (typeof THREE.OrbitControls !== 'undefined') {
        controls = new THREE.OrbitControls(camera, canvasEl);
        controls.enableDamping = true;
        controls.dampingFactor = 0.06;
        controls.enablePan = false;
        controls.enableZoom = profile.tier === 'desktop';
        controls.minDistance = 3.2;
        controls.maxDistance = 8.4;
        controls.target.set(0, -0.05, 0);
        controls.update();
      }

      if (!profile.reducedMotion && typeof gsap !== 'undefined') {
        gsap.fromTo(camera.position,
          { x: 0.65, y: 1.75, z: 6.7 },
          { x: 0.15, y: 1.0, z: 5.35, duration: 1.25, ease: 'power3.out', onUpdate: function () { if (controls) controls.update(); } }
        );
      } else {
        camera.position.set(0.15, 1.0, 5.35);
        if (controls) controls.update();
      }

      const statusLabel = stageEl.querySelector('[data-bca-stage-status]');
      if (statusLabel) statusLabel.textContent = 'Loading GLB Workstation...';
      const loader = global.NDThreeStudio ? global.NDThreeStudio.createGLTFLoader() : new THREE.GLTFLoader();
      const startLoad = function () {
        if (session !== activeSession || !scene) return;
        loader.load(
          glbUrl,
          function (gltf) {
            if (session !== activeSession || !scene) {
              collectGLTFDisposables(gltf.scene).forEach(function (d) { if (d && d.dispose) d.dispose(); });
              return;
            }
            glbRoot = gltf.scene;
            collectGLTFDisposables(glbRoot).forEach(function (d) { glbDisposables.push(d); });
            if (global.NDThreeStudio && profile.tier !== 'mobile') {
              global.NDThreeStudio.enableModelShadows(glbRoot, true, true);
            }
            glbParts = {
              crystal: glbRoot.getObjectByName('NeuralCrystalCore'),
              ring: glbRoot.getObjectByName('NeuralRing')
            };
            scene.add(glbRoot);
            if (stageEl) stageEl.classList.add('is-webgl-active');
            if (statusLabel) statusLabel.textContent = '3D Workstation GLB • Drag to Rotate';
          },
          undefined,
          function () {
            if (session !== activeSession) return;
            const prevStage = stageEl;
            destroy();
            const label = prevStage ? prevStage.querySelector('[data-bca-stage-status]') : null;
            if (label) label.textContent = 'Workstation Preview';
          }
        );
      };
      if (typeof window.requestIdleCallback === 'function') {
        window.requestIdleCallback(startLoad, { timeout: 220 });
      } else {
        setTimeout(startLoad, 60);
      }

      if (profile.enableMouseCamera) {
        addListener(window, 'mousemove', function (e) {
          pointer.x = (e.clientX / window.innerWidth) * 2 - 1;
          pointer.y = -(e.clientY / window.innerHeight) * 2 + 1;
        }, { passive: true });
      }

      addListener(window, 'scroll', function () {
        scrollProgress = Math.min(1, Math.max(0, window.scrollY / 600));
      }, { passive: true });

      addListener(canvasEl, 'webglcontextlost', function (e) {
        e.preventDefault();
        pause();
        if (stageEl) stageEl.classList.remove('is-webgl-active');
      });

      addListener(canvasEl, 'webglcontextrestored', function () {
        if (stageEl && (glbRoot || sceneBundle)) stageEl.classList.add('is-webgl-active');
        resume();
      });

      if (typeof ResizeObserver !== 'undefined') {
        resizeObs = new ResizeObserver(handleResize);
        resizeObs.observe(canvasEl);
      }

      if (typeof IntersectionObserver !== 'undefined') {
        interObs = new IntersectionObserver(function (entries) {
          isVisible = entries[0] ? entries[0].isIntersecting : true;
        }, { threshold: 0.05 });
        interObs.observe(stageEl);
      }

      const resetBtn = stageEl.querySelector('[data-bca-3d-reset]');
      if (resetBtn) {
        addListener(resetBtn, 'click', function () {
          focusCamera(0);
        });
      }

      const captionEl = stageEl.querySelector('[data-bca-hotspot-caption]');
      stageEl.querySelectorAll('[data-bca-hotspot]').forEach(function (btn) {
        addListener(btn, 'click', function () {
          stageEl.querySelectorAll('[data-bca-hotspot]').forEach(function (b) {
            b.classList.toggle('is-active', b === btn);
          });
          if (captionEl) captionEl.textContent = btn.getAttribute('data-bca-caption') || '';
          focusCamera(parseInt(btn.getAttribute('data-bca-hotspot'), 10) || 0);
        });
      });

      isPaused = false;
      rafId = requestAnimationFrame(render);
      return true;
    } catch (err) {
      if (stageEl) stageEl.classList.remove('is-webgl-active');
      return false;
    }
  }

  function focusCamera(index) {
    if (!camera || !controls) return;
    const views = [
      { pos: [0.15, 1.0, 5.35], target: [0, -0.05, 0] },
      { pos: [-0.25, 0.55, 3.65], target: [-0.35, -0.1, 0.05] },
      { pos: [2.25, 0.55, 3.65], target: [0.55, -0.15, 0.1] },
      { pos: [1.55, 1.35, 3.65], target: [0.55, 0.45, -0.05] }
    ];
    const v = views[index] || views[0];
    if (typeof gsap !== 'undefined') {
      gsap.to(camera.position, { x: v.pos[0], y: v.pos[1], z: v.pos[2], duration: 1.0, ease: 'power3.inOut' });
      gsap.to(controls.target, {
        x: v.target[0],
        y: v.target[1],
        z: v.target[2],
        duration: 1.0,
        ease: 'power3.inOut',
        onUpdate: function () { controls.update(); }
      });
    } else {
      camera.position.set(v.pos[0], v.pos[1], v.pos[2]);
      controls.target.set(v.target[0], v.target[1], v.target[2]);
      controls.update();
    }
  }

  function render(now) {
    if (isPaused) return;
    rafId = requestAnimationFrame(render);
    if (!isVisible || document.hidden || !renderer || !scene || !camera) return;
    const t = now * 0.001;
    if (glbRoot) {
      glbRoot.rotation.y = Math.sin(t * 0.35) * 0.14 + pointer.x * 0.16;
      glbRoot.rotation.x = pointer.y * 0.06;
      glbRoot.position.y = Math.sin(t * 1.15) * 0.045 - scrollProgress * 0.25;
      if (glbParts.crystal) glbParts.crystal.rotation.y = t * 0.9;
      if (glbParts.ring) glbParts.ring.rotation.z = t * 0.55;
    } else if (sceneBundle && typeof sceneBundle.update === 'function') {
      sceneBundle.update(t, pointer, scrollProgress);
    }
    if (controls) controls.update();
    renderer.render(scene, camera);
  }

  function handleResize() {
    if (!renderer || !camera || !canvasEl) return;
    const w = canvasEl.clientWidth || 520;
    const h = canvasEl.clientHeight || 325;
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
  }

  function pause() {
    isPaused = true;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
  }

  function resume() {
    if (isPaused && renderer && scene && camera) {
      isPaused = false;
      rafId = requestAnimationFrame(render);
    }
  }

  function destroy() {
    activeSession++;
    pause();
    listeners.forEach(function (l) {
      l.target.removeEventListener(l.type, l.fn, l.opts);
    });
    listeners = [];
    if (interObs) {
      interObs.disconnect();
      interObs = null;
    }
    if (resizeObs) {
      resizeObs.disconnect();
      resizeObs = null;
    }
    if (controls && typeof controls.dispose === 'function') {
      controls.dispose();
      controls = null;
    }
    glbDisposables.forEach(function (d) {
      if (d && typeof d.dispose === 'function') d.dispose();
    });
    glbDisposables = [];
    glbRoot = null;
    glbParts = {};
    if (sceneBundle && Array.isArray(sceneBundle.disposables)) {
      sceneBundle.disposables.forEach(function (d) {
        if (d && typeof d.dispose === 'function') d.dispose();
      });
    }
    sceneBundle = null;
    if (envRT) {
      envRT.dispose();
      envRT = null;
    }
    if (renderer) {
      renderer.dispose();
      renderer = null;
    }
    if (stageEl) stageEl.classList.remove('is-webgl-active');
    scene = null;
    camera = null;
    stageEl = null;
    canvasEl = null;
  }

  global.BCAScene = {
    init: init,
    handleResize: handleResize,
    pause: pause,
    resume: resume,
    destroy: destroy
  };
})(window);
