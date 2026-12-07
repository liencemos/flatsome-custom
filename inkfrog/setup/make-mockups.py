#!/usr/bin/env python3
"""Generate demo artwork, apparel mockups, artist avatars and banners for the Inkfrog demo."""

import json
import math
import sys
import urllib.request
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageFont

ROOT = Path(__file__).resolve().parents[1]
OUTPUT = Path(sys.argv[1]) if len(sys.argv) > 1 else ROOT / "build" / "images"
OUTPUT.mkdir(parents=True, exist_ok=True)
CATALOG = json.loads((ROOT / "setup" / "catalog.json").read_text())
FONT_CACHE = Path.home() / ".cache" / "inkfrog-fonts"
FONT_URLS = {
    "display": "https://github.com/google/fonts/raw/main/apache/luckiestguy/LuckiestGuy-Regular.ttf",
    "heavy": "https://github.com/google/fonts/raw/main/ofl/archivoblack/ArchivoBlack-Regular.ttf",
}
FALLBACK = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"
SIZE = 1000


def font_path(kind):
    FONT_CACHE.mkdir(parents=True, exist_ok=True)
    target = FONT_CACHE / Path(FONT_URLS[kind]).name
    if not target.exists():
        try:
            urllib.request.urlretrieve(FONT_URLS[kind], target)
        except OSError:
            return FALLBACK
    return str(target)


def font(kind, size):
    try:
        return ImageFont.truetype(font_path(kind), size)
    except OSError:
        return ImageFont.truetype(FALLBACK, size)


def hex_rgb(value):
    value = value.lstrip("#")
    return tuple(int(value[i:i + 2], 16) for i in (0, 2, 4))


def shade(rgb, factor):
    return tuple(max(0, min(255, int(c * factor))) for c in rgb)


def is_dark(rgb):
    return (0.299 * rgb[0] + 0.587 * rgb[1] + 0.114 * rgb[2]) < 110


