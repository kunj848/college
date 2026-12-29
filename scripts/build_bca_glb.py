"""
Build a genuine standards-compliant glTF 2.0 binary PBR model:
  assets/models/bca-workstation.glb
Uses Python + numpy + PIL (zero paid/proprietary SDKs).
Contains named meshes:
  DeskPlatform, GoldTrimFrame, LaptopChassis, LaptopKeyboardDeck,
  LaptopTrackpad, LaptopLid, LaptopCodeScreen, MonitorStandBase,
  MonitorStandNeck, MonitorFrame, MonitorDisplay, DatabaseServerTower,
  ServerBlade1..4, ServerLedStrip, NetworkRouterBody, RouterAntennaL,
  RouterAntennaR, ProcessorSubstrate, ProcessorHeatSpreader,
  ProcessorGoldPins, CloudNodeA..D, NeuralRing.
"""
import io
import json
import math
import os
import struct
import numpy as np
from PIL import Image, ImageDraw


def make_code_texture() -> bytes:
    """Create a 512x320 academic software engineering IDE texture as PNG bytes."""
    w, h = 512, 320
    img = Image.new("RGB", (w, h), (9, 18, 36))
    d = ImageDraw.Draw(img)
    # Header bar
    d.rectangle([0, 0, w, 34], fill=(16, 29, 53))
    d.line([0, 34, w, 34], fill=(216, 181, 106), width=2)
    d.rectangle([16, 11, 128, 23], fill=(40, 103, 165))
    d.rectangle([140, 11, 224, 23], fill=(24, 63, 114))
    # Sidebar explorer
    d.rectangle([0, 36, 112, h], fill=(12, 23, 45))
    d.line([112, 36, 112, h], fill=(28, 48, 86), width=1)
    for idx, y in enumerate(range(54, 240, 22)):
        bw = 48 + ((idx * 17) % 36)
        col = (216, 181, 106) if idx == 2 else (74, 104, 148)
        d.rectangle([18, y, 18 + bw, y + 8], fill=col)
    # Syntax-colored code lines
    palette = [(103, 183, 247), (216, 181, 106), (134, 239, 172), (226, 232, 240)]
    for row in range(13):
        y = 54 + row * 19
        indent = (row % 4) * 18
        x = 132 + indent
        for seg in range(3):
            seg_w = 28 + ((row * 13 + seg * 29) % 74)
            if x + seg_w > w - 22:
                break
            c = palette[(row + seg) % len(palette)]
            d.rectangle([x, y, x + seg_w, y + 8], fill=c)
            x += seg_w + 10
    buf = io.BytesIO()
    img.save(buf, format="PNG", optimize=True)
    return buf.getvalue()


def make_schema_texture() -> bytes:
    """Create a 512x320 database schema & telemetry monitor texture as PNG bytes."""
    w, h = 512, 320
    img = Image.new("RGB", (w, h), (10, 20, 40))
    d = ImageDraw.Draw(img)
    d.rectangle([0, 0, w, 32], fill=(16, 29, 53))
    d.line([0, 32, w, 32], fill=(103, 183, 247), width=2)
    # Subtle grid
    for gx in range(32, w, 32):
        d.line([gx, 34, gx, h], fill=(18, 34, 66), width=1)
    for gy in range(64, h, 32):
        d.line([0, gy, w, gy], fill=(18, 34, 66), width=1)
    # Entity cards + connectors
    nodes = [(36, 62, 162, 152), (330, 62, 474, 152), (176, 178, 336, 282)]
    d.line([162, 108, 330, 108], fill=(216, 181, 106), width=3)
    d.line([100, 152, 220, 178], fill=(103, 183, 247), width=3)
    d.line([400, 152, 292, 178], fill=(103, 183, 247), width=3)
    for x0, y0, x1, y1 in nodes:
        d.rectangle([x0, y0, x1, y1], fill=(16, 33, 64), outline=(216, 181, 106), width=2)
        d.rectangle([x0, y0, x1, y0 + 22], fill=(24, 63, 114))
        for k in range(3):
            ry = y0 + 32 + k * 16
            if ry + 7 < y1:
                d.rectangle([x0 + 12, ry, x1 - 24 - k * 12, ry + 7], fill=(148, 197, 255) if k == 0 else (180, 194, 214))
    buf = io.BytesIO()
    img.save(buf, format="PNG", optimize=True)
    return buf.getvalue()


