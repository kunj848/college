"""
Realistic Textured PBR glTF 2.0 (.glb) Generator
Produces studio-grade beveled + UV-mapped + PNG-textured 3D models:
  - assets/models/bca-workstation.glb
  - assets/models/nursing-clinical.glb
"""
import io
import json
import math
import os
import struct
import numpy as np
from PIL import Image, ImageDraw, ImageFont


# ---------------------------------------------------------------------------
# Procedural High-Resolution PBR Textures (Embedded PNG)
# ---------------------------------------------------------------------------

def png_bytes(img: Image.Image) -> bytes:
    buf = io.BytesIO()
    img.save(buf, format="PNG", optimize=True)
    return buf.getvalue()


def make_desk_wood_slate_texture() -> Image.Image:
    w, h = 512, 512
    rng = np.random.default_rng(42)
    y = np.linspace(0, 14.0, h)[:, None]
    x = np.linspace(0, 2.5, w)[None, :]
    grain = np.sin(y * 3.1 + np.sin(x * 5.0) * 0.45) * 0.5 + 0.5
    fine = rng.normal(0, 0.035, (h, w))
    val = np.clip(0.14 + grain * 0.055 + fine, 0.05, 0.28)
    r = np.clip(val * 195 + 16, 0, 255).astype(np.uint8)
    g = np.clip(val * 205 + 20, 0, 255).astype(np.uint8)
    b = np.clip(val * 235 + 28, 0, 255).astype(np.uint8)
    rgb = np.stack([r, g, b], axis=-1)
    return Image.fromarray(rgb, mode="RGB")


def make_brushed_metal_texture(base_rgb=(172, 182, 198)) -> Image.Image:
    w, h = 512, 512
    rng = np.random.default_rng(7)
    streak = rng.normal(0, 6.0, (h, 1))
    micro = rng.normal(0, 2.5, (h, w))
    arr = np.zeros((h, w, 3), dtype=np.uint8)
    for c in range(3):
        arr[:, :, c] = np.clip(base_rgb[c] + streak + micro, 0, 255).astype(np.uint8)
    return Image.fromarray(arr, mode="RGB")


def make_ide_code_screen_texture() -> Image.Image:
    w, h = 1024, 640
    im = Image.new("RGB", (w, h), (11, 18, 34))
    d = ImageDraw.Draw(im)

    # Top titlebar & left activity sidebar
    d.rectangle([0, 0, w, 38], fill=(16, 26, 48))
    for i, col in enumerate([(239, 68, 68), (245, 158, 11), (34, 197, 94)]):
        d.ellipse([18 + i * 22, 13, 30 + i * 22, 25], fill=col)
    d.rounded_rectangle([105, 8, 290, 30], radius=6, fill=(24, 42, 74))
    d.rounded_rectangle([300, 8, 460, 30], radius=6, fill=(18, 32, 56))
    d.text((120, 13), "bca_engine.c  ●", fill=(216, 181, 106))
    d.text((318, 13), "schema.sql", fill=(148, 163, 184))

    # Explorer panel
    d.rectangle([0, 38, 210, h - 28], fill=(13, 22, 41))
    d.line([210, 38, 210, h - 28], fill=(35, 55, 92), width=2)
    files = ["SRC/", "  main_algo.c", "  web_api.php", "  student_db.sql", "  neural_net.py", "ASSETS/", "  model.glb"]
    for idx, fn in enumerate(files):
        col = (56, 189, 248) if fn.strip() == "main_algo.c" else (148, 163, 184)
        d.text((20, 58 + idx * 28), fn, fill=col)

    # Syntax-highlighted code lines
    code_lines = [
        [(148, 163, 184, "#include <stdio.h>")],
        [(148, 163, 184, "#include <stdlib.h>")],
        [(216, 181, 106, "")],
        [(192, 132, 252, "typedef struct "), (248, 250, 252, "{ "), (56, 189, 248, "int "), (248, 250, 252, "roll; "), (56, 189, 248, "float "), (248, 250, 252, "cgpa; } Student;")],
        [(192, 132, 252, "void "), (250, 204, 21, "sortRecords"), (248, 250, 252, "(Student arr[], int n) {")],
        [(192, 132, 252, "  for "), (248, 250, 252, "(int i = 0; i < n - 1; ++i) {")],
        [(192, 132, 252, "    for "), (248, 250, 252, "(int j = 0; j < n - i - 1; ++j) {")],
        [(192, 132, 252, "      if "), (248, 250, 252, "(arr[j].cgpa < arr[j + 1].cgpa) {")],
        [(56, 189, 248, "        Student tmp = arr[j]; arr[j] = arr[j + 1];")],
        [(248, 250, 252, "      }")],
        [(248, 250, 252, "    }")],
        [(248, 250, 252, "  }")],
        [(248, 250, 252, "}")],
        [(52, 211, 153, "// SQL Query: SELECT dept, COUNT(*) FROM students GROUP BY dept;")],
    ]
    for i, segments in enumerate(code_lines):
        y = 58 + i * 25
        d.text((228, y), f"{i+1:02d}", fill=(71, 85, 105))
        x = 266
        for seg in segments:
            col = seg[:3]
            txt = seg[3]
            d.text((x, y), txt, fill=col)
            x += len(txt) * 7 + 4

    # Terminal split at bottom
    d.rectangle([210, 420, w, h - 28], fill=(8, 13, 25))
    d.line([210, 420, w, 420], fill=(40, 103, 165), width=2)
    d.text((230, 434), "TERMINAL  •  GCC 13.2 + RDBMS STUDIO", fill=(216, 181, 106))
    d.text((230, 462), "$ gcc -O2 bca_engine.c -o build/bca_engine", fill=(148, 163, 184))
    d.text((230, 488), "[OK] Compiled cleanly (0 warnings) -> 18.4 ms", fill=(52, 211, 153))
    d.text((230, 514), "[DB] PostgreSQL / SQL Engine Connected • Schema Verified", fill=(56, 189, 248))

    # Bottom status bar
    d.rectangle([0, h - 28, w, h], fill=(24, 63, 114))
    d.text((18, h - 20), "N.D. NAKUM B.C.A. LAB  |  main*  |  UTF-8  |  WebGL Ready", fill=(248, 247, 242))
    return im


