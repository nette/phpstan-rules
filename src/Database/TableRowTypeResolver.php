<?php declare(strict_types=1);

namespace Nette\PHPStan\Database;

use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use function is_string;


/**
 * Resolves database table names to entity row class types and column names to row properties,
 * following the same mapping configuration as Nette\Database\DefaultEntityMapping.
 */
class TableRowTypeResolver
{
	/** @var array<string, string> */
	private readonly array $tables;


	/**
	 * @param string|array<string, string> $tables table-to-class map; keys may contain a single '*' wildcard
	 *     and a bare '*' is a catch-all; '*' in a class name is replaced with PascalCase of the captured portion.
	 *     A table name with a schema is matched as it is and then without the schema.
	 *     A string is a shorthand for the catch-all.
	 */
	public function __construct(
		private readonly ReflectionProvider $reflectionProvider,
		string|array $tables = [],
		private readonly bool $camelCase = false,
		/** @var array<string, string> property-to-column pairs taking precedence over the camelCase conversion */
		private readonly array $except = [],
	) {
		$this->tables = is_string($tables) ? ['*' => $tables] : $tables;
	}


	/**
	 * Resolves a table name to the entity row class, or null when no mapped class exists.
	 */
	public function resolve(string $table): ?ObjectType
	{
		$className = $this->resolveClassName($table);
		return $className !== null && $this->reflectionProvider->hasClass($className)
			? new ObjectType($className)
			: null;
	}


	/**
	 * Translates a column name to the name of the row property.
	 */
	public function getPropertyName(string $column): string
	{
		$property = array_search($column, $this->except, strict: true);
		return match (true) {
			is_string($property) => $property,
			$this->camelCase => lcfirst($this->toPascalCase($column)),
			default => $column,
		};
	}


	private function resolveClassName(string $table): ?string
	{
		$bareTable = (string) preg_replace('#^.*\.#', '', $table); // without schema
		$class = $this->tables[$table] ?? $this->tables[$bareTable] ?? null;
		if ($class !== null) {
			return $this->expandClass($class, $bareTable);
		}

		foreach ($this->tables as $pattern => $class) {
			if (!str_contains($pattern, '*')) {
				continue;
			}
			$regex = '#^' . str_replace('\*', '(.*)', preg_quote($pattern, '#')) . '$#D';
			if (preg_match($regex, $table, $m) || preg_match($regex, $bareTable, $m)) {
				return $this->expandClass($class, $m[1]);
			}
		}

		return null;
	}


	private function expandClass(string $class, string $capture): string
	{
		return str_contains($class, '*')
			? str_replace('*', $this->toPascalCase($capture), $class)
			: $class;
	}


	private function toPascalCase(string $name): string
	{
		$name = (string) preg_replace('#^.*\.#', '', $name); // strip schema prefix
		return str_replace(' ', '', ucwords(strtr($name, '_', ' ')));
	}
}