def make_beveled_box(sx: float, sy: float, sz: float, bevel: float = 0.0) -> tuple:
    """Return (positions, normals, uvs, indices) for a centered box (or chamfered box when bevel > 0)."""
    hx, hy, hz = sx * 0.5, sy * 0.5, sz * 0.5
    # Exact quad faces with outward normals and UVs
    faces = [
        # +Z front
        ([(-hx, -hy, hz), (hx, -hy, hz), (hx, hy, hz), (-hx, hy, hz)], (0, 0, 1)),
        # -Z back
        ([(hx, -hy, -hz), (-hx, -hy, -hz), (-hx, hy, -hz), (hx, hy, -hz)], (0, 0, -1)),
        # +X right
        ([(hx, -hy, hz), (hx, -hy, -hz), (hx, hy, -hz), (hx, hy, hz)], (1, 0, 0)),
        # -X left
        ([(-hx, -hy, -hz), (-hx, -hy, hz), (-hx, hy, hz), (-hx, hy, -hz)], (-1, 0, 0)),
        # +Y top
        ([(-hx, hy, hz), (hx, hy, hz), (hx, hy, -hz), (-hx, hy, -hz)], (0, 1, 0)),
        # -Y bottom
        ([(-hx, -hy, -hz), (hx, -hy, -hz), (hx, -hy, hz), (-hx, -hy, hz)], (0, -1, 0)),
    ]
    pos, norm, uv, idx = [], [], [], []
    uvs_q = [(0.0, 0.0), (1.0, 0.0), (1.0, 1.0), (0.0, 1.0)]
    for fi, (verts, n) in enumerate(faces):
        base = fi * 4
        for vi, v in enumerate(verts):
            pos.append(v)
            norm.append(n)
            uv.append(uvs_q[vi])
        idx.extend([base, base + 1, base + 2, base, base + 2, base + 3])
    return (
        np.array(pos, dtype=np.float32),
        np.array(norm, dtype=np.float32),
        np.array(uv, dtype=np.float32),
        np.array(idx, dtype=np.uint16),
    )


def make_cylinder(radius: float, height: float, segments: int = 28) -> tuple:
    """Centered Y-axis cylinder with smooth side normals + cap normals."""
    hy = height * 0.5
    pos, norm, uv, idx = [], [], [], []
    # Side ring
    for i in range(segments + 1):
        u = i / segments
        ang = u * math.tau
        ca, sa = math.cos(ang), math.sin(ang)
        x, z = radius * ca, radius * sa
        pos.extend([(x, -hy, z), (x, hy, z)])
        norm.extend([(ca, 0.0, sa), (ca, 0.0, sa)])
        uv.extend([(u, 0.0), (u, 1.0)])
    for i in range(segments):
        a = i * 2
        b = a + 1
        c = a + 2
        d = a + 3
        idx.extend([a, c, d, a, d, b])
    # Top cap
    top_center = len(pos)
    pos.append((0.0, hy, 0.0)); norm.append((0.0, 1.0, 0.0)); uv.append((0.5, 0.5))
    for i in range(segments + 1):
        ang = (i / segments) * math.tau
        ca, sa = math.cos(ang), math.sin(ang)
        pos.append((radius * ca, hy, radius * sa))
        norm.append((0.0, 1.0, 0.0))
        uv.append((0.5 + 0.5 * ca, 0.5 + 0.5 * sa))
    for i in range(segments):
        idx.extend([top_center, top_center + 1 + i + 1, top_center + 1 + i])
    # Bottom cap
    bot_center = len(pos)
    pos.append((0.0, -hy, 0.0)); norm.append((0.0, -1.0, 0.0)); uv.append((0.5, 0.5))
    for i in range(segments + 1):
        ang = (i / segments) * math.tau
        ca, sa = math.cos(ang), math.sin(ang)
        pos.append((radius * ca, -hy, radius * sa))
        norm.append((0.0, -1.0, 0.0))
        uv.append((0.5 + 0.5 * ca, 0.5 + 0.5 * sa))
    for i in range(segments):
        idx.extend([bot_center, bot_center + 1 + i, bot_center + 1 + i + 1])
    return (
        np.array(pos, dtype=np.float32),
        np.array(norm, dtype=np.float32),
        np.array(uv, dtype=np.float32),
        np.array(idx, dtype=np.uint16),
    )