def make_laptop_dashboard_texture() -> Image.Image:
    w, h = 1024, 640
    im = Image.new("RGB", (w, h), (10, 18, 36))
    d = ImageDraw.Draw(im)

    d.rectangle([0, 0, w, 46], fill=(16, 32, 62))
    d.text((26, 16), "N.D. NAKUM B.C.A.  •  SQL SCHEMA & ANALYTICS ENGINE", fill=(216, 181, 106))

    # Cards
    for idx, (title, val, col) in enumerate([
        ("RDBMS TABLES", "24 NORMALIZED", (56, 189, 248)),
        ("BUILD STATUS", "PASSING 100%", (52, 211, 153)),
        ("API LATENCY", "14.2 MS AVG", (216, 181, 106)),
    ]):
        x0 = 32 + idx * 326
        d.rounded_rectangle([x0, 72, x0 + 304, 182], radius=14, fill=(17, 30, 56), outline=col, width=2)
        d.text((x0 + 20, 92), title, fill=(148, 163, 184))
        d.text((x0 + 20, 128), val, fill=col)

    # Bar chart visualization
    d.rounded_rectangle([32, 206, 620, 604], radius=16, fill=(15, 26, 48), outline=(40, 103, 165), width=2)
    d.text((54, 226), "SEMESTER PRACTICAL BENCHMARK", fill=(248, 247, 242))
    bars = [160, 225, 280, 250, 315, 340]
    for i, bh in enumerate(bars):
        bx = 76 + i * 86
        by = 560 - bh
        col = (216, 181, 106) if i == len(bars) - 1 else (40, 130, 210)
        d.rounded_rectangle([bx, by, bx + 48, 560], radius=6, fill=col)

    # ER Diagram nodes on right
    d.rounded_rectangle([644, 206, 992, 604], radius=16, fill=(15, 26, 48), outline=(216, 181, 106), width=2)
    d.text((666, 226), "ENTITY RELATIONSHIP", fill=(216, 181, 106))
    d.rounded_rectangle([676, 278, 960, 368], radius=10, fill=(24, 52, 92), outline=(56, 189, 248), width=2)
    d.text((696, 300), "TBL_STUDENTS (PK id)", fill=(248, 247, 242))
    d.line([818, 368, 818, 428], fill=(216, 181, 106), width=3)
    d.rounded_rectangle([676, 428, 960, 520], radius=10, fill=(24, 52, 92), outline=(52, 211, 153), width=2)
    d.text((696, 452), "TBL_PRACTICAL_LABS (FK)", fill=(248, 247, 242))
    return im


def make_keyboard_deck_texture() -> Image.Image:
    w, h = 1024, 640
    im = Image.new("RGB", (w, h), (154, 162, 174))
    d = ImageDraw.Draw(im)

    # Speaker grilles
    for gx in [32, w - 76]:
        for sy in range(44, 340, 10):
            for sx in range(gx, gx + 44, 8):
                d.ellipse([sx, sy, sx + 3, sy + 3], fill=(42, 48, 58))

    # Recessed keyboard well
    d.rounded_rectangle([96, 36, w - 96, 355], radius=14, fill=(22, 28, 40), outline=(92, 100, 115), width=3)
    rows = [14, 14, 13, 12, 8]
    y_pos = 52
    for r_idx, count in enumerate(rows):
        row_w = (w - 220)
        key_w = row_w / count - 6
        x_cur = 114
        for k in range(count):
            kw = key_w * (2.6 if (r_idx == 4 and k == 3) else 1.0)
            if r_idx == 4 and k > 3:
                kw = key_w * 0.85
            if x_cur + kw > w - 110:
                break
            # Subtle backlight glow + dark keycap
            d.rounded_rectangle([x_cur - 1, y_pos - 1, x_cur + kw + 1, y_pos + 48], radius=6, fill=(56, 189, 248))
            d.rounded_rectangle([x_cur, y_pos, x_cur + kw, y_pos + 47], radius=5, fill=(30, 36, 48))
            x_cur += kw + 6
        y_pos += 58

    # Glass Force Touch trackpad
    d.rounded_rectangle([310, 382, w - 310, 610], radius=18, fill=(138, 146, 158), outline=(72, 80, 94), width=3)
    return im


def make_icu_monitor_screen_texture() -> Image.Image:
    w, h = 1024, 640
    im = Image.new("RGB", (w, h), (7, 15, 28))
    d = ImageDraw.Draw(im)

    # Top clinical banner
    d.rectangle([0, 0, w, 48], fill=(12, 28, 52))
    d.text((24, 16), "CLINICAL VITAL SIGNS SIMULATOR  •  N.D. NAKUM NURSING LAB", fill=(216, 181, 106))
    d.rounded_rectangle([840, 10, 998, 38], radius=8, fill=(13, 148, 136))
    d.text((858, 17), "ADULT ICU MODE", fill=(255, 255, 255))

    # Waveform grid background
    for gx in range(28, 690, 32):
        d.line([gx, 68, gx, 612], fill=(14, 30, 52), width=1)
    for gy in range(68, 612, 32):
        d.line([28, gy, 690, gy], fill=(14, 30, 52), width=1)

    # Lead-II ECG QRS Green Waveform
    ecg_pts = []
    for x in range(30, 686, 4):
        phase = ((x - 30) % 160) / 160.0
        dy = 0.0
        if 0.15 < phase < 0.25:
            dy = -14 * math.sin((phase - 0.15) / 0.10 * math.pi)
        elif 0.30 <= phase < 0.34:
            dy = 16
        elif 0.34 <= phase < 0.39:
            dy = -78 * (1 - abs(phase - 0.365) / 0.025)
        elif 0.39 <= phase < 0.44:
            dy = 26 * (1 - (phase - 0.39) / 0.05)
        elif 0.56 < phase < 0.72:
            dy = -20 * math.sin((phase - 0.56) / 0.16 * math.pi)
        ecg_pts.append((x, int(172 + dy)))
    d.line(ecg_pts, fill=(52, 211, 153), width=4)
    d.text((34, 74), "II  ECG  1.0mV", fill=(52, 211, 153))

    # Pleth SpO2 Cyan Waveform
    pleth_pts = []
    for x in range(30, 686, 4):
        phase = ((x - 30) % 140) / 140.0
        dy = -42 * (math.sin(phase * math.pi) ** 2.2) - 10 * math.sin(phase * 2 * math.pi)
        pleth_pts.append((x, int(378 + dy)))
    d.line(pleth_pts, fill=(56, 189, 248), width=4)
    d.text((34, 272), "PLETH  SpO2", fill=(56, 189, 248))

    # Resp Amber Waveform
    resp_pts = [(x, int(532 - 30 * math.sin((x - 30) * 0.032))) for x in range(30, 686, 4)]
    d.line(resp_pts, fill=(251, 191, 36), width=3)
    d.text((34, 444), "RESP  25mm/s", fill=(251, 191, 36))

    # Right numeric vitals column
    vitals = [
        ("HR  bpm", "76", (52, 211, 153)),
        ("SpO2  %", "99", (56, 189, 248)),
        ("NIBP  mmHg", "118/76", (251, 191, 36)),
        ("TEMP  °C", "36.8", (216, 181, 106)),
    ]
    for i, (lbl, val, col) in enumerate(vitals):
        y0 = 70 + i * 136
        d.rounded_rectangle([714, y0, 996, y0 + 122], radius=12, fill=(13, 25, 45), outline=col, width=2)
        d.text((734, y0 + 16), lbl, fill=(148, 163, 184))
        d.text((734, y0 + 54), val, fill=col)
    return im


