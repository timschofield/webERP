<?php

function ReportWriterValidIdentifiers($Post) {
	foreach (['ReportID', 'ReplaceReportID', 'ID', 'SeqNum'] as $Field) {
		if (!isset($Post[$Field])) {
			continue;
		}
		if (($Field == 'ReportID' or $Field == 'SeqNum') and $Post[$Field] === '') {
			continue;
		}
		if (is_int($Post[$Field]) and $Post[$Field] >= 0) {
			continue;
		}
		if (!is_string($Post[$Field]) or !ctype_digit($Post[$Field])) {
			return false;
		}
	}
	return true;
}

function ReportWriterValidPageFields($Post, $ColumnCount) {
	$Fields = ['MarginTop', 'MarginBottom', 'MarginLeft', 'MarginRight'];
	if ($ColumnCount > 0) {
		$Fields = array_merge($Fields, [
			'CoyNameFontSize', 'Title1FontSize', 'Title2FontSize',
			'FilterFontSize', 'DataFontSize', 'TotalsFontSize'
		]);
		for ($Column = 1; $Column <= $ColumnCount; $Column++) {
			$Fields[] = 'Col' . $Column . 'Width';
		}
	}
	foreach ($Fields as $Field) {
		if (!isset($Post[$Field]) or !is_string($Post[$Field]) or
			!preg_match('/\A[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?\z/', trim($Post[$Field]))) {
			return false;
		}
	}
	return true;
}
