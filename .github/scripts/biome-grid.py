from base64 import b64encode
from html import escape
from collections import Counter
from io import BytesIO
from os import environ
import json
import re
import zlib
from pathlib import Path
from sys import argv
from zipfile import ZipFile, ZipInfo

from PIL import Image

source, output = map(Path, argv[1:3])
external = "--external" in argv[3:]
files = sorted(source.glob("*.png"))
if not files:
    raise SystemExit("No biome snapshots found")

columns, size, gap = 6, 288, 12
grid = '<span aria-hidden="true" class="absolute inset-0 pointer-events-none hidden [.grid-lines_&]:block [background-image:linear-gradient(to_right,#ffffff99_1px,#00000066_1px,#00000066_2px,transparent_2px),linear-gradient(to_bottom,#ffffff99_1px,#00000066_1px,#00000066_2px,transparent_2px)] [background-size:var(--chunk-x)_var(--chunk-y)]"></span>'
cards = []
metadata = []
block_types = {}
sha = environ["VG_COMMIT_SHA"]
revision_id = sha[:7]
zip_name = f"eye-candy-{revision_id}.zip"
biome_counts = Counter()
archive = BytesIO()
zip_file = ZipFile(output.parent / zip_name if external else archive, "w")
if external:
    assets = output.parent / "biomes" / revision_id
    assets.mkdir(parents=True, exist_ok=True)
