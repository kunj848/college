/**
 * Academics GLB Pipeline — GLTFLoader + Draco + Progress + Secondary Asset Cache
 * Reuses shared NDThreeStudio.createGLTFLoader() so zero duplicate loaders exist.
 */
(function (global) {
  'use strict';

  const cache = new Map();

  function loadGLB(url, onProgress) {
    if (!url) {
      return Promise.reject(new Error('No GLB URL supplied.'));
    }
    if (cache.has(url)) {
      return cache.get(url);
    }

    const loader = (global.NDThreeStudio && typeof global.NDThreeStudio.createGLTFLoader === 'function')
      ? global.NDThreeStudio.createGLTFLoader()
      : (typeof THREE !== 'undefined' && typeof THREE.GLTFLoader !== 'undefined' ? new THREE.GLTFLoader() : null);

    if (!loader) {
      return Promise.reject(new Error('THREE.GLTFLoader unavailable.'));
    }

    const promise = new Promise(function (resolve, reject) {
      loader.load(
        url,
        function (gltf) {
          resolve(gltf);
        },
        function (xhr) {
          if (typeof onProgress === 'function' && xhr && xhr.total > 0) {
            onProgress(Math.min(100, Math.round((xhr.loaded / xhr.total) * 100)));
          }
        },
        function (err) {
          cache.delete(url);
          reject(err || new Error('Failed to load GLB: ' + url));
        }
      );
    });

    cache.set(url, promise);
    return promise;
  }

  function clearCache() {
    cache.clear();
  }

  global.NDModelLoader = {
    loadGLB: loadGLB,
    clearCache: clearCache
  };
})(window);
