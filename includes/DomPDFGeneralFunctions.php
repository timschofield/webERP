<?php

use Dompdf\Dompdf;

function ReportOpeningMarkup(bool $PrintPDF, ?string $PageNumberClass = 'right'): string {
	$HTML = '';

	if ($PrintPDF) {
		$HTML .= '<html>
					<head>
					<link href="css/reports.css" rel="stylesheet" type="text/css" />';
		if ($PageNumberClass !== null) {
			$HTML .= '<div class="footer fixed-section">
					<div class="' . htmlspecialchars($PageNumberClass, ENT_QUOTES, 'UTF-8') . '">
						<span class="page-number">Page </span>
					</div>
				</div>';
		}
	}

	$HTML .= '<meta name="author" content="WebERP">
					<meta name="Creator" content="webERP https://www.weberp.org">
				</head>
				<body>';

	return $HTML;
}

/**
 * @param string $HTML
 * @param string $Orientation
 * @param string|null $PaperSize
 * @param string|null $Encoding
 * @param array $PDFOptionOverrides
 * @return string
 */
function CreateNewDomPDF(
	string $HTML,
	string $Orientation = 'landscape',
	?string $PaperSize = null,
	?string $Encoding = null,
	array $PDFOptionOverrides = []
): string {
	global $PathPrefix, $SymlinkImageDir;

	$PDFOptions = new \Dompdf\Options();
	$PDFOptions->set('isHtml5ParserEnabled', true);
	$PDFOptions->set('isRemoteEnabled', true);

	if (!isset($PathPrefix)) {
		$PathPrefix = '';
	}

	if (isset($SymlinkImageDir) and ($SymlinkImageDir != '')) {
		$PDFOptions->setChroot([$PathPrefix, $SymlinkImageDir]);
	} else {
		$PDFOptions->setChroot([$PathPrefix]);
	}

	foreach ($PDFOptionOverrides as $OptionName => $OptionValue) {
		$PDFOptions->set($OptionName, $OptionValue);
	}

	$DomPDF = new Dompdf($PDFOptions);
	$DomPDF->loadHtml($HTML, $Encoding);
	$DomPDF->setPaper($PaperSize ?? $_SESSION['PageSize'], $Orientation);

	// Render the HTML as PDF
	$DomPDF->render();

	// Output the generated PDF to Browser
	$PDFContent = $DomPDF->output();

	return $PDFContent;
}

/**
 * @param string $PDFContent
 * @param string $FileName
 */
function SendPDFToBrowser($PDFContent, $FileName) {

	header('Content-Type: application/pdf');
	header('Content-Disposition: inline; filename=' . $FileName . '');
	header('Content-Length: ' . strlen($PDFContent));
	header('Cache-Control: private, max-age=0, must-revalidate');
	header('Pragma: public');

	echo $PDFContent;
	exit(0);
}