for i, file in enumerate(files):
    biome, biome_id, seed = file.stem.split("--")
    png = file.read_bytes()
    biome_counts[biome_id] += 1
    image_id = f"{biome_id}-{biome_counts[biome_id]}"
    image_name = f"{image_id}.png"
    zip_file.writestr(ZipInfo(image_name), png)
    image = Image.open(BytesIO(png)).convert("RGBA")
    if external:
        (assets / image_name).write_bytes(png)
        image_url = f"biomes/{revision_id}/{image_name}"
    else:
        buffer = BytesIO()
        image.save(buffer, "WEBP", lossless=True, method=6, exact=True)
        image_url = "data:image/webp;base64," + b64encode(buffer.getvalue()).decode("ascii")
    name, chunk = biome.rsplit("_at_", 1) if "_at_" in biome else (biome, "")
    name = name.replace("_", " ").title()
    label = f"{name} ({biome_id})"
    mapping = file.with_suffix(".blocks.json").read_bytes()
    blocks = json.loads(mapping)
    if (blocks["width"], blocks["height"]) != image.size or len(blocks["columns"]) != image.width * image.height:
        raise SystemExit(f"Invalid block mapping: {file}")
    if external:
        mapping_name = f"{image_id}.blocks.json"
        (assets / mapping_name).write_bytes(mapping)
        mapping_attribute = f'data-blocks-url="{escape(f"biomes/{revision_id}/{mapping_name}", quote=True)}"'
    else:
        mapping_data = b64encode(zlib.compress(mapping, 9)).decode("ascii")
        mapping_attribute = f'data-blocks="{mapping_data}"'
    preview_states = {}
    for state_id, (block_name, constant, _) in blocks["states"].items():
        preview_states.setdefault((block_name, constant, len(state_id)), [state_id, block_name, constant])
    preview = escape(json.dumps(list(preview_states.values()), separators=(",", ":")), quote=True)
    center = blocks["columns"][(blocks["height"] // 2) * blocks["width"] + blocks["width"] // 2]
    center_y = center[1] if center is not None else ""
    record_types = sorted({state[2] for state in blocks["states"].values()})
    for block_name, constant, type_id in blocks["states"].values():
        block_types.setdefault(type_id, (block_name, constant))
    chunk_bits = blocks["chunk_bits"]
    chunk_size = 1 << chunk_bits
    origin_x, origin_z = blocks["origin_chunk_x"], blocks["origin_chunk_z"]
    metadata.append({
        "image": image_name,
        "biome": name,
        "biome_id": int(biome_id),
        "environment": blocks["environment"],
        "block_type_ids": record_types,
        "block_state_ids": sorted(map(int, blocks["states"])),
        "seed": int(seed),
        "chunk_min": [origin_x, origin_z],
        "chunk_max": [origin_x + (image.width - 1) // chunk_size, origin_z + (image.height - 1) // chunk_size],
    })
    cards.append(
        f'<figure class="w-[min(100%,var(--tile))] text-center" data-name="{escape(name, quote=True)}" data-id="{biome_id}" data-seed="{seed}" data-chunk="{escape(chunk, quote=True)}" data-index="{i}" data-file="{image_name}" {mapping_attribute} '
        f'data-environment="{blocks["environment"]}" data-block-types="{",".join(map(str, record_types))}" data-preview-states="{preview}" data-center-y="{center_y}" '
        f'data-chunk-bits="{chunk_bits}" data-origin-x="{blocks["origin_chunk_x"]}" data-origin-z="{blocks["origin_chunk_z"]}" '
        f'style="--chunk-x:{chunk_size / image.width * 100}%;--chunk-y:{chunk_size / image.height * 100}%">'
        f'<button type="button" class="map relative block w-full cursor-zoom-in" aria-label="Inspect {escape(label, quote=True)}">'
        f'<img class="block w-full h-auto [image-rendering:pixelated]" src="{escape(image_url, quote=True)}" alt="{escape(label, quote=True)}">{grid}</button>'
        f'<figcaption class="pt-1 text-sm"><span>{escape(label)}</span>'
        f'<small class="block text-xs opacity-70">Seed {escape(seed)}</small></figcaption></figure>'
    )

zip_file.writestr(ZipInfo("metadata.json"), json.dumps(metadata, indent=2))
zip_file.close()
zip_bytes = (output.parent / zip_name).stat().st_size if external else archive.getbuffer().nbytes
zip_size = f"{zip_bytes / (1024 * 1024):.1f} MiB" if zip_bytes >= 1024 * 1024 else f"{zip_bytes / 1024:.0f} KiB"
zip_url = zip_name if external else "data:application/zip;base64," + b64encode(archive.getvalue()).decode("ascii")
revision = ""
if external:
    subject = environ["VG_COMMIT_SUBJECT"]
    url = f'{environ["GITHUB_SERVER_URL"]}/{environ["GITHUB_REPOSITORY"]}/commit/{sha}'
    revision = f'<div class="flex justify-center px-2 pb-1"><a id="revision" class="link min-w-0 truncate font-mono text-xs" title="{escape(sha + " · " + subject, quote=True)}" href="{escape(url, quote=True)}">{escape(revision_id)} · {escape(subject)}</a></div>'

block_options = "\n".join(
    f'<label class="label cursor-pointer gap-2 whitespace-normal" data-name="{escape(f"{name} {constant} {type_id}", quote=True)}">'
    f'<input type="checkbox" class="checkbox checkbox-sm shrink-0" value="{type_id}" checked>'
    f'<span>{escape(name)} <small class="opacity-70">({type_id})</small></span></label>'
    for type_id, (name, constant) in sorted(block_types.items(), key=lambda item: (item[1][0].casefold(), item[0]))
)
template = Path(__file__).with_name("biome-grid.html").read_text(encoding="utf-8")
icon_dir = Path(environ["VG_ICON_DIR"])
icons = {"SEARCH": "search", "BLOCKS": "blocks", "FILTER": "sliders-horizontal", "THEME": "sun-moon", "DOWNLOAD": "download", "COPY": "copy", "X": "x", "CHECK": "check", "MONITOR": "monitor", "SUN": "sun", "MOON": "moon", "ZOOM_IN": "zoom-in", "ZOOM_OUT": "zoom-out"}
for key, name in icons.items():
    svg = (icon_dir / f"{name}.svg").read_text(encoding="utf-8")
    svg = re.sub(r'<svg\s+class="[^"]+"', '<svg class="size-4 shrink-0" aria-hidden="true"', svg, count=1)
    template = template.replace(f"ICON_{key}", svg)
config = f'style="--tile:{size}px;--gap:{gap}px;--columns:{columns}"'
css = Path(environ["VG_GALLERY_CSS"]).read_text(encoding="utf-8")
output.write_text(template.replace("TAILWIND_CSS", css, 1).replace("GRID", grid, 1).replace("CONFIG", config, 1).replace("CARDS", "\n".join(cards), 1).replace("BLOCK_OPTIONS", block_options, 1).replace("ZIP_SIZE", zip_size, 1).replace("ZIP_URL", zip_url, 1).replace("ZIP_NAME", zip_name, 1).replace("REVISION", revision, 1), encoding="utf-8")
