<?php

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

class FormDeserializationProbe
{
	public static $destructed = 0;

	public function __destruct()
	{
		self::$destructed++;
	}
}

class FormCpdfStub {}

class WriteFormDeserializationTest extends TestCase
{
	#[RunInSeparateProcess]
	public function testFormParametersDoNotInstantiateObjects(): void
	{
		function DB_query($sql, $error, $debug, $transaction, $trap) {
			return true;
		}
		function DB_fetch_assoc($result) {
			return array_shift($GLOBALS['formTestRows']);
		}

		$PathPrefix = __DIR__ . '/../../';
		class_alias(FormCpdfStub::class, 'Cpdf');
		define('DBRptFields', 'reportfields');
		define('RPT_BADDATA', 'Invalid form data');
		define('RPT_NOROWS', 'No rows');
		require($PathPrefix . 'reportwriter/includes/WriteForm.php');

		$object = new FormDeserializationProbe();
		$serialized = serialize($object);
		unset($object);
		FormDeserializationProbe::$destructed = 0;
		$GLOBALS['formTestRows'] = [['seqnum' => 1, 'params' => $serialized]];

		$result = BuildPDF(1, []);
		$this->assertSame('Invalid form data', $result['message']);
		$this->assertSame(0, FormDeserializationProbe::$destructed);

		$GLOBALS['formTestRows'] = [['seqnum' => 1, 'params' => 'a:1:{s:6:"nested";' . $serialized . '}']];
		BuildPDF(1, []);
		$this->assertInstanceOf('__PHP_Incomplete_Class', $GLOBALS['FieldListings'][0]['params']['nested']);
		$this->assertSame(0, FormDeserializationProbe::$destructed);

		$GLOBALS['formTestRows'] = [['seqnum' => 1, 'params' => serialize(['index' => 'Data'])]];
		BuildPDF(1, []);
		$this->assertSame(['index' => 'Data'], $GLOBALS['FieldListings'][0]['params']);
	}
}
