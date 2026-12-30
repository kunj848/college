/**
 * Academics Wing — Single-Draw-Call Knowledge Particle System
 * Adaptive budget: Desktop 140 | Tablet 70 | Mobile 30
 */
(function (global) {
  'use strict';

  function createParticleSystem() {
    const w = window.innerWidth;
    const count = w < 768 ? 30 : (w < 1024 ? 70 : 140);

    const positions = new Float32Array(count * 3);
    const colors = new Float32Array(count * 3);
    const baseColors = new Float32Array(count * 3);
    const speeds = new Float32Array(count);
    const phases = new Float32Array(count);
    const radii = new Float32Array(count);

    const palette = [
      new THREE.Color(0xD8B56A), // Champagne Gold
      new THREE.Color(0xF2D99C), // Soft Light Gold
      new THREE.Color(0xFFFFFF), // Pure White
      new THREE.Color(0x56C7E8), // Tech Cyan
      new THREE.Color(0x36B5A0)  // Medical Teal
    ];

    for (let i = 0; i < count; i++) {
      const r = 0.25 + Math.random() * 2.15;
      const angle = Math.random() * Math.PI * 2;
      positions[i * 3] = Math.cos(angle) * r;
      positions[i * 3 + 1] = (Math.random() - 0.15) * 3.8;
      positions[i * 3 + 2] = Math.sin(angle) * r * 0.7;

      const c = palette[i % palette.length];
      colors[i * 3] = c.r;
      colors[i * 3 + 1] = c.g;
      colors[i * 3 + 2] = c.b;
      baseColors[i * 3] = c.r;
      baseColors[i * 3 + 1] = c.g;
      baseColors[i * 3 + 2] = c.b;

      speeds[i] = 0.24 + Math.random() * 0.34;
      phases[i] = Math.random() * Math.PI * 2;
      radii[i] = r;
    }

    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

    const mat = new THREE.PointsMaterial({
      size: w < 768 ? 0.085 : 0.072,
      vertexColors: true,
      transparent: true,
      opacity: 0.78,
      blending: THREE.AdditiveBlending,
      depthWrite: false
    });

    const points = new THREE.Points(geo, mat);
    let targetTint = new THREE.Color(0xD8B56A);
    let tintWeight = 0;
    let targetTintWeight = 0;

    function setMode(mode) {
      if (mode === 'bca') {
        targetTint.setHex(0x56C7E8);
        targetTintWeight = 0.65;
      } else if (mode === 'nursing') {
        targetTint.setHex(0x36B5A0);
        targetTintWeight = 0.65;
      } else {
        targetTint.setHex(0xD8B56A);
        targetTintWeight = 0;
      }
    }

    function update(t, dt, pointer) {
      const posAttr = geo.attributes.position;
      const colAttr = geo.attributes.color;
      const px = pointer ? pointer.x * 0.32 : 0;
      const py = pointer ? pointer.y * 0.16 : 0;

      tintWeight += (targetTintWeight - tintWeight) * Math.min(1, dt * 3.5);

      for (let i = 0; i < count; i++) {
        let y = posAttr.getY(i) + speeds[i] * dt;
        if (y > 2.85) y = -0.35;

        const ang = phases[i] + t * 0.28 + y * 0.35;
        const spread = radii[i] * (0.45 + (y + 0.35) * 0.22);
        const x = Math.cos(ang) * spread + px;
        const z = Math.sin(ang) * spread * 0.55 + py;

        posAttr.setXYZ(i, x, y, z);

        const br = baseColors[i * 3];
        const bg = baseColors[i * 3 + 1];
        const bb = baseColors[i * 3 + 2];
        colAttr.setXYZ(
          i,
          br + (targetTint.r - br) * tintWeight,
          bg + (targetTint.g - bg) * tintWeight,
          bb + (targetTint.b - bb) * tintWeight
        );
      }

      posAttr.needsUpdate = true;
      colAttr.needsUpdate = true;
    }

    function dispose() {
      geo.dispose();
      mat.dispose();
    }

    return {
      points: points,
      update: update,
      setMode: setMode,
      dispose: dispose
    };
  }

  global.NDAcademicsParticles = { createParticleSystem: createParticleSystem };
})(window);
