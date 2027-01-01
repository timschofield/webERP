<?php

require_once(__DIR__ . '/../src/LoggedInUserTestCase.php');
require_once(__DIR__ . '/../src/DBAwareTest.php');

class ReportWriterInputValidationTest extends LoggedInUserTestCase
{
	use DBAwareTest;

	public function testReportCreatorUsesConfiguredSecurityToken(): void
	{
		$this->assertCanConnect();
		$user = $this->db->real_escape_string($_ENV['TEST_USER_ACCOUNT']);
		$rows = $this->query("SELECT scripts.pagesecurity, securitygroups.tokenid
			FROM scripts CROSS JOIN www_users
			LEFT JOIN securitygroups ON securitygroups.secroleid=www_users.fullaccess
				AND securitygroups.tokenid=scripts.pagesecurity
			WHERE scripts.script='ReportCreator.php' AND www_users.userid='" . $user . "'");
		if (!$rows) {
			$this->markTestSkipped('A configured ReportCreator.php security token is required');
		}

		$this->request('GET', self::$baseUri . '/reportwriter/admin/ReportCreator.php');
		$message = 'The security settings on your account do not permit you to access this function';
		if ($rows[0]['tokenid'] === null) {
			$this->assertStringContainsString($message, $this->getResponse()->getContent());
		} else {
			$this->assertStringNotContainsString($message, $this->getResponse()->getContent());
		}
	}

	public function testRejectsUnsafeIdentifiersAndPageFields(): void
	{
		$crawler = $this->request('GET', self::$baseUri . '/reportwriter/admin/ReportCreator.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$this->setExpectedStatusCodes([400]);

		foreach (['ReportID', 'ReplaceReportID', 'ID', 'SeqNum'] as $field) {
			$this->request('POST', self::$baseUri . '/reportwriter/admin/ReportCreator.php?action=step2', [
				'FormID' => $formId, 'Type' => 'rpt', 'todo' => 'invalid',
				$field => '1 OR 1=1'
			]);
			$this->assertNotSame('', $this->getResponse()->getContent());
		}

		foreach (['Criteria Setup', 'Export PDF'] as $action) {
			$this->request('POST', self::$baseUri . '/reportwriter/FormMaker.php', [
				'FormID' => $formId, 'todo' => $action, 'ReportID' => '1 UNION SELECT 1,2'
			]);
			$this->assertNotSame('', $this->getResponse()->getContent());
		}

		$fields = [
			'FormID' => $formId, 'ReportID' => '1', 'Type' => 'rpt',
			'MarginTop' => '1 invalid', 'MarginBottom' => '10', 'MarginLeft' => '10', 'MarginRight' => '10',
			'CoyNameFontSize' => '12', 'Title1FontSize' => '10', 'Title2FontSize' => '10',
			'FilterFontSize' => '8', 'DataFontSize' => '10', 'TotalsFontSize' => '10'
		];
		for ($column = 1; $column <= 20; $column++) {
			$fields['Col' . $column . 'Width'] = '25';
		}
		$this->request('POST', self::$baseUri . '/reportwriter/admin/ReportCreator.php?action=step4',
			$fields + ['todo' => 'Update']);
		$this->assertNotSame('', $this->getResponse()->getContent());

		$this->request('POST', self::$baseUri . '/reportwriter/ReportMaker.php?action=go',
			$fields + ['PageForm' => '1']);
		$this->assertNotSame('', $this->getResponse()->getContent());
	}
}
