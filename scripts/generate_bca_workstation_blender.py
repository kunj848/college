"""
Blender 3.x / 4.x Python script for generating N.D. Nakum College B.C.A. Workstation:
  assets/models/bca-workstation.blend
  assets/models/bca-workstation.glb
Usage (when Blender is installed):
  blender --background --python scripts/generate_bca_workstation_blender.py
"""
import os
import math
import bpy


def clear_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)


def make_pbr_mat(name, base_rgba, metallic=0.2, roughness=0.4, emission_rgba=None):
    mat = bpy.data.materials.new(name=name)
    mat.use_nodes = True
    bsdf = mat.node_tree.nodes.get("Principled BSDF")
    bsdf.inputs["Base Color"].default_value = base_rgba
    bsdf.inputs["Metallic"].default_value = metallic
    bsdf.inputs["Roughness"].default_value = roughness
    if emission_rgba and "Emission Color" in bsdf.inputs:
        bsdf.inputs["Emission Color"].default_value = emission_rgba
        bsdf.inputs["Emission Strength"].default_value = 1.4
    return mat


def add_beveled_cube(name, size, location, rotation, mat, bevel_width=0.018):
    bpy.ops.mesh.primitive_cube_add(size=1.0, location=location, rotation=rotation)
    obj = bpy.context.active_object
    obj.name = name
    obj.scale = size
    bpy.ops.object.transform_apply(scale=True)
    bev = obj.modifiers.new(name="Bevel", type="BEVEL")
    bev.width = bevel_width
    bev.segments = 3
    bpy.ops.object.shade_smooth()
    obj.data.materials.append(mat)
    return obj


def build():
    clear_scene()
    m_navy = make_pbr_mat("MatNavySlate", (0.06, 0.11, 0.21, 1.0), 0.25, 0.58)
    m_gold = make_pbr_mat("MatChampagneGold", (0.85, 0.71, 0.42, 1.0), 0.88, 0.24)
    m_alu = make_pbr_mat("MatAnodizedAluminum", (0.76, 0.80, 0.87, 1.0), 0.85, 0.28)
    m_steel = make_pbr_mat("MatDarkSteel", (0.07, 0.11, 0.18, 1.0), 0.55, 0.42)
    m_blue = make_pbr_mat("MatAcademicBlue", (0.16, 0.40, 0.65, 1.0), 0.35, 0.35, (0.12, 0.36, 0.72, 1.0))

    bpy.ops.mesh.primitive_cylinder_add(vertices=64, radius=2.25, depth=0.12, location=(0, 0, -0.78))
    pedestal = bpy.context.active_object
    pedestal.name = "DeskPlatform"
    bpy.ops.object.shade_smooth()
    pedestal.data.materials.append(m_navy)

    add_beveled_cube("LaptopChassis", (1.38, 0.92, 0.06), (0.05, -0.45, -0.68), (0, 0, 0.12), m_alu, 0.012)
    add_beveled_cube("LaptopLid", (1.38, 0.045, 0.86), (-0.01, -0.01, -0.24), (math.radians(-14), 0, 0.12), m_alu, 0.01)
    add_beveled_cube("MonitorFrame", (1.96, 0.06, 1.12), (-0.88, 0.54, 0.18), (0, 0, 0.28), m_steel, 0.014)
    add_beveled_cube("DatabaseServerTower", (0.68, 0.68, 1.48), (1.32, 0.35, 0.02), (0, 0, -0.25), m_steel, 0.02)
    add_beveled_cube("NetworkRouterBody", (0.74, 0.44, 0.12), (-1.22, -0.68, -0.66), (0, 0, 0.42), m_navy, 0.014)
    add_beveled_cube("ProcessorSubstrate", (0.56, 0.56, 0.06), (1.18, -0.72, -0.68), (0, 0, -0.30), m_gold, 0.01)
    add_beveled_cube("NeuralCrystalCore", (0.34, 0.34, 0.34), (0.35, 0.22, 0.92), (0.6, 0.4, 0.2), m_blue, 0.02)

    out_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "assets", "models"))
    os.makedirs(out_dir, exist_ok=True)
    bpy.ops.wm.save_as_mainfile(filepath=os.path.join(out_dir, "bca-workstation.blend"))
    bpy.ops.export_scene.gltf(filepath=os.path.join(out_dir, "bca-workstation.glb"), export_format="GLB")


if __name__ == "__main__":
    build()
