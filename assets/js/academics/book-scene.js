/**
 * Academics Wing — Auto-Alternating Real GLB 3D Showcase
 * Loads assets/models/bca-workstation.glb & assets/models/nursing-clinical.glb,
 * auto-centers/normalizes with THREE.Box3, smoothly rotates & cross-transitions
 * between B.C.A. and Nursing on an automatic timer (5.5s default).
 */
(function (global) {
  'use strict';

  let renderer = null;
  let scene = null;
  let camera = null;
  let lighting = null;
  let stageEl = null;
  let sectionEl = null;
  let canvasEl = null;
  let timerFillEl = null;
  let captionEl = null;
  let liveLabelEl = null;
  let rafId = null;
  let lastTime = 0;
  let elapsed = 0;
  let cycleElapsed = 0;
  let cycleDuration = 5.5;
  let inViewport = true;
  let isLocked = false;
  let activeWing = 'bca';
  let scrollDepth = 0;
  let resizeObs = null;
  let intersectObs = null;
  let onCtxLost = null;
  let onCtxRestored = null;
  let onVisChange = null;
  let onPointerMove = null;
  let onPointerLeave = null;
  let disposed = false;

  const models = {
    bca: { wrapper: null, baseScale: 1, blend: 1, ready: false },
    nursing: { wrapper: null, baseScale: 1, blend: 0, ready: false }
  };
  const pointer = { x: 0, y: 0, tx: 0, ty: 0 };

  const WING_META = {
    bca: {
      live: 'B.C.A. · Computing 3D',
      caption: 'B.C.A. · Computing Workstation'
    },
    nursing: {
      live: 'Nursing · Clinical 3D',
      caption: 'Nursing · Clinical Simulation'
    }
  };

  function resize() {
    if (!renderer || !camera || !stageEl) return;
    const r = stageEl.getBoundingClientRect();
    const w = Math.max(1, Math.floor(r.width));
    const h = Math.max(1, Math.floor(r.height));
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
  }

  function normalizeModel(gltfScene, targetDim) {
    const wrapper = new THREE.Group();
    const box = new THREE.Box3().setFromObject(gltfScene);
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();
    box.getSize(size);
    box.getCenter(center);

    gltfScene.position.sub(center);
    const maxDim = Math.max(size.x, size.y, size.z, 0.001);
    const scale = targetDim / maxDim;
    gltfScene.scale.multiplyScalar(scale);

    wrapper.add(gltfScene);
    return { wrapper: wrapper, baseScale: 1 };
  }

  function updateUI(wing) {
    if (sectionEl) sectionEl.setAttribute('data-active-wing', wing);
    const meta = WING_META[wing] || WING_META.bca;
    if (captionEl) captionEl.textContent = meta.caption;
    if (liveLabelEl) liveLabelEl.textContent = meta.live;
    if (lighting) lighting.setWingAccent(wing);
  }

  function setActiveWing(wing) {
    const target = wing === 'nursing' ? 'nursing' : 'bca';
    if (!models[target].ready) {
      const other = target === 'bca' ? 'nursing' : 'bca';
      if (models[other].ready) {
        activeWing = other;
        updateUI(other);
      }
      return;
    }
    activeWing = target;
    updateUI(target);
  }

  function updateModelBlend(entry, isActive, dt) {
    if (!entry.wrapper) return;
    const target = isActive ? 1 : 0;
    entry.blend += (target - entry.blend) * Math.min(1, dt * 4.5);

    const visible = entry.blend > 0.015;
    entry.wrapper.visible = visible;
    if (!visible) return;

    const easeScale = 0.72 + entry.blend * 0.28;
    entry.wrapper.scale.setScalar(entry.baseScale * easeScale);
    // Gentle turntable rotation + subtle mouse tilt
    entry.wrapper.rotation.y = elapsed * 0.34 + pointer.x * 0.28 + (1 - entry.blend) * 0.6;
    entry.wrapper.rotation.x = -pointer.y * 0.1 + (scrollDepth - 0.5) * 0.05;
    entry.wrapper.position.y = Math.sin(elapsed * 1.15) * 0.06;
  }

  function loop(now) {
    rafId = requestAnimationFrame(loop);
    if (!inViewport || document.hidden || !renderer || !scene || !camera) {
      lastTime = now;
      return;
    }
    const dt = lastTime ? Math.min(0.05, (now - lastTime) * 0.001) : 0.016;
    lastTime = now;
    elapsed += dt;

    // Auto-switch timer between B.C.A. & Nursing when both models are loaded and not hover-locked
    if (!isLocked && models.bca.ready && models.nursing.ready) {
      cycleElapsed += dt;
      if (timerFillEl) {
        const pct = Math.min(1, cycleElapsed / cycleDuration);
        timerFillEl.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
      }
      if (cycleElapsed >= cycleDuration) {
        cycleElapsed = 0;
        setActiveWing(activeWing === 'bca' ? 'nursing' : 'bca');
      }
    } else if (timerFillEl && isLocked) {
      timerFillEl.style.transform = 'scaleX(1)';
    }

    pointer.x += (pointer.tx - pointer.x) * Math.min(1, dt * 6);
    pointer.y += (pointer.ty - pointer.y) * Math.min(1, dt * 6);

    updateModelBlend(models.bca, activeWing === 'bca', dt);
    updateModelBlend(models.nursing, activeWing === 'nursing', dt);

    if (lighting) lighting.update(dt);
    renderer.render(scene, camera);
  }

  function lockWing(wing) {
    isLocked = true;
    cycleElapsed = 0;
    setActiveWing(wing);
  }

  function unlockWing() {
    isLocked = false;
    cycleElapsed = 0;
  }

  function setMode(mode) {
    if (mode === 'bca' || mode === 'nursing') {
      lockWing(mode);
    } else {
      unlockWing();
    }
  }

  function setPaused() {
    // Pause button removed per UX specification — always auto-cycles smoothly
  }

  function setScrollDepth(p) {
    scrollDepth = Math.max(0, Math.min(1, p));
  }

  function init(section) {
    dispose();
    disposed = false;
    sectionEl = section;
    if (!sectionEl) return;

    stageEl = sectionEl.querySelector('.acad-book-stage');
    canvasEl = sectionEl.querySelector('.acad-model-canvas');
    timerFillEl = sectionEl.querySelector('.acad-timer-fill');
    captionEl = sectionEl.querySelector('.acad-stage-caption');
    liveLabelEl = sectionEl.querySelector('.acad-crest-live');

    if (!stageEl || !canvasEl) return;

    const bcaUrl = stageEl.getAttribute('data-bca-model-url') || '';
    const nursingUrl = stageEl.getAttribute('data-nursing-model-url') || '';
    const msAttr = parseInt(stageEl.getAttribute('data-auto-interval') || '5500', 10);
    cycleDuration = Math.max(3, (isNaN(msAttr) ? 5500 : msAttr) / 1000);

    const perf = global.NDModelPerf ? global.NDModelPerf.getProfile() : { isMobile: false, pixelRatio: 1.5, enableShadows: true, shadowSize: 1024, reducedMotion: false };
    const glOk = global.NDModelPerf ? global.NDModelPerf.supportsWebGL() : false;

    if ((!bcaUrl && !nursingUrl) || !glOk || typeof THREE === 'undefined' || !global.NDModelLoader) {
      stageEl.classList.add('is-preview-only');
      return;
    }

    renderer = new THREE.WebGLRenderer({
      canvas: canvasEl,
      alpha: true,
      antialias: !perf.isMobile,
      powerPreference: 'high-performance'
    });
    if (global.NDThreeStudio && typeof global.NDThreeStudio.configureRenderer === 'function') {
      global.NDThreeStudio.configureRenderer(renderer, perf.pixelRatio, perf.enableShadows);
    }
    renderer.setClearColor(0x000000, 0);

    scene = new THREE.Scene();
    camera = new THREE.PerspectiveCamera(36, 1, 0.1, 60);
    camera.position.set(0, 0.55, 4.9);
    camera.lookAt(0, 0, 0);

    if (global.NDBookLighting) {
      lighting = global.NDBookLighting.setupLighting(renderer, scene, {
        enableShadows: perf.enableShadows,
        shadowSize: perf.shadowSize
      });
      lighting.setShadowY(-1.12);
    }

    resize();
    stageEl.classList.add('is-loading');
    const pctEl = stageEl.querySelector('.acad-model-pct');

    let bcaPct = bcaUrl ? 0 : 100;
    let nursePct = nursingUrl ? 0 : 100;
    function updateCombinedPct() {
      if (pctEl) pctEl.textContent = Math.round((bcaPct + nursePct) * 0.5) + '%';
    }

    function attachModel(wing, gltf) {
      if (disposed || !scene) return;
      const norm = normalizeModel(gltf.scene, 2.55);
      if (global.NDThreeStudio && typeof global.NDThreeStudio.enableModelShadows === 'function') {
        global.NDThreeStudio.enableModelShadows(norm.wrapper, perf.enableShadows, perf.enableShadows);
      }
      norm.wrapper.visible = false;
      scene.add(norm.wrapper);
      models[wing].wrapper = norm.wrapper;
      models[wing].baseScale = norm.baseScale;
      models[wing].ready = true;

      if (!stageEl.classList.contains('is-model-loaded')) {
        stageEl.classList.remove('is-loading');
        stageEl.classList.add('is-model-loaded');
        activeWing = wing;
        models[wing].blend = 1;
        norm.wrapper.visible = true;
        updateUI(wing);
      }
    }

    const tasks = [];
    if (bcaUrl) {
      tasks.push(
        global.NDModelLoader.loadGLB(bcaUrl, function (p) {
          bcaPct = p;
          updateCombinedPct();
        }).then(function (gltf) {
          attachModel('bca', gltf);
        }).catch(function () {
          bcaPct = 100;
        })
      );
    }
    if (nursingUrl) {
      tasks.push(
        global.NDModelLoader.loadGLB(nursingUrl, function (p) {
          nursePct = p;
          updateCombinedPct();
        }).then(function (gltf) {
          attachModel('nursing', gltf);
        }).catch(function () {
          nursePct = 100;
        })
      );
    }

    Promise.all(tasks).then(function () {
      if (disposed || !stageEl) return;
      stageEl.classList.remove('is-loading');
      if (!models.bca.ready && !models.nursing.ready) {
        stageEl.classList.add('is-preview-only');
      }
    });

    if (typeof ResizeObserver !== 'undefined') {
      resizeObs = new ResizeObserver(resize);
      resizeObs.observe(stageEl);
    }
    if (typeof IntersectionObserver !== 'undefined') {
      intersectObs = new IntersectionObserver(function (entries) {
        inViewport = entries.some(function (en) { return en.isIntersecting; });
      }, { threshold: 0.05 });
      intersectObs.observe(stageEl);
    }

    onCtxLost = function (e) {
      e.preventDefault();
      if (rafId) cancelAnimationFrame(rafId);
      rafId = null;
      if (stageEl) stageEl.classList.remove('is-model-loaded');
    };
    onCtxRestored = function () {
      if (stageEl && (models.bca.ready || models.nursing.ready)) {
        stageEl.classList.add('is-model-loaded');
      }
      lastTime = 0;
      if (!rafId) rafId = requestAnimationFrame(loop);
    };
    canvasEl.addEventListener('webglcontextlost', onCtxLost, false);
    canvasEl.addEventListener('webglcontextrestored', onCtxRestored, false);

    onVisChange = function () { if (!document.hidden) lastTime = 0; };
    document.addEventListener('visibilitychange', onVisChange);

    onPointerMove = function (e) {
      const r = sectionEl.getBoundingClientRect();
      pointer.tx = ((e.clientX - r.left) / Math.max(1, r.width)) * 2 - 1;
      pointer.ty = -(((e.clientY - r.top) / Math.max(1, r.height)) * 2 - 1);
    };
    onPointerLeave = function () {
      pointer.tx = 0;
      pointer.ty = 0;
    };
    sectionEl.addEventListener('pointermove', onPointerMove, { passive: true });
    sectionEl.addEventListener('pointerleave', onPointerLeave, { passive: true });

    cycleElapsed = 0;
    elapsed = 0;
    lastTime = 0;
    isLocked = false;
    inViewport = true;
    rafId = requestAnimationFrame(loop);
  }

  function dispose() {
    disposed = true;
    if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
    if (resizeObs) { resizeObs.disconnect(); resizeObs = null; }
    if (intersectObs) { intersectObs.disconnect(); intersectObs = null; }
    if (canvasEl && onCtxLost) canvasEl.removeEventListener('webglcontextlost', onCtxLost);
    if (canvasEl && onCtxRestored) canvasEl.removeEventListener('webglcontextrestored', onCtxRestored);
    if (onVisChange) document.removeEventListener('visibilitychange', onVisChange);
    if (sectionEl && onPointerMove) sectionEl.removeEventListener('pointermove', onPointerMove);
    if (sectionEl && onPointerLeave) sectionEl.removeEventListener('pointerleave', onPointerLeave);
    models.bca = { wrapper: null, baseScale: 1, blend: 1, ready: false };
    models.nursing = { wrapper: null, baseScale: 1, blend: 0, ready: false };
    if (lighting) { lighting.dispose(); lighting = null; }
    if (renderer) { renderer.dispose(); renderer = null; }
    scene = null;
    camera = null;
    stageEl = null;
    sectionEl = null;
    canvasEl = null;
    timerFillEl = null;
    captionEl = null;
    liveLabelEl = null;
  }

  global.NDBookScene = {
    init: init,
    lockWing: lockWing,
    unlockWing: unlockWing,
    setMode: setMode,
    setPaused: setPaused,
    setScrollDepth: setScrollDepth,
    dispose: dispose
  };
})(window);