def make_medical_kit_badge_texture() -> Image.Image:
    w, h = 512, 512
    im = Image.new("RGB", (w, h), (248, 247, 242))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle([24, 24, w - 24, h - 24], radius=32, fill=(248, 247, 242), outline=(13, 148, 136), width=10)
    # Teal medical cross
    d.rounded_rectangle([216, 104, 296, 334], radius=12, fill=(13, 148, 136))
    d.rounded_rectangle([141, 179, 371, 259], radius=12, fill=(13, 148, 136))
    d.rectangle([80, 386, w - 80, 444], fill=(16, 29, 53))
    d.text((132, 408), "CLINICAL EMERGENCY KIT", fill=(216, 181, 106))
    return im


def make_clipboard_chart_texture() -> Image.Image:
    w, h = 512, 640
    im = Image.new("RGB", (w, h), (250, 249, 244))
    d = ImageDraw.Draw(im)
    d.rectangle([0, 0, w, 72], fill=(16, 29, 53))
    d.text((34, 28), "PATIENT VITAL ASSESSMENT CHART", fill=(216, 181, 106))
    for r in range(8):
        y = 110 + r * 58
        d.line([34, y, w - 34, y], fill=(203, 213, 225), width=2)
        if r > 0:
            d.text((40, y - 34), f"PARAM 0{r}:  BP / PULSE / SPO2 VERIFIED", fill=(51, 65, 85))
    return im


# ---------------------------------------------------------------------------
# High-Detail Beveled / Swept-Spline Mesh Builders with Smooth Normals + UVs
# ---------------------------------------------------------------------------

def make_uv_quad(w: float, h: float):
    hw, hh = w * 0.5, h * 0.5
    pos = [(-hw, -hh, 0.0), (hw, -hh, 0.0), (hw, hh, 0.0), (-hw, hh, 0.0)]
    norm = [(0.0, 0.0, 1.0)] * 4
    uv = [(0.0, 1.0), (1.0, 1.0), (1.0, 0.0), (0.0, 0.0)]
    idx = [0, 1, 2, 0, 2, 3]
    return pos, norm, uv, idx


def make_uv_top_plane(w: float, d: float):
    hw, hd = w * 0.5, d * 0.5
    pos = [(-hw, 0.0, hd), (hw, 0.0, hd), (hw, 0.0, -hd), (-hw, 0.0, -hd)]
    norm = [(0.0, 1.0, 0.0)] * 4
    uv = [(0.0, 1.0), (1.0, 1.0), (1.0, 0.0), (0.0, 0.0)]
    idx = [0, 1, 2, 0, 2, 3]
    return pos, norm, uv, idx


def make_beveled_box(sx: float, sy: float, sz: float, bevel: float = 0.025):
    """Creates a smooth chamfered/beveled box by inflating an octant-subdivided cube."""
    # Use a UV-sphere-like cube grid mapped cleanly with rounded corners
    n_seg = 4
    b = min(bevel, sx * 0.35, sy * 0.35, sz * 0.35)
    ix, iy, iz = sx * 0.5 - b, sy * 0.5 - b, sz * 0.5 - b
    pos, norm, uv, idx = [], [], [], []

    def emit_face(u_axis, v_axis, w_axis):
        base = len(pos)
        for j in range(n_seg + 1):
            fv = j / n_seg * 2.0 - 1.0
            for i in range(n_seg + 1):
                fu = i / n_seg * 2.0 - 1.0
                # Direction in unit rounded-corner space
                dx = u_axis[0] * fu + v_axis[0] * fv + w_axis[0]
                dy = u_axis[1] * fu + v_axis[1] * fv + w_axis[1]
                dz = u_axis[2] * fu + v_axis[2] * fv + w_axis[2]
                # Core clamp + spherical rounding
                px = math.copysign(ix, dx) if abs(dx) > 0.72 else dx * ix / 0.72
                py = math.copysign(iy, dy) if abs(dy) > 0.72 else dy * iy / 0.72
                pz = math.copysign(iz, dz) if abs(dz) > 0.72 else dz * iz / 0.72
                rx = dx - (0.72 * math.copysign(1.0, dx) if abs(dx) > 0.72 else dx)
                ry = dy - (0.72 * math.copysign(1.0, dy) if abs(dy) > 0.72 else dy)
                rz = dz - (0.72 * math.copysign(1.0, dz) if abs(dz) > 0.72 else dz)
                rlen = math.sqrt(rx * rx + ry * ry + rz * rz)
                if rlen > 1e-6:
                    nx, ny, nz = rx / rlen, ry / rlen, rz / rlen
                else:
                    nx, ny, nz = w_axis
                pos.append((px + nx * b, py + ny * b, pz + nz * b))
                norm.append((nx, ny, nz))
                uv.append((i / n_seg, 1.0 - j / n_seg))
        stride = n_seg + 1
        for j in range(n_seg):
            for i in range(n_seg):
                a = base + j * stride + i
                c = a + 1
                d_i = a + stride
                e = d_i + 1
                idx.extend([a, d_i, e, a, e, c])

    faces = [
        ((1, 0, 0), (0, 1, 0), (0, 0, 1)),
        ((-1, 0, 0), (0, 1, 0), (0, 0, -1)),
        ((0, 0, -1), (0, 1, 0), (1, 0, 0)),
        ((0, 0, 1), (0, 1, 0), (-1, 0, 0)),
        ((1, 0, 0), (0, 0, -1), (0, 1, 0)),
        ((1, 0, 0), (0, 0, 1), (0, -1, 0)),
    ]
    for u, v, w in faces:
        emit_face(u, v, w)
    return pos, norm, uv, idx


