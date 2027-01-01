<?php

use PHPUnit\Framework\TestCase;

require_once(__DIR__ . '/../../includes/PaymentAllocations.php');

class PaymentAllocationsTest extends TestCase
{
	public function testAcceptsPositiveAllocationsAndIgnoresEmptyOrNonPositiveAmounts(): void
	{
		$this->assertSame(
			[12 => '10.25', 42 => '.5', 43 => '1e2'],
			PaymentAllocationsFromPost([
				'paid12' => '10.25', 'paid42' => ' .5 ', 'paid43' => '1e2', 'paid3' => '', 'paid4' => '0',
				'paid5' => '-1', 'BankAccount' => '100'
			])
		);
	}

	public function testRejectsInvalidIdentifiersAndAmounts(): void
	{
		foreach ([
			['paid1 OR 1=1' => '1'],
			['paid1' => '1+1'],
			['paid1' => ['1']],
			['paid1' => '1e999'],
			['paid' => '1']
		] as $post) {
			$this->assertFalse(PaymentAllocationsFromPost($post));
		}
	}
}
