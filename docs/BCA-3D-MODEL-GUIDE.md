# B.C.A. Three.js 3D Scene & Model Guide

## Asset Strategy & Lighting Pipeline
No external `.glb`/`.gltf` model files exist in `assets/models/`. Instead of referencing missing files, `assets/js/bca/bca-models.js` and `assets/js/bca/bca-scene.js` build a studio-lit PBR workstation diorama compatible with `three@0.147.0` using shared materials and `InstancedMesh`:
- **PBR Environment & Tone Mapping (`bca-scene.js`)**: Uses `THREE.sRGBEncoding`, `THREE.ACESFilmicToneMapping` (`toneMappingExposure = 1.18`), procedural studio reflection environment via `THREE.PMREMGenerator` (cleanly disposed on `destroy()`), and 3-point studio lighting (`HemisphereLight`, key `DirectionalLight`, rim `DirectionalLight`, and accent `PointLight`).
- **Studio Turntable Pedestal**: Concentric brushed-navy and chamfered Champagne Gold rings anchoring the diorama.
- **Unibody Aluminum Ultrabook (`THREE.Shape` + `THREE.ExtrudeGeometry`)**: Chamfered chassis, 48 instanced backlit keycaps, glass trackpad, hinged lid with animated opening angle, and a live 512x320 Retina IDE `CanvasTexture` updating telemetry bars and blinking cursor (~10fps).
- **Dual Beveled Glass HUD Monitors**: Framed floating panels (`RDBMS & SQL ENGINE` and `CLOUD & FULL-STACK`) connected to the core architecture.
- **Relational Data Blade Tower**: Brushed aluminum/dark steel server pedestal with 4 pulsing Sapphire storage platters.
- **Geodesic Neural Crystal Core**: Dual counter-rotating gold/sapphire gimbals around a faceted crystal octahedron core.
- **Curved Optical Conduits**: Four `CatmullRomCurve3` + `TubeGeometry` fiber-optic links with traveling light-pulse spheres connecting hero modules, plus instanced studio micro-dust (`InstancedMesh`).
- **Camera Presets (`includes/bca/hero.php`)**: `Studio Overview`, `Unibody & IDE`, `Data Blade Core`, and `Neural Lattice` driven via smooth camera lerp (`focusCamera(0..3)`).

## Rendering, Fallback & Disposal (`assets/js/bca/bca-scene.js`)
- Uses **one** `WebGLRenderer` inside `.bca-hero-viewport` (the global `#three-bg-canvas` is automatically skipped on `bca`).
- `OrbitControls` with damping, `ResizeObserver`, `IntersectionObserver` offscreen pause, `visibilitychange` pause, and `webglcontextlost`/`webglcontextrestored` handling.
- Hides `.bca-hero-fallback img` only while `.is-webgl-active` is set, preserving `assets/images/bca-coding.jpg` underneath as automatic fallback when WebGL is unavailable, `prefers-reduced-motion` is enabled, or context fails.
- `destroy()` disposes geometries, materials, textures, the `PMREMGenerator` environment `WebGLRenderTarget`, `OrbitControls`, and the `WebGLRenderer`.