def make_cyl(r_top: float, r_bot: float, h: float, segs: int = 40):
    pos, norm, uv, idx = [], [], [], []
    hy = h * 0.5
    slope = (r_bot - r_top) / max(h, 1e-5)
    for i in range(segs + 1):
        a = 2.0 * math.pi * i / segs
        ca, sa = math.cos(a), math.sin(a)
        nlen = math.sqrt(1.0 + slope * slope)
        nx, ny, nz = ca / nlen, slope / nlen, sa / nlen
        pos.append((r_top * ca, hy, r_top * sa))
        norm.append((nx, ny, nz))
        uv.append((i / segs, 0.0))
        pos.append((r_bot * ca, -hy, r_bot * sa))
        norm.append((nx, ny, nz))
        uv.append((i / segs, 1.0))
    for i in range(segs):
        b = i * 2
        idx.extend([b, b + 1, b + 3, b, b + 3, b + 2])
    for is_top in (True, False):
        y = hy if is_top else -hy
        r = r_top if is_top else r_bot
        ny = 1.0 if is_top else -1.0
        c_idx = len(pos)
        pos.append((0.0, y, 0.0))
        norm.append((0.0, ny, 0.0))
        uv.append((0.5, 0.5))
        ring_start = len(pos)
        for i in range(segs + 1):
            a = 2.0 * math.pi * i / segs
            ca, sa = math.cos(a), math.sin(a)
            pos.append((r * ca, y, r * sa))
            norm.append((0.0, ny, 0.0))
            uv.append((0.5 + 0.5 * ca, 0.5 + 0.5 * sa))
        for i in range(segs):
            if is_top:
                idx.extend([c_idx, ring_start + i + 1, ring_start + i])
            else:
                idx.extend([c_idx, ring_start + i, ring_start + i + 1])
    return pos, norm, uv, idx


def catmull_rom_chain(pts, samples_per_seg=14):
    pts = [np.array(p, dtype=float) for p in pts]
    padded = [pts[0] * 2 - pts[1]] + pts + [pts[-1] * 2 - pts[-2]]
    out = []
    for k in range(1, len(padded) - 2):
        p0, p1, p2, p3 = padded[k - 1], padded[k], padded[k + 1], padded[k + 2]
        n = samples_per_seg if k < len(padded) - 3 else samples_per_seg + 1
        for i in range(n):
            t = i / samples_per_seg
            t2, t3 = t * t, t * t * t
            pt = 0.5 * (
                (2.0 * p1)
                + (-p0 + p2) * t
                + (2.0 * p0 - 5.0 * p1 + 4.0 * p2 - p3) * t2
                + (-p0 + 3.0 * p1 - 3.0 * p2 + p3) * t3
            )
            out.append(pt)
    return out


def make_swept_curve(pts, radius: float, segs_ring: int = 16, samples_per_seg: int = 12):
    spine = catmull_rom_chain(pts, samples_per_seg)
    n_pts = len(spine)
    pos, norm, uv, idx = [], [], [], []
    prev_n = None
    for k, p in enumerate(spine):
        if k == 0:
            tan = spine[1] - spine[0]
        elif k == n_pts - 1:
            tan = spine[-1] - spine[-2]
        else:
            tan = spine[k + 1] - spine[k - 1]
        tan = tan / (np.linalg.norm(tan) or 1.0)
        if prev_n is None:
            up = np.array([0.0, 1.0, 0.0]) if abs(tan[1]) < 0.9 else np.array([1.0, 0.0, 0.0])
            bn = np.cross(tan, up)
            bn = bn / (np.linalg.norm(bn) or 1.0)
            nrm = np.cross(bn, tan)
        else:
            nrm = prev_n - tan * np.dot(prev_n, tan)
            nrm = nrm / (np.linalg.norm(nrm) or 1.0)
            bn = np.cross(tan, nrm)
        prev_n = nrm
        for j in range(segs_ring + 1):
            a = 2.0 * math.pi * j / segs_ring
            dir_v = nrm * math.cos(a) + bn * math.sin(a)
            vp = p + dir_v * radius
            pos.append((float(vp[0]), float(vp[1]), float(vp[2])))
            norm.append((float(dir_v[0]), float(dir_v[1]), float(dir_v[2])))
            uv.append((k / max(n_pts - 1, 1), j / segs_ring))
    stride = segs_ring + 1
    for k in range(n_pts - 1):
        for j in range(segs_ring):
            a = k * stride + j
            b = (k + 1) * stride + j
            idx.extend([a, b, b + 1, a, b + 1, a + 1])
    return pos, norm, uv, idx


def make_torus(R: float, r: float, segs_u: int = 48, segs_v: int = 14):
    pos, norm, uv, idx = [], [], [], []
    for i in range(segs_u + 1):
        u = 2.0 * math.pi * i / segs_u
        cu, su = math.cos(u), math.sin(u)
        for j in range(segs_v + 1):
            v = 2.0 * math.pi * j / segs_v
            cv, sv = math.cos(v), math.sin(v)
            pos.append(((R + r * cv) * cu, (R + r * cv) * su, r * sv))
            norm.append((cv * cu, cv * su, sv))
            uv.append((i / segs_u, j / segs_v))
    stride = segs_v + 1
    for i in range(segs_u):
        for j in range(segs_v):
            a = i * stride + j
            b = (i + 1) * stride + j
            idx.extend([a, b, b + 1, a, b + 1, a + 1])
    return pos, norm, uv, idx


