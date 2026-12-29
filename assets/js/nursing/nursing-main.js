/**
 * Nursing Department & Course Pages Lifecycle Orchestrator
 * Registers nursing, gnm, pb-bsc-nursing, bsc-nursing, and msc-nursing namespaces.
 */
(function (global) {
  'use strict';

  let lightboxInstance = null;

  function initNursingPage(container) {
    cleanupNursingPage();
    const root = container || document;
    if (global.NDNursing3DEngine) global.NDNursing3DEngine.init(root);
    if (global.NDNursingAnimations) global.NDNursingAnimations.init(root);
    if (global.NDCourseComparison) global.NDCourseComparison.init(root);
    if (global.NDCourseInteractions) global.NDCourseInteractions.init(root);
    if (typeof GLightbox !== 'undefined' && root.querySelector('.glightbox')) {
      lightboxInstance = GLightbox({ selector: '.glightbox', touchNavigation: true });
    }
  }

  function cleanupNursingPage() {
    if (lightboxInstance && typeof lightboxInstance.destroy === 'function') {
      lightboxInstance.destroy();
      lightboxInstance = null;
    }
    if (global.NDNursingAnimations) global.NDNursingAnimations.cleanup();
    if (global.NDNursing3DEngine) global.NDNursing3DEngine.dispose();
  }

  global.NDPageAnimations = global.NDPageAnimations || {};
  ['nursing', 'anm', 'gnm', 'pb-bsc-nursing', 'bsc-nursing', 'msc-nursing'].forEach(function (ns) {
    global.NDPageAnimations[ns] = {
      init: initNursingPage,
      cleanup: cleanupNursingPage
    };
  });
})(window);
