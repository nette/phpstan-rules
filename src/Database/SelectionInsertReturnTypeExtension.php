<?php declare(strict_types=1);

namespace Nette\PHPStan\Database;

use Nette\Database\Table\{ActiveRow, Selection};
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\{DynamicMethodReturnTypeExtension, ObjectType, Type};


/**
 * Narrows return type of Selection::insert() (and GroupedSelection::insert()) for a single row
 * from T|null to the mapped EntityRow. The null stands for a row that cannot be identified by
 * its primary key, and a table mapped to an entity class is taken to have one.
 */
class SelectionInsertReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
	public function getClass(): string
	{
		return Selection::class;
	}


	public function isMethodSupported(MethodReflection $methodReflection): bool
	{
		return $methodReflection->getName() === 'insert';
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

		// a list of rows or a Selection inserts many rows and returns their count
		$argType = $scope->getType($args[0]->value);
		$keyType = $argType->getIterableKeyType();
		$isSingleRow = match (true) {
			$argType->isArray()->yes() => $keyType->isString()->yes(),
			$argType->isObject()->yes() => !$keyType->isInteger()->yes() // ArrayHash declares its keys as int|string
				&& (new ObjectType(Selection::class))->isSuperTypeOf($argType)->no(),
			default => false,
		};
		if (!$isSingleRow) {
			return null;
		}

		// the bare ActiveRow of an unmapped table keeps the declared T|null
		$rowType = $scope->getType($methodCall->var)->getTemplateType(Selection::class, 'T');
		$activeRow = new ObjectType(ActiveRow::class);
		return $activeRow->isSuperTypeOf($rowType)->yes() && !$rowType->isSuperTypeOf($activeRow)->yes()
			? $rowType
			: null;
	}
}
