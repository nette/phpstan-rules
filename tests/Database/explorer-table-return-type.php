<?php declare(strict_types=1);

use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use function PHPStan\Testing\assertType;


class BookingRow extends ActiveRow
{
}

class EventVideoRow extends ActiveRow
{
}

class CustomEntity extends ActiveRow
{
}

class ForumTopicEntity extends ActiveRow
{
}

class AuditLogEntity extends ActiveRow
{
}


function testExplorerTable(Explorer $explorer): void
{
	// Convention-based resolution
	assertType(
		'Nette\Database\Table\Selection<BookingRow>',
		$explorer->table('booking'),
	);

	// Multi-word table name (snake_case -> PascalCase)
	assertType(
		'Nette\Database\Table\Selection<EventVideoRow>',
		$explorer->table('event_video'),
	);

	// Schema-qualified table name -> schema prefix is not part of the class name
	assertType(
		'Nette\Database\Table\Selection<BookingRow>',
		$explorer->table('public.booking'),
	);

	// Explicit table override
	assertType(
		'Nette\Database\Table\Selection<CustomEntity>',
		$explorer->table('custom_table'),
	);

	// Schema-qualified table name matches keys without the schema
	assertType(
		'Nette\Database\Table\Selection<CustomEntity>',
		$explorer->table('public.custom_table'),
	);
	assertType(
		'Nette\Database\Table\Selection<ForumTopicEntity>',
		$explorer->table('public.forum_topic'),
	);

	// Key with a schema matches only a table name with it
	assertType(
		'Nette\Database\Table\Selection<AuditLogEntity>',
		$explorer->table('audit.log'),
	);
	assertType(
		'Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>',
		$explorer->table('log'),
	);

	// Unknown table -> falls back to declared return type
	assertType(
		'Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>',
		$explorer->table('unknown_table'),
	);
}
