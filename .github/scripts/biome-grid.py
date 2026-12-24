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

columns, size, gap = 8, 288, 20
cell_width, cell_height = size + gap, size + 54
width, height = columns * cell_width + gap, ceil(len(files) / columns) * cell_height + gap
svg = ET.Element("svg", xmlns="http://www.w3.org/2000/svg", width=str(width), height=str(height), viewBox=f"0 0 {width} {height}")
ET.SubElement(svg, "rect", width=str(width), height=str(height), fill="#141820")
labels = {"font-family": "sans-serif", "text-anchor": "middle"}

for i, file in enumerate(files):
    biome, biome_id, seed = file.stem.split("--")
    image = Image.open(file).convert("RGBA")
    x, y = gap + i % columns * cell_width, gap + i // columns * cell_height
    buffer = BytesIO()
    image.save(buffer, "WEBP", lossless=True, method=6, exact=True)
    data = b64encode(buffer.getvalue()).decode("ascii")
    ET.SubElement(svg, "image", {"x": str(x), "y": str(y), "width": str(size), "height": str(size), "style": "image-rendering:pixelated", "href": f"data:image/webp;base64,{data}"})
    ET.SubElement(svg, "text", {**labels, "x": str(x + size / 2), "y": str(y + size + 17), "font-size": "12", "fill": "#f2f4f8"}).text = f"{biome.replace('_', ' ').title()} ({biome_id})"
    ET.SubElement(svg, "text", {**labels, "x": str(x + size / 2), "y": str(y + size + 34), "font-size": "11", "fill": "#a7b0be"}).text = f"Seed {seed}"

ET.ElementTree(svg).write(output, encoding="utf-8", xml_declaration=True)