# ---------------------------------------------------------------- icons
def eye(d, x, y, r, look=(0, 0)):
    d.ellipse((x - r, y - r, x + r, y + r), fill="white", outline="#1d1d1d", width=max(3, r // 6))
    p = r * 0.45
    d.ellipse((x - p + look[0], y - p + look[1], x + p + look[0], y + p + look[1]), fill="#1d1d1d")


def star(d, cx, cy, r, fill):
    pts = []
    for i in range(10):
        a = math.pi / 2 + i * math.pi / 5
        rr = r if i % 2 == 0 else r * 0.45
        pts.append((cx + rr * math.cos(a), cy - rr * math.sin(a)))
    d.polygon(pts, fill=fill)


def icon_frog(d, cx, cy, s, ink, extra):
    green, dark = "#5fbf6a", "#2f7f3b"
    d.ellipse((cx - 1.5 * s, cy - 0.6 * s, cx + 1.5 * s, cy + 1.3 * s), fill=green, outline="#1d1d1d", width=8)
    d.ellipse((cx - 0.9 * s, cy + 0.1 * s, cx + 0.9 * s, cy + 1.2 * s), fill="#bfe8a8")
    for sx in (-1, 1):
        d.ellipse((cx + sx * 0.75 * s - 0.5 * s, cy - 1.0 * s, cx + sx * 0.75 * s + 0.5 * s, cy), fill=green, outline="#1d1d1d", width=8)
        eye(d, cx + sx * 0.75 * s, cy - 0.5 * s, int(0.32 * s), (sx * 4, 6))
    d.arc((cx - 0.7 * s, cy - 0.2 * s, cx + 0.7 * s, cy + 0.45 * s), 20, 160, fill="#1d1d1d", width=8)
    for sx in (-1, 1):
        d.ellipse((cx + sx * 1.1 * s - 0.35 * s, cy + 1.05 * s, cx + sx * 1.1 * s + 0.35 * s, cy + 1.35 * s), fill=dark)
    if extra == "hat":
        d.polygon([(cx - 0.2 * s, cy - 2.6 * s), (cx - 1.15 * s, cy - 0.85 * s), (cx + 0.75 * s, cy - 0.85 * s)], fill="#6b4fbf", outline="#1d1d1d")
        d.ellipse((cx - 1.4 * s, cy - 1.05 * s, cx + 1.0 * s, cy - 0.7 * s), fill="#4b3592", outline="#1d1d1d", width=6)
        star(d, cx - 0.25 * s, cy - 1.7 * s, 0.18 * s, "#ffd54a")
        star(d, cx + 0.15 * s, cy - 1.2 * s, 0.1 * s, "#ffd54a")
        d.line((cx + 1.5 * s, cy + 0.5 * s, cx + 2.1 * s, cy - 0.4 * s), fill="#8a5a2b", width=14)
        star(d, cx + 2.15 * s, cy - 0.5 * s, 0.25 * s, "#ffd54a")
    if extra == "crown":
        y = cy - 0.95 * s
        d.polygon([(cx - 0.6 * s, y), (cx - 0.6 * s, y - 0.6 * s), (cx - 0.3 * s, y - 0.3 * s), (cx, y - 0.7 * s), (cx + 0.3 * s, y - 0.3 * s), (cx + 0.6 * s, y - 0.6 * s), (cx + 0.6 * s, y)], fill="#ffc83d", outline="#1d1d1d")
        d.ellipse((cx - 0.08 * s, y - 0.3 * s, cx + 0.08 * s, y - 0.14 * s), fill="#e2445c")


def icon_cat(d, cx, cy, s, ink, extra):
    fur = "#f39c4a" if extra != "black" else "#2b2b2b"
    line = "#1d1d1d" if extra != "black" else "#f2f2f2"
    for sx in (-1, 1):
        d.polygon([(cx + sx * 1.15 * s, cy - 1.45 * s), (cx + sx * 0.35 * s, cy - 0.75 * s), (cx + sx * 1.3 * s, cy - 0.2 * s)], fill=fur, outline=line)
    d.ellipse((cx - 1.4 * s, cy - 1.0 * s, cx + 1.4 * s, cy + 1.2 * s), fill=fur, outline=line, width=8)
    for sx in (-1, 1):
        d.ellipse((cx + sx * 0.55 * s - 0.28 * s, cy - 0.35 * s, cx + sx * 0.55 * s + 0.28 * s, cy + 0.05 * s), fill="#ffe45c", outline=line, width=5)
        d.rectangle((cx + sx * 0.55 * s - 0.05 * s, cy - 0.32 * s, cx + sx * 0.55 * s + 0.05 * s, cy + 0.02 * s), fill="#1d1d1d")
        if extra != "black":
            d.rectangle((cx + sx * 0.55 * s - 0.32 * s, cy - 0.38 * s, cx + sx * 0.55 * s + 0.32 * s, cy - 0.2 * s), fill=fur)
        for k in (-1, 1):
            d.line((cx + sx * 0.6 * s, cy + 0.45 * s + k * 0.1 * s, cx + sx * 1.7 * s, cy + 0.35 * s + k * 0.25 * s), fill=line, width=5)
    d.polygon([(cx - 0.15 * s, cy + 0.25 * s), (cx + 0.15 * s, cy + 0.25 * s), (cx, cy + 0.42 * s)], fill="#e86a8a")
    d.arc((cx - 0.3 * s, cy + 0.3 * s, cx, cy + 0.65 * s), 0, 180, fill=line, width=5)
    d.arc((cx, cy + 0.3 * s, cx + 0.3 * s, cy + 0.65 * s), 0, 180, fill=line, width=5)


def icon_ghost(d, cx, cy, s, ink, extra):
    for i, off in enumerate((-1.25, 0, 1.25) if extra == "crew" else (0,)):
        x = cx + off * s
        sc = s * (0.75 if extra == "crew" and off else 0.9)
        y = cy + (0.25 * s if off else 0)
        pts = [(x - sc, y + 1.2 * sc)]
        for k in range(7):
            pts.append((x - sc + k * sc / 3, y + (1.2 if k % 2 == 0 else 0.95) * sc))
        pts.append((x + sc, y))
        d.polygon(pts, fill="#f4f4f4", outline="#1d1d1d")
        d.pieslice((x - sc, y - sc, x + sc, y + sc), 180, 360, fill="#f4f4f4", outline="#1d1d1d", width=7)
        d.rectangle((x - sc + 4, y - 2, x + sc - 4, y + 0.95 * sc), fill="#f4f4f4")
        d.line((x - sc, y, x - sc, y + 1.2 * sc), fill="#1d1d1d", width=7)
        d.line((x + sc, y, x + sc, y + 1.2 * sc), fill="#1d1d1d", width=7)
        d.ellipse((x - 0.45 * sc, y - 0.35 * sc, x - 0.15 * sc, y + 0.05 * sc), fill="#1d1d1d")
        d.ellipse((x + 0.15 * sc, y - 0.35 * sc, x + 0.45 * sc, y + 0.05 * sc), fill="#1d1d1d")
        d.ellipse((x - 0.15 * sc, y + 0.2 * sc, x + 0.15 * sc, y + 0.55 * sc), fill="#1d1d1d")


def icon_mushroom(d, cx, cy, s, ink, extra):
    d.rounded_rectangle((cx - 0.6 * s, cy - 0.1 * s, cx + 0.6 * s, cy + 1.4 * s), radius=int(0.3 * s), fill="#f6e7c8", outline="#1d1d1d", width=8)
    d.pieslice((cx - 1.6 * s, cy - 1.5 * s, cx + 1.6 * s, cy + 0.6 * s), 180, 360, fill="#e2445c", outline="#1d1d1d", width=8)
    d.line((cx - 1.6 * s, cy - 0.45 * s, cx + 1.6 * s, cy - 0.45 * s), fill="#1d1d1d", width=8)
    for (dx, dy, r) in ((-0.9, -0.85, 0.22), (0, -1.15, 0.26), (0.85, -0.8, 0.2), (-0.35, -0.65, 0.12), (0.4, -0.6, 0.12)):
        d.ellipse((cx + (dx - r) * s, cy + (dy - r) * s, cx + (dx + r) * s, cy + (dy + r) * s), fill="white")
    d.ellipse((cx - 0.3 * s, cy + 0.3 * s, cx - 0.12 * s, cy + 0.5 * s), fill="#1d1d1d")
    d.ellipse((cx + 0.12 * s, cy + 0.3 * s, cx + 0.3 * s, cy + 0.5 * s), fill="#1d1d1d")
    d.arc((cx - 0.25 * s, cy + 0.4 * s, cx + 0.25 * s, cy + 0.8 * s), 20, 160, fill="#1d1d1d", width=6)


def icon_planet(d, cx, cy, s, ink, extra):
    d.ellipse((cx - 2.0 * s, cy - 0.5 * s, cx + 2.0 * s, cy + 0.5 * s), outline="#ffb84d", width=int(0.18 * s))
    d.ellipse((cx - 1.1 * s, cy - 1.1 * s, cx + 1.1 * s, cy + 1.1 * s), fill="#8f6be8", outline="#1d1d1d", width=8)
    d.arc((cx - 2.0 * s, cy - 0.5 * s, cx + 2.0 * s, cy + 0.5 * s), 0, 180, fill="#ffb84d", width=int(0.18 * s))
    for (dx, dy, r) in ((-0.4, -0.5, 0.18), (0.45, -0.2, 0.12), (-0.1, 0.55, 0.14)):
        d.ellipse((cx + (dx - r) * s, cy + (dy - r) * s, cx + (dx + r) * s, cy + (dy + r) * s), fill="#6d4cc4")
    for (dx, dy, r) in ((-2.0, -1.4, 0.15), (1.8, -1.2, 0.2), (1.5, 1.3, 0.12), (-1.7, 1.2, 0.1)):
        star(d, cx + dx * s, cy + dy * s, r * s, "#ffd54a")


def icon_cactus(d, cx, cy, s, ink, extra):
    green = "#4caf6e"
    d.rounded_rectangle((cx - 0.45 * s, cy - 1.6 * s, cx + 0.45 * s, cy + 0.9 * s), radius=int(0.45 * s), fill=green, outline="#1d1d1d", width=8)
    d.rounded_rectangle((cx - 1.2 * s, cy - 0.9 * s, cx - 0.75 * s, cy + 0.1 * s), radius=int(0.22 * s), fill=green, outline="#1d1d1d", width=7)
    d.rectangle((cx - 1.2 * s + 4, cy - 0.1 * s, cx - 0.4 * s, cy + 0.25 * s), fill=green)
    d.rounded_rectangle((cx + 0.75 * s, cy - 1.2 * s, cx + 1.2 * s, cy - 0.2 * s), radius=int(0.22 * s), fill=green, outline="#1d1d1d", width=7)
    d.rectangle((cx + 0.4 * s, cy - 0.4 * s, cx + 1.2 * s - 4, cy - 0.05 * s), fill=green)
    d.polygon([(cx - 0.9 * s, cy + 0.8 * s), (cx + 0.9 * s, cy + 0.8 * s), (cx + 0.7 * s, cy + 1.6 * s), (cx - 0.7 * s, cy + 1.6 * s)], fill="#d9774a", outline="#1d1d1d")
    d.rectangle((cx - 1.0 * s, cy + 0.7 * s, cx + 1.0 * s, cy + 0.95 * s), fill="#c4603a", outline="#1d1d1d", width=6)
    d.ellipse((cx - 0.25 * s, cy - 0.9 * s, cx - 0.08 * s, cy - 0.7 * s), fill="#1d1d1d")
    d.ellipse((cx + 0.08 * s, cy - 0.9 * s, cx + 0.25 * s, cy - 0.7 * s), fill="#1d1d1d")
    d.arc((cx - 0.2 * s, cy - 0.8 * s, cx + 0.2 * s, cy - 0.45 * s), 20, 160, fill="#1d1d1d", width=6)
    d.ellipse((cx - 0.2 * s, cy - 1.95 * s, cx + 0.2 * s, cy - 1.55 * s), fill="#ff7fa8")


def icon_coffee(d, cx, cy, s, ink, extra):
    d.rounded_rectangle((cx - 1.0 * s, cy - 0.6 * s, cx + 0.9 * s, cy + 1.3 * s), radius=int(0.3 * s), fill="#f7f1e6", outline="#1d1d1d", width=8)
    d.arc((cx + 0.5 * s, cy - 0.2 * s, cx + 1.5 * s, cy + 0.8 * s), 270, 90, fill="#1d1d1d", width=int(0.16 * s))
    d.rectangle((cx - 1.0 * s + 8, cy - 0.6 * s + 8, cx + 0.9 * s - 8, cy - 0.35 * s), fill="#7a4b2a")
    for k in (-0.5, 0, 0.5):
        x = cx + k * s
        d.arc((x - 0.2 * s, cy - 1.6 * s, x + 0.2 * s, cy - 1.1 * s), 90, 270, fill=ink, width=7)
        d.arc((x - 0.2 * s, cy - 1.15 * s, x + 0.2 * s, cy - 0.7 * s), 270, 90, fill=ink, width=7)
    d.ellipse((cx - 0.45 * s, cy + 0.2 * s, cx - 0.25 * s, cy + 0.4 * s), fill="#1d1d1d")
    d.ellipse((cx + 0.15 * s, cy + 0.2 * s, cx + 0.35 * s, cy + 0.4 * s), fill="#1d1d1d")
    d.arc((cx - 0.3 * s, cy + 0.3 * s, cx + 0.2 * s, cy + 0.75 * s), 20, 160, fill="#1d1d1d", width=6)
    d.ellipse((cx - 0.7 * s, cy + 0.45 * s, cx - 0.45 * s, cy + 0.6 * s), fill="#ffb0c0")
    d.ellipse((cx + 0.35 * s, cy + 0.45 * s, cx + 0.6 * s, cy + 0.6 * s), fill="#ffb0c0")


def icon_pizza(d, cx, cy, s, ink, extra):
    d.polygon([(cx - 1.4 * s, cy - 1.0 * s), (cx + 1.4 * s, cy - 1.0 * s), (cx, cy + 1.6 * s)], fill="#ffd166", outline="#1d1d1d")
    d.rounded_rectangle((cx - 1.55 * s, cy - 1.35 * s, cx + 1.55 * s, cy - 0.85 * s), radius=int(0.25 * s), fill="#d9984a", outline="#1d1d1d", width=8)
    for (dx, dy) in ((-0.6, -0.4), (0.5, -0.3), (0, 0.4), (-0.15, -0.6)):
        r = 0.22
        d.ellipse((cx + (dx - r) * s, cy + (dy - r) * s, cx + (dx + r) * s, cy + (dy + r) * s), fill="#e2445c", outline="#1d1d1d", width=4)
    x, y = cx + 0.1 * s, cy - 0.05 * s
    d.polygon([(x - 0.35 * s, y + 0.75 * s), (x + 0.35 * s, y + 0.75 * s), (x, y + 1.1 * s)], fill="#ff5c8a")
    d.pieslice((x - 0.36 * s, y + 0.5 * s, x + 0.02 * s, y + 0.9 * s), 180, 360, fill="#ff5c8a")
    d.pieslice((x - 0.02 * s, y + 0.5 * s, x + 0.36 * s, y + 0.9 * s), 180, 360, fill="#ff5c8a")


def icon_sun(d, cx, cy, s, ink, extra):
    for i in range(12):
        a = i * math.pi / 6
        d.line((cx + math.cos(a) * 1.25 * s, cy + math.sin(a) * 1.25 * s, cx + math.cos(a) * 1.8 * s, cy + math.sin(a) * 1.8 * s), fill="#ff9f1c", width=int(0.16 * s))
    d.ellipse((cx - 1.1 * s, cy - 1.1 * s, cx + 1.1 * s, cy + 1.1 * s), fill="#ffd23f", outline="#1d1d1d", width=8)
    d.rounded_rectangle((cx - 0.95 * s, cy - 0.35 * s, cx - 0.1 * s, cy + 0.15 * s), radius=int(0.15 * s), fill="#1d1d1d")
    d.rounded_rectangle((cx + 0.1 * s, cy - 0.35 * s, cx + 0.95 * s, cy + 0.15 * s), radius=int(0.15 * s), fill="#1d1d1d")
    d.line((cx - 0.1 * s, cy - 0.25 * s, cx + 0.1 * s, cy - 0.25 * s), fill="#1d1d1d", width=8)
    d.arc((cx - 0.5 * s, cy + 0.0 * s, cx + 0.5 * s, cy + 0.75 * s), 20, 160, fill="#1d1d1d", width=8)


def icon_alien(d, cx, cy, s, ink, extra):
    d.line((cx - 0.5 * s, cy - 1.2 * s, cx - 0.8 * s, cy - 1.9 * s), fill="#1d1d1d", width=8)
    d.line((cx + 0.5 * s, cy - 1.2 * s, cx + 0.8 * s, cy - 1.9 * s), fill="#1d1d1d", width=8)
    d.ellipse((cx - 0.95 * s, cy - 2.1 * s, cx - 0.65 * s, cy - 1.8 * s), fill="#ff5c8a")
    d.ellipse((cx + 0.65 * s, cy - 2.1 * s, cx + 0.95 * s, cy - 1.8 * s), fill="#ff5c8a")
    d.ellipse((cx - 1.3 * s, cy - 1.4 * s, cx + 1.3 * s, cy + 1.5 * s), fill="#8be36f", outline="#1d1d1d", width=8)
    for sx in (-1, 1):
        d.chord((cx + sx * 0.55 * s - 0.45 * s, cy - 0.5 * s, cx + sx * 0.55 * s + 0.45 * s, cy + 0.45 * s), 0, 360, fill="#1d1d1d")
        d.ellipse((cx + sx * 0.55 * s - 0.2 * s, cy - 0.3 * s, cx + sx * 0.55 * s - 0.02 * s, cy - 0.1 * s), fill="white")
    d.arc((cx - 0.3 * s, cy + 0.6 * s, cx + 0.3 * s, cy + 1.0 * s), 20, 160, fill="#1d1d1d", width=6)


ICONS = {
    "frog": icon_frog, "cat": icon_cat, "ghost": icon_ghost, "mushroom": icon_mushroom, "planet": icon_planet,
    "cactus": icon_cactus, "coffee": icon_coffee, "pizza": icon_pizza, "sun": icon_sun, "alien": icon_alien,
}


# ---------------------------------------------------------------- artwork
def text_block(d, lines, cy, ink, kind, size, width):
    y = cy
    for line in lines:
        f = font(kind, size)
        while d.textlength(line, font=f) > width and size > 20:
            size -= 4
            f = font(kind, size)
        w = d.textlength(line, font=f)
        d.text(((800 - w) / 2, y), line, font=f, fill=ink)
        y += int(size * 1.08)
    return y


def artwork(design, ink):
    art = Image.new("RGBA", (800, 800), (0, 0, 0, 0))
    d = ImageDraw.Draw(art)
    top, bottom = design.get("top", []), design.get("bottom", [])
    y = 20
    if top:
        y = text_block(d, top, 20, ink, "display", 92, 720)
    icon_cy = y + 260 if top else 330
    ICONS[design["icon"]](d, 400, icon_cy, 105, ink, design.get("extra", ""))
    if bottom:
        text_block(d, bottom, icon_cy + 210, ink, "display", 96, 720)
    return art


def tee_shape(kind):
    if kind == "long-sleeve":
        return [(420, 140), (290, 170), (190, 300), (110, 820), (205, 835), (290, 420), (300, 920), (700, 920), (710, 420), (795, 835), (890, 820), (810, 300), (710, 170), (580, 140), (500, 190)]
    if kind == "hoodie":
        return [(400, 170), (270, 205), (170, 340), (110, 820), (205, 835), (285, 450), (285, 930), (715, 930), (715, 450), (795, 835), (890, 820), (830, 340), (730, 205), (600, 170), (500, 230)]
    return [(420, 140), (295, 170), (130, 330), (215, 430), (300, 375), (300, 920), (700, 920), (700, 375), (785, 430), (870, 330), (705, 170), (580, 140), (500, 195)]


def mockup(design, color_hex, kind, art_cache):
    rgb = hex_rgb(color_hex)
    bg = Image.new("RGB", (SIZE, SIZE), (243, 243, 241))
    shadow = Image.new("L", (SIZE, SIZE), 0)
    shape = tee_shape(kind)
    ImageDraw.Draw(shadow).polygon([(x + 14, y + 22) for x, y in shape], fill=90)
    bg.paste((200, 200, 198), mask=shadow.filter(ImageFilter.GaussianBlur(22)))
    shirt = Image.new("RGB", (SIZE, SIZE), rgb)
    mask = Image.new("L", (SIZE, SIZE), 0)
    md = ImageDraw.Draw(mask)
    md.polygon(shape, fill=255)
    if kind == "hoodie":
        md.ellipse((365, 70, 635, 290), fill=255)
    shirt_d = ImageDraw.Draw(shirt)
    for x in range(SIZE):
        f = 0.9 + 0.1 * math.sin(math.pi * x / SIZE)
        shirt_d.line((x, 0, x, SIZE), fill=shade(rgb, f))
    bg.paste(shirt, mask=mask)
    d = ImageDraw.Draw(bg)
    line = shade(rgb, 0.8)
    if kind == "hoodie":
        d.ellipse((365, 70, 635, 290), outline=line, width=5)
        d.ellipse((405, 115, 595, 280), fill=shade(rgb, 0.72))
        d.line((470, 280, 462, 420), fill=shade(rgb, 0.6), width=7)
        d.line((530, 280, 538, 420), fill=shade(rgb, 0.6), width=7)
        d.polygon([(370, 690), (630, 690), (680, 860), (320, 860)], outline=line, width=5)
    else:
        d.arc((420, 105, 580, 200), 0, 180, fill=shade(rgb, 0.7), width=12)
    d.line((300, 375 if kind == "tee" else 420, 300, 920), fill=line, width=3)
    d.line((700, 375 if kind == "tee" else 420, 700, 920), fill=line, width=3)
    ink = "#f5f5f5" if is_dark(rgb) else "#1d1d1d"
    if ink not in art_cache:
        art_cache[ink] = artwork(design, ink)
    art = art_cache[ink].resize((400, 400), Image.LANCZOS)
    top = 300 if kind == "hoodie" else 235
    bg.paste(art, (300, top), art)
    return bg


def avatar(artist):
    img = Image.new("RGB", (400, 400), hex_rgb(artist["color"]))
    d = ImageDraw.Draw(img)
    ICONS[artist["icon"]](d, 200, 215, 62, "#1d1d1d", "")
    return img


def logo():
    img = Image.new("RGBA", (520, 120), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.ellipse((4, 8, 108, 112), fill=hex_rgb("#86c66a") + (255,))
    ICONS["frog"](d, 56, 66, 22, "#1d1d1d", "")
    d.text((126, 60), "inkfrog", font=font("display", 76), fill=(20, 20, 20, 255), anchor="lm")
    return img


def banner(designs, colors):
    img = Image.new("RGB", (1600, 640), (24, 126, 230))
    d = ImageDraw.Draw(img)
    for i in range(0, 1600, 80):
        d.line((i, 0, i - 400, 640), fill=(38, 140, 240), width=26)
    picks = [(designs[0], "Yellow Haze"), (designs[3], "Pink"), (designs[1], "Light Blue")]
    for idx, (design, color) in enumerate(picks):
        tee = mockup(design, colors[color], "tee", {}).resize((420, 420), Image.LANCZOS)
        m = Image.new("L", tee.size, 0)
        ImageDraw.Draw(m).rounded_rectangle((0, 0, 420, 420), radius=40, fill=255)
        img.paste(tee, (760 + idx * 270 - (60 if idx == 1 else 0), 110 + (0 if idx == 1 else 60)), m)
    return img


def main():
    colors = CATALOG["colors"]
    for design in CATALOG["designs"]:
        art_cache = {}
        for name in design["colors"]:
            mockup(design, colors[name], design["type"], art_cache).save(OUTPUT / f"{design['slug']}-{slug(name)}.jpg", quality=86)
        sheet = Image.new("RGB", (1000, 1000), (255, 255, 255))
        art = artwork(design, "#1d1d1d").resize((860, 860), Image.LANCZOS)
        sheet.paste(art, (70, 70), art)
        sheet.save(OUTPUT / f"{design['slug']}-art.jpg", quality=88)
    for artist in CATALOG["artists"]:
        avatar(artist).save(OUTPUT / f"artist-{artist['slug']}.jpg", quality=88)
    logo().save(OUTPUT / "logo.png")
    banner(CATALOG["designs"], colors).save(OUTPUT / "hero.jpg", quality=88)
    print(f"Generated images in {OUTPUT}")


def slug(name):
    return name.lower().replace(" ", "-")


if __name__ == "__main__":
    main()
