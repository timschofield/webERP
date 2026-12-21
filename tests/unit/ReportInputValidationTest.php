<?php

use PHPUnit\Framework\TestCase;

require_once(__DIR__ . '/../../reportwriter/includes/ReportInputValidation.php');

class ReportInputValidationTest extends TestCase
{
	public function testIdentifiersRejectSqlExpressionsAndArrays(): void
	{
		$this->assertTrue(ReportWriterValidIdentifiers([
			'ReportID' => '42', 'ReplaceReportID' => '2', 'ID' => '3', 'SeqNum' => '1'
		]));
		$this->assertTrue(ReportWriterValidIdentifiers(['ReportID' => '', 'SeqNum' => '']));
		$this->assertTrue(ReportWriterValidIdentifiers(['ReportID' => 42]));
		foreach (['ReportID', 'ReplaceReportID', 'ID', 'SeqNum'] as $field) {
			$this->assertFalse(ReportWriterValidIdentifiers([$field => '1 OR 1=1']));
			$this->assertFalse(ReportWriterValidIdentifiers([$field => ['1']]));
		}
	}

	public function testPageFieldsRejectSqlExpressionsAndMissingValues(): void
	{
		$fields = [
			'MarginTop' => '10', 'MarginBottom' => '10', 'MarginLeft' => '10.5', 'MarginRight' => '10',
			'CoyNameFontSize' => '12', 'Title1FontSize' => '10', 'Title2FontSize' => '10',
			'FilterFontSize' => '8', 'DataFontSize' => '10', 'TotalsFontSize' => '10'
		];
		for ($column = 1; $column <= 20; $column++) {
			$fields['Col' . $column . 'Width'] = '25';
		}
		$this->assertTrue(ReportWriterValidPageFields($fields, 20));
		$this->assertTrue(ReportWriterValidPageFields(array_slice($fields, 0, 4, true), 0));
		$this->assertTrue(ReportWriterValidPageFields(array_slice($fields, 0, 18, true), 8));
		foreach (array_keys($fields) as $field) {
			$invalid = $fields;
			$invalid[$field] = '1, papersize = 1';
			$this->assertFalse(ReportWriterValidPageFields($invalid, 20), $field);
		}
		unset($fields['Col20Width']);
		$this->assertFalse(ReportWriterValidPageFields($fields, 20));
		$fields['MarginTop'] = ['10'];
		$this->assertFalse(ReportWriterValidPageFields($fields, 8));
	}
}
