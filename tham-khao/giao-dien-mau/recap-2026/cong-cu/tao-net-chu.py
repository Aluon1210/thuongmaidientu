"""Tach loi cam on thanh net but: moi chu co duong vien va duong but chay o giua, de js/thu-phap.js viet dan ra.

Chay lai khi doi loi cam on:
  pip install fonttools scikit-image numpy pillow uharfbuzz
  python tao-net-chu.py WaterBrush.ttf ../js/net-chu.js
Phong Water Brush: Google Fonts, giay phep SIL OFL 1.1.
"""
import json, math, sys
import numpy as np
import uharfbuzz as hb
from fontTools.ttLib import TTFont
from PIL import Image, ImageDraw
from fontTools.pens.recordingPen import DecomposingRecordingPen
from scipy.ndimage import distance_transform_edt, gaussian_filter, label
from skimage.measure import approximate_polygon
from skimage.morphology import remove_small_holes, skeletonize

# Moi doan: [he so co chu, loi]. Dong duoc ngat tu dong theo be rong man hinh; dau ~ giu hai tu tren cung mot dong.
LOI = [[1.85, "Cảm ơn bạn"], [1, "đã đồng hành cùng~Cherry suốt năm~2026."], [1, "Chúc bạn năm~mới an~khang, vạn~sự như~ý!"]]
TI, LE = 0.4, 60  # diem anh tren mot don vi phong, va le quanh chu


def duong_phang(gs, ten, buoc=6):
    """Duong vien da lam phang thanh cac da giac (toa do phong, y huong len)."""
    p = DecomposingRecordingPen(gs); gs[ten].draw(p); kq, d = [], []
    for lenh, a in p.value:
        if lenh == "moveTo": d = [a[0]]
        elif lenh == "lineTo": d.append(a[0])
        elif lenh == "qCurveTo":
            p0, ds = d[-1], list(a)
            for i in range(len(ds) - 1):
                c = ds[i]; e = ds[i + 1] if i == len(ds) - 2 else ((c[0] + ds[i + 1][0]) / 2, (c[1] + ds[i + 1][1]) / 2)
                d += [((1 - t) ** 2 * p0[0] + 2 * t * (1 - t) * c[0] + t * t * e[0], (1 - t) ** 2 * p0[1] + 2 * t * (1 - t) * c[1] + t * t * e[1]) for t in (k / buoc for k in range(1, buoc + 1))]; p0 = e
        elif lenh == "curveTo":
            p0, (c1, c2, e) = d[-1], a
            d += [tuple((1 - t) ** 3 * p0[j] + 3 * t * (1 - t) ** 2 * c1[j] + 3 * t * t * (1 - t) * c2[j] + t ** 3 * e[j] for j in (0, 1)) for t in (k / buoc for k in range(1, buoc + 1))]
        elif lenh in ("closePath", "endPath") and d: kq.append(d); d = []
    return kq


def to_anh(ds):
    """To theo luat khac khong: cong don chieu quay cua tung vong."""
    xs = [x for d in ds for x, _ in d]; ys = [y for d in ds for _, y in d]
    x0, y1 = min(xs) - LE, max(ys) + LE; w, h = int((max(xs) + LE - x0) * TI) + 2, int((y1 - min(ys) + LE) * TI) + 2
    tong = np.zeros((h, w), int)
    for d in ds:
        im = Image.new("1", (w, h)); ImageDraw.Draw(im).polygon([((x - x0) * TI, (y1 - y) * TI) for x, y in d], fill=1)
        chieu = sum(d[i - 1][0] * d[i][1] - d[i][0] * d[i - 1][1] for i in range(len(d)))
        tong += np.array(im).astype(int) * (1 if chieu > 0 else -1)
    return tong != 0, x0, y1


def lang_gieng(p, tap):
    y, x = p; return [(y + a, x + b) for a, b in ((-1, 0), (1, 0), (0, -1), (0, 1), (-1, -1), (-1, 1), (1, -1), (1, 1)) if (y + a, x + b) in tap]


def canh_xuong(tap):
    """Xuong thanh do thi: nut la dau mut hoac nga re, canh la chuoi diem noi hai nut."""
    bac = {p: len(lang_gieng(p, tap)) for p in tap}; nut = {p for p, b in bac.items() if b != 2}; canh, da = [], set()
    if not nut and tap: nut = {min(tap, key=lambda p: (p[0], p[1]))}
    for n in nut:
        for q in lang_gieng(n, tap):
            if (n, q) in da: continue
            d, truoc = [n, q], n; da.add((n, q))
            while d[-1] not in nut:
                tiep = [r for r in lang_gieng(d[-1], tap) if r != truoc and r not in d[-3:]]
                if not tiep: break
                truoc = d[-1]; d.append(tiep[0])
            da.add((d[-1], d[-2])); canh.append(d)
    return canh, nut, bac


def tia_gai(tap, dt):
    """Bo cac nhanh cut ngan hon be day net: do la rang cua cua vien, khong phai net but."""
    for _ in range(6):
        canh, nut, bac = canh_xuong(tap); bo = [d for d in canh if (bac.get(d[0], 0) == 1) != (bac.get(d[-1], 0) == 1) and len(d) < 1.35 * max(dt[d[0]], dt[d[-1]])]
        if not bo: break
        d = min(bo, key=len); goc = d if bac[d[0]] == 1 else d[::-1]
        tap = tap - set(goc[:-1]); anh = np.zeros(dt.shape, bool); anh[tuple(zip(*tap))] = True; tap = set(zip(*map(lambda v: v.tolist(), np.nonzero(skeletonize(anh)))))
    return tap