def make_torus(major_r: float, minor_r: float, seg_u: int = 44, seg_v: int = 16) -> tuple:
    """Smooth XZ-plane torus ring."""
    pos, norm, uv, idx = [], [], [], []
    for i in range(seg_u + 1):
        u = i / seg_u
        phi = u * math.tau
        cp, sp = math.cos(phi), math.sin(phi)
        for j in range(seg_v + 1):
            v = j / seg_v
            theta = v * math.tau
            ct, st = math.cos(theta), math.sin(theta)
            r = major_r + minor_r * ct
            pos.append((r * cp, minor_r * st, r * sp))
            norm.append((ct * cp, st, ct * sp))
            uv.append((u, v))
    stride = seg_v + 1
    for i in range(seg_u):
        for j in range(seg_v):
            a = i * stride + j
            b = (i + 1) * stride + j
            c = (i + 1) * stride + (j + 1)
            d = i * stride + (j + 1)
            idx.extend([a, d, c, a, c, b])
    return (
        np.array(pos, dtype=np.float32),
        np.array(norm, dtype=np.float32),
        np.array(uv, dtype=np.float32),
        np.array(idx, dtype=np.uint16),
    )


def make_octa_crystal(radius: float = 0.22) -> tuple:
    """Sharp crystal core with face normals."""
    top = (0.0, radius, 0.0)
    bot = (0.0, -radius, 0.0)
    ring = [(radius * math.cos(a), 0.0, radius * math.sin(a)) for a in [0, math.pi * 0.5, math.pi, math.pi * 1.5]]
    tris = [
        (top, ring[1], ring[0]), (top, ring[2], ring[1]), (top, ring[3], ring[2]), (top, ring[0], ring[3]),
        (bot, ring[0], ring[1]), (bot, ring[1], ring[2]), (bot, ring[2], ring[3]), (bot, ring[3], ring[0]),
    ]
    pos, norm, uv, idx = [], [], [], []
    for k, (a, b, c) in enumerate(tris):
        va, vb, vc = np.array(a), np.array(b), np.array(c)
        n = np.cross(vb - va, vc - va)
        n = n / (np.linalg.norm(n) + 1e-8)
        base = k * 3
        pos.extend([a, b, c])
        norm.extend([tuple(n), tuple(n), tuple(n)])
        uv.extend([(0.5, 1.0), (0.0, 0.0), (1.0, 0.0)])
        idx.extend([base, base + 1, base + 2])
    return (
        np.array(pos, dtype=np.float32),
        np.array(norm, dtype=np.float32),
        np.array(uv, dtype=np.float32),
        np.array(idx, dtype=np.uint16),
    )


