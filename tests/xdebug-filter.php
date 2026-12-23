<?php

declare(strict_types=1);

$config_path = getenv('GOLEM_RUNTIME_CONFIG');
if($config_path !== false && function_exists('xdebug_set_filter')){
	$config = json_decode(file_get_contents($config_path), true, flags: JSON_THROW_ON_ERROR);
	xdebug_set_filter(XDEBUG_FILTER_CODE_COVERAGE, XDEBUG_PATH_INCLUDE, [
		$config['pluginRoot'] . '/src/',
		$config['subjects'] . '/',
	]);
}