def make_octahedron(r: float):
    verts = [(0, r, 0), (r, 0, 0), (0, 0, r), (-r, 0, 0), (0, 0, -r), (0, -r, 0)]
    tris = [(0, 2, 1), (0, 1, 4), (0, 4, 3), (0, 3, 2), (5, 1, 2), (5, 4, 1), (5, 3, 4), (5, 2, 3)]
    pos, norm, uv, idx = [], [], [], []
    for a, b, c in tris:
        va, vb, vc = verts[a], verts[b], verts[c]
        ux, uy, uz = vb[0] - va[0], vb[1] - va[1], vb[2] - va[2]
        vx, vy, vz = vc[0] - va[0], vc[1] - va[1], vc[2] - va[2]
        nx, ny, nz = uy * vz - uz * vy, uz * vx - ux * vz, ux * vy - uy * vx
        ln = math.sqrt(nx * nx + ny * ny + nz * nz) or 1.0
        n = (nx / ln, ny / ln, nz / ln)
        base = len(pos)
        pos.extend([va, vb, vc])
        norm.extend([n, n, n])
        uv.extend([(0.0, 0.0), (1.0, 0.0), (0.5, 1.0)])
        idx.extend([base, base + 1, base + 2])
    return pos, norm, uv, idx


# ---------------------------------------------------------------------------
# glTF 2.0 GLB Packager
# ---------------------------------------------------------------------------

class GLBBuilder:
    def __init__(self, generator_name: str):
        self.generator = generator_name
        self.bin = bytearray()
        self.buffer_views = []
        self.accessors = []
        self.images = []
        self.textures = []
        self.materials = []
        self.meshes = []
        self.nodes = []
        self.samplers = [{"magFilter": 9729, "minFilter": 9987, "wrapS": 10497, "wrapT": 10497}]

    def _align4(self):
        while len(self.bin) % 4 != 0:
            self.bin.append(0)

    def add_bytes_view(self, raw: bytes, target=None) -> int:
        self._align4()
        offset = len(self.bin)
        self.bin.extend(raw)
        bv = {"buffer": 0, "byteOffset": offset, "byteLength": len(raw)}
        if target is not None:
            bv["target"] = target
        idx = len(self.buffer_views)
        self.buffer_views.append(bv)
        return idx

    def add_png_texture(self, name: str, pil_img: Image.Image) -> int:
        raw = png_bytes(pil_img)
        bv_idx = self.add_bytes_view(raw)
        img_idx = len(self.images)
        self.images.append({"name": name, "mimeType": "image/png", "bufferView": bv_idx})
        tex_idx = len(self.textures)
        self.textures.append({"sampler": 0, "source": img_idx})
        return tex_idx

    def add_material(self, mat_dict: dict) -> int:
        idx = len(self.materials)
        self.materials.append(mat_dict)
        return idx

    def add_mesh(self, name: str, geom_tuple, mat_idx: int) -> int:
        pos, norm, uv, indices = geom_tuple
        p_min = [min(p[i] for p in pos) for i in range(3)]
        p_max = [max(p[i] for p in pos) for i in range(3)]

        bv_p = self.add_bytes_view(b"".join(struct.pack("<3f", *p) for p in pos), 34962)
        bv_n = self.add_bytes_view(b"".join(struct.pack("<3f", *n) for n in norm), 34962)
        bv_u = self.add_bytes_view(b"".join(struct.pack("<2f", *u) for u in uv), 34962)
        bv_i = self.add_bytes_view(b"".join(struct.pack("<H", i) for i in indices), 34963)

        acc_p = len(self.accessors)
        self.accessors.append({"bufferView": bv_p, "componentType": 5126, "count": len(pos), "type": "VEC3", "min": [round(float(v), 6) for v in p_min], "max": [round(float(v), 6) for v in p_max]})
        acc_n = len(self.accessors)
        self.accessors.append({"bufferView": bv_n, "componentType": 5126, "count": len(norm), "type": "VEC3"})
        acc_u = len(self.accessors)
        self.accessors.append({"bufferView": bv_u, "componentType": 5126, "count": len(uv), "type": "VEC2"})
        acc_i = len(self.accessors)
        self.accessors.append({"bufferView": bv_i, "componentType": 5123, "count": len(indices), "type": "SCALAR"})

        m_idx = len(self.meshes)
        self.meshes.append({
            "name": name,
            "primitives": [{
                "attributes": {"POSITION": acc_p, "NORMAL": acc_n, "TEXCOORD_0": acc_u},
                "indices": acc_i,
                "material": mat_idx
            }]
        })
        return m_idx

    def add_node(self, name: str, mesh_idx=None, t=None, r=None, s=None, children=None) -> int:
        nd = {"name": name}
        if mesh_idx is not None: nd["mesh"] = mesh_idx
        if t is not None: nd["translation"] = [round(float(v), 5) for v in t]
        if r is not None: nd["rotation"] = [round(float(v), 5) for v in r]
        if s is not None: nd["scale"] = [round(float(v), 5) for v in s]
        if children: nd["children"] = children
        idx = len(self.nodes)
        self.nodes.append(nd)
        return idx

    def export_glb(self, out_path: str, root_nodes):
        self._align4()
        gltf = {
            "asset": {"version": "2.0", "generator": self.generator},
            "scene": 0,
            "scenes": [{"name": "StudioScene", "nodes": root_nodes}],
            "nodes": self.nodes,
            "meshes": self.meshes,
            "materials": self.materials,
            "textures": self.textures,
            "images": self.images,
            "samplers": self.samplers,
            "bufferViews": self.buffer_views,
            "accessors": self.accessors,
            "buffers": [{"byteLength": len(self.bin)}]
        }
        j_bytes = json.dumps(gltf, separators=(",", ":")).encode("utf-8")
        while len(j_bytes) % 4 != 0:
            j_bytes += b" "
        total_len = 12 + 8 + len(j_bytes) + 8 + len(self.bin)
        header = struct.pack("<3I", 0x46546C67, 2, total_len)
        c0 = struct.pack("<2I", len(j_bytes), 0x4E4F534A) + j_bytes
        c1 = struct.pack("<2I", len(self.bin), 0x004E4942) + bytes(self.bin)
        os.makedirs(os.path.dirname(out_path), exist_ok=True)
        with open(out_path, "wb") as f:
            f.write(header + c0 + c1)

        with open(out_path, "rb") as f:
            raw = f.read()
        magic, ver, length = struct.unpack("<3I", raw[:12])
        assert magic == 0x46546C67 and ver == 2 and length == len(raw)
        print(f"BUILT GLB: {out_path} ({len(raw):,} bytes | meshes={len(self.meshes)} | textures={len(self.textures)} | materials={len(self.materials)})")


