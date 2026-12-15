<?php

/* HR Employee Compensation Management */

require(__DIR__ . '/includes/session.php');
require_once(__DIR__ . '/includes/HRCompensationFunctions.php');
require_once(__DIR__ . '/includes/HRPerformanceHelper.php');
require_once(__DIR__ . '/includes/UIGeneralFunctions.php');

$Title = __('Employee Compensation');
$ViewTopic = 'HumanResources';
$BookMark = 'HREmployeeCompensation';

include(__DIR__ . '/includes/header.php');

echo '<p class="page_title_text">
		<img alt="" src="' . $RootPath . '/css/' . $Theme . '/images/money.png" title="' . __('Employee Compensation') . '" /> ' .
		__('Employee Compensation Records') . '
	</p>';

// Search/Filter form
$SearchStatus = $_POST['SearchStatus'] ?? 'Active';
echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '">
		<input type="hidden" name="FormID" value="' . $_SESSION['FormID'] . '" />
		<fieldset>
			<legend>' . __('Employee Search') . '</legend>
			<field>
				<label for="Keywords">' . __('Name or Number') . ':</label>
				<input type="text" id="Keywords" name="Keywords" size="20" value="' .
					htmlspecialchars((string)($_POST['Keywords'] ?? ''), ENT_QUOTES, 'UTF-8') . '" />
			</field>
			<field>
				<label for="SearchDepartment">' . __('Department') . ':</label>
				<select id="SearchDepartment" name="SearchDepartment">
					<option value="">' . __('All') . '</option>';

$SQL = "SELECT departmentid, description FROM departments WHERE active = 1 ORDER BY description";
$Result = DB_query($SQL);
while ($Row = DB_fetch_array($Result)) {
	$Selected = isset($_POST['SearchDepartment']) && $_POST['SearchDepartment'] == $Row['departmentid']
		? ' selected="selected"' : '';
	echo '<option value="' . $Row['departmentid'] . '"' . $Selected . '>' .
		htmlspecialchars($Row['description'], ENT_QUOTES, 'UTF-8') . '</option>';
}

echo '</select>
			</field>
			<field>
				<label for="SearchStatus">' . __('Status') . ':</label>
				<select id="SearchStatus" name="SearchStatus">
					<option value="">' . __('All') . '</option>';
$EmploymentStatuses = array('Active', 'Terminated', 'On Leave', 'Suspended');
foreach ($EmploymentStatuses as $EmploymentStatus) {
	$Selected = $SearchStatus == $EmploymentStatus
		? ' selected="selected"' : '';
	echo '<option value="' . $EmploymentStatus . '"' . $Selected . '>' . __($EmploymentStatus) . '</option>';
}

echo '</select>
			</field>
			<field>
				<label for="SearchPayGrade">' . __('Pay Grade') . ':</label>
				<select id="SearchPayGrade" name="SearchPayGrade">
					<option value="">' . __('All') . '</option>';
$SQL = "SELECT paygradeid, paygradecode, paygradename
		FROM hrpaygrades
		ORDER BY paygradecode";
$Result = DB_query($SQL);
while ($Row = DB_fetch_array($Result)) {
	$Selected = (isset($_POST['SearchPayGrade']) and $_POST['SearchPayGrade'] == $Row['paygradeid'])
		? ' selected="selected"' : '';
	echo '<option value="' . (int)$Row['paygradeid'] . '"' . $Selected . '>' .
		htmlspecialchars($Row['paygradecode'], ENT_QUOTES, 'UTF-8') . ' - ' .
		htmlspecialchars($Row['paygradename'], ENT_QUOTES, 'UTF-8') . '</option>';
}

echo '</select>
			</field>
			<field>
				<label for="SearchPosition">' . __('Position') . ':</label>
				<select id="SearchPosition" name="SearchPosition">
					<option value="">' . __('All') . '</option>';
$SQL = "SELECT positionid, positiontitle FROM hrpositions ORDER BY positiontitle";
$Result = DB_query($SQL);
while ($Row = DB_fetch_array($Result)) {
	$Selected = isset($_POST['SearchPosition']) && $_POST['SearchPosition'] == $Row['positionid']
		? ' selected="selected"' : '';
	echo '<option value="' . $Row['positionid'] . '"' . $Selected . '>' .
		htmlspecialchars($Row['positiontitle'], ENT_QUOTES, 'UTF-8') . '</option>';
}

echo '</select>
			</field>';
echo FieldToSelectOneEmploymentType(
	'SearchEmploymentType', $_POST['SearchEmploymentType'] ?? null, __('Employment Type'),
	Required: false, IncludeAll: true
);
echo '
		</fieldset>
		<div class="centre">
			<input type="submit" name="SearchButton" value="' . __('Search') . '" />
		</div>
	</form>';

