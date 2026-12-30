/**
 * BCAController — Centralized Lifecycle Controller for B.C.A. Department
 * Methods: init, initHeroScene, initParticles, initGSAP, initScrollAnimations,
 *          initInteractions, handleResize, pause, resume, destroy.
 */
(function (global) {
  'use strict';

  let currentRoot = null;
  let profile = null;
  let visibilityHandler = null;
  let pauseToggleBtn = null;
  let pauseClickHandler = null;
  let userPaused = false;

  const BCAController = {
    init: function (root) {
      this.destroy();
      currentRoot = root || document;
      profile = global.BCAPerformance ? global.BCAPerformance.getProfile() : { tier: 'desktop', reducedMotion: false, finePointer: true };
      userPaused = false;

      this.initHeroScene(currentRoot);
      this.initParticles(currentRoot);
      this.initGSAP(currentRoot);
      this.initScrollAnimations(currentRoot);
      this.initInteractions(currentRoot);

      const self = this;
      visibilityHandler = function () {
        if (document.hidden) self.pause();
        else if (!userPaused) self.resume();
      };
      document.addEventListener('visibilitychange', visibilityHandler);

      pauseToggleBtn = currentRoot.querySelector('[data-bca-3d-pause]');
      if (pauseToggleBtn) {
        pauseClickHandler = function () {
          userPaused = !userPaused;
          if (userPaused) {
            self.pause();
            pauseToggleBtn.textContent = 'Resume 3D';
            pauseToggleBtn.setAttribute('aria-pressed', 'true');
          } else {
            self.resume();
            pauseToggleBtn.textContent = 'Pause 3D';
            pauseToggleBtn.setAttribute('aria-pressed', 'false');
          }
        };
        pauseToggleBtn.addEventListener('click', pauseClickHandler);
      }
    },

    initHeroScene: function (root) {
      if (global.BCAScene) {
        global.BCAScene.init(root, profile);
      }
    },

    initParticles: function (root) {
      if (global.BCAParticles) {
        global.BCAParticles.init(root, profile);
      }
    },

    initGSAP: function (root) {
      if (global.BCAGsap) {
        global.BCAGsap.init(root, profile);
      }
    },

    initScrollAnimations: function (root) {
      if (global.BCAScroll) {
        global.BCAScroll.init(root, profile);
      }
    },

    initInteractions: function (root) {
      if (global.BCAInteractions) {
        global.BCAInteractions.init(root, profile);
      }
      if (global.NDBcaRepoRefresh) {
        global.NDBcaRepoRefresh.init(root);
      }
    },

    handleResize: function () {
      if (global.BCAScene) global.BCAScene.handleResize();
    },

    pause: function () {
      if (global.BCAScene) global.BCAScene.pause();
      if (global.BCAParticles) global.BCAParticles.pause();
    },

    resume: function () {
      if (global.BCAScene) global.BCAScene.resume();
      if (global.BCAParticles) global.BCAParticles.resume();
    },

    destroy: function () {
      if (visibilityHandler) {
        document.removeEventListener('visibilitychange', visibilityHandler);
        visibilityHandler = null;
      }
      if (pauseToggleBtn && pauseClickHandler) {
        pauseToggleBtn.removeEventListener('click', pauseClickHandler);
        pauseToggleBtn = null;
        pauseClickHandler = null;
      }
      if (global.BCAScene) global.BCAScene.destroy();
      if (global.BCAParticles) global.BCAParticles.destroy();
      if (global.BCAGsap) global.BCAGsap.cleanup();
      if (global.BCAScroll) global.BCAScroll.cleanup();
      if (global.BCAInteractions) global.BCAInteractions.destroy();
      if (global.NDBcaRepoRefresh) global.NDBcaRepoRefresh.destroy();
      currentRoot = null;
    }
  };

  global.BCAController = BCAController;
})(window);
