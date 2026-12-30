/**
 * Academics Wing — Reusable Transparent Three.js WebGL Scene Controller
 * Single context, capped DPR, ResizeObserver, IntersectionObserver,
 * visibility pause, context-loss recovery & graceful fallback.
 */
(function (global) {
  'use strict';

  let renderer = null;
  let scene = null;
  let camera = null;
  let bookSys = null;
  let particleSys = null;
  let accentLight = null;
  let rafId = null;
  let lastTime = 0;
  let elapsed = 0;
  let sectionEl = null;
  let canvasEl = null;
  let stageEl = null;
  let resizeObs = null;
  let intersectObs = null;
  let inViewport = true;
  let isPaused = false;
  let scrollDepth = 0;
  let activeMode = 'default';
  const pointer = { x: 0, y: 0, tx: 0, ty: 0 };
  const targetLightColor = new THREE.Color(0xD8B56A);
  let onContextLost = null;
  let onContextRestored = null;
  let onVisibilityChange = null;
  let onPointerMove = null;
  let onPointerLeave = null;

  function supportsWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  function isReduced() {
    return global.NDSharedAnim && global.NDSharedAnim.isReducedMotion();
  }

  function positionBookForLayout() {
    if (!bookSys || !particleSys || !camera) return;
    const rect = canvasEl ? canvasEl.getBoundingClientRect() : { width: window.innerWidth, height: 600 };
    if (stageEl && rect.width > 0 && rect.height > 0) {
      const sr = stageEl.getBoundingClientRect();
      const cr = canvasEl.getBoundingClientRect();
      const nx = ((sr.left + sr.width * 0.5) - cr.left) / cr.width * 2 - 1;
      const ny = -(((sr.top + sr.height * 0.52) - cr.top) / cr.height * 2 - 1);
      const halfH = Math.tan(THREE.MathUtils.degToRad(camera.fov * 0.5)) * camera.position.z;
      const halfW = halfH * camera.aspect;
      bookSys.group.position.set(nx * halfW, ny * halfH, 0);
      particleSys.points.position.set(nx * halfW, ny * halfH - 0.15, 0);
      const scale = window.innerWidth < 768 ? 0.68 : (window.innerWidth < 1200 ? 0.82 : 0.96);
      bookSys.group.scale.setScalar(scale);
    } else {
      bookSys.group.position.set(window.innerWidth < 1024 ? 0 : 2.6, 0.5, 0);
      particleSys.points.position.copy(bookSys.group.position);
    }
  }

  function resize() {
    if (!renderer || !camera || !canvasEl) return;
    const rect = canvasEl.getBoundingClientRect();
    const w = Math.max(1, Math.floor(rect.width));
    const h = Math.max(1, Math.floor(rect.height));
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
    positionBookForLayout();
  }

  function loop(now) {
    rafId = requestAnimationFrame(loop);
    if (!inViewport || isPaused || document.hidden || !renderer || !scene || !camera) {
      lastTime = now;
      return;
    }
    const dt = lastTime ? Math.min(0.05, (now - lastTime) * 0.001) : 0.016;
    lastTime = now;
    elapsed += dt;

    pointer.x += (pointer.tx - pointer.x) * Math.min(1, dt * 6);
    pointer.y += (pointer.ty - pointer.y) * Math.min(1, dt * 6);

    if (accentLight) {
      accentLight.color.lerp(targetLightColor, Math.min(1, dt * 4));
    }
    camera.position.z = 7.4 - scrollDepth * 0.7;

    if (bookSys) bookSys.update(elapsed, dt, pointer);
    if (particleSys) particleSys.update(elapsed, dt, pointer);
    renderer.render(scene, camera);
  }

  function setMode(mode) {
    activeMode = mode || 'default';
    if (activeMode === 'bca') {
      targetLightColor.setHex(0x56C7E8);
    } else if (activeMode === 'nursing') {
      targetLightColor.setHex(0x36B5A0);
    } else {
      targetLightColor.setHex(0xD8B56A);
    }
    if (bookSys) bookSys.setMode(activeMode);
    if (particleSys) particleSys.setMode(activeMode);
  }

  function triggerBookOpen() {
    if (!bookSys) return;
    if (typeof gsap !== 'undefined' && !isReduced()) {
      const state = { v: 0.15 };
      gsap.to(state, {
        v: 1,
        duration: 1.45,
        ease: 'power3.out',
        onUpdate: function () {
          if (bookSys) bookSys.setOpenProgress(state.v);
        }
      });
    } else {
      bookSys.setOpenProgress(1);
    }
  }

  function setScrollDepth(p) {
    scrollDepth = Math.max(0, Math.min(1, p));
  }

  function setPaused(flag) {
    isPaused = !!flag;
  }

  function init(section) {
    dispose();
    sectionEl = section;
    if (!sectionEl) return;
    canvasEl = sectionEl.querySelector('.academic-webgl');
    stageEl = sectionEl.querySelector('.acad-book-stage');

    if (!canvasEl || typeof THREE === 'undefined' || !supportsWebGL() || isReduced() || !global.NDAcademicsBook || !global.NDAcademicsParticles) {
      sectionEl.classList.add('is-webgl-fallback');
      return;
    }

    try {
      const isMobile = window.innerWidth < 768;
      renderer = new THREE.WebGLRenderer({
        canvas: canvasEl,
        alpha: true,
        antialias: !isMobile,
        powerPreference: 'high-performance'
      });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.25 : 1.5));
      renderer.setClearColor(0x000000, 0);

      scene = new THREE.Scene();
      camera = new THREE.PerspectiveCamera(42, 1, 0.1, 45);
      camera.position.set(0, 0.15, 7.4);

      const hemi = new THREE.HemisphereLight(0xF8F7F2, 0x101D35, 1.15);
      const dir = new THREE.DirectionalLight(0xFFF6DF, 1.35);
      dir.position.set(4, 6, 5);
      accentLight = new THREE.PointLight(0xD8B56A, 1.65, 12);
      accentLight.position.set(1.8, 1.4, 3.2);
      scene.add(hemi, dir, accentLight);

      bookSys = global.NDAcademicsBook.createBookSystem();
      particleSys = global.NDAcademicsParticles.createParticleSystem();
      scene.add(bookSys.group, particleSys.points);

      sectionEl.classList.remove('is-webgl-fallback');
      sectionEl.classList.add('is-webgl-ready');

      resize();

      if (typeof ResizeObserver !== 'undefined') {
        resizeObs = new ResizeObserver(resize);
        resizeObs.observe(sectionEl);
        if (stageEl) resizeObs.observe(stageEl);
      }

      if (typeof IntersectionObserver !== 'undefined') {
        intersectObs = new IntersectionObserver(function (entries) {
          inViewport = entries.some(function (en) { return en.isIntersecting; });
        }, { threshold: 0.05 });
        intersectObs.observe(sectionEl);
      }

      onContextLost = function (e) {
        e.preventDefault();
        if (rafId) cancelAnimationFrame(rafId);
        rafId = null;
        if (sectionEl) {
          sectionEl.classList.remove('is-webgl-ready');
          sectionEl.classList.add('is-webgl-fallback');
        }
      };
      onContextRestored = function () {
        if (sectionEl) {
          sectionEl.classList.remove('is-webgl-fallback');
          sectionEl.classList.add('is-webgl-ready');
        }
        lastTime = 0;
        if (!rafId) rafId = requestAnimationFrame(loop);
      };
      canvasEl.addEventListener('webglcontextlost', onContextLost, false);
      canvasEl.addEventListener('webglcontextrestored', onContextRestored, false);

      onVisibilityChange = function () {
        if (!document.hidden) lastTime = 0;
      };
      document.addEventListener('visibilitychange', onVisibilityChange);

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

      isPaused = false;
      inViewport = true;
      lastTime = 0;
      elapsed = 0;
      rafId = requestAnimationFrame(loop);
    } catch (err) {
      dispose();
      if (section) section.classList.add('is-webgl-fallback');
    }
  }

  function dispose() {
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    if (resizeObs) {
      resizeObs.disconnect();
      resizeObs = null;
    }
    if (intersectObs) {
      intersectObs.disconnect();
      intersectObs = null;
    }
    if (canvasEl && onContextLost) canvasEl.removeEventListener('webglcontextlost', onContextLost);
    if (canvasEl && onContextRestored) canvasEl.removeEventListener('webglcontextrestored', onContextRestored);
    if (onVisibilityChange) document.removeEventListener('visibilitychange', onVisibilityChange);
    if (sectionEl && onPointerMove) sectionEl.removeEventListener('pointermove', onPointerMove);
    if (sectionEl && onPointerLeave) sectionEl.removeEventListener('pointerleave', onPointerLeave);
    if (bookSys) {
      bookSys.dispose();
      bookSys = null;
    }
    if (particleSys) {
      particleSys.dispose();
      particleSys = null;
    }
    if (renderer) {
      renderer.dispose();
      renderer = null;
    }
    scene = null;
    camera = null;
    accentLight = null;
    sectionEl = null;
    canvasEl = null;
    stageEl = null;
    onContextLost = null;
    onContextRestored = null;
    onVisibilityChange = null;
    onPointerMove = null;
    onPointerLeave = null;
  }

  global.NDAcademicsScene = {
    init: init,
    setMode: setMode,
    setPaused: setPaused,
    triggerBookOpen: triggerBookOpen,
    setScrollDepth: setScrollDepth,
    dispose: dispose
  };
})(window);
