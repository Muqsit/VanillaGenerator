<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator;

use Generator;
use muqsit\vanillagenerator\generator\nether\NetherGenerator;
use muqsit\vanillagenerator\generator\overworld\OverworldGenerator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PharPluginLoader;
use pocketmine\plugin\PluginBase;
use pocketmine\promise\PromiseResolver;
use pocketmine\scheduler\AsyncTask;
use pocketmine\utils\TextFormat;
use pocketmine\utils\Utils;
use pocketmine\world\generator\GeneratorManager;
use pocketmine\world\WorldCreationOptions;
use RuntimeException;
use Symfony\Component\Filesystem\Path;
use function chmod;
use function copy;
use function crc32;
use function explode;
use function fclose;
use function file_exists;
use function fread;
use function fwrite;
use function hrtime;
use function is_resource;
use function number_format;
use function php_uname;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function rtrim;
use function stream_get_contents;
use function strlen;
use function strtolower;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;
use function unpack;

/**
 * @phpstan-type TProcessStats array{string, int}
 * @phpstan-type TProcessLifespan Generator<null, TProcessStats, null, void>
 */
final class Loader extends PluginBase{

	public const int ACCELERATOR_PROTOCOL = 10004;

	/** @var TProcessLifespan|null */
	private ?Generator $accelerator = null;

	/** @var TProcessStats|null */
	private ?array $accelerator_stats = null;

	/** @var list<string> */
	private array $accelerator_notes = [];

	public function onLoad() : void{
		$generator_manager = GeneratorManager::getInstance();
		$generator_manager->addGenerator(NetherGenerator::class, "vanilla_nether", fn() => null);
		$generator_manager->addGenerator(OverworldGenerator::class, "vanilla_overworld", fn() => null);
	}

	protected function onEnable() : void{
		$resolver = new PromiseResolver();
		$this->deduceAcceleratorExecutable($resolver);
		$resolver->getPromise()->onCompletion(function(string $executable_path) : void{
			$accelerator = $this->setupAccelerator($executable_path);
			try{
				$this->accelerator_stats = $accelerator->current();
				$this->accelerator = $accelerator;
			}catch(RuntimeException $e){
				$this->addAcceleratorNote("Failed to setup noise accelerator: {$e->getMessage()}");
				$this->addAcceleratorNote("The plugin will compute noise in native PHP, which is several times slower.");
			}
		}, function() : void{
			$this->addAcceleratorNote("A noise accelerator executable was not found.");
			$this->addAcceleratorNote("The plugin will compute noise in native PHP, which is several times slower.");
		});
	}

	private function addAcceleratorNote(string $note) : void{
		$this->getLogger()->warning($note);
		$this->accelerator_notes[] = $note;
	}

	public function deduceAcceleratorExecutable(PromiseResolver $resolver) : void{
		$os = Utils::getOS();
		$filename = $os === Utils::OS_WINDOWS ? "noise-accelerator.exe" : "noise-accelerator";
		$local_path = Path::join($this->getDataFolder(), $filename);
		if(file_exists($local_path)){
			$this->getLogger()->debug("Using executable in local path: {$local_path}");
			$resolver->resolve($local_path);
			return;
		}
		$arch = match(strtolower($uname = php_uname("m"))){
			"x86_64", "amd64" => "x86_64",
			"aarch64", "arm64" => "aarch64",
			default => null
		};
		$target = match($os){
			Utils::OS_LINUX => $arch !== null ? "{$arch}-unknown-linux-musl" : null,
			Utils::OS_MACOS => $arch !== null ? "{$arch}-apple-darwin" : null,
			Utils::OS_WINDOWS => $arch === "x86_64" ? "x86_64-pc-windows-msvc" : null,
			default => null
		};
		$stored_ext = Path::getExtension($filename);
		$stored_filename = Path::getFilenameWithoutExtension($filename) . "-{$target}" . ($stored_ext !== "" ? ".{$stored_ext}" : "");
		$stored_path = $this->getResourcePath($stored_filename);
		if($target === null){
			$this->getLogger()->debug("Noise acceleration is not supported on your machine (uname={$uname}, os={$os}, arch={$arch})");
		}elseif(!file_exists($stored_path)){
			if($this->getPluginLoader() instanceof PharPluginLoader){
				$this->addAcceleratorNote("Noise acceleration builds are supported for your machine, did you pick the wrong PHAR?");
				$this->addAcceleratorNote("Either use the cross-platform PHAR build (it is the PHAR with the largest size), or select the one tagged '{$target}'.");
			}
		}else{
			$this->getLogger()->debug("Using executable provided by plugin: {$stored_filename}");
			$resolver->resolve($stored_path);
			return;
		}
		$resolver->reject();
	}

