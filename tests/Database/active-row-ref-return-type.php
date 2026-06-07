<?php declare(strict_types=1);

use Nette\Database\Table\ActiveRow;
use function PHPStan\Testing\assertType;


class RefEventRow extends ActiveRow
{
}


/**
 * @property-read int $eventId
 * @property-read int|null $optionalEventId
 * @property-read int $address2
 */
class RefOrderRow extends ActiveRow
{
}


function testRef(ActiveRow $row): void
{
	// Generic ActiveRow has no column type info -> stays nullable (safe default)
	assertType('RefEventRow|null', $row->ref('ref_event'));

	// With throughColumn, but caller column nullability is unknown -> nullable
	assertType('RefEventRow|null', $row->ref('ref_event', 'event_id'));

	// Schema-qualified table name
	assertType('RefEventRow|null', $row->ref('public.ref_event', 'event_id'));

	// Unknown table -> falls back to declared return type
	assertType('Nette\Database\Table\ActiveRow|null', $row->ref('unknown'));
}


function testRefNullability(RefOrderRow $order): void
{
	// Non-nullable FK column -> referenced row is guaranteed to exist
	assertType('RefEventRow', $order->ref('ref_event', 'event_id'));

	// Nullable FK column -> referenced row may be null
	assertType('RefEventRow|null', $order->ref('ref_event', 'optional_event_id'));

	// Column mapped through the except map
	assertType('RefEventRow', $order->ref('ref_event', 'address_2'));

	// Unknown column on caller -> nullable (safe default)
	assertType('RefEventRow|null', $order->ref('ref_event', 'missing_column'));
}


class RefInvoiceRow extends ActiveRow
{
}


/**
 * @property-read RefEventRow $ref_event
 * @property-read RefEventRow|null $follow_up
 * @property-read RefEventRow $ref_ticket
 * @property-read string $ref_order
 * @property-read ActiveRow $ref_invoice
 */
class RefTicketRow extends ActiveRow
{
	public function getEvent(): RefEventRow
	{
		assertType('RefEventRow', $this->ref('ref_event'));
		return $this->ref('ref_event');
	}
}


function testRefWithoutColumn(RefTicketRow $ticket): void
{
	// The same relation as the property -> its nullability
	assertType('RefEventRow', $ticket->ref('ref_event'));
	assertType('RefEventRow|null', $ticket->ref('follow_up'));

	// The key is a name of the relation, not of the table -> class of the property
	assertType('RefEventRow', $ticket->ref('ref_ticket'));

	// Property without an entity class -> key taken as the table name
	assertType('RefOrderRow|null', $ticket->ref('ref_order'));
	assertType('RefInvoiceRow|null', $ticket->ref('ref_invoice'));

	// With throughColumn the key is always the table name
	assertType('RefTicketRow|null', $ticket->ref('ref_ticket', 'missing_column'));
}
