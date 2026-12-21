<?php

require_once(__DIR__ . '/../src/LoggedInUserTestCase.php');

class SupplierTransInquiryTest extends LoggedInUserTestCase
{
	public function testTransactionTypeCannotExtendQuery(): void
	{
		$crawler = $this->request('GET', self::$baseUri . '/SupplierTransInquiry.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$criteria = [
			'FormID' => $formId,
			'ShowResults' => 'Show transactions',
			'FromDate' => '1900-01-01',
			'ToDate' => '1900-01-02',
			'SupplierNo' => '',
		];

		$crawler = $this->request('POST', self::$baseUri . '/SupplierTransInquiry.php', $criteria + [
			'TransType' => '0 UNION SELECT 0,0,NULL,NULL,0,0,0x53514c5f494e4a454354494f4e5f54455354,0,1,0,0,0,0,0,2 -- -',
		]);
		$this->assertCount(1, $crawler->filter('table.selection'));
		$this->assertStringNotContainsString('SQL_INJECTION_TEST', $crawler->filter('table.selection')->text());

		$crawler = $this->request('POST', self::$baseUri . '/SupplierTransInquiry.php', $criteria + [
			'TransType' => '20',
		]);
		$this->assertCount(1, $crawler->filter('table.selection'));
		$this->assertSame('20', $crawler->filter('select[name="TransType"] option[selected]')->attr('value'));

		$crawler = $this->request('POST', self::$baseUri . '/SupplierTransInquiry.php', $criteria + [
			'TransType' => 'All',
		]);
		$this->assertCount(1, $crawler->filter('table.selection'));
	}
}
