/**
 * Shared Three.js Studio PBR, Blender Draco Loader & RoomEnvironment Engine
 * Compatible with Three.js r147 + Blender glTF 2.0 PBR + Draco-compressed exports.
 */
(function (global) {
  'use strict';

  const DRACO_DECODER_URL = 'https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/libs/draco/gltf/';
  let sharedDracoLoader = null;

  function configureRenderer(renderer, maxDpr, enableShadows) {
    if (!renderer || typeof THREE === 'undefined') return;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxDpr || 1.75));
    if ('outputEncoding' in renderer && typeof THREE.sRGBEncoding !== 'undefined') {
      renderer.outputEncoding = THREE.sRGBEncoding;
    }
    if (typeof THREE.ACESFilmicToneMapping !== 'undefined') {
      renderer.toneMapping = THREE.ACESFilmicToneMapping;
      renderer.toneMappingExposure = 1.15;
    }
    if ('physicallyCorrectLights' in renderer) {
      renderer.physicallyCorrectLights = true;
    }
    if (enableShadows !== false && renderer.shadowMap) {
      renderer.shadowMap.enabled = true;
      renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    }
  }

  /**
   * Studio Softbox RoomEnvironment via PMREMGenerator
   * Gives metallic aluminum, stainless steel, glass displays & gold bevels crisp IBL reflections.
   */
  function createRoomEnvironment(renderer, scene) {
    if (!renderer || !scene || typeof THREE === 'undefined' || typeof THREE.PMREMGenerator === 'undefined') {
      return null;
    }
    try {
      const pmrem = new THREE.PMREMGenerator(renderer);
      if (typeof pmrem.compileEquirectangularShader === 'function') {
        pmrem.compileEquirectangularShader();
      }

      const envScene = new THREE.Scene();
      envScene.background = new THREE.Color(0x060E1D);

      const geos = [];
      const mats = [];

      function addLightBox(size, pos, rot, colorHex, intensity) {
        const g = new THREE.BoxGeometry(size[0], size[1], size[2]);
        const c = new THREE.Color(colorHex).multiplyScalar(intensity);
        const m = new THREE.MeshBasicMaterial({ color: c });
        const mesh = new THREE.Mesh(g, m);
        mesh.position.set(pos[0], pos[1], pos[2]);
        if (rot) mesh.rotation.set(rot[0], rot[1], rot[2]);
        envScene.add(mesh);
        geos.push(g);
        mats.push(m);
      }

      // Studio light-box panels (overhead key softbox, cool fill, warm rim, soft studio floor)
      addLightBox([12, 0.3, 12], [0, 9.5, 0], null, 0xFFF4E0, 2.8);
      addLightBox([10, 6, 0.3], [7.5, 4.5, 6.5], [-0.35, -0.65, 0], 0xFFE8BE, 2.2);
      addLightBox([11, 5.5, 0.3], [-8.0, 3.8, 3.5], [0.15, 0.95, 0], 0x8ECDF8, 1.85);
      addLightBox([10, 4.0, 0.3], [-2.0, 5.2, -8.5], [0.45, 0.15, 0], 0xE5C67E, 1.6);
      addLightBox([18, 0.3, 18], [0, -6.5, 0], null, 0x162C4E, 0.75);

      const envRT = pmrem.fromScene(envScene, 0.035);
      scene.environment = envRT.texture;

      geos.forEach(function (g) { g.dispose(); });
      mats.forEach(function (m) { m.dispose(); });
      pmrem.dispose();
      return envRT;
    } catch (e) {
      return null;
    }
  }

  /**
   * 3-point physically-calibrated studio lighting + subtle contact shadow floor
   */
  function addStudioLightsAndShadowCatcher(scene, opts) {
    if (!scene || typeof THREE === 'undefined') return [];
    const options = opts || {};
    const disposables = [];
    const shadowY = typeof options.shadowY === 'number' ? options.shadowY : -1.05;
    const enableShadows = options.enableShadows !== false;

    const hemi = new THREE.HemisphereLight(0xE8F1FA, 0x0B1528, options.hemiIntensity || 1.15);
    scene.add(hemi);

    const key = new THREE.DirectionalLight(0xFFF5E0, options.keyIntensity || 2.8);
    key.position.set(4.8, 6.8, 5.4);
    if (enableShadows) {
      key.castShadow = true;
      key.shadow.mapSize.width = options.shadowSize || 1024;
      key.shadow.mapSize.height = options.shadowSize || 1024;
      key.shadow.camera.near = 0.5;
      key.shadow.camera.far = 22;
      const d = options.shadowBound || 4.2;
      key.shadow.camera.left = -d;
      key.shadow.camera.right = d;
      key.shadow.camera.top = d;
      key.shadow.camera.bottom = -d;
      key.shadow.bias = -0.0005;
      key.shadow.radius = 3;
    }
    scene.add(key);

    const fill = new THREE.DirectionalLight(options.fillColor || 0x7EC8FA, options.fillIntensity || 1.45);
    fill.position.set(-5.5, 3.2, 3.0);
    scene.add(fill);

    const rim = new THREE.DirectionalLight(0xD8B56A, options.rimIntensity || 1.55);
    rim.position.set(-2.5, 4.0, -6.0);
    scene.add(rim);

    if (enableShadows) {
      const planeGeo = new THREE.CircleGeometry(options.shadowRadius || 4.5, 48);
      const planeMat = new THREE.ShadowMaterial({ opacity: 0.38 });
      const shadowPlane = new THREE.Mesh(planeGeo, planeMat);
      shadowPlane.rotation.x = -Math.PI / 2;
      shadowPlane.position.y = shadowY;
      shadowPlane.receiveShadow = true;
      scene.add(shadowPlane);
      disposables.push(planeGeo, planeMat);
    }

    return disposables;
  }

  function enableModelShadows(rootObj, cast, receive) {
    if (!rootObj) return;
    rootObj.traverse(function (node) {
      if (node.isMesh) {
        node.castShadow = cast !== false;
        node.receiveShadow = receive !== false;
      }
    });
  }

  function createGLTFLoader() {
    if (typeof THREE === 'undefined' || typeof THREE.GLTFLoader === 'undefined') {
      return null;
    }
    const loader = new THREE.GLTFLoader();
    if (typeof THREE.DRACOLoader !== 'undefined') {
      if (!sharedDracoLoader) {
        sharedDracoLoader = new THREE.DRACOLoader();
        sharedDracoLoader.setDecoderPath(DRACO_DECODER_URL);
        if (typeof sharedDracoLoader.preload === 'function') {
          sharedDracoLoader.preload();
        }
      }
      loader.setDRACOLoader(sharedDracoLoader);
    }
    return loader;
  }

  global.NDThreeStudio = {
    configureRenderer: configureRenderer,
    createRoomEnvironment: createRoomEnvironment,
    addStudioLightsAndShadowCatcher: addStudioLightsAndShadowCatcher,
    enableModelShadows: enableModelShadows,
    createGLTFLoader: createGLTFLoader
  };
})(window);
