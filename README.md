# VanillaGenerator

[![CI](https://github.com/Muqsit/VanillaGenerator/actions/workflows/ci.yaml/badge.svg?branch=pm5)](https://github.com/Muqsit/VanillaGenerator/actions/workflows/ci.yaml)
[![Coverage](https://img.shields.io/endpoint?url=https://gist.githubusercontent.com/Muqsit/73db18108f8f74cb639a5d00a4e2f35c/raw/vanillagenerator.json)](https://gist.github.com/Muqsit/73db18108f8f74cb639a5d00a4e2f35c#file-vanillagenerator-json)

<p align="center">
    <img width="1532" height="348" alt="vanillagenerator-banner-transparent" src="https://github.com/user-attachments/assets/64042831-0cd5-42c1-ae07-9ef7448f0c3e" />
	A plugin bringing <i>richer</i> vanilla biomes to your PocketMine-MP server. See <a href="https://muqsit.github.io/VanillaGenerator/"><b>eye candy</b></a> for a topographical view.
</p>

## Quick start
VanillaGenerator brings in 50+ biomes to your server. To get started, simply grab the `.phar` of the largest size from [releases](https://github.com/Muqsit/VanillaGenerator/releases), drag-n-drop it in your `plugins/` folder, and restart your server. Then, run the following commands:
```mcfunction
/vanillagen create overworld myworld
/vanillagen tp myworld
```

## Acceleration engine
VanillaGenerator uses an acceleration engine to speed-up world generation, more precisely computationally-heavy operations like 3D noise generation.
PHARs are embedded with pre-compiled acceleration binaries so you do not need to compile these yourself.
Run `/vanillagen info` to verify acceleration is enabled. You should see something like:
```
Acceleration: enabled - rtt 0.019ms over unix:///tmp/vg-noise-accel-1066671.sock
```
Alternatively, if you have debug logging enabled thru `pocketmine.yml`, you should see something like this appear in server logs:
```
[Server thread/DEBUG]: [VanillaGenerator] Using executable provided by plugin: noise-accelerator-x86_64-unknown-linux-musl
[Server thread/DEBUG]: [VanillaGenerator] Noise accelerator is running on unix:///tmp/vg-noise-accel-1065140.sock
```

You may install a leaner PHAR specific to your machine's platform if you so choose to. However, this has no impact on performance.

VanillaGenerator may not ship a compatible binary for certain operating systems, in which case it will perform computation natively in PHP (which is a couple of times slower).
If you fall in this category, you may compile the binary yourself:
```zsh
sudo apt-get install -y musl-tools
rustup target add x86_64-unknown-linux-musl
git clone https://github.com/Muqsit/VanillaGenerator.git
cd VanillaGenerator/noise_accelerator
cargo build --release --locked --target x86_64-unknown-linux-musl

cd ../..
cp VanillaGenerator/noise_accelerator/target/x86_64-unknown-linux-musl/release/noise-accelerator plugin_data/VanillaGenerator/noise-accelerator
```
Or, on Windows in PowerShell:
```ps
rustup target add x86_64-pc-windows-msvc
git clone https://github.com/Muqsit/VanillaGenerator.git
cd VanillaGenerator/noise_accelerator
cargo build --release --locked --target x86_64-pc-windows-msvc

cd ../..
Copy-Item VanillaGenerator/noise_accelerator/target/x86_64-pc-windows-msvc/release/noise-accelerator.exe plugin_data/VanillaGenerator/noise-accelerator.exe
```

## Resources
- VanillaGenerator was originally a port of [GlowstoneMC](https://github.com/GlowstoneMC/Glowstone)'s world generation.

## Contributing
At the time of writing, there is no formal guideline - everyone is welcome to submit a PR.
Please make sure your PR is based on the latest `pm5` branch and the target branch of PR is `pm5`.
AI-assisted contributions are allowed but may be subjected to stronger scrutiny - please do your part to make your contribution as tidy and readable as is possible.
Contributions co-authored by coding bots is disallowed - make sure only your name lands in your commits.

<p align="center">
	<a href="https://github.com/Muqsit/VanillaGenerator/graphs/contributors">
		<img src="https://contrib.rocks/image?repo=Muqsit/VanillaGenerator" />
	</a><br/>
	Thanks to all the contributors who participated in the development and maintenance.
</p>