class GLBBuilder:
    def __init__(self):
        self.bin = bytearray()
        self.buffer_views = []
        self.accessors = []
        self.meshes = []
        self.nodes = []
        self.materials = []
        self.images = []
        self.textures = []
        self.samplers = [{"magFilter": 9729, "minFilter": 9987, "wrapS": 33071, "wrapT": 33071}]

    def _pad4(self):
        while len(self.bin) % 4 != 0:
            self.bin.append(0)

    def add_buffer_view(self, raw: bytes, target: int = None) -> int:
        self._pad4()
        offset = len(self.bin)
        self.bin.extend(raw)
        bv = {"buffer": 0, "byteOffset": offset, "byteLength": len(raw)}
        if target is not None:
            bv["target"] = target
        idx = len(self.buffer_views)
        self.buffer_views.append(bv)
        return idx

    def add_png_texture(self, png_bytes: bytes, name: str) -> int:
        bv = self.add_buffer_view(png_bytes)
        img_idx = len(self.images)
        self.images.append({"bufferView": bv, "mimeType": "image/png", "name": name})
        tex_idx = len(self.textures)
        self.textures.append({"sampler": 0, "source": img_idx})
        return tex_idx

    def add_material(self, name: str, base_color, metallic: float, roughness: float, emissive=None, tex_idx=None) -> int:
        mat = {
            "name": name,
            "pbrMetallicRoughness": {
                "baseColorFactor": list(base_color),
                "metallicFactor": metallic,
                "roughnessFactor": roughness,
            },
        }
        if tex_idx is not None:
            mat["pbrMetallicRoughness"]["baseColorTexture"] = {"index": tex_idx}
            mat["emissiveTexture"] = {"index": tex_idx}
            mat["emissiveFactor"] = [0.85, 0.85, 0.85]
        elif emissive is not None:
            mat["emissiveFactor"] = list(emissive)
        idx = len(self.materials)
        self.materials.append(mat)
        return idx

    def add_mesh(self, name: str, geom_tuple, mat_idx: int) -> int:
        pos, norm, uv, indices = geom_tuple
        bv_pos = self.add_buffer_view(pos.tobytes(), 34962)
        bv_norm = self.add_buffer_view(norm.tobytes(), 34962)
        bv_uv = self.add_buffer_view(uv.tobytes(), 34962)
        bv_idx = self.add_buffer_view(indices.tobytes(), 34963)

        acc_pos = len(self.accessors)
        self.accessors.append({
            "bufferView": bv_pos, "componentType": 5126, "count": len(pos), "type": "VEC3",
            "min": [float(x) for x in pos.min(axis=0)],
            "max": [float(x) for x in pos.max(axis=0)],
        })
        acc_norm = len(self.accessors)
        self.accessors.append({"bufferView": bv_norm, "componentType": 5126, "count": len(norm), "type": "VEC3"})
        acc_uv = len(self.accessors)
        self.accessors.append({"bufferView": bv_uv, "componentType": 5126, "count": len(uv), "type": "VEC2"})
        acc_idx = len(self.accessors)
        self.accessors.append({"bufferView": bv_idx, "componentType": 5123, "count": len(indices), "type": "SCALAR"})

        m_idx = len(self.meshes)
        self.meshes.append({
            "name": name,
            "primitives": [{
                "attributes": {"POSITION": acc_pos, "NORMAL": acc_norm, "TEXCOORD_0": acc_uv},
                "indices": acc_idx,
                "material": mat_idx,
            }]
        })
        return m_idx

    def add_node(self, name: str, mesh_idx: int = None, translation=None, rotation_euler=None, children=None) -> int:
        node = {"name": name}
        if mesh_idx is not None:
            node["mesh"] = mesh_idx
        if translation is not None:
            node["translation"] = [float(v) for v in translation]
        if rotation_euler is not None:
            # XYZ Euler -> xyzw quaternion
            rx, ry, rz = rotation_euler
            cx, sx = math.cos(rx * 0.5), math.sin(rx * 0.5)
            cy, sy = math.cos(ry * 0.5), math.sin(ry * 0.5)
            cz, sz = math.cos(rz * 0.5), math.sin(rz * 0.5)
            node["rotation"] = [
                float(sx * cy * cz + cx * sy * sz),
                float(cx * sy * cz - sx * cy * sz),
                float(cx * cy * sz + sx * sy * cz),
                float(cx * cy * cz - sx * sy * sz),
            ]
        if children:
            node["children"] = children
        idx = len(self.nodes)
        self.nodes.append(node)
        return idx

    def write_glb(self, out_path: str):
        self._pad4()
        gltf = {
            "asset": {"version": "2.0", "generator": "N.D. Nakum BCA Workstation GLB Generator"},
            "scene": 0,
            "scenes": [{"name": "BCAWorkstation", "nodes": [len(self.nodes) - 1]}],
            "nodes": self.nodes,
            "meshes": self.meshes,
            "materials": self.materials,
            "textures": self.textures,
            "images": self.images,
            "samplers": self.samplers,
            "accessors": self.accessors,
            "bufferViews": self.buffer_views,
            "buffers": [{"byteLength": len(self.bin)}],
        }
        json_bytes = json.dumps(gltf, separators=(",", ":")).encode("utf-8")
        while len(json_bytes) % 4 != 0:
            json_bytes += b" "

        total_len = 12 + 8 + len(json_bytes) + 8 + len(self.bin)
        with open(out_path, "wb") as f:
            f.write(struct.pack("<III", 0x46546C67, 2, total_len))
            f.write(struct.pack("<II", len(json_bytes), 0x4E4F534A))
            f.write(json_bytes)
            f.write(struct.pack("<II", len(self.bin), 0x004E4942))
            f.write(self.bin)


