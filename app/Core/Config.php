<?php

declare(strict_types=1);

namespace Codex\Core;

use function array_key_exists;
use function count;
use function explode;
use function is_array;
use function is_string;
use function trim;

/** @internal This class should not be used directly, Developers should use the `Config` facade instead. */
final class Config
{
	/** @var array<string,mixed> */
	private array $config;

	/** @param array<string,mixed> $config */
	public function __construct(array $config)
	{
		$this->config = $config;
	}

	/**
	 * Retrieve value of the given key from config.
	 *
	 * @param mixed|null $default
	 *
	 * @return mixed|null If the key does not exist, the default value will be returned.
	 */
	public function get(string $key, $default = null)
	{
		if (array_key_exists($key, $this->config)) {
			return $this->config[$key];
		}

		$items = $this->config;

		foreach (explode('.', $key) as $segment) {
			if (! is_array($items) || ! array_key_exists($segment, $items)) {
				return $default;
			}

			$items = $items[$segment];
		}

		return $items;
	}

	/**
	 * Check if a given key exists on the config.
	 */
	public function has(string $key): bool
	{
		if (array_key_exists($key, $this->config)) {
			return true;
		}

		$items = $this->config;

		foreach (explode('.', $key) as $segment) {
			if (! is_array($items) || ! array_key_exists($segment, $items)) {
				return false;
			}

			$items = $items[$segment];
		}

		return true;
	}

	/**
	 * Check if a given key on the config is blank.
	 *
	 * Value is considered blank if it is a `null`, an empty string, an empty
	 * array, or a string with only whitespace.
	 */
	public function isBlank(string $key): bool
	{
		$value = $this->get($key);

		if ($value === false || $value === null) {
			return true;
		}

		if (is_string($value) && trim($value) === '') {
			return true;
		}

		return is_array($value) && count($value) === 0;
	}
}
