#!/usr/bin/env python3
"""Render Comfa wall-art mockups from the original print masks (Pillow)."""

import json
from pathlib import Path

from PIL import Image, ImageColor, ImageDraw, ImageFilter, ImageOps

ROOT = Path(__file__).resolve().parent
CATALOG = json.loads((ROOT / "catalog.json").read_text())["wall_art"]
OUT = ROOT.parent / "demo-images"
SIZE = (900, 1200)


def mockup(design, medium, frame):
    paper = ImageColor.getrgb(design["paper"])
    ink = ImageColor.getrgb(design["ink"])
    art = Image.open(ROOT / "art-src" / "print" / (design["art"] + ".webp")).convert("L")
    art = art.crop(art.getbbox())
    art = ImageOps.contain(art, (448, 480), Image.Resampling.LANCZOS)

    scene = Image.linear_gradient("L").resize(SIZE)
    scene = ImageOps.colorize(scene, "#f4f0e8", "#d8d2c7")
    x, y, w, h = 150, 200, 600, 800
    shadow = Image.new("L", SIZE)
    ImageDraw.Draw(shadow).rectangle((x + 9, y + 13, x + w + 13, y + h + 20), fill=94)
    scene.paste("#302b25", (0, 0), shadow.filter(ImageFilter.GaussianBlur(19)))
    draw = ImageDraw.Draw(scene)
    if medium == "framed-print":
        frame_color = CATALOG["frames"][frame][1]
        frame_rgb = ImageColor.getrgb(frame_color)
        dark = tuple(round(v * 0.72) for v in frame_rgb)
        light = tuple(round(v + (255 - v) * 0.2) for v in frame_rgb)
        draw.rectangle((x, y, x + w - 1, y + h - 1), fill=frame_color, outline=dark, width=3)
        draw.line((x + 4, y + h - 5, x + 4, y + 4, x + w - 5, y + 4), fill=light, width=3)
        draw.rectangle((x + 26, y + 26, x + w - 27, y + h - 27), fill=dark)
        draw.rectangle((x + 30, y + 30, x + w - 31, y + h - 31), fill="#f7f5ef")
        inset = 54
    elif medium == "canvas":
        draw.polygon(((x + w - 10, y), (x + w + 5, y + 10), (x + w + 5, y + h + 9), (x + w - 10, y + h)), fill=tuple(round(v * 0.82) for v in paper))
        inset = 0
    else:
        inset = 0
    draw.rectangle((x + inset, y + inset, x + w - 1 - inset, y + h - 1 - inset), fill=paper)
    if medium == "canvas":
        grain = tuple(round(v * 0.98) for v in paper)
        for line in range(y + 2, y + h, 4):
            draw.line((x + 1, line, x + w - 2, line), fill=grain)
    scene.paste(ink, (x + (w - art.width) // 2, y + (h - art.height) // 2), art)
    return scene


for design in CATALOG["designs"]:
    for medium, spec in CATALOG["formats"].items():
        for frame in spec["frames"]:
            mockup(design, medium, frame).save(OUT / f'{design["slug"]}-{medium}-{frame}.webp', quality=90)
