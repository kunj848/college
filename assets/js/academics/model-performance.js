/**
 * Academics GLB Pipeline — Device Performance & Quality Tiering
 */
(function (global) {
  'use strict';

  function getProfile() {
    const w = window.innerWidth || 1280;
    const isMobile = w < 768;
    const isTablet = w >= 768 && w < 1024;
    const reduced = !!(global.NDSharedAnim && global.NDSharedAnim.isReducedMotion());
    const dpr = Math.min(window.devicePixelRatio || 1, isMobile ? 1.25 : 1.5);
    return {
      isMobile: isMobile,
      isTablet: isTablet,
      isDesktop: !isMobile && !isTablet,
      reducedMotion: reduced,
      pixelRatio: dpr,
      enableShadows: !isMobile,
      shadowSize: isTablet ? 512 : 1024
    };
  }

  function supportsWebGL() {
    try {
      const c = document.createElement('canvas');
      return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl') || c.getContext('experimental-webgl')));
    } catch (e) {
      return false;
    }
  }

  global.NDModelPerf = {
    getProfile: getProfile,
    supportsWebGL: supportsWebGL
  };
})(window);
