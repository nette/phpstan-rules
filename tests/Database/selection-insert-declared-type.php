<?php declare(strict_types=1);

use Nette\Database\Explorer;
use Nette\Database\Table\{ActiveRow, Selection};
use Nette\Utils\ArrayHash;
use function PHPStan\Testing\assertType;


class InsertOrderRow extends ActiveRow
{
}


/**
 * @param array<mixed> $data
 * @param iterable<string, mixed> $iterable
 * @param Selection<ActiveRow>|ArrayHash<mixed> $selectionOrRow
 * @param ArrayObject<int, array<string, mixed>> $rows
 */
function testInsertUncertain(
	Explorer $explorer,
	array $data,
	iterable $iterable,
	Selection|ArrayHash $selectionOrRow,
	ArrayObject $rows,
): void
{
	$orders = $explorer->table('insert_order'); // Selection<InsertOrderRow>

	// Array of unknown keys may be a list of rows
	assertType('InsertOrderRow|int|null', $orders->insert($data));

	// Iterable may be a Selection
	assertType('InsertOrderRow|int|null', $orders->insert($iterable));
	assertType('InsertOrderRow|int|null', $orders->insert($selectionOrRow));

	// Object with integer keys is a list of rows
	assertType('InsertOrderRow|null', $orders->insert($rows));
}


/** Bare ActiveRow (unmapped table) keeps the declared T|null. */
function testInsertUnmapped(Explorer $explorer): void
{
	$unknown = $explorer->table('unknown_table'); // Selection<ActiveRow>

	assertType('Nette\Database\Table\ActiveRow|null', $unknown->insert(['name' => 'foo']));
}
