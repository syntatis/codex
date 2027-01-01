<?php

declare(strict_types=1);

namespace Codex\Tests\Core;

use Codex\Core\Config;
use Codex\Tests\WPTestCase;

class ConfigTest extends WPTestCase
{
	public function testGet(): void
	{
		$config = new Config([
			'app' => ['name' => 'codex', 'nested' => ['value' => null]],
			'literal.key' => 'literal',
		]);

		$this->assertSame('codex', $config->get('app.name'));
		$this->assertNull($config->get('app.nested.value'));
		$this->assertSame('literal', $config->get('literal.key'));
		$this->assertSame('default', $config->get('app.missing', 'default'));
		$this->assertSame('default', $config->get('app.name.value', 'default'));
	}

	public function testHas(): void
	{
		$config = new Config([
			'app' => ['name' => 'codex', 'nested' => ['value' => null]],
		]);

		$this->assertTrue($config->has('app.name'));
		$this->assertTrue($config->has('app.nested.value'));
		$this->assertFalse($config->has('app.missing'));
		$this->assertFalse($config->has('app.name.value'));
		$this->assertFalse($config->has(''));
	}

	/**
	 * @dataProvider dataIsBlank
	 *
	 * @param mixed $value
	 */
	public function testIsBlank($value, bool $expect): void
	{
		$config = new Config(['foo' => $value]);

		$this->assertSame($expect, $config->isBlank('foo'));
	}

	public static function dataIsBlank(): iterable
	{
		yield 'null' => [null, true];
		yield 'false' => [false, true];
		yield 'empty string' => ['', true];
		yield 'empty array' => [[], true];
		yield 'whitespace string' => [' ', true];
		yield 'non-empty string' => ['foo', false];
		yield 'non-empty array' => [['foo'], false];
	}
}
