/**
 * B.C.A. Barba Lifecycle Bridge (Uses single existing Barba.js instance from barba-transitions.js)
 */
(function (global) {
  'use strict';

  function registerWithApp() {
    global.NDPageAnimations = global.NDPageAnimations || {};
    global.NDPageAnimations.bca = {
      init: function (container) {
        if (global.BCAController) {
          global.BCAController.init(container);
        }
      },
      cleanup: function () {
        if (global.BCAController) {
          global.BCAController.destroy();
        }
      }
    };
  }

  registerWithApp();
})(window);
