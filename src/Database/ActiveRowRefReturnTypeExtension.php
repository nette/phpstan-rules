<?php declare(strict_types=1);

namespace Nette\PHPStan\Database;

use Nette\Database\Table\ActiveRow;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\{DynamicMethodReturnTypeExtension, NullType, ObjectType, Type, TypeCombinator};
use function count;


/**
 * Narrows return type of ActiveRow::ref() from ?self
 * to ?EntityRow based on table-to-entity-class mapping.
 *
 * When the foreign-key column (2nd argument) is declared as non-nullable on the
 * calling row class, the referenced row is guaranteed to exist, so the result is
 * narrowed to a non-nullable EntityRow.
 *
 * Without the column it is the same relation as the property named by the key, so the
 * type declared for that property on the calling row class takes precedence.
 */
class ActiveRowRefReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
	public function __construct(
		private readonly TableRowTypeResolver $resolver,
	) {
	}


	public function getClass(): string
	{
		return ActiveRow::class;
	}


	public function isMethodSupported(MethodReflection $methodReflection): bool
	{
		return $methodReflection->getName() === 'ref';
	}


	public function getTypeFromMethodCall(
		MethodReflection $methodReflection,
		MethodCall $methodCall,
		Scope $scope,
	): ?Type
	{
		if ($methodCall->isFirstClassCallable()) {
			return null;
		}

		$args = $methodCall->getArgs();
		if ($args === []) {
			return null;
		}

		$keyType = $scope->getType($args[0]->value);
		$constantStrings = $keyType->getConstantStrings();
		if (count($constantStrings) !== 1) {
			return null;
		}

		$key = $constantStrings[0]->getValue();
		$relationType = isset($args[1]) ? null : $this->getRelationType($key, $methodCall->var, $scope);
		if ($relationType !== null) {
			return $relationType;
		}

		$rowType = $this->resolver->resolve($key);
		if ($rowType === null) {
			return null;
		}

		if (isset($args[1]) && $this->isColumnNonNullable($args[1]->value, $methodCall->var, $scope)) {
			return $rowType;
		}

		return TypeCombinator::addNull($rowType);
	}


	/**
	 * Returns the type of the property reading the relation, or null if the calling row class
	 * does not declare it with an entity class.
	 */
	private function getRelationType(string $name, Expr $callerExpr, Scope $scope): ?Type
	{
		$callerType = $scope->getType($callerExpr);
		if (!$callerType->hasProperty($name)->yes()) {
			return null;
		}

		$type = $callerType->getProperty($name, $scope)->getReadableType();
		$rowType = TypeCombinator::removeNull($type);
		$activeRow = new ObjectType(ActiveRow::class);
		return $activeRow->isSuperTypeOf($rowType)->yes() && !$rowType->isSuperTypeOf($activeRow)->yes()
			? $type
			: null;
	}


	/**
	 * Tells whether the FK column is declared as non-nullable on the calling row class.
	 */
	private function isColumnNonNullable(Expr $columnExpr, Expr $callerExpr, Scope $scope): bool
	{
		$columnStrings = $scope->getType($columnExpr)->getConstantStrings();
		if (count($columnStrings) !== 1) {
			return false;
		}

		$property = $this->resolver->getPropertyName($columnStrings[0]->getValue());
		$callerType = $scope->getType($callerExpr);
		return $callerType->hasProperty($property)->yes()
			&& $callerType->getProperty($property, $scope)->getReadableType()->isSuperTypeOf(new NullType)->no();
	}
}
