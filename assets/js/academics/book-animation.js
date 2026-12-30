/**
 * Academics GLB Pipeline — AnimationMixer Controller
 * Binds real GLB animation clips with smooth crossfades & rapid-hover debounce:
 *   Book_Entrance, Book_Open, Page_Turn, Book_Idle, BCA_Activation, Nursing_Activation
 */
(function (global) {
  'use strict';

  function createAnimationController(modelRoot, clips) {
    const mixer = (typeof THREE !== 'undefined' && modelRoot) ? new THREE.AnimationMixer(modelRoot) : null;
    const actions = {};
    let currentAction = null;
    let lastMode = 'default';

    if (mixer && Array.isArray(clips)) {
      clips.forEach(function (clip) {
        if (!clip || !clip.name) return;
        const action = mixer.clipAction(clip);
        if (clip.name === 'Book_Idle') {
          action.setLoop(THREE.LoopRepeat, Infinity);
        } else {
          action.setLoop(THREE.LoopOnce, 1);
          action.clampWhenFinished = true;
        }
        actions[clip.name] = action;
      });
    }

    function crossFadeTo(name, fadeDuration) {
      const next = actions[name];
      if (!next || next === currentAction) return false;
      next.reset();
      next.enabled = true;
      next.play();
      if (currentAction && currentAction !== next) {
        currentAction.crossFadeTo(next, fadeDuration || 0.45, true);
      }
      currentAction = next;
      return true;
    }

    function playEntrance() {
      if (actions.Book_Entrance) {
        crossFadeTo('Book_Entrance', 0.2);
        window.setTimeout(function () {
          if (actions.Book_Open) crossFadeTo('Book_Open', 0.5);
          else if (actions.Book_Idle) crossFadeTo('Book_Idle', 0.6);
        }, 1250);
      } else if (actions.Book_Open) {
        crossFadeTo('Book_Open', 0.4);
      } else if (actions.Book_Idle) {
        crossFadeTo('Book_Idle', 0.4);
      }
    }

    function triggerWing(mode) {
      if (mode === lastMode) return;
      lastMode = mode;
      if (mode === 'bca') {
        if (!crossFadeTo('BCA_Activation', 0.45)) crossFadeTo('Page_Turn', 0.4);
      } else if (mode === 'nursing') {
        if (!crossFadeTo('Nursing_Activation', 0.45)) crossFadeTo('Page_Turn', 0.4);
      } else if (actions.Book_Idle) {
        crossFadeTo('Book_Idle', 0.6);
      }
    }

    function update(dt) {
      if (mixer) mixer.update(dt);
    }

    function dispose() {
      if (mixer) {
        mixer.stopAllAction();
        mixer.uncacheRoot(modelRoot);
      }
    }

    return {
      hasClips: Object.keys(actions).length > 0,
      clipNames: Object.keys(actions),
      playEntrance: playEntrance,
      triggerWing: triggerWing,
      update: update,
      dispose: dispose
    };
  }

  global.NDBookAnimation = { createAnimationController: createAnimationController };
})(window);
