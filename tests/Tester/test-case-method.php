<?php declare(strict_types=1);

use Tester\TestCase;


class TestCaseMethodsTest extends TestCase
{
	/**
	 * @dataProvider getValidData
	 */
	public static function testValidStatic(int $value): void
	{
	}


	private static function testPrivateStatic(): void
	{
	}


	public static function testStaticWithoutProvider(int $value): void
	{
	}


	/**
	 * @dataProvider getValidData
	 */
	public function testValidProvider(int $value): void
	{
	}


	/**
	 * @dataProvider getProtectedData
	 * @dataProvider getValidData
	 */
	public function testValidProtectedProviders(int $value): void
	{
	}


	/**
	 * @dataProvider data.ini, foo
	 */
	public function testValidFileProviderWithQuery(int $value): void
	{
	}


	public function testWithOptionalParameters(int $value = 1, int ...$values): void
	{
	}


	protected function testProtected(): void
	{
	}


	/**
	 * @dataProvider missingProvider
	 */
	public function testMissingProvider(int $value): void
	{
	}


	/**
	 * @dataProvider privateProvider
	 */
	public function testPrivateProvider(int $value): void
	{
	}


	/**
	 * @dataProvider getData
	 */
	public function testTestCaseMethodProvider(int $value): void
	{
	}


	/**
	 * @dataProvider missing.ini
	 */
	public function testMissingFileProvider(int $value): void
	{
	}


	/**
	 * @dataProvider ? optional-missing.ini
	 */
	public function testOptionalMissingFileProvider(int $value): void
	{
	}


	/**
	 * @dataProvider
	 */
	public function testEmptyProvider(int $value): void
	{
	}


	public function testWithoutProvider(int $value): void
	{
	}


	public function helperWithParameters(int $value): void
	{
	}


	/**
	 * @return list<array{int}>
	 */
	public function getValidData(): array
	{
		return [[1]];
	}


	/**
	 * @return list<array{int}>
	 */
	protected function getProtectedData(): array
	{
		return [[1]];
	}


	/**
	 * @return list<array{int}>
	 */
	private function privateProvider(): array
	{
		return [[1]];
	}
}


abstract class BaseTestCase extends TestCase
{
	abstract public function testImplementedWithProvider(int $value): void;


	abstract protected function testWidenedToPublic(): void;


	/**
	 * @dataProvider child.ini
	 */
	public function testFileProviderNextToSubclass(int $value): void
	{
	}


	/**
	 * @dataProvider getSubclassData
	 */
	public function testProviderDeclaredInSubclass(int $value): void
	{
	}


	/**
	 * @dataProvider getValidData
	 */
	public function testOverriddenWithoutDocComment(int $value): void
	{
	}
}


class ChildTest extends BaseTestCase
{
	/**
	 * @dataProvider getSubclassData
	 */
	public function testImplementedWithProvider(int $value): void
	{
	}


	public function testWidenedToPublic(): void
	{
	}


	public function testOverriddenWithoutDocComment(int $value): void
	{
	}


	/**
	 * @return list<array{int}>
	 */
	public function getSubclassData(): array
	{
		return [[1]];
	}
}


trait ProvidedTestMethods
{
	/**
	 * @dataProvider getTraitData
	 */
	public function testFromTrait(int $value): void
	{
	}


	/**
	 * @dataProvider missingTraitProvider
	 */
	public function testFromTraitWithMissingProvider(int $value): void
	{
	}
}


class TraitUsingTest extends TestCase
{
	use ProvidedTestMethods;

	/**
	 * @return list<array{int}>
	 */
	public function getTraitData(): array
	{
		return [[1]];
	}
}


class MagicCallTest extends TestCase
{
	/**
	 * @param array<mixed> $args
	 */
	public function __call(string $name, array $args): mixed
	{
		return [[1]];
	}


	/**
	 * @dataProvider magicData
	 */
	public function testMagicProvider(int $value): void
	{
	}
}


class NotATestCase
{
	protected function testProtected(int $value): void
	{
	}
}
