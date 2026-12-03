<?php declare(strict_types=1);

use Nette\Schema\Elements\{ArrayType, NumberType, StringType, Type};
use Nette\Schema\Expect;
use function PHPStan\Testing\assertType;

// A constant expression is resolved to the element it builds
assertType(StringType::class, Expect::type('string'));
assertType(NumberType::class, Expect::type('int'));
assertType(NumberType::class, Expect::type('int|float'));
assertType(ArrayType::class, Expect::type('list'));
assertType(Type::class, Expect::type('int|string'));
assertType(Type::class, Expect::type(DateTime::class));


// A non-constant expression keeps the declared type
function nonConstant(string $expr): void
{
	assertType(Type::class, Expect::type($expr));
}
