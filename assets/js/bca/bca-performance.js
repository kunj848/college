/**
 * B.C.A. Adaptive Quality, WebGL Detection & Performance Profile
 */
(function (global) {
  'use strict';

  function getProfile() {
    const w = window.innerWidth || 1280;
    const reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    const finePointer = !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
    const cores = navigator.hardwareConcurrency || 4;
    const lowPower = reduced || cores <= 2;

    let tier = 'desktop';
    if (w < 680) tier = 'mobile';
    else if (w < 1024) tier = 'tablet';

    return {
      tier: tier,
      reducedMotion: reduced,
      finePointer: finePointer,
      lowPower: lowPower,
      maxDpr: tier === 'mobile' ? 1.25 : 1.75,
      bgParticleCount: tier === 'mobile' ? 16 : (tier === 'tablet' ? 28 : 48),
      sceneParticleCount: tier === 'mobile' ? 24 : (tier === 'tablet' ? 50 : 90),
      enableMouseCamera: tier === 'desktop' && finePointer && !reduced,
      enable3DHero: !reduced
    };
  }

  function supportsWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  global.BCAPerformance = {
    getProfile: getProfile,
    supportsWebGL: supportsWebGL
  };
})(window);
