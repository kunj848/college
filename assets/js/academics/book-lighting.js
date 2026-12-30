/**
 * Academics GLB Pipeline — 5-Light Studio Product Photography Lighting Rig
 * Reuses NDThreeStudio.createRoomEnvironment() for PMREM IBL reflections.
 */
(function (global) {
  'use strict';

  function setupLighting(renderer, scene, opts) {
    const o = opts || {};
    const disposables = [];
    let envRT = null;

    if (global.NDThreeStudio && typeof global.NDThreeStudio.createRoomEnvironment === 'function') {
      envRT = global.NDThreeStudio.createRoomEnvironment(renderer, scene);
    }

    // Light 01: Soft warm white key light (upper-left)
    const key = new THREE.DirectionalLight(0xFFF6E6, 2.4);
    key.position.set(-4.2, 5.8, 4.6);
    if (o.enableShadows) {
      key.castShadow = true;
      key.shadow.mapSize.width = o.shadowSize || 1024;
      key.shadow.mapSize.height = o.shadowSize || 1024;
      key.shadow.camera.near = 0.5;
      key.shadow.camera.far = 20;
      key.shadow.camera.left = -3.5;
      key.shadow.camera.right = 3.5;
      key.shadow.camera.top = 3.5;
      key.shadow.camera.bottom = -3.5;
      key.shadow.bias = -0.0005;
      key.shadow.radius = 3;
    }
    scene.add(key);

    // Light 02: Soft cool fill light (opposite direction)
    const fill = new THREE.DirectionalLight(0x93C5FD, 1.15);
    fill.position.set(5.0, 2.6, 3.2);
    scene.add(fill);

    // Light 03: Champagne gold rim light (edge separation, wing-reactive)
    const rim = new THREE.DirectionalLight(0xD8B56A, 1.85);
    rim.position.set(1.5, 3.6, -5.2);
    scene.add(rim);

    // Light 04: Balanced hemisphere ambient lift
    const hemi = new THREE.HemisphereLight(0xF8F7F2, 0x0B1528, 0.9);
    scene.add(hemi);

    // Light 05: Soft contact shadow catcher plane
    const shadowGeo = new THREE.CircleGeometry(3.2, 48);
    const shadowMat = new THREE.ShadowMaterial({ opacity: 0.34 });
    const shadowPlane = new THREE.Mesh(shadowGeo, shadowMat);
    shadowPlane.rotation.x = -Math.PI * 0.5;
    shadowPlane.position.y = -1.15;
    shadowPlane.receiveShadow = true;
    scene.add(shadowPlane);
    disposables.push(shadowGeo, shadowMat);

    const targetRim = new THREE.Color(0xD8B56A);
    const targetFill = new THREE.Color(0x93C5FD);

    function setWingAccent(wing) {
      if (wing === 'bca') {
        targetRim.setHex(0x56C7E8);
        targetFill.setHex(0x60A5FA);
      } else if (wing === 'nursing') {
        targetRim.setHex(0x36B5A0);
        targetFill.setHex(0x5EEAD4);
      } else {
        targetRim.setHex(0xD8B56A);
        targetFill.setHex(0x93C5FD);
      }
    }

    function update(dt) {
      const k = Math.min(1, dt * 4.0);
      rim.color.lerp(targetRim, k);
      fill.color.lerp(targetFill, k);
    }

    function setShadowY(y) {
      shadowPlane.position.y = y;
    }

    function dispose() {
      disposables.forEach(function (d) { if (d && d.dispose) d.dispose(); });
      disposables.length = 0;
      if (envRT && envRT.dispose) envRT.dispose();
    }

    return {
      setWingAccent: setWingAccent,
      setShadowY: setShadowY,
      update: update,
      dispose: dispose
    };
  }

  global.NDBookLighting = { setupLighting: setupLighting };
})(window);