def huong(d, n=9):
    a, b = d[0], d[min(n, len(d) - 1)]; return math.atan2(b[0] - a[0], b[1] - a[1])


def xep_net(tap, dt):
    """Di het cac canh nhu tay viet: bat dau phia tren ben trai, den nga re thi di thang nhat, nhac but thi sang cho gan nhat."""
    canh, nut, bac = canh_xuong(tap); con = [d for d in canh if len(d) > 1]; net = []
    khac = lambda a, b: abs((a - b + math.pi) % (2 * math.pi) - math.pi)
    lui = lambda d: 0.5 * max(0, d[0][0] - d[-1][0]) + 0.3 * max(0, d[0][1] - d[-1][1])
    while con:
        ung = [(d if k == 0 else d[::-1]) for d in con for k in (0, 1)]
        if net: d = min(ung, key=lambda d: math.dist(d[0], net[-1][-1]) + lui(d))
        else: d = min(ung, key=lambda d: d[0][0] + 0.6 * d[0][1] + (0 if bac.get(d[0], 0) == 1 else 12) + 10 * (1 - math.cos(huong(d))))
        con = [c for c in con if c is not d and c != d and c[::-1] != d]; duong = list(d)
        while True:
            t = duong[-1]; vao = huong(duong[::-1]) + math.pi; keo = [(c if math.dist(c[0], t) <= 1.5 else c[::-1]) for c in con if min(math.dist(c[0], t), math.dist(c[-1], t)) <= 1.5]
            keo = [c for c in keo if khac(huong(c), vao) < 1.9]
            if not keo: break
            c = min(keo, key=lambda c: khac(huong(c), vao)); con = [e for e in con if e != c and e[::-1] != c]; duong += c[1:]
        net.append(duong)
    return net


def net_but(ds):
    anh, x0, y1 = to_anh(ds); dt = distance_transform_edt(anh); mem = gaussian_filter(remove_small_holes(anh, max_size=260).astype(float), 3.2) > 0.5; nhan, n = label(mem, np.ones((3, 3))); kq = []
    khoi = sorted(range(1, n + 1), key=lambda i: -(nhan == i).sum())
    for i in khoi:
        if (nhan == i).sum() < 40: continue
        x = skeletonize(nhan == i); tap = set(zip(*map(lambda v: v.tolist(), np.nonzero(x))))
        tap = tia_gai(tap, dt); nets = xep_net(tap, dt) if len(tap) > 3 else [[p, p] for p in list(tap)[:1]]
        for d in nets:
            q = np.array(d, float); r = np.array([dt[p] for p in d])
            if len(q) > 8:
                k = np.ones(7) / 7; dem = lambda v: np.convolve(np.pad(v, 3, mode="edge"), k, "valid"); q = np.stack([dem(q[:, 0]), dem(q[:, 1])], 1); r = dem(r)
            b = max(1, round(len(q) / max(2, round(len(q) / 6)))); chon = sorted({*range(0, len(q), b), len(q) - 1})
            kq.append([[round(q[j, 1] / TI + x0), round(-(y1 - q[j, 0] / TI)), max(4, round(r[j] / TI))] for j in chon])
    return kq


def duong_vien(ds, sai=2.0):
    """Rut gon vien trong sai so 2 don vi (duoi 1/3 diem anh o co chu lon nhat), ghi toa do tuong doi cho nhe."""
    kq = ""
    for d in ds:
        q = [(round(x), round(-y)) for x, y in approximate_polygon(np.array([*d, d[0]], float), sai)[:-1]]
        if len(q) < 3: continue
        kq += f"M{q[0][0]} {q[0][1]}l" + " ".join(f"{b[0] - a[0]} {b[1] - a[1]}" for a, b in zip(q, q[1:])).replace(" -", "-") + "z"
    return kq


def main(phong, ra):
    f = TTFont(phong); gs = f.getGlyphSet(); mat = hb.Face(hb.Blob.from_file_path(phong)); font = hb.Font(mat); thu_tu = f.getGlyphOrder(); chu, doan = {}, []
    for he_so, loi in LOI:
        tu = []
        for t in (v.replace("~", " ") for v in loi.split()):
            b = hb.Buffer(); b.add_str(t); b.guess_segment_properties(); hb.shape(font, b, {"liga": False, "kern": True}); x, ds = 0, []
            for i, v in zip(b.glyph_infos, b.glyph_positions):
                ten = thu_tu[i.codepoint]; ma = str(i.codepoint); ds.append([ma, x + v.x_offset]); x += v.x_advance
                if ma not in chu:
                    vong = duong_phang(gs, ten); chu[ma] = {"d": duong_vien(vong), "net": net_but(vong) if vong else []}
            tu.append({"t": t, "chu": ds, "rong": x})
        doan.append({"co": he_so, "loi": loi.replace("~", " "), "tu": tu})
    cach = f["hmtx"][f.getBestCmap()[32]][0]
    with open(ra, "w", encoding="utf-8") as g:
        g.write("// Tep sinh tu cong-cu/tao-net-chu.py, dung sua tay. Phong Water Brush (SIL OFL 1.1).\nexport default " + json.dumps({"em": f["head"].unitsPerEm, "cach": cach, "doan": doan, "chu": chu}, ensure_ascii=False, separators=(",", ":")) + ";\n")
    print(len(chu), "chu,", sum(len(c["net"]) for c in chu.values()), "net")


main(*sys.argv[1:3])
