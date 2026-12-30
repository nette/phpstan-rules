<?php declare(strict_types=1);

namespace Nette\PHPStan\Tester;

use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\{MethodReflection, ParameterReflection};
use PHPStan\Type\{StaticMethodParameterClosureThisExtension, Type};
use Tester\Assert;


/**
 * Assert::with() binds the closure to the given object, so $this refers to it
 * and its private and protected members are accessible.
 */
final class AssertWithClosureThisExtension implements StaticMethodParameterClosureThisExtension
{
	public function isStaticMethodSupported(MethodReflection $methodReflection, ParameterReflection $parameter): bool
	{
		return $methodReflection->getDeclaringClass()->getName() === Assert::class
			&& $methodReflection->getName() === 'with'
			&& $parameter->getName() === 'closure';
	}


	public function getClosureThisTypeFromStaticMethodCall(
		MethodReflection $methodReflection,
		StaticCall $methodCall,
		ParameterReflection $parameter,
		Scope $scope,
	): ?Type
	{
		// the arguments are not normalized here
		foreach ($methodCall->getArgs() as $position => $arg) {
			if ($arg->unpack) {
				return null;
			}

			if ($arg->name === null ? $position === 0 : $arg->name->toString() === 'objectOrClass') {
				// a class-string binds the closure statically, there is no $this to specify
				$type = $scope->getType($arg->value);
				return $type->isObject()->yes() ? $type : null;
			}
		}

		return null;
	}
}
