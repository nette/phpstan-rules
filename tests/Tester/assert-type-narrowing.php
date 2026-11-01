<?php declare(strict_types=1);

use Tester\Assert;
use function PHPStan\Testing\assertType;


function testNull(int|string|null $val): void
{
	Assert::null($val);
	assertType('null', $val);
}


function testNotNull(int|string|null $val): void
{
	Assert::notNull($val);
	assertType('int|string', $val);
}


function testTrue(mixed $val): void
{
	Assert::true($val);
	assertType('true', $val);
}


function testFalse(mixed $val): void
{
	Assert::false($val);
	assertType('false', $val);
}


function testTruthy(?stdClass $val): void
{
	Assert::truthy($val);
	assertType('stdClass', $val);
}


function testFalsey(bool $val): void
{
	Assert::falsey($val);
	assertType('false', $val);
}


function testSame(int|string $val): void
{
	Assert::same(42, $val);
	assertType('42', $val);
}


function testNotSame(?int $val): void
{
	Assert::notSame(null, $val);
	assertType('int', $val);
}


function testTypeString(mixed $val): void
{
	Assert::type('string', $val);
	assertType('string', $val);
}


function testTypeInt(mixed $val): void
{
	Assert::type('int', $val);
	assertType('int', $val);
}


function testTypeFloat(mixed $val): void
{
	Assert::type('float', $val);
	assertType('float', $val);
}


function testTypeBool(mixed $val): void
{
	Assert::type('bool', $val);
	assertType('bool', $val);
}


function testTypeArray(mixed $val): void
{
	Assert::type('array', $val);
	assertType('array<mixed, mixed>', $val);
}


function testTypeCallable(mixed $val): void
{
	Assert::type('callable', $val);
	assertType('callable(): mixed', $val);
}


function testTypeObject(mixed $val): void
{
	Assert::type('object', $val);
	assertType('object', $val);
}


function testTypeScalar(mixed $val): void
{
	Assert::type('scalar', $val);
	assertType('bool|float|int|string', $val);
}


function testTypeNull(int|string|null $val): void
{
	Assert::type('null', $val);
	assertType('null', $val);
}


function testTypeList(mixed $val): void
{
	Assert::type('list', $val);
	assertType('list<mixed>', $val);
}


function testTypeClass(mixed $val): void
{
	Assert::type(stdClass::class, $val);
	assertType('stdClass', $val);
}


function testTypeInterface(mixed $val): void
{
	Assert::type(Countable::class, $val);
	assertType('Countable', $val);
}


function testTypeLeadingBackslash(mixed $val): void
{
	Assert::type('\\stdClass', $val);
	assertType('stdClass', $val);
}


function testTypeEmptyString(mixed $val): void
{
	Assert::type('', $val);
	assertType('mixed', $val);
}


/**
 * @param  array<int, mixed>  $args
 */
function testUnpackedArguments(array $args): void
{
	Assert::null(...$args);
	assertType('array<int, mixed>', $args);

	Assert::same(...$args);
	assertType('array<int, mixed>', $args);
}


function testNamedArguments(mixed $val): void
{
	Assert::null(description: 'must be null', actual: $val);
	assertType('null', $val);
}


function testUnresolvableNamedArguments(?string $description): void
{
	Assert::null(description: $description);
	assertType('string|null', $description);

	Assert::same(description: $description, expected: 1);
	assertType('string|null', $description);
}


function testTypeUnion(mixed $val): void
{
	$type = rand(0, 1) ? 'int' : 'string';
	Assert::type($type, $val);
	assertType('int|string', $val);
}


function testTypeObjectArgument(mixed $val): void
{
	Assert::type(new stdClass, $val);
	assertType('stdClass', $val);
}


function testNan(mixed $val): void
{
	Assert::nan($val);
	assertType('NAN', $val);
}


/**
 * @param  string[]  $one
 * @param  int[]  $none
 */
function testCount(array $one, array $none): void
{
	Assert::count(1, $one);
	assertType('non-empty-array<string>', $one);

	Assert::count(0, $none);
	assertType('false', reset($none));
}


/**
 * @param  array<string, int>  $val
 */
function testCountNamedArguments(array $val): void
{
	Assert::count(value: $val, count: 1);
	assertType('non-empty-array<string, int>', $val);
}


/**
 * @param  ArrayObject<int, string>  $object
 * @param  object{items: string[]}  $shape
 * @param  ArrayObject<int, object{items: string[]}>  $shapes
 */
function testCountOfChangeableValue(ArrayObject $object, object $shape, ArrayObject $shapes): void
{
	Assert::count(1, $object->getArrayCopy());
	assertType('array<int, string>', $object->getArrayCopy());

	Assert::count(1, $shape->items);
	assertType('array<string>', $shape->items);

	Assert::count(1, $shapes->offsetGet(0)->items);
	assertType('array<string>', $shapes->offsetGet(0)->items);
}


/**
 * @param  array{foo?: int, bar: string}  $shape
 * @param  array<string, int>  $array
 */
function testHasKey(array $shape, array $array): void
{
	Assert::hasKey('foo', $shape);
	assertType('array{foo: int, bar: string}', $shape);

	Assert::hasKey('foo', $array);
	assertType("non-empty-array<string, int>&hasOffset('foo')", $array);
}


/**
 * @param  array{foo?: int, bar: string}  $shape
 * @param  array<string, int>  $array
 */
function testHasNotKey(array $shape, array $array): void
{
	Assert::hasNotKey('foo', $shape);
	assertType('array{bar: string}', $shape);

	Assert::hasNotKey('foo', $array);
	assertType('array<string, int>', $array);
}


/**
 * @param  ArrayObject<string, int>  $object
 * @param  object{items: array<string, int>}  $shape
 */
function testKeysOfChangeableValue(ArrayObject $object, object $shape): void
{
	Assert::hasKey('foo', $object->getArrayCopy());
	assertType('array<string, int>', $object->getArrayCopy());

	Assert::hasNotKey('foo', $object->getArrayCopy());
	assertType('array<string, int>', $object->getArrayCopy());

	Assert::hasKey('foo', $shape->items);
	assertType('array<string, int>', $shape->items);

	Assert::hasNotKey('foo', $shape->items);
	assertType('array<string, int>', $shape->items);
}


function testFailTerminates(?int $val): void
{
	if ($val === null) {
		Assert::fail('must not be null');
	}
	assertType('int', $val);
}
