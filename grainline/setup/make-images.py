"""Build the original Grainline mockups (requires Pillow)."""
import json
import math
import random
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "demo-images"
CATALOG = json.loads((ROOT / "setup/catalog.json").read_text())
PALETTES = [
    ("#FF8C4D", "#FBD279", "#748963"), ("#FFD86E", "#FA684B", "#BA9ACA"),
    ("#F17955", "#FFF0AF", "#729889"), ("#FFA25B", "#76ABAC", "#FADA9B"),
    ("#E097CA", "#FFD366", "#78CCC8"),
]
BACKGROUNDS = ["#E9A866", "#A8AB87", "#EDC58F", "#C3ACCA", "#EBC0A1"]


def artwork(draw, x, y, w, h, index):
    a, b, c = PALETTES[index % len(PALETTES)]
    X = lambda f: int(x + w * f)
    Y = lambda f: int(y + h * f)
    draw.rounded_rectangle((x, y, x + w, y + h), radius=max(3, w // 15), fill="#231F2C")
    if index % 3 == 1:
        for j in range(4):
            d = j * .07
            draw.arc((X(.12+d), Y(.13+d), X(.88-d), Y(.85-d)), 190, 470, fill=(a,b,c,b)[j], width=max(3,w//22))
        draw.ellipse((X(.42),Y(.33),X(.59),Y(.51)), fill=a)
    else:
        draw.ellipse((X(.55),Y(.14),X(.84),Y(.43)), fill=b)
        draw.polygon([(X(.04),Y(.72)),(X(.33),Y(.32)),(X(.54),Y(.64)),(X(.72),Y(.44)),(X(.96),Y(.75)),(X(.96),Y(.87)),(X(.04),Y(.87))], fill=c)
        for j in range(4):
            pts = [(X(i/60),Y(.70+j*.05+math.sin(i/9+j*.4)*.045)) for i in range(4,57)]
            draw.line(pts, fill=a if j % 2 else b, width=max(2,w//35))


def mockup(kind, color, index, style):
    if color == "artwork":
        color = "#E9D7B5"
    else:
        color = CATALOG["colors"][color][1]
    image = Image.new("RGB", (640, 680), BACKGROUNDS[index % len(BACKGROUNDS)])
    d = ImageDraw.Draw(image)
    d.ellipse((105, 502, 535, 586), fill="#8D6C60")
    if kind in {"tee", "hoodie", "long", "tank"}:
        if kind == "hoodie":
            d.rounded_rectangle((254, 72, 386, 240), radius=65, fill=color, outline="#463838", width=4)
        if kind == "tank":
            coords = [(226,154),(274,139),(286,205),(354,205),(366,139),(414,154),(405,276),(428,511),(212,511),(235,276)]
        else:
            hem = 480 if kind in {"long","hoodie"} else 319
            coords = [(230,138),(274,126),(294,155),(346,155),(366,126),(410,138),(502,223),(500 if hem==480 else 451,hem),(414,hem-21),(427,514),(214,514),(226,hem-21),(140 if hem==480 else 189,hem),(138,223)]
        d.polygon(coords, fill=color, outline="#493D42", width=3)
        d.arc((270,109,370,188),0,180,fill="#493D42",width=5)
        artwork(d, 259, 228, 122, 125, index)
        if kind == "hoodie":
            d.line([(252,461),(267,430),(373,430),(389,461)],fill="#726071",width=3)
    elif kind in {"cap", "beanie"}:
        d.rounded_rectangle((169,198,468,465),radius=113,fill=color,outline="#53434B",width=4)
        d.rounded_rectangle((152,390,480 if kind=="beanie" else 540,468),radius=28,fill=color,outline="#53434B",width=4)
        artwork(d, 275, 267, 86, 82, index)
    elif kind == "tote":
        d.rounded_rectangle((226,125,418,328),radius=70,outline=color,width=28)
        d.rounded_rectangle((164,246,476,536),radius=22,fill=color,outline="#8D6C60",width=3)
        artwork(d, 244, 309, 152, 154, index)
    elif kind == "frame":
        framed = style == "framed-full-bleed"
        d.rectangle((136,113,504,541),fill=color if framed else "#FFEFDB",outline="#775A51",width=3)
        artwork(d, 153 if framed else 171, 130 if framed else 148, 334 if framed else 298, 394 if framed else 358, index)
    elif kind == "sticker":
        d.rounded_rectangle((169,174,471,485),radius=78,fill=color)
        artwork(d, 192, 197, 256, 265, index)
    else:
        d.rounded_rectangle((137,155,503,527),radius=65 if kind=="pillow" else 20,fill=color,outline="#9E7B65",width=4)
        artwork(d, 157, 175, 326, 332, index)
    return image


def save(img, name):
    img.save(OUT / (name + ".webp"), quality=83, method=5)


def composition(name, label, color, index, size=(1080,640)):
    width, height = size
    img = Image.new("RGB", size, color)
    d = ImageDraw.Draw(img)
    rnd = random.Random(index)
    for _ in range(int(width * height / 38)):
        x, y = rnd.randrange(width), rnd.randrange(height)
        d.point((x, y), fill=tuple(min(255, c + 14) for c in img.getpixel((x,y))))
    artwork(d, int(width*.38), int(height*.075), int(width*.51), int(height*.85), index)
    font = ImageFont.truetype("DejaVuSans-Bold.ttf", max(15, width//20))
    small = ImageFont.truetype("DejaVuSansMono.ttf", max(11, width//71))
    for j, word in enumerate(label.split("|")):
        d.text((int(width*.055),int(height*.34+j*height*.1)),word,font=font,fill="#201100")
    d.text((int(width*.058),int(height*.75)),"ORIGINAL / STUDIO",font=small,fill="#201100")
    save(img, name)


def studio_art(name, background, index):
    width, height = 960, 540
    img = Image.new("RGB", (width, height), background)
    d = ImageDraw.Draw(img)
    a, b, c = PALETTES[index % len(PALETTES)]
    if index == 0:
        artwork(d, 245, 44, 470, 452, 0)
    elif index == 1:
        artwork(d, 245, 44, 470, 452, 1)
    elif index == 2:
        for x, y, color in [(315, 245, a), (502, 304, b), (653, 191, c)]:
            d.regular_polygon((x, y, 153), 6, rotation=x % 90, fill=color, outline="#201100", width=3)
    elif index == 3:
        for n in range(8):
            points = [(x, 145 + n * 31 + int(math.sin(x / 70 + n * .24) * 60)) for x in range(105, 856, 5)]
            d.line(points, fill=(a, c, "#201100")[n % 3], width=13)
    elif index == 4:
        for y in range(92, 500, 85):
            for x in range(150 + (y % 2) * 42, 850, 85):
                d.ellipse((x - 25, y - 25, x + 25, y + 25), fill=(a, b, c)[(x + y) % 3])
    else:
        for offset in range(0, 270, 45):
            d.arc((225 + offset, 48, 695 + offset, 493), 80, 265, fill=(a, b, c)[offset // 45 % 3], width=20)
    save(img, name)


def ticker_art():
    ink, peach, cream, orange = "#201100", "#FFE7D2", "#FFF5E9", "#FF6500"
    for name in ("artwork", "print", "parcel", "apparel"):
        img = Image.new("RGBA", (96, 96))
        d = ImageDraw.Draw(img)
        d.ellipse((3, 3, 92, 92), fill=peach)
        if name == "artwork":
            d.rounded_rectangle((23, 21, 72, 74), radius=5, fill=cream, outline=ink, width=4)
            d.ellipse((51, 30, 62, 41), fill=orange)
            d.line([(28, 62), (40, 48), (52, 60), (60, 52), (68, 61)], fill=ink, width=4, joint="curve")
        elif name == "print":
            d.rectangle((33, 21, 63, 40), fill=cream, outline=ink, width=4)
            d.rounded_rectangle((22, 36, 74, 62), radius=5, fill=orange, outline=ink, width=4)
            d.rectangle((32, 52, 64, 76), fill=cream, outline=ink, width=4)
            d.line([(39, 62), (57, 62)], fill=ink, width=3)
        elif name == "parcel":
            d.polygon([(23, 35), (48, 22), (73, 35), (73, 62), (48, 76), (23, 62)], fill=cream)
            d.line([(23, 35), (48, 22), (73, 35), (73, 62), (48, 76), (23, 62), (23, 35), (48, 48), (73, 35)], fill=ink, width=4, joint="curve")
            d.line([(48, 48), (48, 75)], fill=ink, width=4)
            d.line([(37, 28), (61, 41)], fill=orange, width=4)
        else:
            d.polygon([(38, 26), (30, 28), (17, 42), (27, 52), (33, 47), (33, 73), (63, 73), (63, 47), (69, 52), (79, 42), (66, 28), (58, 26), (48, 33)], fill=cream, outline=ink, width=4)
            d.ellipse((43, 43, 54, 54), fill=orange)
        img.save(OUT / f"ticker-{name}.webp", lossless=True)


def main():
    OUT.mkdir(exist_ok=True)
    variants = {}
    for i, item in enumerate(CATALOG["designs"]):
        slug = item["slug"]
        for style in item["styles"]:
            spec = CATALOG["styles"][style]
            for color in spec["colors"]:
                image = mockup(spec["kind"], color, i, style)
                save(image, f"{slug}-{style}-{color}")
                variants.setdefault(style, image)
        style, color, _ = item["default"]
        variants[slug] = mockup(CATALOG["styles"][style]["kind"], color, i, style)
        composition(slug+"-art", "THE|ARTWORK", BACKGROUNDS[i % 5], i, (640,680))

    for style in CATALOG["styles"]:
        save(variants[style].resize((240,255)), "style-" + style)

    for i, (dept, info) in enumerate(CATALOG["categories"].items()):
        items = [item for item in CATALOG["designs"] if dept in item["cats"]]
        save(variants[items[0]["slug"]], "dept-" + dept)
        for child in info["children"]:
            match = next((item for item in items if child in item["cats"]), None)
            if match:
                save(variants[match["slug"]], "sub-" + child)
            else:
                composition("sub-" + child, "THE|COLLECTION", BACKGROUNDS[i], i, (640,680))

    for name, label, color, index in [
        ("studio-story", "DRAWN|FROM LIFE", "#EAC986", 3),
    ]:
        composition(name, label, color, index)

    for name, color, index in [
        ("hero-trail-art", "#FBB56F", 0),
        ("hero-object-art", "#EF9C78", 1),
        ("studio-cutouts", "#DBC1D7", 2),
        ("studio-ink", "#F2C69C", 3),
        ("studio-pattern", "#ECD4AD", 4),
        ("editorial-art", "#C3ACCA", 5),
    ]:
        studio_art(name, color, index)

    logo = Image.new("RGBA", (640,148))
    draw = ImageDraw.Draw(logo)
    font = ImageFont.truetype("DejaVuSans-Bold.ttf", 112)
    draw.text((320,68), "grainline", anchor="mm", fill="#201100", font=font)
    logo.save(OUT / "logo.png")
    ticker_art()


if __name__ == "__main__":
    main()
