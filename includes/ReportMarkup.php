<?php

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
