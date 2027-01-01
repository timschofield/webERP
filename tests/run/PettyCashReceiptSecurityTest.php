<?php

require_once(__DIR__ . '/../src/LoggedInUserTestCase.php');
require_once(__DIR__ . '/../src/DBAwareTest.php');

class PettyCashReceiptSecurityTest extends LoggedInUserTestCase
{
	use DBAwareTest;

	public function testReceiptValidationOnNewAndEditedExpenses(): void
	{
		$user = $this->testUser();
		$tabs = $this->query("SELECT pctabs.tabcode, pctabexpenses.codeexpense FROM pctabs
			INNER JOIN pctabexpenses ON pctabexpenses.typetabcode=pctabs.typetabcode
			INNER JOIN pcexpenses ON pcexpenses.codeexpense=pctabexpenses.codeexpense
			WHERE pctabs.usercode='" . $user . "' LIMIT 1");
		$tags = $this->query('SELECT tagref FROM tags LIMIT 1');
		if (!$tabs or !$tags) {
			$this->markTestSkipped('A tab with an expense code and a tag are required');
		}

		$crawler = $this->request('GET', self::$baseUri . '/PcClaimExpensesFromTab.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$purpose = 'ReceiptTest' . bin2hex(random_bytes(6));
		$fields = [
			'FormID' => $formId, 'SelectedTabs' => $tabs[0]['tabcode'], 'Days' => '30',
			'SelectedExpense' => $tabs[0]['codeexpense'], 'Date' => date('Y-m-d'),
			'Amount' => '1', 'Purpose' => $purpose, 'Notes' => 'Original', 'tag[]' => $tags[0]['tagref'],
			'submit' => 'Accept'
		];
		try {
			$this->postReceipt($fields, 'receipt.php', 'application/pdf', 'not executable');
			$this->assertStringContainsString('File type not accepted', $this->getResponse()->getContent());
			$this->assertCount(0, $this->query("SELECT counterindex FROM pcashdetails WHERE purpose='" . $purpose . "'"));

			$this->postReceipt($fields, 'receipt.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n");
			$rows = $this->query("SELECT counterindex FROM pcashdetails WHERE purpose='" . $purpose . "'");
			$this->assertCount(1, $rows);
			$id = $rows[0]['counterindex'];
			$receipts = $this->query("SELECT hashfile, extension FROM pcreceipts WHERE pccashdetail='" . $id . "'");
			$this->assertCount(1, $receipts);
			$this->assertSame('pdf', $receipts[0]['extension']);

			$fields['SelectedIndex'] = $id;
			$fields['Notes'] = 'Should not be saved';
			$this->postReceipt($fields, 'receipt.PHP', 'application/pdf', 'not executable');
			$this->assertStringContainsString('File type not accepted', $this->getResponse()->getContent());
			$this->assertSame('Original', $this->query("SELECT notes FROM pcashdetails WHERE counterindex='" . $id . "'")[0]['notes']);
			$this->assertSame($receipts, $this->query("SELECT hashfile, extension FROM pcreceipts WHERE pccashdetail='" . $id . "'"));
			$this->assertStringContainsString('name="SelectedIndex" value="' . $id . '"', $this->getResponse()->getContent());

			$fields['Notes'] = 'Updated';
			$this->postReceipt($fields, 'receipt.PNG', 'image/png', 'test image');
			$this->assertSame('png', $this->query("SELECT extension FROM pcreceipts WHERE pccashdetail='" . $id . "'")[0]['extension']);
			$this->assertSame('Updated', $this->query("SELECT notes FROM pcashdetails WHERE counterindex='" . $id . "'")[0]['notes']);

			$this->query("UPDATE pcashdetails SET authorized='2027-01-01' WHERE counterindex='" . $id . "'");
			try {
				$this->setExpectedStatusCodes([403]);
				$this->postReceipt($fields, 'receipt.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n");
				$this->assertSame('png', $this->query("SELECT extension FROM pcreceipts WHERE pccashdetail='" . $id . "'")[0]['extension']);
			} finally {
				$this->setExpectedStatusCodes([200]);
				$this->query("UPDATE pcashdetails SET authorized='1000-01-01' WHERE counterindex='" . $id . "'");
			}
		} finally {
			$rows = $this->query("SELECT counterindex FROM pcashdetails WHERE purpose='" . $purpose . "'");
			foreach ($rows as $row) {
				$this->setExpectedStatusCodes([200]);
				$this->request('GET', self::$baseUri . '/PcClaimExpensesFromTab.php?' . http_build_query([
					'SelectedTabs' => $tabs[0]['tabcode'], 'SelectedIndex' => $row['counterindex'],
					'Days' => '30', 'delete' => 'yes'
				]));
			}
		}
	}

	public function testRejectsForeignTabAndExpense(): void
	{
		$user = $this->testUser();
		$own = $this->query("SELECT tabcode FROM pctabs WHERE usercode='" . $user . "' LIMIT 1");
		$foreign = $this->query("SELECT tabcode FROM pctabs WHERE usercode<>'" . $user . "' LIMIT 1");
		if (!$own or !$foreign) {
			$this->markTestSkipped('Tabs belonging to two different users are required');
		}
		$crawler = $this->request('GET', self::$baseUri . '/PcClaimExpensesFromTab.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$this->setExpectedStatusCodes([403]);
		$this->request('GET', self::$baseUri . '/PcClaimExpensesFromTab.php?' . http_build_query(['SelectedTabs' => $foreign[0]['tabcode']]));
		$this->request('POST', self::$baseUri . '/PcClaimExpensesFromTab.php', [
			'FormID' => $formId, 'SelectedTabs' => $foreign[0]['tabcode'], 'submit' => 'Accept'
		]);
		$expense = $this->query("SELECT counterindex FROM pcashdetails WHERE tabcode='" . $this->db->real_escape_string($foreign[0]['tabcode']) . "' LIMIT 1");
		if ($expense) {
			$this->request('POST', self::$baseUri . '/PcClaimExpensesFromTab.php', [
				'FormID' => $formId, 'SelectedTabs' => $own[0]['tabcode'],
				'SelectedIndex' => $expense[0]['counterindex'], 'submit' => 'Accept'
			]);
		}
		$this->setExpectedStatusCodes([200]);
	}

	private function postReceipt(array $fields, string $name, string $type, string $content): void
	{
		$boundary = 'weberp' . bin2hex(random_bytes(12));
		$body = '';
		foreach ($fields as $key => $value) {
			$body .= "--" . $boundary . "\r\nContent-Disposition: form-data; name=\"" . $key . "\"\r\n\r\n" . $value . "\r\n";
		}
		$body .= "--" . $boundary . "\r\nContent-Disposition: form-data; name=\"Receipt\"; filename=\"" . $name . "\"\r\n";
		$body .= "Content-Type: " . $type . "\r\n\r\n" . $content . "\r\n--" . $boundary . "--\r\n";
		$this->request('POST', self::$baseUri . '/PcClaimExpensesFromTab.php', [], [],
			['CONTENT_TYPE' => 'multipart/form-data; boundary=' . $boundary], $body);
	}

	private function testUser(): string
	{
		$this->assertCanConnect();
		return $this->db->real_escape_string($_ENV['TEST_USER_ACCOUNT']);
	}
}
