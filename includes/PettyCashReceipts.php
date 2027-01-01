<?php

function PettyCashReceiptAllowedExtensions(): array {
	return ['png', 'jpg', 'jpeg', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
}

function PettyCashReceiptIsAllowed(string $Name, string $MimeType): bool {
	$AllowedMimeTypes = [
		'image/png', 'image/jpeg', 'application/pdf', 'application/msword',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
	];
	return in_array(strtolower(pathinfo($Name, PATHINFO_EXTENSION)), PettyCashReceiptAllowedExtensions(), true)
		and in_array($MimeType, $AllowedMimeTypes, true);
}

function GetPettyCashReceiptPath(int|string $CashDetail): ?string {
	global $PathPrefix;

	$SQL = "SELECT hashfile,
				extension
			FROM pcreceipts
			WHERE pccashdetail = '" . DB_escape_string((string)$CashDetail) . "'";
	$Result = DB_query($SQL, __('The expense receipt could not be retrieved'));
	if (DB_num_rows($Result) == 0) {
		return null;
	}

	$Receipt = DB_fetch_array($Result);
	return $PathPrefix . 'companies/' . $_SESSION['DatabaseName'] . '/expenses_receipts/'
		. $Receipt['hashfile'] . '.' . $Receipt['extension'];
}

function GetPettyCashReceiptLink(
	int|string $CashDetail,
	string $Tab,
	string $Date,
	bool $HideMissing = false
): string {
	$ReceiptPath = GetPettyCashReceiptPath($CashDetail);
	if ($ReceiptPath === null) {
		return $HideMissing ? '' : __('No attachment');
	}

	return '<a href="' . $ReceiptPath . '" download="ExpenseReceipt-' . mb_strtolower($Tab)
		. '-[' . $Date . ']-[' . $CashDetail . ']">' . __('Download attachment') . '</a>';
}
