<?php declare(strict_types=1);

use Nette\Database\Table\ActiveRow;
use function PHPStan\Testing\assertType;


class RefEventRow extends ActiveRow
{
}


/**
 * @property-read int $event_id
 * @property-read mixed $untyped_id
 */
class RefRawRow extends ActiveRow
{
}


function testRefRawColumnNames(RefRawRow $row): void
{
	// Without camelCase the property is named by the raw column
	assertType('RefEventRow', $row->ref('ref_event', 'event_id'));

	// Property without a concrete type (mixed) -> stays nullable (safe default)
	assertType('RefEventRow|null', $row->ref('ref_event', 'untyped_id'));
}