	/**
	 * @param string $executable_path
	 * @return TProcessLifespan
	 */
	public function setupAccelerator(string $executable_path) : Generator /* its a php generator - not vanilla generator :3 */{
		// compiled phar files cannot be executed right away so we have to perform gymnastics...
		$path = tempnam(sys_get_temp_dir(), "vg-noise-exec-");
		$path !== false || throw new RuntimeException("Failed to create temporary file");
		copy($executable_path, $path) || throw new RuntimeException("Failed to copy {$executable_path} to {$path}");
		chmod($path, 0755) || throw new RuntimeException("Failed to make {$path} executable");

		$process = proc_open([$path], [0 => ["pipe", "r"], 1 => ["pipe", "w"]], $pipes);
		is_resource($process) || throw new RuntimeException("Cannot start noise accelerator");
		try{
			$header = stream_get_contents($pipes[1], 6);
			$header !== false || throw new RuntimeException("Failed to read noise accelerator header");
			strlen($header) === 6 || throw new RuntimeException("Failed to read noise accelerator header (" . strlen($header) . " != 6)");
			["version" => $version, "len" => $len] = (array) unpack("Vversion/vlen", $header);
			$version === self::ACCELERATOR_PROTOCOL || throw new RuntimeException("Refusing connection due to version mismatch: {$version} (acc) != " . self::ACCELERATOR_PROTOCOL . " (php)");
			$endpoint = stream_get_contents($pipes[1], $len);
			$endpoint !== false || throw new RuntimeException("Failed to read noise accelerator endpoint");
			strlen($endpoint) === $len || throw new RuntimeException("Failed to read noise accelerator endpoint (" . strlen($endpoint) . " != {$len}");
			$rtt = hrtime(true);
			fwrite($pipes[0], "\xff") === 1 || throw new RuntimeException("Failed to write RTT packet");
			fread($pipes[1], 1) === "\xff" || throw new RuntimeException("Failed to read RTT packet");
			$rtt = hrtime(true) - $rtt;
		}catch(RuntimeException $e){
			proc_terminate($process);
			if(is_resource($pipes[0])){
				fclose($pipes[0]);
			}
			if(is_resource($pipes[1])){
				fclose($pipes[1]);
			}
			proc_close($process);
			unlink($path);
			throw $e;
		}
		fclose($pipes[1]);

		$endpoint = rtrim($endpoint, "\r\n");
		$pool = $this->getServer()->getAsyncPool();
		$worker_hook = static function(int $worker) use(&$endpoint, $pool) : void{
			$pool->submitTaskToWorker(new class($endpoint) extends AsyncTask{
				public function __construct(private ?string $endpoint){}
				public function onRun() : void{ NoiseAccelerator::$endpoint = $this->endpoint; }
			}, $worker);
		};
		$this->getServer()->getAsyncPool()->addWorkerStartHook($worker_hook);
		NoiseAccelerator::$endpoint = $endpoint;
		$this->getLogger()->debug("Noise accelerator is running on {$endpoint}");
		try{
			yield [$endpoint, $rtt];
		}finally{
			// TODO: let executable handle cleaning up unix sock
			[$transport, $target] = explode("://", $endpoint, 2);
			if($transport === "unix"){
				unlink($target);
			}

			if(is_resource($pipes[0])){
				fclose($pipes[0]);
			}
			$pipes[0] = null;
			proc_terminate($process);
			proc_close($process);
			$process = null;

			$endpoint = null;
			NoiseAccelerator::$endpoint = null;
			$pool->removeWorkerStartHook($worker_hook);
			foreach($pool->getRunningWorkers() as $id){
				$worker_hook($id);
			}
			unlink($path);
		}
	}

