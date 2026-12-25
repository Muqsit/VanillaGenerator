from base64 import b64encode
from html import escape
from io import BytesIO
import json
import zlib
from pathlib import Path
from sys import argv

from PIL import Image

source, output = map(Path, argv[1:3])
files = sorted(source.glob("*.png"))
if not files:
    raise SystemExit("No biome snapshots found")

columns, size, gap = 6, 288, 20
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

cards = []
for i, file in enumerate(files):
    biome, biome_id, seed = file.stem.split("--")
    image = Image.open(file).convert("RGBA")
    buffer = BytesIO()
    image.save(buffer, "WEBP", lossless=True, method=6, exact=True)
    data = b64encode(buffer.getvalue()).decode("ascii")
    name, chunk = biome.rsplit("_at_", 1) if biome.startswith("natural_") else (biome, "")
    name = name.replace("_", " ").title()
    label = f"{name} ({biome_id})"
    mapping = file.with_suffix(".blocks.json").read_bytes()
    blocks = json.loads(mapping)
    if (blocks["width"], blocks["height"]) != image.size or len(blocks["columns"]) != image.width * image.height:
        raise SystemExit(f"Invalid block mapping: {file}")
    mapping_data = b64encode(zlib.compress(mapping, 9)).decode("ascii")
    block_names = " ".join(sorted({
        f"{name} BlockTypeIds::{type_id}" if isinstance(type_id, str) else f"{name} {type_id}"
        for name, type_id in blocks["states"].values()
    }))
    chunk_bits = blocks["chunk_bits"]
    chunk_size = 1 << chunk_bits
    cards.append(
        f'<figure data-name="{escape(name, quote=True)}" data-id="{biome_id}" data-seed="{seed}" data-chunk="{escape(chunk, quote=True)}" data-index="{i}" data-file="{escape(file.name, quote=True)}" data-blocks="{mapping_data}" '
        f'data-block-names="{escape(block_names, quote=True)}" '
        f'data-chunk-bits="{chunk_bits}" data-origin-x="{blocks["origin_chunk_x"]}" data-origin-z="{blocks["origin_chunk_z"]}" '
        f'style="--chunk-x:{chunk_size / image.width * 100}%;--chunk-y:{chunk_size / image.height * 100}%">'
        f'<button type="button" class="map" aria-label="Inspect {escape(label, quote=True)}">'
        f'<img src="data:image/webp;base64,{data}" alt="{escape(label, quote=True)}"></button>'
        f'<figcaption><span style="color:{colours[biome_id]}">{escape(label)}</span>'
        f'<small>Seed {escape(seed)}</small></figcaption></figure>'
    )

template = Path(__file__).with_name("biome-grid.html").read_text(encoding="utf-8")
config = f'style="--tile:{size}px;--gap:{gap}px;--columns:{columns}"'
output.write_text(template.replace("CONFIG", config, 1).replace("CARDS", "\n".join(cards), 1), encoding="utf-8")
