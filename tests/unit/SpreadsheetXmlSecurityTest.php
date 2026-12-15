<?php

use PhpOffice\PhpSpreadsheet\Reader\Exception;
use PhpOffice\PhpSpreadsheet\Reader\Security\XmlScanner;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

class SpreadsheetXmlSecurityTest extends TestCase {
	public function testRejectsIso2022EncodedDoctype(): void {
		$Doctype = implode("\x1b\x28\x42", str_split('<!DOCTYPE'));
		$Xml = '<?xml version="1.0" encoding="ISO-2022-JP"?>' .
			$Doctype . ' root [<!ENTITY x "test">]><root>&x;</root>';

		$this->expectException(Exception::class);
		(new XmlScanner())->scan($Xml);
	}

	public function testAcceptsOrdinaryXml(): void {
		$Xml = '<?xml version="1.0" encoding="UTF-8"?><root>test</root>';

		$this->assertSame($Xml, (new XmlScanner())->scan($Xml));
	}
}
