<?php declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use Composer\InstalledVersions;
use Nette\PHPStan\Tester\TypeAssert;

// Php
TypeAssert::assertTypes(__DIR__ . '/Php/failing-return-type.php');
TypeAssert::assertNoErrors(__DIR__ . '/Php/arrow-function-void.php', [__DIR__ . '/Php/arrow-function-void.neon']);
TypeAssert::assertNoErrors(__DIR__ . '/Php/closure-type-check.php');
TypeAssert::assertTypes(__DIR__ . '/Php/interface-property-tag.php');
TypeAssert::assertNoErrors(__DIR__ . '/Php/interface-property-tag-clean.php');

// Application
TypeAssert::assertErrors(__DIR__ . '/Application/rethrow-abort-exception.php', [
	'nette.abortException on line 14',
	'nette.abortException on line 85',
]);

// Assets
TypeAssert::assertTypes(__DIR__ . '/Assets/get-mapper-return-type.php', [__DIR__ . '/Assets/assets-mapper-mapping.neon']);
TypeAssert::assertTypes(__DIR__ . '/Assets/mapper-get-asset-return-type.php', [__DIR__ . '/Assets/assets-mapper-mapping.neon']);
TypeAssert::assertTypes(__DIR__ . '/Assets/registry-get-asset-return-type.php', [__DIR__ . '/Assets/assets-mapper-mapping.neon']);

// ComponentModel
TypeAssert::assertTypes(__DIR__ . '/ComponentModel/get-component-return-type.php');

// Database
TypeAssert::assertTypes(__DIR__ . '/Database/explorer-table-return-type.php', [__DIR__ . '/Database/database-row-mapping.neon']);
TypeAssert::assertTypes(__DIR__ . '/Database/active-row-related-return-type.php', [__DIR__ . '/Database/database-row-mapping.neon']);
TypeAssert::assertTypes(__DIR__ . '/Database/active-row-ref-return-type.php', [__DIR__ . '/Database/database-row-mapping.neon']);
TypeAssert::assertTypes(__DIR__ . '/Database/active-row-ref-raw-columns.php', [__DIR__ . '/Database/database-row-mapping-raw.neon']);
TypeAssert::assertTypes(__DIR__ . '/Database/selection-insert-return-type.php', [__DIR__ . '/Database/database-row-mapping.neon']);
if (version_compare((string) InstalledVersions::getVersion('nette/database'), '3.3', '>=')) { // 3.2 declares another type and has no enum()
	TypeAssert::assertTypes(__DIR__ . '/Database/selection-insert-declared-type.php', [__DIR__ . '/Database/database-row-mapping.neon']);
	TypeAssert::assertTypes(__DIR__ . '/Database/active-row-enum-return-type.php', [__DIR__ . '/Database/property-hooks.neon']);
	TypeAssert::assertErrors(__DIR__ . '/Database/active-row-enum-return-type.php', [
		'method.nonObject on line 52',
		'return.type on line 53',
	], [__DIR__ . '/Database/property-hooks.neon']);
}

// DI
TypeAssert::assertNoErrors(__DIR__ . '/DI/inject-property.php');
TypeAssert::assertNoErrors(__DIR__ . '/DI/compatibility-alias.php');
TypeAssert::assertErrors(__DIR__ . '/DI/hook-method.php', [
	'method.unused on line 41',
	'method.unused on line 46',
	'method.unused on line 55',
]);

// Forms
TypeAssert::assertTypes(__DIR__ . '/Forms/form-component-return-type.php');

// Schema
TypeAssert::assertTypes(__DIR__ . '/Schema/expect-array-return-type.php');
TypeAssert::assertTypes(__DIR__ . '/Schema/expect-type-return-type.php');

// Tester
TypeAssert::assertTypes(__DIR__ . '/Tester/assert-type-narrowing.php');
TypeAssert::assertTypes(__DIR__ . '/Tester/assert-in-function.php');
TypeAssert::assertTypes(__DIR__ . '/Tester/assert-type-with-custom-class.php');
TypeAssert::assertErrors(__DIR__ . '/Tester/test-case-method.php', [
	'method.unused on line 16',
	'nette.tester.methodNotPublic on line 16',
	'nette.tester.dataProviderMissing on line 21',
	'nette.tester.methodNotPublic on line 56',
	'nette.tester.dataProviderNotFound on line 64',
	'nette.tester.dataProviderPrivate on line 72',
	'nette.tester.dataProviderInvalid on line 80',
	'nette.tester.dataProviderFileNotFound on line 88',
	'nette.tester.dataProviderFileNotFound on line 96',
	'nette.tester.dataProviderInvalid on line 104',
	'nette.tester.dataProviderMissing on line 109',
	'method.unused on line 140',
	'nette.tester.dataProviderMissing on line 195',
	'nette.tester.dataProviderNotFound on line 223',
]);
TypeAssert::assertErrors(__DIR__ . '/Tester/test-case-attributes.php', [
	'nette.tester.dataProviderNotFound on line 17',
	'nette.tester.dataProviderInvalid on line 23',
	'nette.tester.dataProviderFileNotFound on line 29',
	'nette.tester.dataProviderNotFound on line 38',
	'nette.tester.throwsInvalid on line 44',
	'class.notFound on line 44',
	'nette.tester.throwsInvalid on line 50',
	'nette.tester.throwsInvalid on line 56',
]);

// Utils
TypeAssert::assertTypes(__DIR__ . '/Utils/false-to-null-return-type.php');
TypeAssert::assertTypes(__DIR__ . '/Utils/strings-return-type.php');
TypeAssert::assertTypes(__DIR__ . '/Utils/strings-replace-closure.php');
TypeAssert::assertTypes(__DIR__ . '/Utils/strings-match-narrowing.php');
TypeAssert::assertTypes(__DIR__ . '/Utils/arrays-invoke-return-type.php');
TypeAssert::assertNoErrors(__DIR__ . '/Utils/callback-to-reflection.php');
TypeAssert::assertTypes(__DIR__ . '/Utils/html-virtual-members.php');
TypeAssert::assertErrors(__DIR__ . '/Utils/valid-regular-expression.php', [
	'nette.strings.regexpPattern on line 22',
	'nette.strings.regexpPattern on line 23',
	'nette.strings.regexpPattern on line 24',
	'nette.strings.regexpPattern on line 25',
	'nette.strings.regexpPattern on line 26',
]);
