<?php declare(strict_types=1);

use Nette\Database\{Explorer, Row};
use Nette\Database\Table\{ActiveRow, Selection};
use Nette\Utils\ArrayHash;
use function PHPStan\Testing\assertType;


class InsertBookingRow extends ActiveRow
{
}


/**
 * @param array<string, mixed> $data
 * @param non-empty-list<array<string, mixed>> $rows
 * @param Selection<ActiveRow> $other
 */
function testInsert(Explorer $explorer, array $data, array $rows, Selection $other): void
{
	$bookings = $explorer->table('insert_booking'); // Selection<InsertBookingRow>

	// Constant array with string keys -> single row insert into a mapped table -> concrete EntityRow
	assertType('InsertBookingRow', $bookings->insert(['name' => 'foo', 'date' => 'bar']));

	// Non-constant string-keyed array -> single row insert -> concrete EntityRow
	assertType('InsertBookingRow', $bookings->insert($data));

	// Mapped relation -> GroupedSelection<EntityRow> narrows the same way
	$booking = $bookings->insert($data);
	assertType('InsertBookingRow', $booking->related('insert_booking')->insert($data));

	// List of rows -> multi-row insert -> declared type kept
	assertType('int', $bookings->insert($rows));

	// Selection argument -> multi-row insert -> declared type kept
	assertType('int', $bookings->insert($other));
}


/**
 * @param ArrayHash<mixed> $formData
 * @param ArrayObject<string, mixed> $object
 */
function testInsertObject(Explorer $explorer, ArrayHash $formData, Row $row, ArrayObject $object): void
{
	$bookings = $explorer->table('insert_booking'); // Selection<InsertBookingRow>

	// ArrayHash, the default data of a form, and its descendant Row -> single row insert
	assertType('InsertBookingRow', $bookings->insert($formData));
	assertType('InsertBookingRow', $bookings->insert($row));

	// Any other object with string keys -> single row insert
	assertType('InsertBookingRow', $bookings->insert($object));
}
