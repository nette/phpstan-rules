<?php declare(strict_types=1);

use Tester\Assert;
use function PHPStan\Testing\assertType;


class ExceptionAssertSubclass extends Assert
{
	public static function testLateStaticBinding(): void
	{
		assertType('LogicException', static::exception(fn() => throw new LogicException, LogicException::class));
		assertType('LogicException', self::throws(fn() => throw new LogicException, LogicException::class));
	}
}


function testException(): void
{
	$e = Assert::exception(fn() => throw new LogicException, LogicException::class);
	assertType('LogicException', $e);
	assertType('string', $e->getMessage());

	assertType('Throwable', Assert::exception(fn() => throw new LogicException, Throwable::class));
	assertType('LogicException', ExceptionAssertSubclass::exception(fn() => throw new LogicException, LogicException::class));
}


function testThrows(): void
{
	assertType('LogicException', Assert::throws(fn() => throw new LogicException, LogicException::class, 'message', 1));
}


function testExceptionNamedArguments(): void
{
	assertType('LogicException', Assert::exception(class: LogicException::class, function: fn() => throw new LogicException));
	assertType('LogicException', Assert::throws(code: 1, class: LogicException::class, function: fn() => throw new LogicException));
}


/**
 * @param  class-string<LogicException>  $classString
 */
function testExceptionClassString(string $classString, string $string): void
{
	assertType('LogicException', Assert::exception(fn() => throw new LogicException, $classString));
	assertType('Throwable', Assert::exception(fn() => throw new LogicException, $string));

	$union = rand(0, 1) ? LogicException::class : RuntimeException::class;
	assertType('LogicException|RuntimeException', Assert::exception(fn() => throw new LogicException, $union));
}


/**
 * @param  array{Closure(): mixed, class-string<LogicException>}  $args
 */
function testExceptionUnpackedArguments(array $args): void
{
	assertType('LogicException', Assert::exception(...$args));
}
