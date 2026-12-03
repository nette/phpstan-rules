<?php declare(strict_types=1);

use Nette\Schema\Elements\{ArrayType, Structure};
use Nette\Schema\Expect;
use function PHPStan\Testing\assertType;

// No argument → ArrayType
assertType(ArrayType::class, Expect::array());

// Empty array → ArrayType
assertType(ArrayType::class, Expect::array([]));

// Non-Schema values → ArrayType
assertType(ArrayType::class, Expect::array(['key1' => 'val1', 'val3']));

// Schema values (shape definition) → Structure
assertType(Structure::class, Expect::array(['a' => Expect::string()]));
assertType(Structure::class, Expect::array([Expect::int(), Expect::string()]));

// Null argument → ArrayType
assertType(ArrayType::class, Expect::array(null));
