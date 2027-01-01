<?php

require_once(__DIR__ . '/../src/LoggedInUserTestCase.php');
require_once(__DIR__ . '/../src/DBAwareTest.php');

class RequestFieldSecurityTest extends LoggedInUserTestCase
{
	use DBAwareTest;

	public function testCompanyFieldDoesNotBypassFormVerification(): void
	{
		$crawler = $this->request('GET', self::$baseUri . '/InternalStockRequestAuthorisation.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$this->setExpectedStatusCodes([403]);

		foreach ([null, 'invalid', ['invalid']] as $token) {
			$fields = ['CompanyNameField' => 'example', 'UpdateAll' => 'Update'];
			if ($token !== null) {
				$fields['FormID'] = $token;
			}
			$this->request('POST', self::$baseUri . '/InternalStockRequestAuthorisation.php', $fields);
			$this->assertStringContainsString('This form was not submitted with a correct ID', $this->getResponse()->getContent());
		}

		$this->setExpectedStatusCodes([200]);
		$this->request('POST', self::$baseUri . '/InternalStockRequestAuthorisation.php', [
			'FormID' => $formId, 'CompanyNameField' => 'example'
		]);
		$this->assertStringNotContainsString('This form was not submitted with a correct ID', $this->getResponse()->getContent());
	}

	public function testRejectsMalformedRequestAndWorkOrderFieldNames(): void
	{
		$crawler = $this->request('GET', self::$baseUri . '/InternalStockRequestAuthorisation.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$this->request('POST', self::$baseUri . '/InternalStockRequestAuthorisation.php', [
			'FormID' => $formId, 'UpdateAll' => 'Update', 'status1invalid' => 'on', '1cancel2invalid' => 'on'
		]);
		$this->assertStringContainsString('Invalid stock request identifier', $this->getResponse()->getContent());

		$this->request('POST', self::$baseUri . '/CollectiveWorkOrderCost.php', [
			'FormID' => $formId, 'Submit' => 'Submit', 'WO_1invalid' => 'on'
		]);
		$this->assertStringContainsString('Invalid work order number', $this->getResponse()->getContent());
	}

	public function testFulfillmentRejectsInvalidIdentifiersAndQuantities(): void
	{
		$crawler = $this->request('GET', self::$baseUri . '/InternalStockRequestFulfill.php');
		$formId = $crawler->filter('input[name="FormID"]')->attr('value');
		$this->request('POST', self::$baseUri . '/InternalStockRequestFulfill.php', [
			'FormID' => $formId, 'UpdateAll' => 'Update',
			'1invalidQty2' => '1', '1Qty2' => '1+1'
		]);
		$this->assertStringContainsString('Invalid stock request identifier', $this->getResponse()->getContent());
		$this->assertStringContainsString('Invalid quantity', $this->getResponse()->getContent());
	}

