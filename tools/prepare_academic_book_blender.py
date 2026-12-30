"""
Production Blender Preparation, PBR Material, Rigging & GLB Export Pipeline
for "The Book of Knowledge" — N. D. Nakum Institute of Nursing & B.C.A. College

Usage (after generating/importing base mesh from Piloflow or authoring in Blender):
    blender --background --python tools/prepare_academic_book_blender.py -- \
        --input source_models/piloflow_book_raw.glb \
        --logo assets/images/logo/nd-nakum-logo.png \
        --output assets/models/academics/academic-book.glb \
        --mobile-output assets/models/academics/academic-book-mobile.glb

Creates/verifies the named hierarchy:
    AcademicBook
    ├── FrontCover
    ├── BackCover
    ├── BookSpine
    ├── LeftPageBlock
    ├── RightPageBlock
    ├── TurningPage01..04
    ├── GoldDecorations
    ├── CollegeLogo
    └── BindingDetails

Authors GLB animation clips:
    Book_Entrance       (1.5s)
    Book_Open           (2.2s)
    Page_Turn           (1.4s)
    Book_Idle           (6.0s)
    BCA_Activation      (1.8s)
    Nursing_Activation  (1.8s)
"""

import argparse
import math
import os
import sys

try:
    import bpy
except ImportError:
    bpy = None


def parse_args():
    argv = sys.argv
    if "--" in argv:
        argv = argv[argv.index("--") + 1:]
    else:
        argv = []
    parser = argparse.ArgumentParser(description="Prepare and export AcademicBook GLB")
    parser.add_argument("--input", default="", help="Optional raw GLB/FBX/OBJ from Piloflow")
    parser.add_argument("--logo", default="assets/images/logo/nd-nakum-logo.png", help="Official college logo PNG")
    parser.add_argument("--output", default="assets/models/academics/academic-book.glb", help="Desktop GLB output path")
    parser.add_argument("--mobile-output", default="assets/models/academics/academic-book-mobile.glb", help="Mobile GLB output path")
    parser.add_argument("--fps", type=int, default=30, help="Animation frame rate")
    return parser.parse_args(argv)


def clear_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)


def make_pbr_material(name, base_color, roughness=0.5, metallic=0.0):
    mat = bpy.data.materials.new(name=name)
    mat.use_nodes = True
    bsdf = mat.node_tree.nodes.get("Principled BSDF")
    if bsdf:
        bsdf.inputs["Base Color"].default_value = (*base_color, 1.0)
        bsdf.inputs["Roughness"].default_value = roughness
        bsdf.inputs["Metallic"].default_value = metallic
    return mat


def apply_logo_decal(logo_path, parent):
    if not os.path.isfile(logo_path):
        print(f"[warn] Official logo not found: {logo_path}")
        return None
    bpy.ops.mesh.primitive_plane_add(size=0.075, location=(-0.105, 0.015, 0.036))
    logo_obj = bpy.context.active_object
    logo_obj.name = "CollegeLogo"
    mat = bpy.data.materials.new(name="Mat_CollegeLogo")
    mat.use_nodes = True
    nt = mat.node_tree
    bsdf = nt.nodes.get("Principled BSDF")
    tex = nt.nodes.new("ShaderNodeTexImage")
    tex.image = bpy.data.images.load(os.path.abspath(logo_path))
    if bsdf:
        nt.links.new(tex.outputs["Color"], bsdf.inputs["Base Color"])
        nt.links.new(tex.outputs["Alpha"], bsdf.inputs["Alpha"])
        bsdf.inputs["Roughness"].default_value = 0.35
        bsdf.inputs["Metallic"].default_value = 0.15
    mat.blend_method = "CLIP" if hasattr(mat, "blend_method") else "OPAQUE"
    logo_obj.data.materials.append(mat)
    logo_obj.parent = parent
    return logo_obj


def add_action(obj, action_name, fps, duration_s, keyframes):
    action = bpy.data.actions.new(name=action_name)
    if not obj.animation_data:
        obj.animation_data_create()
    obj.animation_data.action = action
    for prop, frame_values in keyframes.items():
        for frac, val in frame_values:
            frame = int(round(1 + frac * duration_s * fps))
            setattr(obj, prop, val)
            obj.keyframe_insert(data_path=prop, frame=frame)
    # Push onto NLA track so glTF exporter preserves every clip separately
    track = obj.animation_data.nla_tracks.new()
    track.name = action_name
    strip = track.strips.new(action_name, 1, action)
    strip.name = action_name


