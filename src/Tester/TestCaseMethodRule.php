<?php declare(strict_types=1);

namespace Nette\PHPStan\Tester;

use PhpParser\Node;
use PhpParser\Node\{Arg, Attribute, Name};
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\{ClassReflection, ReflectionProvider};
use PHPStan\Rules\{IdentifierRuleError, Rule, RuleErrorBuilder};
use Tester\TestCase;
use function count, sprintf;


/**
 * Reports test methods of Tester\TestCase that would fail before running: missing or private data providers,
 * arguments without a data provider, non-public test methods and invalid #[Throws] attributes.
 * @implements Rule<InClassMethodNode>
 */
final class TestCaseMethodRule implements Rule
{
	private const
		DataProviderAttribute = 'Tester\Attributes\DataProvider',
		ThrowsAttribute = 'Tester\Attributes\Throws',
		MethodPattern = '#^test[A-Z0-9_]#';


	public function __construct(
		private readonly ReflectionProvider $reflectionProvider,
	) {
	}


	public function getNodeType(): string
	{
		return InClassMethodNode::class;
	}


	public function processNode(Node $node, Scope $scope): array
	{
		$class = $node->getClassReflection();
		$method = $node->getMethodReflection();
		$classMethod = $node->getOriginalNode();
		if (
			!$class->is(TestCase::class)
			|| !preg_match(self::MethodPattern, $method->getName())
			|| $classMethod->isAbstract() // Tester runs the implementation, which is checked on its own
		) {
			return [];
		}

		$testName = sprintf('%s::%s()', $class->getDisplayName(), $method->getName());
		if (!$method->isPublic()) {
			return [self::error("Test method $testName must be public, otherwise Tester fails to run it.", 'methodNotPublic')];
		}

		$errors = [];
		$attributes = $this->findAttributes($classMethod, self::DataProviderAttribute);
		$providers = $attributes // attributes take precedence over the docblock
			? array_filter(
				array_map(fn(Attribute $attribute): ?string => $this->resolveDataProvider($attribute, $scope), $attributes),
				static fn(?string $provider): bool => $provider !== null,
			)
			: self::parseDataProviderAnnotations($method->getDocComment() ?? '');

		foreach ($providers as $provider) {
			$errors[] = $this->checkDataProvider($class, $testName, $provider);
		}

		if (!$attributes && !$providers) {
			foreach ($method->getOnlyVariant()->getParameters() as $parameter) {
				if (!$parameter->isOptional()) {
					$errors[] = self::error(
						"Test method $testName has required parameters, but no data provider is configured.",
						'dataProviderMissing',
					);
					break;
				}
			}
		}

		foreach ($this->findAttributes($classMethod, self::ThrowsAttribute) as $attribute) {
			$errors[] = $this->checkThrows($attribute, $testName, $scope);
		}

		return array_values(array_filter($errors));
	}


	private function checkDataProvider(ClassReflection $class, string $testName, string $provider): ?IdentifierRuleError
	{
		if (str_contains($provider, '.')) {
			return $this->checkDataProviderFile($class, $testName, $provider);

		} elseif ($provider === '') {
			return self::error("Data provider of test method $testName is empty.", 'dataProviderInvalid');

		} elseif (preg_match('#\s#', $provider)) {
			return self::error(
				"Data provider '$provider' of test method $testName is invalid, a query can be used only with a data provider file.",
				'dataProviderInvalid',
			);

		} elseif ($class->hasNativeMethod('__call')) {
			return null; // the provider may be handled by __call()
		}

		$providerName = sprintf('%s::%s()', $class->getDisplayName(), $provider);
		if (!$class->hasNativeMethod($provider)) {
			return $class->isAbstract()
				? null // the method may be declared in a subclass
				: self::error("Data provider method $providerName of test method $testName does not exist.", 'dataProviderNotFound');
		}

		$method = $class->getNativeMethod($provider);
		if ($method->getDeclaringClass()->getName() === TestCase::class) {
			return self::error(
				"Data provider method $providerName of test method $testName is a method of Tester\\TestCase, not a data provider.",
				'dataProviderInvalid',
			);
		}

		return $method->isPrivate() // Tester calls the provider from the scope of Tester\TestCase
			? self::error("Data provider method $providerName of test method $testName must not be private.", 'dataProviderPrivate')
			: null;
	}


