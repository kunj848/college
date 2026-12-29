"""
Blender 4.x Headless Production Script — B.C.A. Studio Workstation
Builds a beveled Principled BSDF workstation scene, saves .blend, and exports
a Draco-compressed .glb for Three.js DRACOLoader + GLTFLoader.

Usage:
  blender --background --python tools/blender/build_bca_workstation_blender.py
"""
import math
import os
import bpy


def clear_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)


def make_pbr_material(name, base_color, metallic=0.0, roughness=0.45, emission=None, emission_strength=1.0):
    mat = bpy.data.materials.new(name=name)
    mat.use_nodes = True
    bsdf = mat.node_tree.nodes.get("Principled BSDF")
    bsdf.inputs["Base Color"].default_value = (*base_color, 1.0)
    bsdf.inputs["Metallic"].default_value = metallic
    bsdf.inputs["Roughness"].default_value = roughness
    if emission is not None:
        if "Emission Color" in bsdf.inputs:
            bsdf.inputs["Emission Color"].default_value = (*emission, 1.0)
            bsdf.inputs["Emission Strength"].default_value = emission_strength
        elif "Emission" in bsdf.inputs:
            bsdf.inputs["Emission"].default_value = (*emission, 1.0)
    return mat


def add_beveled_cube(name, size, loc, rot=(0, 0, 0), bevel_width=0.02, mat=None):
    bpy.ops.mesh.primitive_cube_add(size=1.0, location=loc, rotation=rot)
    obj = bpy.context.active_object
    obj.name = name
    obj.scale = (size[0], size[1], size[2])
    bpy.ops.object.transform_apply(location=False, rotation=False, scale=True)

    bev = obj.modifiers.new(name="Bevel", type="BEVEL")
    bev.width = bevel_width
    bev.segments = 3
    bev.limit_method = "ANGLE"
    bpy.ops.object.shade_smooth()
    if mat:
        obj.data.materials.append(mat)
    return obj


def build_scene():
    clear_scene()

    m_desk = make_pbr_material("DeskSlateWood", (0.10, 0.13, 0.19), metallic=0.10, roughness=0.48)
    m_mat  = make_pbr_material("LeatherDeskMat", (0.04, 0.06, 0.10), metallic=0.05, roughness=0.72)
    m_alu  = make_pbr_material("AnodizedAluminum", (0.72, 0.76, 0.82), metallic=0.90, roughness=0.22)
    m_dark = make_pbr_material("MonitorBezelBlack", (0.03, 0.04, 0.06), metallic=0.30, roughness=0.30)
    m_gold = make_pbr_material("ChampagneGold", (0.85, 0.71, 0.42), metallic=0.92, roughness=0.18)
    m_scr  = make_pbr_material("CodeDisplayGlow", (0.05, 0.12, 0.24), metallic=0.05, roughness=0.12, emission=(0.18, 0.56, 0.85), emission_strength=1.4)
    m_cyan = make_pbr_material("NeuralCyanCore", (0.22, 0.74, 0.97), metallic=0.20, roughness=0.18, emission=(0.22, 0.74, 0.97), emission_strength=2.0)

    # Note: Blender uses Z-up; glTF exporter auto-converts Z-up -> Y-up cleanly.
    add_beveled_cube("DeskSlab", (4.8, 2.6, 0.16), (0, 0, -0.78), bevel_width=0.03, mat=m_desk)
    add_beveled_cube("DeskMat", (2.75, 1.45, 0.02), (-0.28, -0.22, -0.69), bevel_width=0.006, mat=m_mat)

    # 27-inch Studio Monitor
    add_beveled_cube("MonitorFoot", (0.85, 0.56, 0.04), (0.28, 0.62, -0.67), (0, 0, -0.14), bevel_width=0.012, mat=m_alu)
    add_beveled_cube("MonitorNeck", (0.16, 0.08, 0.72), (0.28, 0.76, -0.31), (0.08, 0, -0.14), bevel_width=0.015, mat=m_alu)
    add_beveled_cube("MonitorFrame", (2.15, 0.08, 1.24), (0.28, 0.60, 0.15), (-0.04, 0, -0.14), bevel_width=0.02, mat=m_dark)
    add_beveled_cube("MonitorDisplay", (2.02, 0.02, 1.12), (0.27, 0.55, 0.15), (-0.04, 0, -0.14), bevel_width=0.004, mat=m_scr)

    # Developer Laptop
    add_beveled_cube("LaptopBase", (1.36, 0.94, 0.055), (-0.86, -0.36, -0.64), (0, 0, 0.26), bevel_width=0.015, mat=m_alu)
    add_beveled_cube("LaptopLid", (1.36, 0.032, 0.88), (-0.98, 0.14, -0.22), (-0.24, 0, 0.26), bevel_width=0.01, mat=m_alu)
    add_beveled_cube("LaptopScreen", (1.26, 0.02, 0.78), (-0.97, 0.12, -0.22), (-0.24, 0, 0.26), bevel_width=0.003, mat=m_scr)

    # Workstation Tower
    add_beveled_cube("ServerTower", (0.68, 1.16, 1.28), (1.72, 0.20, -0.06), (0, 0, -0.24), bevel_width=0.025, mat=m_dark)
    add_beveled_cube("TowerGoldAccent", (0.04, 0.04, 0.96), (1.36, -0.34, -0.06), (0, 0, -0.24), bevel_width=0.008, mat=m_gold)

    # Animated Hooks for Three.js (NeuralCrystalCore + NeuralRing)
    bpy.ops.mesh.primitive_ico_sphere_add(subdivisions=1, radius=0.18, location=(1.72, 0.15, 0.88))
    core = bpy.context.active_object
    core.name = "NeuralCrystalCore"
    core.data.materials.append(m_cyan)

    bpy.ops.mesh.primitive_torus_add(major_radius=0.32, minor_radius=0.016, location=(1.72, 0.15, 0.88), rotation=(1.05, 0, 0))
    ring = bpy.context.active_object
    ring.name = "NeuralRing"
    bpy.ops.object.shade_smooth()
    ring.data.materials.append(m_gold)

    # Three-point studio lights for .blend inspection
    for l_name, energy, loc in [
        ("StudioKey", 350, (4.5, -5.0, 6.0)),
        ("StudioFill", 180, (-5.5, -3.5, 3.2)),
        ("StudioRim", 220, (-2.0, 5.5, 4.0)),
    ]:
        ldata = bpy.data.lights.new(name=l_name, type="AREA")
        ldata.energy = energy
        ldata.size = 3.5
        lobj = bpy.data.objects.new(name=l_name, object_data=ldata)
        lobj.location = loc
        bpy.context.collection.objects.link(lobj)


def main():
    build_scene()
    repo_root = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
    models_dir = os.path.join(repo_root, "assets", "models")
    os.makedirs(models_dir, exist_ok=True)

    blend_path = os.path.join(models_dir, "bca-workstation.blend")
    glb_path = os.path.join(models_dir, "bca-workstation.glb")

    bpy.ops.wm.save_as_mainfile(filepath=blend_path)
    bpy.ops.export_scene.gltf(
        filepath=glb_path,
        export_format="GLB",
        export_apply=True,
        export_draco_mesh_compression_enable=True,
        export_draco_mesh_compression_level=6,
        export_materials="EXPORT",
    )
    print(f"Blender exported: {blend_path} and Draco GLB {glb_path}")


if __name__ == "__main__":
    main()
