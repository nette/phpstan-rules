<?php declare(strict_types=1);

use Tester\Assert;
use function PHPStan\Testing\assertType;


class WithTarget
{
	private int $secret = 42;


	public function getSecret(): int
	{
		return $this->secret;
	}
}


class WithAssertSubclass extends Assert
{
}


class WithContext
{
	public static function testStaticContext(WithTarget $target): void
	{
		Assert::with($target, function (): void {
			assertType('WithTarget', $this);
		});
	}


	public function testObject(WithTarget $target): void
	{
		Assert::with($target, function (): void {
			assertType('WithTarget', $this);
			assertType('int', $this->secret);
		});
		Assert::with($target, fn() => assertType('WithTarget', $this));
		WithAssertSubclass::with($target, function (): void {
			assertType('WithTarget', $this);
		});
	}


	public function testNamedArguments(WithTarget $target): void
	{
		Assert::with(closure: function (): void {
			assertType('WithTarget', $this);
		}, objectOrClass: $target);
		Assert::with($target, closure: function (): void {
			assertType('WithTarget', $this);
		});
	}


	public function testClassString(WithTarget|string $any): void
	{
		Assert::with(WithTarget::class, function (): void {
			assertType('$this(WithContext)', $this);
		});
		Assert::with($any, function (): void {
			assertType('$this(WithContext)', $this);
		});
	}


	public function testUnpackedArguments(): void
	{
		Assert::with(...[new WithTarget, function (): void {
			assertType('$this(WithContext)', $this);
		}]);
	}


	public function testOtherObjects(WithTarget|stdClass $union, Countable $interface, object $object): void
	{
		Assert::with($union, function (): void {
			assertType('stdClass|WithTarget', $this);
		});
		Assert::with($interface, function (): void {
			assertType('Countable', $this);
		});
		Assert::with($object, function (): void {
			assertType('object', $this);
		});
	}
}
