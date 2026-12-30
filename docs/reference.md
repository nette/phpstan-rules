# Extension reference

A catalog of every rule and type extension in this package, one entry each: its
PHPStan interface type, what it does, and which NEON file registers it. The
cross-cutting mechanics (the component-tree resolver, the type-extension vocabulary,
`RemoveFailingReturnType`, and the test harness) are in [internals.md](internals.md).

When you add a new extension, add a section here (see AGENTS.md workflow).

## PHP-level extensions (`extension-php.neon`)

### ClosureTypeCheckIgnoreExtension

`IgnoreErrorExtension`. Suppresses `expr.resultUnused` for the runtime type-validation
pattern `(function(Type ...$p) {})(...$args)`.

### Interface `@property` tag support

PHPStan core ignores `@property`/`@property-read` tags on interfaces:
`ClassReflection::hasProperty()` consults `PropertiesClassReflectionExtension`s only when
`allowsDynamicProperties()` is true, which on PHP 8.2+ requires `__get`/`__set`/`__isset` -
so a plain interface (e.g. `Nette\Assets\Asset` with `@property-read string $url`) yields
`property.notFound` and a custom properties extension is never even called. The workaround
is a pair of extensions sharing `InterfacePropertyTagResolver` (a plain service):

- `InterfacePropertyTagTypeExtension` (`ExpressionTypeResolverExtension`) resolves the type
  of a `PropertyFetch` whose var type's class reflections all lack the native property but
  declare (directly or via an implemented/extended interface) a readable `@property` tag -
  returns the union of tag types. Bails when `$scope->hasExpressionType($expr)` is yes, so a
  narrowed type wins; also bails when any reflection resolves the property natively. Nullsafe
  reads are covered automatically. Since PHPStan 2.3 a narrowing by removal (`!== null`,
  truthiness) starts from the property reflection, skipping this extension, so it yields
  `*ERROR*`; narrowing by intersection (`is_string()`, `=== null`) still works
  ([phpstan#15931](https://github.com/phpstan/phpstan/issues/15931)).
- `InterfacePropertyTagIgnoreExtension` (`IgnoreErrorExtension`) suppresses `property.notFound`
  on `PropertyFetch`/`NullsafePropertyFetch` nodes for which the resolver finds a tag type.
  Writes (virtual `PropertyAssignNode`) are deliberately not suppressed - the tags are read
  contracts.

Motivated by nette/assets but registered as generic PHP-level behaviour.

### RemoveFailingReturnTypeExtension

`ExpressionTypeResolverExtension`. Removes `|false` (or `|null` for `preg_*`) from return
types of native PHP functions/methods whose error return value is trivial or outdated.
Handles `FuncCall`/`MethodCall`/`StaticCall` in one class; flat NEON allowlist (plain names
for functions, `Class::method` for methods). Runs before all `DynamicReturnTypeExtension`s,
delegates to them via `DynamicReturnTypeExtensionRegistry`, then strips `|false`. For
`preg_replace`/`preg_replace_callback`/`preg_replace_callback_array`/`preg_filter` it strips
`|null` (null on PCRE error). See internals for the re-run-then-subtract detail and the
`//u` UTF-8 special case.

## Nette-package extensions (`extension-nette.neon`)

### ExpectArrayReturnTypeExtension

`DynamicStaticMethodReturnTypeExtension`. Narrows `Expect::array()` from `Structure|ArrayType` (`Structure|Type` up to 1.3):
all values implement `Schema` → `Structure`; no arg / null / empty array / non-Schema values →
the plain array element, which `Expect::array()` itself is asked for, so it follows the
installed nette/schema (`Type` up to 1.3, `ArrayType` later); mixed/unknown → declared union.

### ExpectTypeReturnTypeExtension

`DynamicStaticMethodReturnTypeExtension`. Narrows `Expect::type()` to the element a constant
expression builds, so `Expect::type('int')` is a `NumberType` and `Expect::type('int|string')`
an `AnyOf` (since 2.0). It asks `Expect::type()` itself instead of reading the expression, so the answer
follows the installed nette/schema - up to 1.3 every expression is a plain `Type`, later
versions have kind-specific subclasses. A non-constant expression, or one the installed
version refuses, keeps the declared type.

### ArrowFunctionVoidIgnoreExtension

`IgnoreErrorExtension`. Suppresses `argument.type` when an arrow function (always returns a
value) is passed to a parameter typed `Closure(): void`. Affected functions/methods are a
flat NEON list (plain names for functions like `testException`, `Class::method` for methods
like `Tester\Assert::exception`).

### FalseToNullReturnTypeExtension

`DynamicStaticMethodReturnTypeExtension`. Narrows `Helpers::falseToNull()` from `mixed`:
removes `false`, adds `null` (`string|false` → `string|null`, `false` → `null`).

### StringsRegexHelper (Utils, shared service)

Consolidates the PREG regex logic shared by the Strings extensions to stop flag mapping
drifting. Instance, matcher-backed: `matchShape()` (for `match()`), `matchAllShape()` (for
`matchAll()`) - build the PREG flag mask and call `RegexArrayShapeMatcher`. `matchShape()`
passes `wasMatched = Yes` (shape of a successful match; the caller adds `|null` for the
no-match case), `matchAllShape()` passes `Maybe` (the result may be an empty list; `Yes`
would make PHPStan infer `non-empty-list`). Injected into `StringsReturnTypeExtension` and
`StringsReplaceClosureTypeExtension`. Static, stateless: `resolveFlag()` (boolean arg by
name/position), `findArg()` (arg by name or index) - used by `ValidRegularExpressionRule`
without pulling in the matcher. `StringsMatchTypeSpecifyingExtension` injects
`RegexArrayShapeMatcher` directly.

### StringsReturnTypeExtension

`DynamicStaticMethodReturnTypeExtension` (uses `StringsRegexHelper`). Narrows `Strings::match()`,
`matchAll()`, `split()`. With a constant pattern, derives the exact array shape from the regex
(capture/named/optional groups). Adds `null` for `match()`; `matchAll()` returns a list/array
without null. Non-constant pattern, helper-null, or the lazy `matchAll()` Generator → generic
shape from the boolean args (`captureOffset`, `unmatchedAsNull`, `patternOrder`, `lazy`).
`split()` always generic.

### StringsReplaceClosureTypeExtension

`StaticMethodParameterClosureTypeExtension`. Infers the `$replacement` callback parameter type
of `Strings::replace()` from the constant regex so the callback's `$matches` gets the exact
capture-group shape. Resolves pattern (index 1) and flags `captureOffset` (4)/`unmatchedAsNull`
(5); returns `Closure(<shape>): string`. Falls back to null when pattern/flags aren't constant.
Uses internal `NativeParameterReflection` (`phpstanApi.constructor` ignored for the file).

### StringsMatchTypeSpecifyingExtension

`StaticMethodTypeSpecifyingExtension` + `TypeSpecifierAwareExtension`. Narrows the **subject**
string after a truthy `Strings::match()`/`matchAll()` - e.g. inside `if (Strings::match($s,
'#\d+#'))`, `$s` becomes `non-empty-string` (`#^foo$#` → `non-falsy-string`). Only truthy
context; subject (index 0) must already be a string; patterns that can match empty (`#.*#`)
yield no narrowing.

### ArraysInvokeTypeExtension

`DynamicStaticMethodReturnTypeExtension`. Narrows `Arrays::invoke()`/`invokeMethod()` from
`array`. `invoke()`: callable return type from the iterable value type, forwards `...$args`
via `ParametersAcceptorSelector::selectFromArgs()`. `invokeMethod()`: resolves constant method
names on the object type. `callable(): void` → null. Falls back to declared type otherwise.

### CallbackToReflectionIgnoreExtension

`IgnoreErrorExtension`. Suppresses `argument.type` on the arg of `Nette\Utils\Callback::toReflection()`
(native param `mixed`, phpDoc `@param callable`, validated at runtime). Narrow match: identifier
`argument.type` + `StaticCall` `toReflection` on a `Nette\Utils\Callback` caller type. Only
`toReflection()` qualifies. Tested via `TypeAssert::assertNoErrors()`.

### HtmlMethodsClassReflectionExtension

`MethodsClassReflectionExtension`. Resolves `getXxx()`/`setXxx()`/`addXxx()` magic methods on
`Nette\Utils\Html` (via `__call`, not `@method`). `getXxx()` → `mixed`; `setXxx()`/`addXxx()`
→ `static`.

### GetComponentReturnTypeExtension

`DynamicMethodReturnTypeExtension`. Narrows `Container::getComponent()`/`offsetGet()`
(`$this['xxx']`). With a constant name, finds a `createComponent<Name>()` factory on the caller
and returns its type - `$this->getComponent('poll')` → `PollControl` if
`createComponentPoll(): PollControl` exists. Uses the shared `ComponentTreeResolver`
(see internals).

### FormContainerReturnTypeExtension

`DynamicMethodReturnTypeExtension`. Narrows `Forms\Container::getComponent()`/`offsetGet()`
(`$form['xxx']`) from `addXxx()` calls in the same function body - `$form['name']` → `TextInput`
after `$form->addText('name', ...)`. Falls back to `createComponent*()` lookup. Only simple
variable names. Uses `ComponentTreeResolver`; note the divergent-fallback trap with
`GetComponentReturnTypeExtension` (see internals).

### Form event-handler callback suppression (ignoreErrors, not a PHP extension)

Declarative `ignoreErrors` entry suppressing `assign.propertyType` on Form event-handler
properties (`Form::$onSuccess`/`$onError`/`$onSubmit`/`$onRender`, `Container::$onValidate`,
`SubmitButton::$onClick`/`$onInvalidClick`). Runtime reads the callback's data-parameter type
via `Callback::toReflection` and coerces values, so a narrower data param is valid. Gated on
the value containing `Closure(`/`callable(`; `reportUnmatched: false`. Not covered by
`TypeAssert` (config-level ignoreErrors runs above `Analyser`) - verified by real projects.

### Compatibility aliases (bootstrap file, not a PHP extension)

`src/bootstrap.php`, registered in `bootstrapFiles`. Nette declares an old class name in its
`compatibility*.php` files under `if (false)`, an empty class or interface carrying only
`@deprecated`, and creates it at runtime by `class_alias()`. PHPStan finds that declaration
through the Composer classmap and takes it for the class, so `new Nette\DI\Statement(...)`
reports `new.noConstructor` and the name is unrelated to the class it stands for. The bootstrap
autoloads every `Nette\` class the classmap maps to a `compatibility*` file, so PHPStan reflects
the alias as the aliased class. An alias whose target needs a missing package is caught, and the
rest of its file stays unloaded. Without Composer in the process (DressCode as a phar runs
bootstrap files too) it does nothing. Side effect: PHPStan itself no longer sees the
`@deprecated` of such names (IDEs and DressCode read the declaration and still do).

### AssertTypeNarrowingExtension

`StaticMethodTypeSpecifyingExtension` + `TypeSpecifierAwareExtension`. Narrows variable types
after `Tester\Assert` calls by mapping each assertion to an equivalent expression and delegating
to `TypeSpecifier::specifyTypesInCondition()`. Supports `null`, `notNull`, `true`, `false`,
`truthy`, `falsey`, `nan`, `same`, `notSame`, `count` (`array|Countable` with `count() === $n`),
`hasKey`/`hasNotKey` (`array_key_exists()`), `type` (built-in type strings including `list`,
class/interface names, a union of constant strings → `||` of the checks, or an object →
`instanceof` its class). `count`, `hasKey` and `hasNotKey` narrow only a variable: PHPStan remembers
the content of a property or a call result even after the object changes, so a second `count()` would
be reported as always false and `hasNotKey()` after `hasKey()` would give `*NEVER*`. A shipped
feature, not test-only.

### Assert::fail() as early-terminating (earlyTerminatingMethodCalls, not a PHP extension)

`Tester\Assert::fail()` is listed in `earlyTerminatingMethodCalls`, so code after it is
unreachable and narrowing holds (`if ($x === null) Assert::fail(...)` leaves `$x` non-null). It
can't be native `never`: an `Assert::$onFailure` handler may swallow the failure and continue.
Consistent with the type-narrowing assertions, which assume the same.

### TestCaseMethodRule

`Rule<InClassMethodNode>`. Reports test methods of `Tester\TestCase` that Tester would refuse to run.
Identifiers `nette.tester.*`:

- `methodNotPublic` - the test method is not public
- `dataProviderMissing` - required parameters, but no data provider
- `dataProviderNotFound`, `dataProviderPrivate` - the provider method does not exist or is private
  (Tester calls it from the scope of `TestCase`)
- `dataProviderFileNotFound` - the provider file does not exist
- `dataProviderInvalid` - empty provider, a query without a file, or a method of `TestCase` itself
- `throwsInvalid` - `#[Throws]` refers to an unknown class, a class that is not `Throwable` or an
  unknown `E_*` constant

It mirrors `TestCase::resolveTestMeta()`: `#[DataProvider]` takes precedence over `@dataProvider`, and
the attributes are ignored when nette/tester does not have them (< 2.7). An abstract class is not
checked for missing provider methods and files, because a subclass may supply them (files are looked
up next to the runtime class). With `__call()` any provider method may exist.

### Assets family (`MapperTypeResolver` shared service)

`MapperTypeResolver` resolves mapper IDs → mapper class types from a `mapping` config
(`'file'` → `FilesystemMapper`, `'vite'` → `ViteMapper`, or FQCN), resolves asset references
→ asset class types by file extension (mirroring `Helpers::createAssetFromUrl()`), parses
`'mapper:reference'`. Config parameter `nette.assets.mapping`.

- `GetMapperReturnTypeExtension` (`DynamicMethodReturnTypeExtension`) - `Registry::getMapper()`
  → specific mapper class; no arg → `'default'`.
- `MapperGetAssetExtension` (`DynamicMethodReturnTypeExtension`) - `FilesystemMapper::getAsset()`
  / `ViteMapper::getAsset()` → specific asset class by extension. One class registered twice
  with different `className`. ViteMapper `.js` → `ScriptAsset` (safe: `EntryAsset extends
  ScriptAsset`).
- `RegistryGetAssetExtension` (`DynamicMethodReturnTypeExtension`) - `Registry::getAsset()`/
  `tryGetAsset()` → specific asset class; parses the qualified reference; `tryGetAsset()` adds
  `|null`. String refs only.

### Database family (`TableRowTypeResolver` shared service)

`TableRowTypeResolver` mirrors `Nette\Database\DefaultEntityMapping` (nette/database 3.3) and
takes the same options under the parameter `nette.database.mapping`, so the `database: mapping:`
section of the application config can be copied over as is:
- `tables` - table → class map (single `*` wildcard, bare `*` catch-all, a plain string is the
  catch-all shorthand; class-name `*` → PascalCase of the capture without a schema prefix; exact
  keys beat wildcards, wildcards in declaration order, each tried with the schema of the table and
  then without it; existence via `ReflectionProvider`);
- `camelCase`, `except` - column → property translation, used only by `ref()`.

The extensions:
- `ExplorerTableReturnTypeExtension` - `Explorer::table()` → `Selection<EntityRow>`.
- `ActiveRowRelatedReturnTypeExtension` - `ActiveRow::related()` → `GroupedSelection<EntityRow>`
  (handles `table.column`).
- `ActiveRowRefReturnTypeExtension` - `ActiveRow::ref()` → `?EntityRow`; non-nullable `EntityRow`
  when the `throughColumn` maps to a non-nullable property of the calling row class. The key is
  the table name as is (`ref()` has no `table.column` form; a dot means a schema). Without
  `throughColumn` it is the relation read by `$row->$key`, so a property of that name declared
  with a strict subtype of `ActiveRow` (or `null`) gives the type, nullability included.
- `ActiveRowEnumReturnTypeExtension` - `ActiveRow::enum()` declared as `?T` → benevolent
  `(T|null)`, but only in a hook of a property whose type admits `T` and not `null`: the property
  says that the column is `NOT NULL`. Not a bare `T`, which would report `enum() ?? Status::New`,
  the default of a nullable column. In other properties and in methods the `null` stays.
- `SelectionInsertReturnTypeExtension` - `Selection::insert()` declared as `T|null` for a single
  row → the concrete `EntityRow`, but only when the argument is surely a row **and** `T` is a
  strict subtype of `ActiveRow`. A row is a string-keyed array, or an object that is not a
  `Selection` and whose keys are not declared as integers (`ArrayHash`, the default data of a
  form, has `int|string`). Bare `ActiveRow` keeps `ActiveRow|null`. The `null` stands
  for a row the insert cannot identify by its primary key; a mapped table is assumed to have a
  key that is autoincremented or passed in the data. A table without a key, or with a key
  generated by a database default (a UUID), returns `null` at runtime, which the narrowing hides.

The key of `ref()` without `throughColumn` and of `related()` without a column is resolved at
runtime by the conventions, which may pick a different table; unless the property tells the type
of `ref()`, the extensions take the key as the table name.

### InjectPropertyExtension

`ReadWritePropertiesExtension`. Treats `#[Nette\DI\Attributes\Inject]` properties as
always-written and initialized (`isAlwaysWritten()`/`isInitialized()` → true, suppressing
`never written`/`uninitialized`); `isAlwaysRead()` stays false. Matches the attribute FQCN as a
string (no compile-time nette/di dependency). Only `#[Inject]`, not the legacy `@inject`.

### HookMethodExtension

`AlwaysUsedMethodExtension`, tag `phpstan.methods.alwaysUsedMethodExtension`. Treats methods
marked with `#[Nette\DI\Attributes\Hook]` (nette/di 3.3+) as used, suppressing `method.unused`
for private phase handlers, which `CompilerExtension` finds by reflection. Only in a subclass of
`Nette\DI\CompilerExtension`: elsewhere the attribute is never read, so the method really is
unused and stays reported. The attribute FQCN is a plain string, as the class is missing with
nette/di < 3.3.

### ValidRegularExpressionRule

`Rule<StaticCall>`, tag `phpstan.rules.rule` - the first custom **rule**. Reports invalid regex
patterns to `Strings::match()`/`matchAll()`/`split()`/`replace()` (and `replace()`'s
`pattern => replacement` map keys). Constant patterns only. Runs `Strings::match('', $pattern)`
and catches `RegexpException`, reporting only compilation errors (`getCode() === 0`) under
`nette.strings.regexpPattern`. A `Rule` gets **raw, non-normalized args**, so the pattern is
resolved by name (`pattern`) then positional index 1 via `StringsRegexHelper::findArg()` -
else a reordered `Strings::match(pattern: '#x#', subject: $s)` would validate `$s` as a regex.

### RethrowAbortExceptionRule

`Rule<TryCatch>`, namespace `Nette\PHPStan\Application`, **enabled by default**. Catches the
presenter bug where a broad `catch (\Throwable)`/`(\Exception)` swallows
`Nette\Application\AbortException` from `redirect()`/`forward()`/`terminate()`/`sendJson()`.
Fires only when both: (1) the try block can actually throw AbortException (recursive walk of
`MethodCall`/`StaticCall` `getThrowType()`), and (2) the first catch that is a supertype of
AbortException has no `throw` in its body. Identifier `nette.abortException`. Key decisions
(low false positives): throw-type match is one-directional (`$abortType->isSuperTypeOf($throwType)`
only, not the reverse); the AST walk does not descend into closures; conditional rethrow, nested
try/catch, and `finally` are accepted limitations.
