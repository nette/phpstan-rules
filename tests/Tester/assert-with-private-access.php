<?php declare(strict_types=1);

use Tester\Assert;


class WithPrivateTarget
{
	private int $secret = 42;


	public function getSecret(): int
	{
		return $this->secret + $this->compute();
	}


	private function compute(): int
	{
		return 1;
	}
}


function testPrivateAccess(WithPrivateTarget $target): void
{
	Assert::with($target, function (): void {
		Assert::same(42, $this->secret);
		Assert::same(1, $this->compute());
	});
	Assert::with($target, fn(): int => $this->secret);

	// static closure is not bound to the object
	Assert::with($target, static fn(): int => $target->secret);
}
