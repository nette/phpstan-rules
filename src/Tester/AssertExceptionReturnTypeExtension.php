<?php declare(strict_types=1);

namespace Nette\PHPStan\Tester;

use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\{MethodReflection, ParametersAcceptorSelector};
use PHPStan\Type\{DynamicStaticMethodReturnTypeExtension, Type, TypeCombinator};
use Tester\Assert;
use function in_array;


/**
 * Assert::exception() and Assert::throws() fail unless an exception of the given class is thrown,
 * so they never return null.
 */
final class AssertExceptionReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{
	public function getClass(): string
	{
		return Assert::class;
	}


	public function isStaticMethodSupported(MethodReflection $methodReflection): bool
	{
		return in_array($methodReflection->getName(), ['exception', 'throws'], true);
	}


	public function getTypeFromStaticMethodCall(
		MethodReflection $methodReflection,
		StaticCall $methodCall,
		Scope $scope,
	): ?Type
	{
		if ($methodCall->isFirstClassCallable()) {
			return null;
		}

		$args = $methodCall->getArgs();
		$returnType = TypeCombinator::removeNull(
			ParametersAcceptorSelector::selectFromArgs($scope, $args, $methodReflection->getVariants())->getReturnType(),
		);

		foreach ($args as $arg) {
			if ($arg->unpack) {
				return $returnType;
			}
		}

		// older nette/tester versions do not declare the return type as generic
		if (isset($args[1])) {
			$exceptionType = $scope->getType($args[1]->value)->getClassStringObjectType();
			if ($exceptionType->isObject()->yes()) {
				$returnType = TypeCombinator::intersect($returnType, $exceptionType);
			}
		}

		return $returnType;
	}
}
