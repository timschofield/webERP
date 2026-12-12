<?php

function CalculateCompensationIncrease(?array $Previous, array $Current): array {
	if ($Previous === null or empty($Previous['currencycode']) or empty($Current['currencycode'])
		or strcasecmp($Previous['currencycode'], $Current['currencycode']) != 0) {
		return [null, null];
	}

	$PreviousSalary = (float)$Previous['basesalary'];
	$Amount = round((float)$Current['basesalary'] - $PreviousSalary, 2);
	$Percentage = $PreviousSalary > 0 ? round($Amount / $PreviousSalary * 100, 2) : null;
	return [$Amount, $Percentage];
}

function UpdateCompensationIncreases(array $Records, ?array $Affected, int $EmployeeID): bool {
	foreach ($Records as $Index => $Record) {
		$RecordID = (int)$Record['compensationid'];
		if ($Affected !== null and !isset($Affected[$RecordID])) {
			continue;
		}
		$Previous = $Index > 0 ? $Records[$Index - 1] : null;
		[$Amount, $Percentage] = CalculateCompensationIncrease($Previous, $Record);
		if ($Percentage !== null and abs($Percentage) >= 1000) {
			prnMsg(__('The increase percentage exceeds the database limit for compensation record') .
				' ' . $RecordID, 'error');
			return false;
		}
		$AmountSQL = $Amount === null ? 'NULL' : "'" . number_format($Amount, 2, '.', '') . "'";
		$PercentageSQL = $Percentage === null ? 'NULL' : "'" . number_format($Percentage, 2, '.', '') . "'";
		$SQL = "UPDATE hremployeecompensation
				SET increaseamount = " . $AmountSQL . ",
					increasepercentage = " . $PercentageSQL . "
				WHERE compensationid = '" . $RecordID . "'
					AND employeeid = '" . $EmployeeID . "'";
		DB_query($SQL, __('Could not update compensation increases'), '', true);
	}
	return true;
}