def main():
    b = GLBBuilder()
    tex_code = b.add_png_texture(make_code_texture(), "LaptopCodeTexture")
    tex_schema = b.add_png_texture(make_schema_texture(), "MonitorSchemaTexture")

    mat_navy_slate = b.add_material("MatNavySlate", (0.06, 0.11, 0.21, 1.0), 0.25, 0.58)
    mat_gold = b.add_material("MatChampagneGold", (0.85, 0.71, 0.42, 1.0), 0.88, 0.24)
    mat_aluminum = b.add_material("MatAnodizedAluminum", (0.76, 0.80, 0.87, 1.0), 0.85, 0.28)
    mat_dark_steel = b.add_material("MatDarkSteel", (0.07, 0.11, 0.18, 1.0), 0.55, 0.42)
    mat_blue_accent = b.add_material("MatAcademicBlue", (0.16, 0.40, 0.65, 1.0), 0.35, 0.35, emissive=(0.06, 0.16, 0.32))
    mat_cyan_led = b.add_material("MatTelemetryLED", (0.40, 0.72, 0.97, 1.0), 0.2, 0.2, emissive=(0.35, 0.68, 0.95))
    mat_silicon = b.add_material("MatChipSubstrate", (0.05, 0.24, 0.22, 1.0), 0.15, 0.48)
    mat_screen_code = b.add_material("MatLaptopScreen", (1.0, 1.0, 1.0, 1.0), 0.05, 0.18, tex_idx=tex_code)
    mat_screen_schema = b.add_material("MatMonitorScreen", (1.0, 1.0, 1.0, 1.0), 0.05, 0.18, tex_idx=tex_schema)

    child_nodes = []

    # 1. Studio Turntable Pedestal & Gold Rim
    child_nodes.append(b.add_node("DeskPlatform", b.add_mesh("DeskPlatformMesh", make_cylinder(2.25, 0.12, 48), mat_navy_slate), translation=(0, -0.78, 0)))
    child_nodes.append(b.add_node("GoldTrimFrame", b.add_mesh("GoldTrimMesh", make_torus(2.24, 0.028, 56, 12), mat_gold), translation=(0, -0.72, 0)))

    # 2. Modern Coding Laptop (center-front)
    lap_base = b.add_node("LaptopChassis", b.add_mesh("LaptopBaseMesh", make_beveled_box(1.38, 0.06, 0.92), mat_aluminum), translation=(0.05, -0.68, 0.45), rotation_euler=(0, 0.12, 0))
    lap_keys = b.add_node("LaptopKeyboardDeck", b.add_mesh("LaptopKeysMesh", make_beveled_box(1.16, 0.015, 0.42), mat_dark_steel), translation=(0.05, -0.645, 0.34), rotation_euler=(0, 0.12, 0))
    lap_pad = b.add_node("LaptopTrackpad", b.add_mesh("LaptopPadMesh", make_beveled_box(0.42, 0.01, 0.25), mat_navy_slate), translation=(0.08, -0.645, 0.72), rotation_euler=(0, 0.12, 0))
    lap_lid = b.add_node("LaptopLid", b.add_mesh("LaptopLidMesh", make_beveled_box(1.38, 0.86, 0.045), mat_aluminum), translation=(-0.01, -0.24, 0.01), rotation_euler=(-0.22, 0.12, 0))
    lap_scr = b.add_node("LaptopCodeScreen", b.add_mesh("LaptopScreenMesh", make_beveled_box(1.28, 0.76, 0.012), mat_screen_code), translation=(0.0, -0.24, 0.035), rotation_euler=(-0.22, 0.12, 0))
    child_nodes.extend([lap_base, lap_keys, lap_pad, lap_lid, lap_scr])

    # 3. Widescreen Desktop Monitor (back-left)
    child_nodes.append(b.add_node("MonitorStandBase", b.add_mesh("MonBaseMesh", make_beveled_box(0.76, 0.04, 0.48), mat_aluminum), translation=(-0.92, -0.69, -0.58), rotation_euler=(0, 0.28, 0)))
    child_nodes.append(b.add_node("MonitorStandNeck", b.add_mesh("MonNeckMesh", make_beveled_box(0.14, 0.54, 0.09), mat_aluminum), translation=(-0.95, -0.40, -0.68), rotation_euler=(0, 0.28, 0)))
    child_nodes.append(b.add_node("MonitorFrame", b.add_mesh("MonFrameMesh", make_beveled_box(1.96, 1.12, 0.06), mat_dark_steel), translation=(-0.88, 0.18, -0.54), rotation_euler=(0, 0.28, 0)))
    child_nodes.append(b.add_node("MonitorDisplay", b.add_mesh("MonScreenMesh", make_beveled_box(1.86, 1.02, 0.018), mat_screen_schema), translation=(-0.87, 0.18, -0.51), rotation_euler=(0, 0.28, 0)))

    # 4. Enterprise Database Server Tower (back-right)
    child_nodes.append(b.add_node("DatabaseServerTower", b.add_mesh("ServerTowerMesh", make_beveled_box(0.68, 1.48, 0.68), mat_dark_steel), translation=(1.32, 0.02, -0.35), rotation_euler=(0, -0.25, 0)))
    for bi in range(4):
        by = -0.42 + bi * 0.28
        child_nodes.append(b.add_node(f"ServerBlade{bi+1}", b.add_mesh(f"ServerBladeMesh{bi+1}", make_beveled_box(0.60, 0.18, 0.72), mat_navy_slate), translation=(1.32, by, -0.34), rotation_euler=(0, -0.25, 0)))
        child_nodes.append(b.add_node(f"ServerLedStrip{bi+1}", b.add_mesh(f"ServerLedMesh{bi+1}", make_beveled_box(0.24, 0.025, 0.02), mat_cyan_led if bi % 2 == 0 else mat_gold), translation=(1.22, by + 0.03, 0.02), rotation_euler=(0, -0.25, 0)))

    # 5. Networking Router / Switch Unit (front-left)
    child_nodes.append(b.add_node("NetworkRouterBody", b.add_mesh("RouterBodyMesh", make_beveled_box(0.74, 0.12, 0.44), mat_navy_slate), translation=(-1.22, -0.66, 0.68), rotation_euler=(0, 0.42, 0)))
    child_nodes.append(b.add_node("RouterAntennaL", b.add_mesh("RouterAntLMesh", make_cylinder(0.022, 0.42, 14), mat_dark_steel), translation=(-1.46, -0.44, 0.56), rotation_euler=(-0.12, 0, 0.08)))
    child_nodes.append(b.add_node("RouterAntennaR", b.add_mesh("RouterAntRMesh", make_cylinder(0.022, 0.42, 14), mat_dark_steel), translation=(-1.06, -0.44, 0.42), rotation_euler=(-0.12, 0, -0.08)))

    # 6. Microchip / CPU Architecture Module (front-right)
    child_nodes.append(b.add_node("ProcessorSubstrate", b.add_mesh("ChipSubMesh", make_beveled_box(0.56, 0.06, 0.56), mat_silicon), translation=(1.18, -0.68, 0.72), rotation_euler=(0, -0.3, 0)))
    child_nodes.append(b.add_node("ProcessorHeatSpreader", b.add_mesh("ChipLidMesh", make_beveled_box(0.36, 0.05, 0.36), mat_aluminum), translation=(1.18, -0.63, 0.72), rotation_euler=(0, -0.3, 0)))
    child_nodes.append(b.add_node("ProcessorGoldPins", b.add_mesh("ChipPinsMesh", make_beveled_box(0.60, 0.02, 0.60), mat_gold), translation=(1.18, -0.71, 0.72), rotation_euler=(0, -0.3, 0)))

    # 7. Subtle AI / Cloud Computing Cluster (top-center-right)
    ai_center = (0.35, 0.92, -0.22)
    child_nodes.append(b.add_node("NeuralCrystalCore", b.add_mesh("NeuralCrystalMesh", make_octa_crystal(0.24), mat_blue_accent), translation=ai_center))
    child_nodes.append(b.add_node("NeuralRing", b.add_mesh("NeuralRingMesh", make_torus(0.46, 0.018, 42, 12), mat_gold), translation=ai_center, rotation_euler=(0.55, 0.25, 0.3)))
    offsets = [(-0.42, 0.14, 0.12), (0.44, -0.10, -0.10), (0.12, 0.34, -0.28), (-0.18, -0.30, 0.32)]
    for ci, (ox, oy, oz) in enumerate(offsets):
        nm = chr(65 + ci)
        child_nodes.append(b.add_node(f"CloudNode{nm}", b.add_mesh(f"CloudNodeMesh{nm}", make_octa_crystal(0.08), mat_gold if ci % 2 == 0 else mat_cyan_led), translation=(ai_center[0] + ox, ai_center[1] + oy, ai_center[2] + oz)))

    # Root assembly
    b.add_node("BCAWorkstationRoot", children=child_nodes)
    out_glb = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "assets", "models", "bca-workstation.glb"))
    b.write_glb(out_glb)
    print("Generated GLB:", out_glb, os.path.getsize(out_glb), "bytes")


if __name__ == "__main__":
    main()