def qx(a): return [math.sin(a * 0.5), 0.0, 0.0, math.cos(a * 0.5)]
def qy(a): return [0.0, math.sin(a * 0.5), 0.0, math.cos(a * 0.5)]


# ---------------------------------------------------------------------------
# Build Model 1: B.C.A. Realistic Workstation GLB
# ---------------------------------------------------------------------------

def build_bca_workstation_glb(out_path: str):
    b = GLBBuilder("N.D. Nakum B.C.A. Studio PBR Builder")

    tex_desk = b.add_png_texture("DeskSurfaceTex", make_desk_wood_slate_texture())
    tex_alu = b.add_png_texture("BrushedAluminumTex", make_brushed_metal_texture((184, 194, 210)))
    tex_ide = b.add_png_texture("IDECodeEditorTex", make_ide_code_screen_texture())
    tex_dash = b.add_png_texture("LaptopDashboardTex", make_laptop_dashboard_texture())
    tex_kbd = b.add_png_texture("LaptopKeyboardTex", make_keyboard_deck_texture())

    m_desk = b.add_material({"name": "DeskSlateWood", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_desk}, "metallicFactor": 0.12, "roughnessFactor": 0.52}})
    m_mat  = b.add_material({"name": "LeatherDeskMat", "pbrMetallicRoughness": {"baseColorFactor": [0.045, 0.068, 0.115, 1.0], "metallicFactor": 0.08, "roughnessFactor": 0.72}})
    m_alu  = b.add_material({"name": "AnodizedAluminum", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_alu}, "metallicFactor": 0.88, "roughnessFactor": 0.24}})
    m_dark = b.add_material({"name": "MonitorBezelBlack", "pbrMetallicRoughness": {"baseColorFactor": [0.035, 0.045, 0.068, 1.0], "metallicFactor": 0.35, "roughnessFactor": 0.32}})
    m_gold = b.add_material({"name": "ChampagneGold", "pbrMetallicRoughness": {"baseColorFactor": [0.85, 0.71, 0.42, 1.0], "metallicFactor": 0.90, "roughnessFactor": 0.20}})
    m_ide  = b.add_material({"name": "IDEScreenMat", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_ide}, "metallicFactor": 0.05, "roughnessFactor": 0.15}, "emissiveTexture": {"index": tex_ide}, "emissiveFactor": [0.85, 0.85, 0.85]})
    m_dash = b.add_material({"name": "LaptopScreenMat", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_dash}, "metallicFactor": 0.05, "roughnessFactor": 0.15}, "emissiveTexture": {"index": tex_dash}, "emissiveFactor": [0.85, 0.85, 0.85]})
    m_kbd  = b.add_material({"name": "KeyboardDeckMat", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_kbd}, "metallicFactor": 0.35, "roughnessFactor": 0.38}})
    m_cyan = b.add_material({"name": "NeuralCyanEmissive", "pbrMetallicRoughness": {"baseColorFactor": [0.35, 0.82, 1.0, 1.0], "metallicFactor": 0.2, "roughnessFactor": 0.2}, "emissiveFactor": [0.22, 0.65, 0.95]})

    # Desk + Mat
    n_desk = b.add_node("DeskSlab", b.add_mesh("DeskMesh", make_beveled_box(4.8, 0.16, 2.6, 0.035), m_desk), t=[0, -0.78, 0])
    n_mat  = b.add_node("DeskMat", b.add_mesh("MatMesh", make_beveled_box(2.75, 0.02, 1.45, 0.008), m_mat), t=[-0.28, -0.69, 0.22])

    # 27-inch Studio Monitor (right-rear center)
    n_m_base = b.add_node("MonitorFoot", b.add_mesh("MonFootMesh", make_beveled_box(0.85, 0.04, 0.56, 0.014), m_alu), t=[0.28, -0.67, -0.62], r=qy(-0.14))
    n_m_neck = b.add_node("MonitorNeck", b.add_mesh("MonNeckMesh", make_beveled_box(0.16, 0.72, 0.08, 0.018), m_alu), t=[0, 0.36, -0.14], r=qx(0.08))
    n_m_frame = b.add_node("MonitorFrame", b.add_mesh("MonFrameMesh", make_beveled_box(2.15, 1.24, 0.075, 0.022), m_dark), t=[0, 0.82, 0.02], r=qx(-0.04))
    n_m_trim  = b.add_node("MonitorBackAlu", b.add_mesh("MonTrimMesh", make_beveled_box(2.11, 1.20, 0.03, 0.012), m_alu), t=[0, 0.82, -0.01], r=qx(-0.04))
    n_m_scr   = b.add_node("MonitorDisplay", b.add_mesh("IDEScreenMesh", make_uv_quad(2.04, 1.13), m_ide), t=[0, 0.82, 0.062], r=qx(-0.04))
    b.nodes[n_m_base]["children"] = [n_m_neck, n_m_frame, n_m_trim, n_m_scr]

    # Unibody Developer Laptop (left-front)
    n_lap_base = b.add_node("LaptopBase", b.add_mesh("LapBaseMesh", make_beveled_box(1.36, 0.055, 0.94, 0.018), m_alu), t=[-0.86, -0.64, 0.36], r=qy(0.26))
    n_lap_kbd  = b.add_node("LaptopKeyboard", b.add_mesh("LapKbdMesh", make_uv_top_plane(1.26, 0.84), m_kbd), t=[0, 0.029, 0])
    n_lap_lid  = b.add_node("LaptopLid", b.add_mesh("LapLidMesh", make_beveled_box(1.36, 0.88, 0.032, 0.012), m_alu), t=[0, 0.43, -0.52], r=qx(-0.24))
    n_lap_scr  = b.add_node("LaptopScreen", b.add_mesh("LapScrMesh", make_uv_quad(1.26, 0.78), m_dash), t=[0, 0.43, -0.50], r=qx(-0.24))
    b.nodes[n_lap_base]["children"] = [n_lap_kbd, n_lap_lid, n_lap_scr]

    # Workstation Tower (far right)
    n_pc_body = b.add_node("ServerTower", b.add_mesh("TowerMesh", make_beveled_box(0.68, 1.28, 1.16, 0.028), m_dark), t=[1.72, -0.06, -0.20], r=qy(-0.24))
    n_pc_face = b.add_node("TowerAluTrim", b.add_mesh("TowerAluMesh", make_beveled_box(0.60, 1.18, 0.04, 0.012), m_alu), t=[0, 0, 0.58])
    n_pc_led1 = b.add_node("TowerGoldAccent", b.add_mesh("TowerLedGold", make_beveled_box(0.03, 0.96, 0.03, 0.008), m_gold), t=[-0.22, 0, 0.60])
    n_pc_led2 = b.add_node("TowerCyanAccent", b.add_mesh("TowerLedCyan", make_beveled_box(0.03, 0.96, 0.03, 0.008), m_cyan), t=[0.22, 0, 0.60])
    b.nodes[n_pc_body]["children"] = [n_pc_face, n_pc_led1, n_pc_led2]

    # Wireless Mouse & Floating Neural Crystal + Halo Ring (matching animation hooks)
    n_mouse = b.add_node("WirelessMouse", b.add_mesh("MouseMesh", make_beveled_box(0.18, 0.075, 0.29, 0.032), m_alu), t=[0.54, -0.64, 0.45], r=qy(-0.1))
    n_crystal = b.add_node("NeuralCrystalCore", b.add_mesh("CrystalMesh", make_octahedron(0.18), m_cyan), t=[1.72, 0.88, -0.15])
    n_ring    = b.add_node("NeuralRing", b.add_mesh("RingMesh", make_torus(0.32, 0.016, 40, 10), m_gold), t=[1.72, 0.88, -0.15], r=qx(1.05))

    root = b.add_node("BCAWorkstationStudio", children=[n_desk, n_mat, n_m_base, n_lap_base, n_pc_body, n_mouse, n_crystal, n_ring])
    b.export_glb(out_path, [root])


