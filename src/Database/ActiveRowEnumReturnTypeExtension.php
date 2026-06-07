<?php declare(strict_types=1);

namespace Nette\PHPStan\Database;

use Nette\Database\Table\ActiveRow;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\{MethodReflection, ParametersAcceptorSelector};
use PHPStan\Reflection\Php\PhpMethodFromParserNodeReflection;
use PHPStan\Type\{DynamicMethodReturnTypeExtension, NullType, Type, TypeCombinator, TypeUtils};


/**
 * Makes the null in the return type of ActiveRow::enum() optional inside a hook of a property
 * declared with a non-nullable enum: such a property says that the column is NOT NULL.
 * The null is not removed, so a nullable column may still be given a default by the ?? operator.
 */
class ActiveRowEnumReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
	public function getClass(): string
	{
		return ActiveRow::class;
	}


	public function isMethodSupported(MethodReflection $methodReflection): bool
	{
		return $methodReflection->getName() === 'enum';
	}


	public function getTypeFromMethodCall(
		MethodReflection $methodReflection,
		MethodCall $methodCall,
		Scope $scope,
	): ?Type
	{
		$hook = $scope->getFunction();
		if (
			$methodCall->isFirstClassCallable()
			|| !$hook instanceof PhpMethodFromParserNodeReflection
			|| !$hook->isPropertyHook()
		) {
			return null;
		}

		$type = ParametersAcceptorSelector::selectFromArgs(
			$scope,
			$methodCall->getArgs(),
			$methodReflection->getVariants(),
		)->getReturnType();
		$propertyType = $hook->getReturnType();
		return $propertyType->isSuperTypeOf(new NullType)->no()
			&& $propertyType->isSuperTypeOf(TypeCombinator::removeNull($type))->yes()
			? TypeUtils::toBenevolentUnion($type)
			: null;
	}
}
