from base64 import b64encode
from io import BytesIO
from math import ceil
from pathlib import Path
from sys import argv
from xml.etree import ElementTree as ET

from PIL import Image

source, output = map(Path, argv[1:])
files = sorted(source.glob("*.png"))
if not files:
    raise SystemExit("No biome snapshots found")

columns, size, gap = 6, 288, 20
cell_width, cell_height = size + gap, size + 54
width, height = columns * cell_width + gap, ceil(len(files) / columns) * cell_height + gap
svg = ET.Element("svg", xmlns="http://www.w3.org/2000/svg", width=str(width), height=str(height), viewBox=f"0 0 {width} {height}")
ET.SubElement(svg, "rect", width=str(width), height=str(height), fill="#141820")
labels = {"font-family": "sans-serif", "text-anchor": "middle"}

# XKCD survey colours selected for separation and text contrast on the dark background.
palette = (
    "#ff08e8", "#0aff02", "#a87900", "#fed0fc", "#3d7afd", "#06c2ac", "#fac205", "#ff073a",
    "#8cffdb", "#c48efd", "#019529", "#f7879a", "#96b403", "#75bbfd", "#ce5dae", "#cbf85f",
    "#5a86ad", "#c7ac7d", "#ffe5ad", "#a55af4", "#f97306", "#0cdc73", "#789b73", "#ff0490",
    "#ac86a8", "#b1d27b", "#ffb19a", "#05ffa6", "#d6b4fc", "#02d8e9", "#ca6641", "#33b864",
    "#029386", "#8b88f8", "#c69c04", "#f075e6", "#7a9703", "#8ee53f", "#b1d1fc", "#069af3",
    "#ff6163", "#d94ff5", "#b1916e", "#8fb67b", "#d46a7e", "#13eac9", "#6dedfd", "#ff69af",
    "#ff964f", "#82cbb2", "#9dff00", "#fdee73", "#c8ffb0", "#c7c10c", "#ffb2d0", "#0add08",
    "#a66fb5", "#06b1c4", "#25a36f", "#fe4b03", "#76cd26", "#de7e5d", "#c071fe", "#ae7181",
)
biome_ids = sorted({file.stem.split("--")[1] for file in files}, key=int)
colours = dict(zip(biome_ids, palette))

for i, file in enumerate(files):
    biome, biome_id, seed = file.stem.split("--")
    image = Image.open(file).convert("RGBA")
    x, y = gap + i % columns * cell_width, gap + i // columns * cell_height
    buffer = BytesIO()
    image.save(buffer, "WEBP", lossless=True, method=6, exact=True)
    data = b64encode(buffer.getvalue()).decode("ascii")
    ET.SubElement(svg, "image", {"x": str(x), "y": str(y), "width": str(size), "height": str(size), "style": "image-rendering:pixelated", "href": f"data:image/webp;base64,{data}"})
    ET.SubElement(svg, "text", {**labels, "x": str(x + size / 2), "y": str(y + size + 17), "font-size": "12", "fill": colours[biome_id]}).text = f"{biome.replace('_', ' ').title()} ({biome_id})"
    ET.SubElement(svg, "text", {**labels, "x": str(x + size / 2), "y": str(y + size + 34), "font-size": "11", "fill": "#a7b0be"}).text = f"Seed {seed}"

ET.ElementTree(svg).write(output, encoding="utf-8", xml_declaration=True)