	/**
	 * The file is resolved relative to the runtime class, which may be a subclass in another directory.
	 */
	private function checkDataProviderFile(
		ClassReflection $class,
		string $testName,
		string $provider,
	): ?IdentifierRuleError
	{
		// mirrors Tester\DataProvider::parseAnnotation(), the optional flag '?' is ignored by TestCase
		if (!preg_match('#^\??\s*([^,\s]+)#', $provider, $m)) {
			return self::error("Data provider '$provider' of test method $testName is invalid.", 'dataProviderInvalid');
		}

		$classFile = $class->getFileName();
		return $class->isAbstract() || $classFile === null || is_file(dirname($classFile) . DIRECTORY_SEPARATOR . $m[1])
			? null
			: self::error("Data provider file '$m[1]' of test method $testName does not exist.", 'dataProviderFileNotFound');
	}


	private function checkThrows(Attribute $attribute, string $testName, Scope $scope): ?IdentifierRuleError
	{
		$arg = self::findArgument($attribute, 0, 'class');
		if ($arg === null) {
			return null;
		}

		// an integer is the value of an E_* constant
		foreach ($scope->getType($arg->value)->getConstantStrings() as $constantString) {
			$value = $constantString->getValue();
			if (preg_match('#^E_[A-Z_]+$#D', $value)) {
				if (!$this->reflectionProvider->hasConstant(new Name\FullyQualified($value), null)) {
					return self::error(
						"Attribute #[Throws] of test method $testName refers to an unknown error constant $value.",
						'throwsInvalid',
					);
				}
			} elseif (!$this->reflectionProvider->hasClass($value)) {
				return self::error("Attribute #[Throws] of test method $testName refers to an unknown class $value.", 'throwsInvalid');

			} elseif (!$this->reflectionProvider->getClass($value)->is(\Throwable::class)) {
				return self::error(
					"Attribute #[Throws] of test method $testName refers to class $value, which is not Throwable.",
					'throwsInvalid',
				);
			}
		}

		return null;
	}


	/**
	 * Mirrors the @dataProvider handling of Tester\Helpers::parseDocComment().
	 * @return list<string>
	 */
	private static function parseDataProviderAnnotations(string $docComment): array
	{
		if (!preg_match('#^/\*\*(.*?)\*/#ms', $docComment, $content)) {
			return [];
		}

		preg_match_all('#^[ \t*]*@(\w+)([^\w\r\n].*)?#mi', $content[1], $matches, PREG_SET_ORDER);
		$providers = [];
		foreach ($matches as $match) {
			if (strtolower($match[1]) === 'dataprovider') {
				$providers[] = trim($match[2] ?? '');
			}
		}

		return $providers;
	}


	/**
	 * Mirrors Tester\TestCase::resolveTestMeta(), returns null if the provider cannot be resolved statically.
	 */
	private function resolveDataProvider(Attribute $attribute, Scope $scope): ?string
	{
		$provider = self::resolveString(self::findArgument($attribute, 0, 'provider'), $scope);
		$queryArg = self::findArgument($attribute, 1, 'query');
		if ($provider === null || $queryArg === null) {
			return $provider;
		}

		$query = self::resolveString($queryArg, $scope);
		return match ($query) {
			null => null,
			'' => $provider,
			default => "$provider $query",
		};
	}


	private static function resolveString(?Arg $arg, Scope $scope): ?string
	{
		$strings = $arg === null ? [] : $scope->getType($arg->value)->getConstantStrings();
		return count($strings) === 1 ? $strings[0]->getValue() : null;
	}


	/**
	 * @return list<Attribute>
	 */
	private function findAttributes(Node\Stmt\ClassMethod $method, string $attributeClass): array
	{
		// nette/tester < 2.7 does not know the attributes and ignores them
		if (!$this->reflectionProvider->hasClass($attributeClass)) {
			return [];
		}

		$attributes = [];
		foreach ($method->attrGroups as $group) {
			foreach ($group->attrs as $attribute) {
				if (strcasecmp($attribute->name->toString(), $attributeClass) === 0) {
					$attributes[] = $attribute;
				}
			}
		}

		return $attributes;
	}


	private static function findArgument(Attribute $attribute, int $position, string $name): ?Arg
	{
		foreach ($attribute->args as $i => $arg) {
			if ($arg->name === null ? $i === $position : $arg->name->toString() === $name) {
				return $arg;
			}
		}

		return null;
	}


	private static function error(string $message, string $identifier): IdentifierRuleError
	{
		return RuleErrorBuilder::message($message)
			->identifier("nette.tester.$identifier")
			->build();
	}
}
