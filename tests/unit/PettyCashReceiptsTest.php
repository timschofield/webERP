<?php

use PHPUnit\Framework\TestCase;

require_once(__DIR__ . '/../../includes/PettyCashReceipts.php');

class PettyCashReceiptsTest extends TestCase
{
	public function testRejectsExecutableExtensionsEvenWithAllowedMime(): void
	{
		foreach (['receipt.php', 'receipt.PHP', 'receipt.php5', 'receipt.phtml', 'receipt.phar', 'receipt.pdf.php', 'receipt', '.htaccess'] as $name) {
			$this->assertFalse(PettyCashReceiptIsAllowed($name, 'application/pdf'), $name);
		}
	}

	public function testAcceptsSupportedExtensionsAndRetainsMimeCheck(): void
	{
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.pdf', 'application/pdf'));
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.PNG', 'image/png'));
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.jpeg', 'image/jpeg'));
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.doc', 'application/msword'));
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.xls', 'application/vnd.ms-excel'));
		$this->assertTrue(PettyCashReceiptIsAllowed('receipt.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
		$this->assertFalse(PettyCashReceiptIsAllowed('receipt.pdf', 'application/x-php'));
	}
}