	public function testInquiryUsesServerSideLocationsAndIgnoresPostedLists(): void
	{
		$user = $this->escapeTestValue($_ENV['TEST_USER_ACCOUNT']);
		$override = $this->query("SELECT securitygroups.tokenid FROM securitygroups
			INNER JOIN www_users ON www_users.fullaccess=securitygroups.secroleid
			WHERE www_users.userid='" . $user . "' AND securitygroups.tokenid=19");
		$locations = $this->query("SELECT locations.loccode, locations.taxprovinceid FROM locations
			INNER JOIN locationusers ON locationusers.loccode=locations.loccode
			WHERE locationusers.userid='" . $user . "' AND locationusers.canview=1
				AND locations.internalrequest=1 LIMIT 1");
		$stocks = $this->query('SELECT stockid FROM stockmaster LIMIT 1');
		if ($override or !$locations or !$stocks) {
			$this->markTestSkipped('A user without token 19, a viewable internal location and a stock item are required');
		}

		$location = $this->escapeTestValue($locations[0]['loccode']);
		$stock = $this->escapeTestValue($stocks[0]['stockid']);
		$otherLocation = null;
		$department = null;
		$requests = [];
		try {
			$candidate = 'T' . strtoupper(bin2hex(random_bytes(2)));
			$this->query("INSERT INTO locations (loccode, locationname, taxprovinceid)
				VALUES ('" . $candidate . "', 'Inquiry security test', " . (int)$locations[0]['taxprovinceid'] . ")");
			$otherLocation = $candidate;
			$this->query("INSERT INTO departments (description, authoriser) VALUES ('Inquiry security test', '" . $user . "')");
			$department = $this->db->insert_id;
			foreach ([$location, $otherLocation] as $requestLocation) {
				$this->query("INSERT INTO stockrequest (loccode, departmentid, despatchdate, narrative, initiator)
					VALUES ('" . $requestLocation . "', " . $department . ", '2027-01-01', 'Inquiry security test', '" . $user . "')");
				$requests[] = $this->db->insert_id;
				$this->query("INSERT INTO stockrequestitems (dispatchid, dispatchitemsid, stockid, quantity, uom)
					VALUES (" . end($requests) . ", 1, '" . $stock . "', 1, 'each')");
			}

			$crawler = $this->request('GET', self::$baseUri . '/InternalStockRequestInquiry.php');
			$formId = $crawler->filter('input[name="FormID"]')->attr('value');
			$fields = [
				'FormID' => $formId, 'SelectedStockItem' => $stocks[0]['stockid'],
				'StockLocation' => 'All', 'Authorized' => 'All', 'Department' => 'All'
			];
			foreach ([
				['Locations' => serialize([$otherLocation]), 'Departments' => base64_encode(serialize(["1' OR 1=1 -- "]))],
				['Locations' => base64_encode(json_encode([$otherLocation])), 'Departments' => base64_encode(json_encode(["1' OR 1=1 -- "]))],
				['Locations' => serialize(new stdClass()), 'Departments' => base64_encode(serialize(new stdClass()))]
			] as $postedLists) {
				$this->request('POST', self::$baseUri . '/InternalStockRequestInquiry.php', $fields + $postedLists);
				$content = $this->getResponse()->getContent();
				$this->assertStringContainsString('<td>' . $requests[0] . '</td>', $content);
				$this->assertStringNotContainsString('<td>' . $requests[1] . '</td>', $content);
			}
			$fields['StockLocation'] = $locations[0]['loccode'];
			$this->request('POST', self::$baseUri . '/InternalStockRequestInquiry.php', $fields);
			$this->assertStringContainsString('<td>' . $requests[0] . '</td>', $this->getResponse()->getContent());
		} finally {
			foreach ($requests as $request) {
				$this->query('DELETE FROM stockrequestitems WHERE dispatchid=' . $request);
				$this->query('DELETE FROM stockrequest WHERE dispatchid=' . $request);
			}
			if ($department !== null) {
				$this->query('DELETE FROM departments WHERE departmentid=' . $department);
			}
			if ($otherLocation !== null) {
				$this->query("DELETE FROM locations WHERE loccode='" . $otherLocation . "'");
			}
		}
	}

	public function testStockRequestUpdatesRequireDepartmentAndLocationPermission(): void
	{
		$user = $this->query("SELECT locations.loccode, locations.taxprovinceid FROM locations
			INNER JOIN locationusers ON locationusers.loccode=locations.loccode
			WHERE locationusers.userid='" . $this->escapeTestValue($_ENV['TEST_USER_ACCOUNT']) . "' AND locationusers.canupd=1 LIMIT 1");
		$stock = $this->query('SELECT stockid FROM stockmaster LIMIT 1');
		if (!$user or !$stock) {
			$this->markTestSkipped('A permitted location and stock item are required');
		}

		$location = $this->escapeTestValue($user[0]['loccode']);
		$stockId = $this->escapeTestValue($stock[0]['stockid']);
		$authoriser = $this->escapeTestValue($_ENV['TEST_USER_ACCOUNT']);
		$departments = [];
		$requests = [];
		$otherLocation = null;
		try {
			$locationCandidate = 'T' . strtoupper(bin2hex(random_bytes(2)));
			$this->query("INSERT INTO locations (loccode, locationname, taxprovinceid)
				VALUES ('" . $locationCandidate . "', 'Request security test " . $locationCandidate . "', " . (int)$user[0]['taxprovinceid'] . ")");
			$otherLocation = $locationCandidate;
			foreach ([$authoriser, '__not_authoriser__'] as $departmentAuthoriser) {
				$this->query("INSERT INTO departments (description, authoriser) VALUES ('Request security test', '" . $departmentAuthoriser . "')");
				$departments[] = $this->db->insert_id;
			}
			foreach ([$departments[0], $departments[1], $departments[0], $departments[0]] as $index => $department) {
				$requestLocation = $index == 3 ? $otherLocation : $location;
				$this->query("INSERT INTO stockrequest (loccode, departmentid, despatchdate, narrative, initiator)
					VALUES ('" . $requestLocation . "', " . $department . ", '2027-01-01', 'Request security test', '" . $authoriser . "')");
				$request = $this->db->insert_id;
				$requests[] = $request;
				$this->query("INSERT INTO stockrequestitems (dispatchid, dispatchitemsid, stockid, quantity, uom)
					VALUES (" . $request . ", 1, '" . $stockId . "', 1, 'each'), (" . $request . ", 2, '" . $stockId . "', 1, 'each')");
			}

			$crawler = $this->request('GET', self::$baseUri . '/InternalStockRequestAuthorisation.php');
			$formId = $crawler->filter('input[name="FormID"]')->attr('value');
			$this->request('POST', self::$baseUri . '/InternalStockRequestAuthorisation.php', [
				'FormID' => $formId, 'UpdateAll' => 'Update',
				'status' . $requests[0] => 'on', $requests[0] . 'cancel1' => 'on', $requests[0] . 'cancel2' => 'on',
				'status' . $requests[1] => 'on', $requests[1] . 'cancel1' => 'on',
				$requests[2] . 'cancel1' => 'on', $requests[2] . 'cancel2' => 'on',
				'status' . $requests[3] => 'on', $requests[3] . 'cancel1' => 'on'
			]);
			$this->assertStringContainsString('The stock request is not available for authorisation', $this->getResponse()->getContent());

			foreach ([0 => [1, 2], 1 => [0, 0], 2 => [1, 2], 3 => [0, 0]] as $index => $expected) {
				$rows = $this->query("SELECT stockrequest.authorised, SUM(stockrequestitems.completed) AS completed
					FROM stockrequest INNER JOIN stockrequestitems ON stockrequestitems.dispatchid=stockrequest.dispatchid
					WHERE stockrequest.dispatchid=" . $requests[$index] . " GROUP BY stockrequest.authorised");
				$this->assertSame((string)$expected[0], (string)$rows[0]['authorised']);
				$this->assertSame((string)$expected[1], (string)$rows[0]['completed']);
			}
		} finally {
			foreach ($requests as $request) {
				$this->query('DELETE FROM stockrequestitems WHERE dispatchid=' . $request);
				$this->query('DELETE FROM stockrequest WHERE dispatchid=' . $request);
			}
			foreach ($departments as $department) {
				$this->query('DELETE FROM departments WHERE departmentid=' . $department);
			}
			if ($otherLocation !== null) {
				$this->query("DELETE FROM locations WHERE loccode='" . $otherLocation . "'");
			}
		}
	}

	private function escapeTestValue(string $value): string
	{
		$this->assertCanConnect();
		return $this->db->real_escape_string($value);
	}
}
