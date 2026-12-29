"""
Blender 4.x Headless Production Script — Nursing Clinical Station
Builds a beveled Principled BSDF clinical setup with Bezier stethoscope tubing,
saves .blend, and exports a Draco-compressed .glb for Three.js DRACOLoader.

Usage:
  blender --background --python tools/blender/build_nursing_clinical_blender.py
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


def add_beveled_cube(name, size, loc, rot=(0, 0, 0), bevel_width=0.025, mat=None):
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


def add_curve_tube(name, points, radius, mat):
    curve_data = bpy.data.curves.new(name + "Curve", type="CURVE")
    curve_data.dimensions = "3D"
    curve_data.bevel_depth = radius
    curve_data.bevel_resolution = 5
    spline = curve_data.splines.new("POLY")
    spline.points.add(len(points) - 1)
    for i, pt in enumerate(points):
        spline.points[i].co = (pt[0], pt[1], pt[2], 1.0)
    obj = bpy.data.objects.new(name, curve_data)
    bpy.context.collection.objects.link(obj)
    obj.data.materials.append(mat)
    return obj


def build_scene():
    clear_scene()

    m_ped   = make_pbr_material("ClinicalPedestalNavy", (0.055, 0.105, 0.195), metallic=0.25, roughness=0.48)
    m_gold  = make_pbr_material("ChampagneGold", (0.85, 0.71, 0.42), metallic=0.92, roughness=0.18)
    m_steel = make_pbr_material("SurgicalSteel", (0.76, 0.80, 0.85), metallic=0.94, roughness=0.18)
    m_ivory = make_pbr_material("MedicalIvory", (0.955, 0.955, 0.945), metallic=0.06, roughness=0.35)
    m_teal  = make_pbr_material("MedicalTealTubing", (0.045, 0.42, 0.39), metallic=0.08, roughness=0.42)
    m_scr   = make_pbr_material("VitalMonitorScreen", (0.03, 0.10, 0.16), metallic=0.05, roughness=0.14, emission=(0.12, 0.82, 0.66), emission_strength=1.4)
    m_pulse = make_pbr_material("VitalPulseEmissive", (0.36, 0.92, 0.83), metallic=0.15, roughness=0.20, emission=(0.24, 0.82, 0.72), emission_strength=2.0)

    # Pedestal & Gold Rim
    bpy.ops.mesh.primitive_cylinder_add(vertices=56, radius=2.30, depth=0.18, location=(0, 0, -0.68))
    ped = bpy.context.active_object
    ped.name = "ClinicalTrayBase"
    bpy.ops.object.shade_smooth()
    ped.data.materials.append(m_ped)

    bpy.ops.mesh.primitive_torus_add(major_radius=2.28, minor_radius=0.032, location=(0, 0, -0.58))
    rim = bpy.context.active_object
    rim.name = "ClinicalTrayGoldRim"
    bpy.ops.object.shade_smooth()
    rim.data.materials.append(m_gold)

    # ICU Vital Monitor
    add_beveled_cube("ICUMonitorHousing", (1.48, 0.52, 1.08), (-0.72, 0.35, 0.02), (-0.08, 0, 0.26), bevel_width=0.04, mat=m_ivory)
    add_beveled_cube("ICUMonitorDisplay", (1.22, 0.03, 0.78), (-0.66, 0.09, 0.03), (-0.08, 0, 0.26), bevel_width=0.005, mat=m_scr)

    # Medical Kit
    add_beveled_cube("MedicalKitCase", (1.12, 0.54, 0.76), (0.88, 0.18, -0.22), (0, 0, -0.34), bevel_width=0.04, mat=m_ivory)
    add_beveled_cube("MedicalCrossV", (0.14, 0.04, 0.40), (0.78, -0.09, -0.21), (0, 0, -0.34), bevel_width=0.008, mat=m_teal)
    add_beveled_cube("MedicalCrossH", (0.40, 0.04, 0.14), (0.78, -0.09, -0.21), (0, 0, -0.34), bevel_width=0.008, mat=m_teal)

    # Swept Acoustic Stethoscope Tubing & Chestpiece
    add_curve_tube(
        "StethoscopeTube",
        [(-0.45, -0.62, -0.54), (-0.85, -0.92, -0.52), (-0.42, -1.24, -0.53), (0.25, -1.18, -0.53), (0.58, -0.78, -0.52), (0.28, -0.42, -0.53)],
        0.042,
        m_teal,
    )
    bpy.ops.mesh.primitive_cylinder_add(vertices=36, radius=0.22, depth=0.08, location=(0.28, -0.42, -0.53))
    chest = bpy.context.active_object
    chest.name = "StethoscopeChestpiece"
    bpy.ops.object.shade_smooth()
    chest.data.materials.append(m_steel)

    # Animated Hooks (VitalPulseCore + NursingHaloRing)
    bpy.ops.mesh.primitive_ico_sphere_add(subdivisions=1, radius=0.16, location=(-0.72, 0.35, 0.92))
    core = bpy.context.active_object
    core.name = "VitalPulseCore"
    core.data.materials.append(m_pulse)

    bpy.ops.mesh.primitive_torus_add(major_radius=2.26, minor_radius=0.016, location=(0, 0, 0.15), rotation=(1.22, 0, 0))
    halo = bpy.context.active_object
    halo.name = "NursingHaloRing"
    bpy.ops.object.shade_smooth()
    halo.data.materials.append(m_gold)


def main():
    build_scene()
    repo_root = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
    models_dir = os.path.join(repo_root, "assets", "models")
    os.makedirs(models_dir, exist_ok=True)

    blend_path = os.path.join(models_dir, "nursing-clinical.blend")
    glb_path = os.path.join(models_dir, "nursing-clinical.glb")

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
