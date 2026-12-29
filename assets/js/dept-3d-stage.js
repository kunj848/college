/**
 * Progressive 3D Department Card Stage Loader
 * Flowchart:
 *   Display Professional Image -> Check 3D Model + WebGL
 *   -> Available ? Load GLB : Keep Image
 *   -> Success ? Show 3D : Keep Image
 */
(function (global) {
  'use strict';

  let activeInstances = [];
  let sessionToken = 0;

  function supportsWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  function isReducedMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  function buildStudioEnv(glRenderer, scene) {
    if (typeof THREE.PMREMGenerator === 'undefined') return null;
    try {
      const pmrem = new THREE.PMREMGenerator(glRenderer);
      const envScene = new THREE.Scene();
      envScene.background = new THREE.Color(0x071224);

      const pGeo = new THREE.BoxGeometry(8, 4, 0.2);
      const pMat1 = new THREE.MeshBasicMaterial({ color: 0xFFF2D6 });
      const pMat2 = new THREE.MeshBasicMaterial({ color: 0x67B7F7 });
      const m1 = new THREE.Mesh(pGeo, pMat1);
      m1.position.set(4, 5, 4);
      const m2 = new THREE.Mesh(pGeo, pMat2);
      m2.position.set(-5, 2, -3);
      envScene.add(m1, m2);

      const rt = pmrem.fromScene(envScene, 0.04);
      scene.environment = rt.texture;
      pGeo.dispose();
      pMat1.dispose();
      pMat2.dispose();
      pmrem.dispose();
      return rt;
    } catch (e) {
      return null;
    }
  }

  function collectDisposables(rootObj) {
    const list = [];
    if (!rootObj) return list;
    rootObj.traverse(function (node) {
      if (node.geometry) list.push(node.geometry);
      if (node.material) {
        const mats = Array.isArray(node.material) ? node.material : [node.material];
        mats.forEach(function (m) {
          ['map', 'emissiveMap', 'normalMap', 'roughnessMap', 'metalnessMap'].forEach(function (k) {
            if (m[k] && typeof m[k].dispose === 'function') list.push(m[k]);
          });
          list.push(m);
        });
      }
    });
    return list;
  }

  function mountCard(stageEl, session) {
    const glbUrl = (stageEl.getAttribute('data-glb-url') || '').trim();
    const canvasEl = stageEl.querySelector('[data-dept-3d-canvas]');
    stageEl.classList.remove('is-3d-ready');

    // Step 2: Check 3D Model + WebGL availability
    if (!glbUrl || !canvasEl || isReducedMotion() || typeof THREE === 'undefined' || typeof THREE.GLTFLoader === 'undefined' || !supportsWebGL()) {
      return null; // Unavailable -> Keep Image
    }

    let renderer = null;
    let scene = null;
    let camera = null;
    let envRT = null;
    let modelRoot = null;
    let namedParts = {};
    let disposables = [];
    let rafId = null;
    let interObs = null;
    let resizeObs = null;
    let isVisible = true;
    let isDestroyed = false;
    let pointer = { x: 0, y: 0 };
    const cardRoot = stageEl.closest('.dept-card') || stageEl;
    const listeners = [];

    function listen(target, evt, fn, opts) {
      if (!target) return;
      target.addEventListener(evt, fn, opts);
      listeners.push({ target: target, evt: evt, fn: fn, opts: opts });
    }

    function teardown() {
      isDestroyed = true;
      stageEl.classList.remove('is-3d-ready');
      if (rafId) {
        cancelAnimationFrame(rafId);
        rafId = null;
      }
      if (interObs) {
        interObs.disconnect();
        interObs = null;
      }
      if (resizeObs) {
        resizeObs.disconnect();
        resizeObs = null;
      }
      listeners.forEach(function (item) {
        item.target.removeEventListener(item.evt, item.fn, item.opts);
      });
      listeners.length = 0;
      disposables.forEach(function (d) {
        if (d && typeof d.dispose === 'function') d.dispose();
      });
      disposables = [];
      modelRoot = null;
      namedParts = {};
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
    }

    try {
      const w = canvasEl.clientWidth || 480;
      const h = canvasEl.clientHeight || 300;

      renderer = new THREE.WebGLRenderer({
        canvas: canvasEl,
        alpha: true,
        antialias: true,
        powerPreference: 'high-performance'
      });
      if (global.NDThreeStudio) {
        global.NDThreeStudio.configureRenderer(renderer, 1.5, true);
      } else {
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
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
      camera = new THREE.PerspectiveCamera(38, w / h, 0.1, 40);
      camera.position.set(0.35, 1.12, 4.95);
      camera.lookAt(0, -0.05, 0);

      if (global.NDThreeStudio) {
        envRT = global.NDThreeStudio.createRoomEnvironment(renderer, scene);
        global.NDThreeStudio.addStudioLightsAndShadowCatcher(scene, { shadowY: -1.05, enableShadows: true, shadowSize: 512 }).forEach(function (d) {
          disposables.push(d);
        });
      } else {
        envRT = buildStudioEnv(renderer, scene);
        const hemi = new THREE.HemisphereLight(0xE2E8F0, 0x08101F, 0.72);
        const key = new THREE.DirectionalLight(0xFFF3D6, 1.25);
        key.position.set(4, 6, 5);
        const rim = new THREE.DirectionalLight(0x5EEAD4, 0.78);
        rim.position.set(-5, 2.5, -3);
        scene.add(hemi, key, rim);
      }

      const handleResize = function () {
        if (isDestroyed || !renderer || !camera || !canvasEl) return;
        const nw = canvasEl.clientWidth || 480;
        const nh = canvasEl.clientHeight || 300;
        camera.aspect = nw / nh;
        camera.updateProjectionMatrix();
        renderer.setSize(nw, nh, false);
      };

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

      listen(cardRoot, 'mousemove', function (e) {
        const rect = cardRoot.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        pointer.y = -(((e.clientY - rect.top) / rect.height) * 2 - 1);
      }, { passive: true });

      listen(cardRoot, 'mouseleave', function () {
        pointer.x = 0;
        pointer.y = 0;
      }, { passive: true });

      listen(canvasEl, 'webglcontextlost', function (e) {
        e.preventDefault();
        teardown();
      });

      const renderFrame = function (now) {
        if (isDestroyed) return;
        rafId = requestAnimationFrame(renderFrame);
        if (!isVisible || document.hidden || !renderer || !scene || !camera || !modelRoot) return;
        const t = now * 0.001;
        modelRoot.rotation.y = Math.sin(t * 0.42) * 0.24 + pointer.x * 0.28;
        modelRoot.rotation.x = pointer.y * 0.08;
        modelRoot.position.y = Math.sin(t * 1.15) * 0.04;
        if (namedParts.crystal) namedParts.crystal.rotation.y = t * 0.9;
        if (namedParts.neuralRing) namedParts.neuralRing.rotation.z = t * 0.55;
        if (namedParts.vitalCore) {
          const pulse = 1 + Math.pow(Math.max(0, Math.sin(t * 2.4)), 6) * 0.22;
          namedParts.vitalCore.scale.setScalar(pulse);
          namedParts.vitalCore.rotation.y = t * 0.85;
        }
        if (namedParts.nursingHalo) namedParts.nursingHalo.rotation.z = -t * 0.35;
        renderer.render(scene, camera);
      };

      // Step 3: Load GLB (Draco + PBR enabled via NDThreeStudio)
      const loader = global.NDThreeStudio ? global.NDThreeStudio.createGLTFLoader() : new THREE.GLTFLoader();
      const loadTimer = setTimeout(function () {
        if (isDestroyed || session !== sessionToken || !scene) return;
        loader.load(
          glbUrl,
          function (gltf) {
            if (isDestroyed || session !== sessionToken || !scene) {
              collectDisposables(gltf.scene).forEach(function (d) { if (d && d.dispose) d.dispose(); });
              return;
            }
            const loaded = gltf.scene;
            collectDisposables(loaded).forEach(function (d) { disposables.push(d); });
            if (global.NDThreeStudio) {
              global.NDThreeStudio.enableModelShadows(loaded, true, true);
            }

            // Normalize model scale & center for 16:10 card stage
            const box = new THREE.Box3().setFromObject(loaded);
            const size = box.getSize(new THREE.Vector3());
            const center = box.getCenter(new THREE.Vector3());
            const maxDim = Math.max(size.x, size.y, size.z) || 1;
            const normScale = 3.1 / maxDim;

            const wrapper = new THREE.Group();
            loaded.scale.setScalar(normScale);
            loaded.position.set(-center.x * normScale, -center.y * normScale, -center.z * normScale);
            wrapper.add(loaded);

            namedParts = {
              crystal: loaded.getObjectByName('NeuralCrystalCore'),
              neuralRing: loaded.getObjectByName('NeuralRing'),
              vitalCore: loaded.getObjectByName('VitalPulseCore'),
              nursingHalo: loaded.getObjectByName('NursingHaloRing')
            };

            modelRoot = wrapper;
            scene.add(modelRoot);
            handleResize();
            renderer.render(scene, camera);

            // Success -> Show 3D
            stageEl.classList.add('is-3d-ready');
            rafId = requestAnimationFrame(renderFrame);
          },
          undefined,
          function () {
            // Failed -> Keep Image
            clearTimeout(loadTimer);
            teardown();
          }
        );
      }, 90);

      return {
        destroy: function () {
          clearTimeout(loadTimer);
          teardown();
        }
      };
    } catch (e) {
      teardown();
      return null;
    }
  }

  function destroy() {
    sessionToken++;
    activeInstances.forEach(function (inst) {
      if (inst && typeof inst.destroy === 'function') inst.destroy();
    });
    activeInstances = [];
  }

  function init(root) {
    destroy();
    const scope = root || document;
    const session = sessionToken;
    scope.querySelectorAll('[data-dept-3d-card]').forEach(function (el) {
      const instance = mountCard(el, session);
      if (instance) activeInstances.push(instance);
    });
  }

  global.NDDept3DStage = {
    init: init,
    destroy: destroy
  };
})(window);