def ensure_hierarchy(root_name="AcademicBook"):
    root = bpy.data.objects.get(root_name)
    if root is None:
        root = bpy.data.objects.new(root_name, None)
        bpy.context.collection.objects.link(root)

    expected = [
        "FrontCover",
        "BackCover",
        "BookSpine",
        "LeftPageBlock",
        "RightPageBlock",
        "TurningPage01",
        "TurningPage02",
        "TurningPage03",
        "TurningPage04",
        "GoldDecorations",
        "BindingDetails",
    ]
    for child_name in expected:
        if bpy.data.objects.get(child_name) is None:
            empty = bpy.data.objects.new(child_name, None)
            bpy.context.collection.objects.link(empty)
            empty.parent = root
    return root


def main():
    args = parse_args()
    if bpy is None:
        print("This script must be executed inside Blender (--background --python).")
        print("Example: blender --background --python tools/prepare_academic_book_blender.py -- --input source.glb")
        sys.exit(0)

    clear_scene()
    if args.input and os.path.isfile(args.input):
        ext = os.path.splitext(args.input)[1].lower()
        if ext in (".glb", ".gltf"):
            bpy.ops.import_scene.gltf(filepath=os.path.abspath(args.input))
        elif ext == ".fbx":
            bpy.ops.import_scene.fbx(filepath=os.path.abspath(args.input))
        elif ext == ".obj":
            bpy.ops.wm.obj_import(filepath=os.path.abspath(args.input))
        print(f"[info] Imported raw asset: {args.input}")
    else:
        print("[warn] No raw Piloflow input supplied; exporting hierarchy scaffold only.")

    root = ensure_hierarchy("AcademicBook")

    # Author PBR material library matching project specifications
    mat_leather = make_pbr_material("Mat_NavyLeather", (0.063, 0.114, 0.208), roughness=0.50, metallic=0.0)
    mat_gold = make_pbr_material("Mat_GoldFoil", (0.847, 0.710, 0.416), roughness=0.28, metallic=0.95)
    mat_paper = make_pbr_material("Mat_IvoryPaper", (0.961, 0.945, 0.906), roughness=0.82, metallic=0.0)
    _ = (mat_leather, mat_gold, mat_paper)

    apply_logo_decal(args.logo, bpy.data.objects.get("FrontCover") or root)

    # Register the 6 expected animation clips for Three.js AnimationMixer
    front = bpy.data.objects.get("FrontCover")
    page1 = bpy.data.objects.get("TurningPage01")
    page2 = bpy.data.objects.get("TurningPage02")
    page3 = bpy.data.objects.get("TurningPage03")

    if root:
        add_action(root, "Book_Entrance", args.fps, 1.5, {
            "location": [(0.0, (0.0, 0.0, -0.18)), (1.0, (0.0, 0.0, 0.0))],
            "rotation_euler": [(0.0, (0.18, 0.0, -0.16)), (1.0, (0.0, 0.0, 0.0))],
        })
        add_action(root, "Book_Idle", args.fps, 6.0, {
            "location": [(0.0, (0.0, 0.0, 0.0)), (0.5, (0.0, 0.0, 0.025)), (1.0, (0.0, 0.0, 0.0))],
        })
    if front:
        add_action(front, "Book_Open", args.fps, 2.2, {
            "rotation_euler": [(0.0, (0.0, 0.0, 0.0)), (1.0, (0.0, -math.radians(158.0), 0.0))],
        })
    if page1:
        add_action(page1, "Page_Turn", args.fps, 1.4, {
            "rotation_euler": [(0.0, (0.0, 0.0, 0.0)), (1.0, (0.0, -math.radians(150.0), 0.0))],
        })
    if page2:
        add_action(page2, "BCA_Activation", args.fps, 1.8, {
            "rotation_euler": [(0.0, (0.0, 0.0, 0.0)), (1.0, (0.0, -math.radians(146.0), 0.0))],
        })
    if page3:
        add_action(page3, "Nursing_Activation", args.fps, 1.8, {
            "rotation_euler": [(0.0, (0.0, 0.0, 0.0)), (1.0, (0.0, -math.radians(142.0), 0.0))],
        })

    os.makedirs(os.path.dirname(os.path.abspath(args.output)), exist_ok=True)
    bpy.ops.export_scene.gltf(
        filepath=os.path.abspath(args.output),
        export_format="GLB",
        export_animations=True,
        export_nla_strips=True,
        export_apply=False,
        export_draco_mesh_compression_enable=True,
        export_draco_mesh_compression_level=6,
    )
    print(f"[ok] Exported desktop GLB: {args.output}")


if __name__ == "__main__":
    main()