	protected function onDisable() : void{
		$this->accelerator?->next();
		$this->accelerator = null;
		$this->accelerator_stats = null;
	}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
		if(isset($args[0])) switch(true){
			case $args[0] === "create" && isset($args[1], $args[2]):
				$generator = match($args[1]){
					"overworld" => "vanilla_overworld",
					"nether" => "vanilla_nether",
					default => null
				};
				if($generator === null){
					break;
				}
				$opts = WorldCreationOptions::create()
					->setGeneratorClass(GeneratorManager::getInstance()->getGenerator($generator)->getGeneratorClass());
				if(isset($args[3])){
					$seed = (int) $args[3];
					if($seed === 0 && $args[3] !== "0"){
						$sender->sendMessage(TextFormat::RED . "You must provide a numeric seed - what is '{$args[3]}'?");
						$sender->sendMessage(TextFormat::GRAY . "Suggestions: " . crc32($this->getName()));
						return true;
					}
					$opts->setSeed($seed);
				}
				$manager = $this->getServer()->getWorldManager();
				if(!$manager->generateWorld($args[2], $opts)){
					$sender->sendMessage(TextFormat::RED . "A world with the name '{$args[2]}' already exists.");
					$sender->sendMessage(TextFormat::GRAY . "Pick a different world name.");
					return true;
				}
				$sender->sendMessage(TextFormat::GREEN . "World '{$args[2]}' (" . TextFormat::GRAY . $generator . TextFormat::GREEN . ") has been created.");
				$sender->sendMessage(TextFormat::GRAY . "Use /{$label} tp '{$args[2]}' to visit the world.");
				return true;
			case $args[0] === "tp" && isset($args[1]):
				if(!($sender instanceof Player)){
					$sender->sendMessage(TextFormat::RED . "You must be a player to use this command.");
					$sender->sendMessage(TextFormat::GRAY . "Join the server and execute '/{$label} {$args[0]} {$args[1]}' again.");
					return true;
				}
				$manager = $this->getServer()->getWorldManager();
				$manager->loadWorld($args[1]);
				$world = $manager->getWorldByName($args[1]);
				if($world === null){
					$sender->sendMessage(TextFormat::RED . "No world with the name '{$args[1]}' exists.");
					$sender->sendMessage(TextFormat::GRAY . "Provide a valid world name or use '/{$label} create' to create a new world.");
					return true;
				}
				$sender->sendMessage(TextFormat::GREEN . "Teleporting to  '{$args[1]}'...");
				if(!$sender->teleport($world->getSafeSpawn())){
					$sender->sendMessage(TextFormat::RED . "Teleportation failed, perhaps a plugin is preventing you from switching worlds?");
				}
				return true;
			case $args[0] === "info":
				if($this->accelerator_stats === null){
					$sender->sendMessage("Acceleration: " . TextFormat::GRAY . "disabled");
				}else{
					[$endpoint, $rtt] = $this->accelerator_stats;
					$sender->sendMessage("Acceleration: " . TextFormat::GRAY . "enabled - rtt " . number_format($rtt / 1_000_000, 3) . "ms over {$endpoint}");
				}
				foreach($this->accelerator_notes as $note){
					$sender->sendMessage(TextFormat::GRAY . "- " . TextFormat::ITALIC . $note);
				}
				return true;
		}
		$sender->sendMessage("/{$label} create <overworld/nether> <world-name> [seed=random]" . TextFormat::GRAY . " - information about the plugin");
		$sender->sendMessage("/{$label} tp <world-name>" . TextFormat::GRAY . " - teleport to a world");
		$sender->sendMessage("/{$label} info" . TextFormat::GRAY . " - information about the plugin");
		return true;
	}
}
