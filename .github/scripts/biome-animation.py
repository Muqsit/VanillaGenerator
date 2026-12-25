from itertools import combinations
from math import sqrt
from pathlib import Path
from sys import argv

from PIL import Image, ImageChops, ImageDraw, ImageFont, ImageStat

source, output = map(Path, argv[1:])
images, labels, details = [], [], []
seen = set()
seen_biomes = set()
for file in sorted(source.glob("*.png")):
    name, biome_id, seed = file.stem.split("--")
    if biome_id in seen_biomes:
        continue
    image = Image.open(file).convert("RGB")
    key = image.size, image.tobytes()
    if key in seen:
        continue
    seen.add(key)
    seen_biomes.add(biome_id)
    name, chunk = name.rsplit("_at_", 1) if "_at_" in name else (name, "")
    images.append(image)
    details.append(f"Seed {seed}" + (f" · Chunk ({chunk})" if chunk else ""))
    labels.append(f"{name.replace('_', ' ').title()} ({biome_id})")

distances = {}
for i, j in combinations(range(len(images)), 2):
    distances[i, j] = distances[j, i] = sqrt(sum(ImageStat.Stat(ImageChops.difference(images[i], images[j])).sum2))

def nearest_order(start):
    remaining = set(range(len(images))) - {start}
    order = [start]
    while remaining:
        next_index = min(remaining, key=lambda i: (distances[order[-1], i], i))
        order.append(next_index)
        remaining.remove(next_index)
    return order

def loop_distance(order):
    return sum(distances[i, j] for i, j in zip(order, order[1:] + order[:1]))

def appeal(index):
    sample = images[index].resize((24, 24), Image.Resampling.BOX)
    return sample.quantize(colors=32).entropy() * sqrt(sum(v * v for v in ImageStat.Stat(sample).stddev))

order = min(map(nearest_order, range(len(images))), key=loop_distance)
first = order.index(max(order, key=appeal))
order = order[first:] + order[:first]

size = 576
background = "#000000"
name_font = ImageFont.truetype("DejaVuSans.ttf", 24)
seed_font = ImageFont.truetype("DejaVuSans.ttf", 20)
transition_font = ImageFont.truetype("DejaVuSans.ttf", 16)
tiles = [image.resize((size, size), Image.Resampling.NEAREST) for image in images]
frames, durations = [], []

for i, j in zip(order, order[1:] + order[:1]):
    frame = Image.new("RGB", (size, size + 76), background)
    frame.paste(tiles[i])
    draw = ImageDraw.Draw(frame)
    draw.text((size / 2, size + 20), labels[i], font=name_font, fill="#f2f4f8", anchor="mm")
    draw.text((size / 2, size + 52), details[i], font=seed_font, fill="#a7b0be", anchor="mm")
    frames.append(frame)
    durations.append(450)

    for step in range(1, 5):
        x = round(images[i].width * step / 5) * (size // images[i].width)
        transition = frame.copy()
        transition.paste(tiles[j].crop((0, 0, x, size)))
        draw = ImageDraw.Draw(transition)
        draw.rectangle((x - 2, 0, x + 1, size - 1), fill="#f2f4f8")
        draw.rectangle((0, size, size, size + 76), fill=background)
        draw.text((size / 2, size + 18), labels[i].rsplit(" (", 1)[0] + " →", font=transition_font, fill="#a7b0be", anchor="mm")
        draw.text((size / 2, size + 41), labels[j].rsplit(" (", 1)[0], font=transition_font, fill="#f2f4f8", anchor="mm")
        draw.text((size / 2, size + 61), "Seed 12345", font=transition_font, fill="#a7b0be", anchor="mm")
        frames.append(transition)
        durations.append(75)

frames[0].save(output, save_all=True, append_images=frames[1:], duration=durations, loop=0, lossless=True, method=4, exact=True)