// Add/Edit compensation form
if (isset($_GET['edit'])) {
	$EmployeeID = (int)$_GET['edit'];
	$IsEditing = isset($_GET['compensationid']);
	$CompensationID = $IsEditing
		? filter_var($_GET['compensationid'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : 0;
	$Compensation = false;
	if ($IsEditing and $CompensationID !== false) {
		$SQL = "SELECT compensationid, paygradeid, paystepid, basesalary, currencycode, effectivedate, notes
				FROM hremployeecompensation
				WHERE compensationid = '" . $CompensationID . "'
					AND employeeid = '" . $EmployeeID . "'";
		$Compensation = DB_fetch_array(DB_query($SQL));
	}
	if ($IsEditing and !$Compensation) {
		prnMsg(__('Compensation record not found for this employee'), 'error');
	}
	$CompensationVersion = $Compensation ? hash('sha256', serialize([
		$Compensation['paygradeid'], $Compensation['paystepid'], $Compensation['basesalary'],
		$Compensation['currencycode'], $Compensation['effectivedate'], $Compensation['notes'],
	])) : '';

	if (isset($_POST['SubmitCompensation']) and (!$IsEditing or $Compensation)) {
		$InputError = 0;
		$EffectiveDate = $_POST['EffectiveDate'] ?? '';
		$ChangeReason = $_POST['ChangeReason'] ?? '';
		$GradeID = filter_var($_POST['GradeID'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$ShouldUpdateCurrency = (!$Compensation or (int)$Compensation['paygradeid'] != $GradeID
			or isset($_POST['UpdateCurrency']));

		if ($IsEditing and (!is_string($_POST['CompensationVersion'] ?? null)
			or !hash_equals($CompensationVersion, $_POST['CompensationVersion']))) {
			$InputError = 1;
			prnMsg(__('The compensation record has changed; please reload and try again'), 'error');
		}
		if (!is_string($EffectiveDate) or !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $EffectiveDate)
			or $EffectiveDate < '1000-01-01' or !EnsureSQLDateFormat($EffectiveDate)) {
			$InputError = 1;
			prnMsg(__('The effective date must be a valid date'), 'error');
		}
		if ($GradeID === false or $GradeID === null) {
			$InputError = 1;
			prnMsg(__('Please select a pay grade'), 'error');
		} else {
			$SQL = "SELECT currencycode
					FROM hrpaygrades
					WHERE paygradeid = '" . $GradeID . "'
						AND (active = 1" . (($Compensation and (int)$Compensation['paygradeid'] == $GradeID)
							? " OR paygradeid = '" . $GradeID . "'" : '') . ")";
			$GradeResult = DB_query($SQL);
			$GradeRow = DB_fetch_array($GradeResult);
			if (!$GradeRow) {
				$InputError = 1;
				prnMsg(__('Please select a valid pay grade'), 'error');
			} elseif ($ShouldUpdateCurrency
				and (!is_string($GradeRow['currencycode']) or trim($GradeRow['currencycode']) == '')) {
				$InputError = 1;
				prnMsg(__('The selected pay grade has no currency'), 'error');
			}
		}
		$StepID = filter_var($_POST['StepID'] ?? '0', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
		if ($StepID === false or $StepID === null) {
			$InputError = 1;
			prnMsg(__('Please select a valid pay step'), 'error');
		} elseif ($StepID > 0 and $GradeID !== false and $GradeID !== null) {
			$SQL = "SELECT paystepid
					FROM hrpaysteps
					WHERE paystepid = '" . $StepID . "'
						AND paygradeid = '" . $GradeID . "'";
			if (!DB_fetch_array(DB_query($SQL))) {
				$InputError = 1;
				prnMsg(__('Please select a valid pay step'), 'error');
			}
		}
		$CurrentSalary = filter_var($_POST['CurrentSalary'] ?? null, FILTER_VALIDATE_FLOAT);
		if ($CurrentSalary === false or $CurrentSalary === null or $CurrentSalary <= 0) {
			$InputError = 1;
			prnMsg(__('Please enter a valid salary amount'), 'error');
		}
		if (!is_string($ChangeReason) or trim($ChangeReason) == '') {
			$InputError = 1;
			prnMsg(__('Please enter a change reason'), 'error');
		}

		if ($InputError != 1 and $IsEditing) {
			DB_Txn_Begin();
			$SQL = "SELECT compensationid, paygradeid, paystepid, basesalary, currencycode, effectivedate, notes
					FROM hremployeecompensation
					WHERE employeeid = '" . $EmployeeID . "'
					ORDER BY effectivedate, compensationid
					FOR UPDATE";
			$Result = DB_query($SQL, __('Could not retrieve compensation history'), '', true);
			$Before = [];
			$LockedCompensation = false;
			while ($Row = DB_fetch_array($Result)) {
				$Before[] = $Row;
				if ((int)$Row['compensationid'] == $CompensationID) {
					$LockedCompensation = $Row;
				}
			}
			if (!$LockedCompensation or $LockedCompensation != $Compensation) {
				DB_Txn_Rollback();
				/* Restore autocommit after the rollback. */
				DB_Txn_Commit();
				$InputError = 1;
				prnMsg(__('The compensation record has changed; please reload and try again'), 'error');
			}
			if ($InputError != 1) {
				$CurrencyChanged = ($ShouldUpdateCurrency
					and (string)$Compensation['currencycode'] !== (string)$GradeRow['currencycode']);
				$NeedsRecalculation = ($EffectiveDate !== $Compensation['effectivedate']
					or $CurrentSalary != (float)$Compensation['basesalary'] or $CurrencyChanged);
				$Affected = $NeedsRecalculation ? [$CompensationID => true] : [];
				foreach ($Before as $Index => $Row) {
					if ($NeedsRecalculation and (int)$Row['compensationid'] == $CompensationID
						and isset($Before[$Index + 1])) {
						$Affected[(int)$Before[$Index + 1]['compensationid']] = true;
					}
				}
				$CurrencyUpdate = $ShouldUpdateCurrency
					? ", currencycode = '" . DB_escape_string($GradeRow['currencycode']) . "'" : '';
				$SQL = "UPDATE hremployeecompensation
						SET paygradeid = '" . $GradeID . "',
							paystepid = " . ($StepID > 0 ? "'" . $StepID . "'" : 'NULL') . ",
							basesalary = '" . $CurrentSalary . "',
							effectivedate = '" . $EffectiveDate . "',
							notes = '" . DB_escape_string($ChangeReason) . "'" . $CurrencyUpdate . "
						WHERE compensationid = '" . $CompensationID . "'
							AND employeeid = '" . $EmployeeID . "'";
				DB_query($SQL, __('Could not update the compensation record'), '', true);
				$SQL = "SELECT compensationid, basesalary, currencycode
						FROM hremployeecompensation
						WHERE employeeid = '" . $EmployeeID . "'
						ORDER BY effectivedate, compensationid";
				$Result = DB_query($SQL, __('Could not retrieve compensation history'), '', true);
				$After = [];
				while ($Row = DB_fetch_array($Result)) {
					$After[] = $Row;
				}
				foreach ($After as $Index => $Row) {
					if ($NeedsRecalculation and (int)$Row['compensationid'] == $CompensationID
						and isset($After[$Index + 1])) {
						$Affected[(int)$After[$Index + 1]['compensationid']] = true;
					}
				}
				if (UpdateCompensationIncreases($After, $Affected, $EmployeeID)) {
					DB_Txn_Commit();
					prnMsg(__('Compensation record has been updated successfully'), 'success');
					echo '<meta http-equiv="refresh" content="2; url=' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?view=' . $EmployeeID . '" />';
				} else {
					DB_Txn_Rollback();
					DB_Txn_Commit();
				}
			}
		} elseif ($InputError != 1) {
			DB_Txn_Begin();
			$SQL = "SELECT compensationid
					FROM hremployeecompensation
					WHERE employeeid = '" . $EmployeeID . "'
					ORDER BY effectivedate, compensationid
					FOR UPDATE";
			DB_query($SQL, __('Could not retrieve compensation history'), '', true);
			$ChangeReason = DB_escape_string($ChangeReason);
			$CurrencyCode = DB_escape_string($GradeRow['currencycode']);

			$SQL = "INSERT INTO hremployeecompensation (
						employeeid, paygradeid, paystepid,
						basesalary, currencycode,
						effectivedate, increaseamount, increasepercentage, notes,
						createdby, createddate
					) VALUES (
						" . $EmployeeID . ",
						" . $GradeID . ",
						" . ($StepID > 0 ? $StepID : 'NULL') . ",
						" . $CurrentSalary . ",
						'" . $CurrencyCode . "',
						'" . $EffectiveDate . "',
						NULL,
						NULL,
						'" . $ChangeReason . "',
						'" . $_SESSION['UserID'] . "',
						NOW()
					)";

			DB_query($SQL, __('Could not create the compensation record'), '', true);
			$NewCompensationID = (int)DB_Last_Insert_ID('hremployeecompensation', 'compensationid');
			$SQL = "SELECT compensationid, basesalary, currencycode
					FROM hremployeecompensation
					WHERE employeeid = '" . $EmployeeID . "'
					ORDER BY effectivedate, compensationid";
			$Result = DB_query($SQL, __('Could not retrieve compensation history'), '', true);
			$Records = [];
			while ($Row = DB_fetch_array($Result)) {
				$Records[] = $Row;
			}
			$Affected = [$NewCompensationID => true];
			$FoundNew = false;
			foreach ($Records as $Index => $Row) {
				if ((int)$Row['compensationid'] == $NewCompensationID) {
					$FoundNew = true;
					if (isset($Records[$Index + 1])) {
						$Affected[(int)$Records[$Index + 1]['compensationid']] = true;
					}
				}
			}
			if (!$FoundNew) {
				DB_Txn_Rollback();
				DB_Txn_Commit();
				prnMsg(__('The new compensation record could not be retrieved'), 'error');
			} elseif (UpdateCompensationIncreases($Records, $Affected, $EmployeeID)) {
				DB_Txn_Commit();
				prnMsg(__('Compensation record has been created successfully'), 'success');
				echo '<meta http-equiv="refresh" content="2; url=' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?view=' . $EmployeeID . '" />';
			} else {
				DB_Txn_Rollback();
				DB_Txn_Commit();
			}
		}
	}

	if (!$IsEditing or $Compensation) {
		$FormDate = $Compensation ? $Compensation['effectivedate'] : date('Y-m-d');
		$FormGradeID = $Compensation['paygradeid'] ?? 0;
		$FormStepID = $Compensation['paystepid'] ?? 0;
		$FormSalary = $Compensation['basesalary'] ?? '';
		$FormReason = $Compensation['notes'] ?? '';
		if (isset($_POST['SubmitCompensation'])) {
			$FormDate = is_string($_POST['EffectiveDate'] ?? null) ? $_POST['EffectiveDate'] : '';
			$FormGradeID = $GradeID ?: 0;
			$FormStepID = $StepID ?: 0;
			$FormSalary = is_string($_POST['CurrentSalary'] ?? null) ? $_POST['CurrentSalary'] : '';
			$FormReason = is_string($_POST['ChangeReason'] ?? null) ? $_POST['ChangeReason'] : '';
		}

		$SQL = "SELECT CONCAT(firstname, ' ', lastname) as fullname, employeenumber
				FROM hremployees WHERE employeeid = " . $EmployeeID;
		$Result = DB_query($SQL);
		$EmpRow = DB_fetch_array($Result);

		$FormAction = htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?edit=' . $EmployeeID
			. ($IsEditing ? '&amp;compensationid=' . $CompensationID : '');
		echo '<br /><form method="post" action="' . $FormAction . '">
				<input type="hidden" name="FormID" value="' . $_SESSION['FormID'] . '" />';
		if ($IsEditing) {
			echo '<input type="hidden" name="CompensationVersion" value="' . $CompensationVersion . '" />';
		}
		echo '
				<fieldset>
				<legend>' . ($IsEditing ? __('Edit Compensation Record for') : __('Add Compensation Record for')) .
					': ' . htmlspecialchars($EmpRow['fullname'], ENT_QUOTES, 'UTF-8') . '</legend>

				<field>
					<label for="EffectiveDate">' . __('Effective Date') . ':</label>
					<input type="date" name="EffectiveDate" class="date" value="' .
						htmlspecialchars($FormDate, ENT_QUOTES, 'UTF-8') . '" required="required" />
				</field>

				<field>
					<label for="GradeID">' . __('Pay Grade') . ':</label>
					<select name="GradeID" id="GradeID" required="required" onchange="loadSteps()">
						<option value="0">' . __('Select Pay Grade') . '</option>';

		$SQL = "SELECT paygradeid, paygradecode, paygradename
				FROM hrpaygrades
				WHERE active = 1" . ($Compensation ? " OR paygradeid = '" . (int)$Compensation['paygradeid'] . "'" : '') . "
				ORDER BY paygradecode";
		$Result = DB_query($SQL);
		while ($Row = DB_fetch_array($Result)) {
			echo '<option value="' . $Row['paygradeid'] . '"' .
				((int)$Row['paygradeid'] == (int)$FormGradeID ? ' selected="selected"' : '') . '>' .
				htmlspecialchars($Row['paygradecode'], ENT_QUOTES, 'UTF-8') . ' - ' .
				htmlspecialchars($Row['paygradename'], ENT_QUOTES, 'UTF-8') . '</option>';
		}

		echo '</select>
				</field>';
		if ($IsEditing) {
			echo '<field>
					<label for="UpdateCurrency">' . __('Update currency from pay grade') . ':</label>
					<input type="checkbox" id="UpdateCurrency" name="UpdateCurrency" value="1"' .
						(isset($_POST['UpdateCurrency']) ? ' checked="checked"' : '') . ' />
				</field>';
		}
		echo '<field>
					<label for="StepID">' . __('Pay Step') . ':</label>
					<select name="StepID" id="StepID">
						<option value="0">' . __('Select Step') . '</option>';
		$SQL = "SELECT paystepid, paygradeid, stepnumber
				FROM hrpaysteps
				ORDER BY paygradeid, stepnumber";
		$Result = DB_query($SQL);
		while ($Row = DB_fetch_array($Result)) {
			echo '<option value="' . (int)$Row['paystepid'] . '" data-grade="' . (int)$Row['paygradeid'] . '"' .
				((int)$Row['paystepid'] == (int)$FormStepID ? ' selected="selected"' : '') . '>' .
				htmlspecialchars((string)$Row['stepnumber'], ENT_QUOTES, 'UTF-8') . '</option>';
		}
		echo '</select>
				</field>

				<field>
					<label for="CurrentSalary">' . __('Current Salary') . ':</label>
					<input type="number" name="CurrentSalary" step="0.01" value="' .
						htmlspecialchars((string)$FormSalary, ENT_QUOTES, 'UTF-8') . '" required="required" />
				</field>

				<field>
					<label for="ChangeReason">' . __('Change Reason') . ':</label>
					<textarea name="ChangeReason" rows="3" cols="50" required="required">' .
						htmlspecialchars((string)$FormReason, ENT_QUOTES, 'UTF-8') . '</textarea>
				</field>

			</fieldset>
			<div class="centre">
				<input type="submit" name="SubmitCompensation" value="' . __('Save') . '" />
				<a href="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '">' . __('Cancel') . '</a>
			</div>
			</form>';

		echo '<script type="text/javascript">
			function loadSteps() {
				var gradeId = document.getElementById("GradeID").value;
				var stepSelect = document.getElementById("StepID");
				for (var i = 1; i < stepSelect.options.length; i++) {
					var option = stepSelect.options[i];
					var matches = option.getAttribute("data-grade") === gradeId;
					option.hidden = !matches;
					option.disabled = !matches;
					if (!matches) {
						if (option.selected) {
							stepSelect.value = "0";
						}
					}
				}
			}
			loadSteps();
			</script>';
	}
}

// View compensation history
if (isset($_GET['view'])) {
	$EmployeeID = (int)$_GET['view'];

	$SQL = "SELECT CONCAT(firstname, ' ', lastname) as fullname, employeenumber
			FROM hremployees WHERE employeeid = " . $EmployeeID;
	$Result = DB_query($SQL);
	$EmpRow = DB_fetch_array($Result);

	if (isset($_POST['RecalculateIncreases'])) {
		DB_Txn_Begin();
		$SQL = "SELECT compensationid, basesalary, currencycode
				FROM hremployeecompensation
				WHERE employeeid = '" . $EmployeeID . "'
				ORDER BY effectivedate, compensationid
				FOR UPDATE";
		$Result = DB_query($SQL, __('Could not retrieve compensation history'), '', true);
		$Records = [];
		while ($Row = DB_fetch_array($Result)) {
			$Records[] = $Row;
		}
		if (!$Records) {
			DB_Txn_Rollback();
			DB_Txn_Commit();
			prnMsg(__('No compensation history found'), 'error');
		} elseif (UpdateCompensationIncreases($Records, null, $EmployeeID)) {
			DB_Txn_Commit();
			prnMsg(__('Compensation increases have been recalculated successfully'), 'success');
		} else {
			DB_Txn_Rollback();
			DB_Txn_Commit();
		}
	}

	echo '<br /><h3 class="centre">' . __('Compensation History for') . ': ' .
		htmlspecialchars($EmpRow['fullname'], ENT_QUOTES, 'UTF-8') . ' (' .
		htmlspecialchars(PadEmployeeNumber($EmpRow['employeenumber']), ENT_QUOTES, 'UTF-8') . ')</h3>';

	echo '<table class="selection">
			<tr>
				<th>' . __('Effective Date') . '</th>
				<th>' . __('Pay Grade') . '</th>
				<th>' . __('Pay Step') . '</th>
				<th>' . __('Salary') . '</th>
				<th>' . __('Increase %') . '</th>
				<th>' . __('Increase Amount') . '</th>
				<th>' . __('Reason') . '</th>
				<th>' . __('Created By') . '</th>
				<th>' . __('Actions') . '</th>
			</tr>';

	$SQL = "SELECT c.*, g.paygradecode, s.stepnumber, c.createdby
			FROM hremployeecompensation c
			LEFT JOIN hrpaygrades g ON c.paygradeid = g.paygradeid
			LEFT JOIN hrpaysteps s ON c.paystepid = s.paystepid
			WHERE c.employeeid = " . $EmployeeID . "
			ORDER BY c.effectivedate ASC, c.compensationid ASC";

	$Result = DB_query($SQL);

	$HasHistory = (DB_num_rows($Result) > 0);
	if (!$HasHistory) {
		echo '<tr><td colspan="9">' . __('No compensation history found') . '</td></tr>';
	} else {
		$PreviousRow = null;
		$NeedsRecalculation = false;
		while ($Row = DB_fetch_array($Result)) {
			$SalaryDisplay = locale_number_format($Row['basesalary'], $_SESSION['CompanyRecord']['decimalplaces']);
			if (!empty($Row['currencycode'])) {
				$SalaryDisplay .= ' ' . htmlspecialchars($Row['currencycode'], ENT_QUOTES, 'UTF-8');
			}
			[$IncreaseAmount, $IncreasePercentage] = CalculateCompensationIncrease($PreviousRow, $Row);
			$StoredAmount = $Row['increaseamount'] === null ? null : round((float)$Row['increaseamount'], 2);
			$StoredPercentage = $Row['increasepercentage'] === null ? null : round((float)$Row['increasepercentage'], 2);
			if ($StoredAmount !== $IncreaseAmount or $StoredPercentage !== $IncreasePercentage) {
				$NeedsRecalculation = true;
			}
			echo '<tr class="striped_row">
					<td>' . ConvertSQLDate($Row['effectivedate']) . '</td>
					<td>' . htmlspecialchars($Row['paygradecode'], ENT_QUOTES, 'UTF-8') . '</td>
					<td>' . ($Row['stepnumber'] ? htmlspecialchars($Row['stepnumber'], ENT_QUOTES, 'UTF-8') : '-') . '</td>
					<td class="number">' . $SalaryDisplay . '</td>
					<td class="number">' . ($IncreasePercentage !== null ? number_format($IncreasePercentage, 2) . '%' : '') . '</td>
					<td class="number">' . ($IncreaseAmount !== null ? locale_number_format($IncreaseAmount, $_SESSION['CompanyRecord']['decimalplaces']) : '') . '</td>
					<td>' . nl2br(htmlspecialchars(CleanCommentText((string)$Row['notes']), ENT_QUOTES, 'UTF-8')) . '</td>
					<td>' . htmlspecialchars($Row['createdby'], ENT_QUOTES, 'UTF-8') . '</td>
					<td><a href="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') .
						'?edit=' . $EmployeeID . '&amp;compensationid=' . (int)$Row['compensationid'] . '">' .
						__('Edit') . '</a></td>
				</tr>';
			$PreviousRow = $Row;
		}
	}

	echo '</table>';
	if ($HasHistory and $NeedsRecalculation) {
		echo '<p class="centre">' . __('Displayed increases are calculated from compensation history. Recalculate stored increases to update reports.') . '</p>';
	}
	echo '<div class="centre">';
	if ($HasHistory) {
		echo '<form method="post" style="display: inline;" action="' .
			htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?view=' . $EmployeeID . '">
				<input type="hidden" name="FormID" value="' . $_SESSION['FormID'] . '" />
				<button type="submit" name="RecalculateIncreases" value="1">' .
					__('Recalculate Stored Increases') . '</button>
			</form>';
	}
	echo '<form method="get" style="display: inline;" action="' .
		htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '">
			<button type="submit" name="edit" value="' . $EmployeeID . '">' . __('Add Compensation for') . ' ' .
				htmlspecialchars($EmpRow['fullname'], ENT_QUOTES, 'UTF-8') . '</button>
		</form>
	</div>';
	echo '<div class="centre"><br /><a href="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '">' . __('Back to List') . '</a></div>';
}

// Build search query
$WhereClause = '1=1';

if (!empty($_POST['Keywords'])) {
	$Keywords = DB_escape_string($_POST['Keywords']);
	$WhereClause .= " AND (e.firstname LIKE '%" . $Keywords . "%'
			OR e.lastname LIKE '%" . $Keywords . "%'
			OR e.employeenumber LIKE '%" . $Keywords . "%')";
}
if (!empty($_POST['SearchDepartment'])) {
	$WhereClause .= " AND e.departmentid = " . (int)$_POST['SearchDepartment'];
}
if ($SearchStatus !== '') {
	$WhereClause .= " AND e.employmentstatus = '" . DB_escape_string($SearchStatus) . "'";
}
if (!empty($_POST['SearchPayGrade'])) {
	$WhereClause .= " AND (SELECT paygradeid
			FROM hremployeecompensation
			WHERE employeeid = e.employeeid
			ORDER BY effectivedate DESC, compensationid DESC
			LIMIT 1) = '" . (int)$_POST['SearchPayGrade'] . "'";
}
if (!empty($_POST['SearchPosition'])) {
	$WhereClause .= " AND e.positionid = " . (int)$_POST['SearchPosition'];
}
if (!empty($_POST['SearchEmploymentType'])) {
	$WhereClause .= " AND e.employmenttype = '" . DB_escape_string($_POST['SearchEmploymentType']) . "'";
}
// Display employee compensation list
$CountSQL = "SELECT COUNT(*)
		FROM hremployees e
		WHERE " . $WhereClause;
$CountResult = DB_query($CountSQL);
$CountRow = DB_fetch_row($CountResult);
$ListCount = (int)$CountRow[0];
$DisplayRecordsMax = max(1, (int)$_SESSION['DisplayRecordsMax']);
$ListPageMax = max(1, (int)ceil($ListCount / $DisplayRecordsMax));

$PageOffset = 1;
$IsTopPageControl = isset($_POST['GoTop']) || isset($_POST['NextTop']) || isset($_POST['PreviousTop']);
$IsPageNavigation = $IsTopPageControl || isset($_POST['Go']) || isset($_POST['Next']) || isset($_POST['Previous']);
if ($IsPageNavigation) {
	if ($IsTopPageControl) {
		$PageOffset = max(1, (int)($_POST['PageOffsetTop'] ?? 1));
	} else {
		$PageOffset = max(1, (int)($_POST['PageOffset'] ?? 1));
	}

	if (isset($_POST['NextTop']) || isset($_POST['Next'])) {
		$PageOffset++;
	} elseif (isset($_POST['PreviousTop']) || isset($_POST['Previous'])) {
		$PageOffset--;
	}
}
$PageOffset = max(1, min($PageOffset, $ListPageMax));

$SQL = "SELECT e.employeeid, e.employeenumber, e.firstname, e.lastname,
			d.description, p.positiontitle,
			c.compensationid, c.basesalary, c.currencycode, c.effectivedate,
			g.paygradecode, g.paygradename, s.stepnumber
		FROM hremployees e
		LEFT JOIN departments d ON e.departmentid = d.departmentid
		LEFT JOIN hrpositions p ON e.positionid = p.positionid
		LEFT JOIN hremployeecompensation c ON e.employeeid = c.employeeid
			AND c.compensationid = (
				SELECT compensationid
				FROM hremployeecompensation
				WHERE employeeid = e.employeeid
				ORDER BY effectivedate DESC, compensationid DESC
				LIMIT 1
			)
		LEFT JOIN hrpaygrades g ON c.paygradeid = g.paygradeid
		LEFT JOIN hrpaysteps s ON c.paystepid = s.paystepid
		WHERE " . $WhereClause . "
		ORDER BY e.lastname, e.firstname
		LIMIT " . $DisplayRecordsMax . " OFFSET " . (($PageOffset - 1) * $DisplayRecordsMax);

$Result = DB_query($SQL);

echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '">
		<input type="hidden" name="FormID" value="' . $_SESSION['FormID'] . '" />
		<input type="hidden" name="SearchButton" value="Search" />
		<input type="hidden" name="Keywords" value="' . htmlspecialchars((string)($_POST['Keywords'] ?? ''), ENT_QUOTES, 'UTF-8') . '" />
		<input type="hidden" name="SearchDepartment" value="' . htmlspecialchars((string)($_POST['SearchDepartment'] ?? ''), ENT_QUOTES, 'UTF-8') . '" />
		<input type="hidden" name="SearchStatus" value="' . htmlspecialchars((string)$SearchStatus, ENT_QUOTES, 'UTF-8') . '" />
		<input type="hidden" name="SearchPayGrade" value="' . htmlspecialchars((string)($_POST['SearchPayGrade'] ?? ''), ENT_QUOTES, 'UTF-8') . '" />
		<input type="hidden" name="SearchPosition" value="' . htmlspecialchars((string)($_POST['SearchPosition'] ?? ''), ENT_QUOTES, 'UTF-8') . '" />
		<input type="hidden" name="SearchEmploymentType" value="' . htmlspecialchars((string)($_POST['SearchEmploymentType'] ?? ''), ENT_QUOTES, 'UTF-8') . '" />';

if ($ListPageMax > 1) {
	echo '<div class="centre"><br />' . $PageOffset . ' ' . __('of') . ' ' . $ListPageMax . ' ' . __('pages') . '. ' . __('Go to Page') . ': ';
	echo '<select name="PageOffsetTop">';
	$ListPage = 1;
	while ($ListPage <= $ListPageMax) {
		$Selected = $ListPage == $PageOffset ? ' selected="selected"' : '';
		echo '<option value="' . $ListPage . '"' . $Selected . '>' . $ListPage . '</option>';
		$ListPage++;
	}
	echo '</select>
		<input type="submit" name="GoTop" value="' . __('Go') . '" />
		<input type="submit" name="PreviousTop" value="' . __('Previous') . '" />
		<input type="submit" name="NextTop" value="' . __('Next') . '" />
		</div>';
}

echo '<table class="selection">
		<tr>
			<th>' . __('Employee #') . '</th>
			<th>' . __('Name') . '</th>
			<th>' . __('Department') . '</th>
			<th>' . __('Position') . '</th>
			<th>' . __('Pay Grade') . '</th>
			<th>' . __('Pay Step') . '</th>
			<th>' . __('Current Salary') . '</th>
			<th>' . __('Effective Date') . '</th>
			<th>' . __('Actions') . '</th>
		</tr>';

if (DB_num_rows($Result) == 0) {
	echo '<tr><td colspan="9">' . __('No employees found') . '</td></tr>';
} else {
	while ($Row = DB_fetch_array($Result)) {
		$SalaryDisplay = '-';
		if ($Row['basesalary']) {
			$SalaryDisplay = locale_number_format($Row['basesalary'], $_SESSION['CompanyRecord']['decimalplaces']);
			if (!empty($Row['currencycode'])) {
				$SalaryDisplay .= ' ' . htmlspecialchars($Row['currencycode'], ENT_QUOTES, 'UTF-8');
			}
		}
        if ($Row['description'] == Null) {
            $Row['description'] = '';
        }
        if ($Row['positiontitle'] == Null) {
            $Row['positiontitle'] = '';
        }
          echo '<tr class="striped_row">
				<td>' . htmlspecialchars(PadEmployeeNumber($Row['employeenumber']), ENT_QUOTES, 'UTF-8') . '</td>
				<td>' . htmlspecialchars($Row['firstname'], ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars($Row['lastname'], ENT_QUOTES, 'UTF-8') . '</td>
				<td>' . htmlspecialchars($Row['description'], ENT_QUOTES, 'UTF-8') . '</td>
				<td>' . htmlspecialchars($Row['positiontitle'], ENT_QUOTES, 'UTF-8') . '</td>
				<td>' . htmlspecialchars((string)$Row['paygradecode'], ENT_QUOTES, 'UTF-8') . '</td>
				<td>' . ($Row['stepnumber'] ? htmlspecialchars($Row['stepnumber'], ENT_QUOTES, 'UTF-8') : '-') . '</td>
				<td class="number">' . $SalaryDisplay . '</td>
				<td>' . ($Row['effectivedate'] ? ConvertSQLDate($Row['effectivedate']) : '-') . '</td>
				<td>
					<a href="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?view=' . $Row['employeeid'] . '">' . __('View History') . '</a> |
					<a href="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?edit=' . $Row['employeeid'] . '">' . __('Add') . '</a>' .
					($Row['compensationid'] ? ' | <a href="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') .
						'?edit=' . $Row['employeeid'] . '&amp;compensationid=' . (int)$Row['compensationid'] . '">' .
						__('Edit') . '</a>' : '') . '
				</td>
			</tr>';
	}
}

echo '</table>';

if ($ListPageMax > 1) {
	echo '<div class="centre"><br />' . $PageOffset . ' ' . __('of') . ' ' . $ListPageMax . ' ' . __('pages') . '. ' . __('Go to Page') . ': ';
	echo '<select name="PageOffset">';
	$ListPage = 1;
	while ($ListPage <= $ListPageMax) {
		$Selected = $ListPage == $PageOffset ? ' selected="selected"' : '';
		echo '<option value="' . $ListPage . '"' . $Selected . '>' . $ListPage . '</option>';
		$ListPage++;
	}
	echo '</select>
		<input type="submit" name="Go" value="' . __('Go') . '" />
		<input type="submit" name="Previous" value="' . __('Previous') . '" />
		<input type="submit" name="Next" value="' . __('Next') . '" />
		</div>';
}
echo '</form>';

include(__DIR__ . '/includes/footer.php');

?>
