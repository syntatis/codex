<?php

declare(strict_types=1);

namespace Codex\Foundation\Hooks\Support;

use Codex\Contracts\Hookable;
use Codex\Foundation\Hooks\Action;
use Codex\Foundation\Hooks\Filter;
use Codex\Foundation\Hooks\Hook;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;

use function get_class;
use function is_callable;
use function strlen;
use function strncmp;

/** @internal */
final class Parser implements Hookable
{
	/**
	 * Parsed hook metadata, cached by class name.
	 *
	 * @var array<string,array<int,array{action:bool,name:string,priority:int,acceptedArgs:int,options:array<string,mixed>,method:?string}>>
	 */
	private static array $metadata = [];

	private Hook $hook;

	private object $obj;

	// @phpstan-ignore-next-line
	private ReflectionClass $ref;

	public function __construct(object $obj)
	{
		$this->obj = $obj;
		$this->ref = new ReflectionClass($this->obj);
	}

	public function hook(Hook $hook): void
	{
		$this->hook = $hook;
	}

	public function parse(): void
	{
		$class = get_class($this->obj);

		if (! isset(self::$metadata[$class])) {
			self::$metadata[$class] = $this->buildMetadata();
		}

		foreach (self::$metadata[$class] as $hook) {
			$callback = $hook['method'] === null
				? $this->obj
				: [$this->obj, $hook['method']];

			if ($hook['action']) {
				$this->hook->addAction(
					$hook['name'],
					// @phpstan-ignore-next-line - The callback is callable.
					$callback,
					$hook['priority'],
					$hook['acceptedArgs'],
					$hook['options'],
				);

				continue;
			}

			$this->hook->addFilter(
				$hook['name'],
				// @phpstan-ignore-next-line - The callback is callable.
				$callback,
				$hook['priority'],
				$hook['acceptedArgs'],
				$hook['options'],
			);
		}
	}

	/**
	 * Build hook metadata from the attributes on the class and its methods.
	 *
	 * @return array<int,array{action:bool,name:string,priority:int,acceptedArgs:int,options:array<string,mixed>,method:?string}>
	 */
	private function buildMetadata(): array
	{
		$metadata = [];

		/**
		 * A callable object is a class with an __invoke method.
		 */
		if (is_callable($this->obj)) {
			foreach ($this->ref->getAttributes(Filter::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
				$instance = $attribute->newInstance();

				$metadata[] = [
					'action' => $instance instanceof Action,
					'name' => $instance->getName(),
					'priority' => $instance->getPriority(),
					'acceptedArgs' => $instance->getAcceptedArgs(),
					'options' => $instance->getOptions(),
					'method' => null,
				];
			}
		}

		foreach ($this->ref->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
			if ($method->isAbstract()) {
				continue;
			}

			if (
				$method->isConstructor() ||
				$method->isDestructor() ||
				// Starts with __
				strncmp($method->getName(), '__', strlen('__')) === 0
			) {
				continue;
			}

			foreach ($method->getAttributes(Filter::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
				$instance = $attribute->newInstance();

				$metadata[] = [
					'action' => $instance instanceof Action,
					'name' => $instance->getName(),
					'priority' => $instance->getPriority(),
					'acceptedArgs' => $instance->getAcceptedArgs(),
					'options' => $instance->getOptions(),
					'method' => $method->getName(),
				];
			}
		}

		return $metadata;
	}
}