# ---------------------------------------------------------------------------
# Build Model 2: Nursing Realistic Clinical Studio GLB
# ---------------------------------------------------------------------------

def build_nursing_clinical_glb(out_path: str):
    b = GLBBuilder("N.D. Nakum Nursing Clinical PBR Builder")

    tex_alu  = b.add_png_texture("StainlessMetalTex", make_brushed_metal_texture((194, 204, 218)))
    tex_icu  = b.add_png_texture("ICUVitalScreenTex", make_icu_monitor_screen_texture())
    tex_kit  = b.add_png_texture("ClinicalKitTex", make_medical_kit_badge_texture())
    tex_chrt = b.add_png_texture("ClipboardChartTex", make_clipboard_chart_texture())

    m_ped   = b.add_material({"name": "ClinicalPedestalNavy", "pbrMetallicRoughness": {"baseColorFactor": [0.055, 0.105, 0.195, 1.0], "metallicFactor": 0.25, "roughnessFactor": 0.48}})
    m_gold  = b.add_material({"name": "ChampagneGold", "pbrMetallicRoughness": {"baseColorFactor": [0.85, 0.71, 0.42, 1.0], "metallicFactor": 0.90, "roughnessFactor": 0.20}})
    m_steel = b.add_material({"name": "SurgicalSteel", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_alu}, "metallicFactor": 0.92, "roughnessFactor": 0.18}})
    m_ivory = b.add_material({"name": "MedicalHousingIvory", "pbrMetallicRoughness": {"baseColorFactor": [0.955, 0.955, 0.945, 1.0], "metallicFactor": 0.08, "roughnessFactor": 0.36}})
    m_teal  = b.add_material({"name": "ClinicalTealTubing", "pbrMetallicRoughness": {"baseColorFactor": [0.045, 0.42, 0.39, 1.0], "metallicFactor": 0.10, "roughnessFactor": 0.44}})
    m_dark  = b.add_material({"name": "SiliconeCharcoal", "pbrMetallicRoughness": {"baseColorFactor": [0.06, 0.08, 0.11, 1.0], "metallicFactor": 0.05, "roughnessFactor": 0.65}})
    m_icu   = b.add_material({"name": "ICUMonitorScreenMat", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_icu}, "metallicFactor": 0.05, "roughnessFactor": 0.14}, "emissiveTexture": {"index": tex_icu}, "emissiveFactor": [0.88, 0.88, 0.88]})
    m_kit   = b.add_material({"name": "KitBadgeMat", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_kit}, "metallicFactor": 0.06, "roughnessFactor": 0.35}})
    m_chart = b.add_material({"name": "ChartPaperMat", "pbrMetallicRoughness": {"baseColorTexture": {"index": tex_chrt}, "metallicFactor": 0.02, "roughnessFactor": 0.62}})
    m_pulse = b.add_material({"name": "VitalPulseEmissive", "pbrMetallicRoughness": {"baseColorFactor": [0.36, 0.92, 0.83, 1.0], "metallicFactor": 0.15, "roughnessFactor": 0.22}, "emissiveFactor": [0.22, 0.78, 0.68]})

    # Studio Clinical Tray Base + Gold Rim
    n_ped = b.add_node("ClinicalTrayBase", b.add_mesh("TrayBaseMesh", make_cyl(2.25, 2.38, 0.18, 56), m_ped), t=[0, -0.68, 0])
    n_rim = b.add_node("ClinicalTrayGoldRim", b.add_mesh("TrayRimMesh", make_torus(2.28, 0.032, 56, 12), m_gold), t=[0, -0.58, 0], r=qx(math.pi * 0.5))

    # ICU Multi-Parameter Vital-Signs Patient Monitor (left-rear)
    n_mon_foot = b.add_node("ICUMonitorFoot", b.add_mesh("ICUFootMesh", make_beveled_box(1.18, 0.12, 0.78, 0.028), m_ped), t=[-0.72, -0.54, -0.35], r=qy(0.26))
    n_mon_body = b.add_node("ICUMonitorHousing", b.add_mesh("ICUBodyMesh", make_beveled_box(1.48, 1.08, 0.52, 0.045), m_ivory), t=[0, 0.56, 0], r=qx(-0.08))
    n_mon_bezel = b.add_node("ICUMonitorBezel", b.add_mesh("ICUBezelMesh", make_beveled_box(1.32, 0.88, 0.05, 0.015), m_dark), t=[-0.04, 0.57, 0.25], r=qx(-0.08))
    n_mon_scr  = b.add_node("ICUMonitorDisplay", b.add_mesh("ICUScrMesh", make_uv_quad(1.22, 0.78), m_icu), t=[-0.04, 0.57, 0.28], r=qx(-0.08))
    n_mon_handle = b.add_node("ICUMonitorHandle", b.add_mesh("ICUHandleMesh", make_beveled_box(0.68, 0.09, 0.12, 0.024), m_steel), t=[0, 1.15, -0.02])
    n_mon_knob = b.add_node("ICUMonitorKnob", b.add_mesh("ICUKnobMesh", make_cyl(0.065, 0.065, 0.08, 28), m_steel), t=[0.66, 0.28, 0.26], r=qx(math.pi * 0.5))
    b.nodes[n_mon_foot]["children"] = [n_mon_body, n_mon_bezel, n_mon_scr, n_mon_handle, n_mon_knob]

    # Molded Clinical Medical Kit (right-rear)
    n_kit = b.add_node("MedicalKitCase", b.add_mesh("KitMesh", make_beveled_box(1.12, 0.76, 0.54, 0.042), m_ivory), t=[0.88, -0.22, -0.18], r=qy(-0.34))
    n_kit_face = b.add_node("MedicalKitLabel", b.add_mesh("KitBadgeMesh", make_uv_quad(0.66, 0.66), m_kit), t=[0, 0.01, 0.274])
    n_kit_hdl  = b.add_node("MedicalKitHandle", b.add_mesh("KitHdlMesh", make_beveled_box(0.38, 0.10, 0.12, 0.022), m_steel), t=[0, 0.41, 0])
    n_kit_l1   = b.add_node("MedicalKitLatchL", b.add_mesh("KitLatchMeshL", make_beveled_box(0.11, 0.14, 0.06, 0.012), m_gold), t=[-0.36, 0.26, 0.26])
    n_kit_l2   = b.add_node("MedicalKitLatchR", b.add_mesh("KitLatchMeshR", make_beveled_box(0.11, 0.14, 0.06, 0.012), m_gold), t=[0.36, 0.26, 0.26])
    b.nodes[n_kit]["children"] = [n_kit_face, n_kit_hdl, n_kit_l1, n_kit_l2]

    # Swept-Spline 3D Acoustic Stethoscope (resting across front of clinical tray)
    steth_hose_pts = [
        [-0.45, -0.54, 0.62],
        [-0.85, -0.52, 0.92],
        [-0.42, -0.53, 1.24],
        [0.25, -0.53, 1.18],
        [0.58, -0.52, 0.78],
        [0.28, -0.53, 0.42],
    ]
    n_hose = b.add_node("StethoscopeAcousticTube", b.add_mesh("StethTubeMesh", make_swept_curve(steth_hose_pts, 0.042, 16, 10), m_teal))
    binaural_L = [[-0.45, -0.54, 0.62], [-0.58, -0.44, 0.48], [-0.66, -0.34, 0.34]]
    binaural_R = [[-0.45, -0.54, 0.62], [-0.28, -0.44, 0.48], [-0.18, -0.34, 0.34]]
    n_binL = b.add_node("StethoscopeArmL", b.add_mesh("StethArmLMesh", make_swept_curve(binaural_L, 0.022, 12, 8), m_steel))
    n_binR = b.add_node("StethoscopeArmR", b.add_mesh("StethArmRMesh", make_swept_curve(binaural_R, 0.022, 12, 8), m_steel))
    n_tipL = b.add_node("StethoscopeTipL", b.add_mesh("StethTipLMesh", make_cyl(0.032, 0.025, 0.07, 16), m_dark), t=[-0.66, -0.34, 0.34], r=qx(0.8))
    n_tipR = b.add_node("StethoscopeTipR", b.add_mesh("StethTipRMesh", make_cyl(0.032, 0.025, 0.07, 16), m_dark), t=[-0.18, -0.34, 0.34], r=qx(0.8))

    # Turned Stainless + Gold Chestpiece Diaphragm
    n_chest_body = b.add_node("StethoscopeChestpiece", b.add_mesh("ChestBaseMesh", make_cyl(0.21, 0.23, 0.07, 36), m_steel), t=[0.28, -0.54, 0.42])
    n_chest_bell = b.add_node("StethoscopeBell", b.add_mesh("ChestBellMesh", make_cyl(0.11, 0.17, 0.08, 32), m_gold), t=[0.28, -0.48, 0.42])

    # Clinical Patient Assessment Clipboard (front-right)
    n_board = b.add_node("ClinicalClipboard", b.add_mesh("ClipBoardMesh", make_beveled_box(0.68, 0.03, 0.88, 0.01), m_ped), t=[1.12, -0.56, 0.56], r=qy(-0.22))
    n_sheet = b.add_node("PatientVitalsSheet", b.add_mesh("ChartSheetMesh", make_uv_top_plane(0.58, 0.76), m_chart), t=[0, 0.017, 0.02])
    n_clip  = b.add_node("ClipboardMetalClip", b.add_mesh("ClipMetalMesh", make_beveled_box(0.26, 0.04, 0.09, 0.01), m_steel), t=[0, 0.03, -0.38])
    b.nodes[n_board]["children"] = [n_sheet, n_clip]

    # Subtle animated accent hooks (VitalPulseCore + NursingHaloRing)
    n_core = b.add_node("VitalPulseCore", b.add_mesh("VitalCoreMesh", make_octahedron(0.16), m_pulse), t=[-0.72, 0.92, -0.35])
    n_halo = b.add_node("NursingHaloRing", b.add_mesh("NursingHaloMesh", make_torus(2.26, 0.016, 56, 10), m_gold), t=[0, 0.15, 0], r=qx(1.22))

    root = b.add_node("NursingClinicalStudio", children=[
        n_ped, n_rim, n_mon_foot, n_kit, n_hose, n_binL, n_binR, n_tipL, n_tipR,
        n_chest_body, n_chest_bell, n_board, n_core, n_halo
    ])
    b.export_glb(out_path, [root])


if __name__ == "__main__":
    base = r"c:\xampp\htdocs\ND.NAKUM.clg\assets\models"
    build_bca_workstation_glb(os.path.join(base, "bca-workstation.glb"))
    build_nursing_clinical_glb(os.path.join(base, "nursing-clinical.glb"))
