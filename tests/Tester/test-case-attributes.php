<?php declare(strict_types=1);

use Tester\Attributes\{DataProvider, Throws};
use Tester\TestCase;


class AttributesTest extends TestCase
{
	#[DataProvider('getValidData')]
	#[DataProvider('data.ini', 'foo')]
	#[DataProvider(query: '', provider: 'getValidData')]
	public function testValidAttributeProviders(int $value): void
	{
	}


	#[DataProvider('missingAttributeProvider')]
	public function testMissingAttributeProvider(int $value): void
	{
	}


	#[DataProvider('getValidData', 'foo')]
	public function testMethodProviderWithQuery(int $value): void
	{
	}


	#[DataProvider('getValidData', '>= 1.0')]
	public function testMethodProviderWithDottedQuery(int $value): void
	{
	}


	/**
	 * @dataProvider getValidData
	 */
	#[DataProvider('missingAttributeProvider2')]
	public function testAttributeTakesPrecedence(int $value): void
	{
	}


	#[Throws(MissingException::class)]
	public function testThrowsUnknownClass(): void
	{
	}


	#[Throws(stdClass::class)]
	public function testThrowsNotThrowable(): void
	{
	}


	#[Throws('E_UNKNOWN')]
	public function testThrowsUnknownErrorConstant(): void
	{
	}


	#[Throws(LogicException::class, 'message')]
	public function testThrowsClass(): void
	{
	}


	#[Throws('\LogicException')]
	public function testThrowsClassWithLeadingBackslash(): void
	{
	}


	#[Throws('E_WARNING')]
	public function testThrowsErrorConstantName(): void
	{
	}


	#[Throws(E_NOTICE)]
	public function testThrowsErrorConstantValue(): void
	{
	}


	/**
	 * @return list<array{int}>
	 */
	public function getValidData(): array
	{
		return [[1]];
	}
}
