# Blender & WebGL PBR 3D Pipeline — N.D. Nakum College

## 1. Web Runtime Stack (Already Integrated)
The website uses Three.js r147 with full Blender-compatible PBR rendering and Draco compression support via:
- `GLTFLoader.js` + `DRACOLoader.js` (loaded in `includes/scripts.php`)
- Studio softbox IBL (`PMREMGenerator` RoomEnvironment), `ACESFilmicToneMapping`, `physicallyCorrectLights`, and `PCFSoftShadowMap` in `assets/js/three-studio-env.js`
- Animated hook node names preserved across all scenes:
  - **B.C.A.**: `NeuralCrystalCore`, `NeuralRing`
  - **Nursing**: `VitalPulseCore`, `NursingHaloRing`

## 2. Rebuilding Realistic Textured PBR `.glb` Models (Python)
To regenerate the textured `.glb` assets with embedded PNG screens/textures (`bca-workstation.glb` & `nursing-clinical.glb`):
```powershell
python tools\build_realistic_glb_assets.py
```

## 3. Generating Native `.blend` Files & Draco-Compressed `.glb` via Blender
If you want native `.blend` project files or want to customize models inside Blender:

1. **Install / Repair Blender 4.x on Windows** (currently `C:\Program Files\Blender Foundation\Blender 4.5` only contains an empty `4.5` subfolder without `blender.exe`):
```powershell
winget install BlenderFoundation.Blender
```
2. **Run the headless Blender Python (`bpy`) scripts**:
```powershell
blender --background --python tools\blender\build_bca_workstation_blender.py
blender --background --python tools\blender\build_nursing_clinical_blender.py
```
Both scripts generate `.blend` files and export Draco-compressed `.glb` models directly to `assets/models/`, which `NDThreeStudio.createGLTFLoader()` automatically decodes in the browser.
