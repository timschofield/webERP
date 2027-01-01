<?php

function PaymentAllocationsFromPost($Post) {
	$PaidArray = [];
	foreach ($Post as $Name => $Value) {
		if (substr($Name, 0, 4) != 'paid') {
			continue;
		}
		$PaidID = substr($Name, 4);
		if (!ctype_digit($PaidID) or !is_string($Value)) {
			return false;
		}
		$Value = trim($Value);
		if ($Value !== '' and (!preg_match('/\A[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?\z/', $Value) or !is_finite((float)$Value))) {
			return false;
		}
		if ($Value !== '' and (float)$Value > 0) {
			$PaidArray[$PaidID] = $Value;
		}
	}
	return $PaidArray;
}
