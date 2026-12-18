<?php

/**
 * Adds HTML attributes to form fields.
 *
 * @param int|string|null $TabIndex The tab index value for the HTML element
 * @param bool|int|null $Required Whether the field is required or not
 * @param bool|int|null $AutoFocus Whether the field should autofocus or not
 * @return string Generated HTML attributes
 */
function AddAttributesToField(int|string|null $TabIndex, bool|int|null $Required, bool|int|null $AutoFocus): string {
	$Attributes = ' ';
	if (isset($AutoFocus) and $AutoFocus) {
		$Attributes .= 'autofocus="autofocus" ';
	}

	if (isset($Required) and $Required) {
		$Attributes .= 'required="required" ';
	}

	if (isset($TabIndex) and $TabIndex != '') {
		$Attributes .= 'tabindex="' . $TabIndex . '" ';
	}
	return $Attributes;
}

/**
 * Creates a dropdown from an array of values.
 *
 * @param array $Array
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneEntryFromArray(array $Array, string $VariableName, ?string $SelectedValue, string $Label = '', string $HelpText = '', string $Filter = '', int|string|null $TabIndex = '', bool $Required = true, bool $AutoFocus = false): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	foreach ($Array as $Entry => $Name) {
		if (isset($SelectedValue) and (strtoupper($SelectedValue) == strtoupper($Entry))) {
			$HTML .= '<option selected="selected" value="' . $Entry . '">' . $Name . '</option>';
		} else {
			$HTML .= '<option value="' . $Entry . '">' . $Name . '</option>';
		}
	}

	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a currency.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneCurrency(string $VariableName, ?string $SelectedValue, string $Label = '', string $HelpText = '', string $Filter = '', int|string|null $TabIndex = '', bool $Required = true, bool $AutoFocus = false): string {

	$SQL = "SELECT currabrev,
				currency
			FROM currencies
			ORDER BY currency";

	$Result = DB_query($SQL);


	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if (!isset($SelectedValue)) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) and ($MyRow['currabrev'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['currabrev'] . '">' . $MyRow['currency'] . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['currabrev'] . '">' . $MyRow['currency'] . '</option>';
		}
	}

	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}


/**
 * Creates a dropdown for selecting customer types.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneCustomerType(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	$SQL = "SELECT typename,
				typeid
			FROM debtortype
			ORDER BY typename";

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($Required) {
		$HTML .= '<option value="All">' . __('All Customer Types') . '</option>';
	} elseif (!isset($SelectedValue)) {
		$HTML .= '<option selected="selected" value="All">' . __('All Customer Types') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['typeid'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['typeid'] . '">' . $MyRow['typename'] . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['typeid'] . '">' . $MyRow['typename'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a date input field.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneDate(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="date"';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= ' name="' . $VariableName . '" size="11" maxlength="10" value="' .  FormatDateForSQL($SelectedValue) . '" />';
	if ($HelpText != '') {
		$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a file upload input field.
 *
 * @param string $VariableName
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneFile(
	string $VariableName,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="file"';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= ' id="' . $VariableName . '" name="' . $VariableName . '" />';
	if ($HelpText != '') {
		$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting one GL account.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneGLAccount(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	if ($Filter == 'ALL') {
		$Where = '';
	} elseif ($Filter == 'BS') {
		$Where = 'WHERE accountgroups.pandl=0';
	} elseif ($Filter == 'P&L') {
		$Where = 'WHERE accountgroups.pandl=1';
	} elseif ($Filter == 'VIEW') {
		$Where = 'WHERE glaccountusers.canview=1';
	} elseif ($Filter == 'UPDATE') {
		$Where = 'WHERE glaccountusers.canupd=1';
	} else {
		$Where = '';
	}

	$SQL = "SELECT chartmaster.accountcode,
				chartmaster.accountname
			FROM chartmaster
			INNER JOIN accountgroups
				ON chartmaster.group_=accountgroups.groupname
			INNER JOIN glaccountusers
				ON glaccountusers.accountcode=chartmaster.accountcode
				AND glaccountusers.userid='" . $_SESSION['UserID'] . "' ".
			$Where . "
			ORDER BY chartmaster.accountcode";

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);	
	$HTML .= 'name="' . $VariableName . '">';
	
	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue) OR ($SelectedValue == '')) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		$TextOption = str_pad($MyRow['accountcode'], 20, ' ', STR_PAD_RIGHT) . '- ' . htmlspecialchars($MyRow['accountname'], ENT_QUOTES, 'UTF-8', false);
		if ($MyRow['accountcode'] == $SelectedValue) {
			$HTML .= '<option selected="selected" value="' . $MyRow['accountcode'] . '">' . $TextOption . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['accountcode'] . '">' . $TextOption . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting GL account groups.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneGLAccountGroup(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	$SQL = "SELECT groupname
			FROM accountgroups
			ORDER BY sequenceintb ASC";

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';
	
	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue)) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['groupname'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['groupname'] . '">' . $MyRow['groupname'] . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['groupname'] . '">' . $MyRow['groupname'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a department.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @param array $Options ActiveOnly, DisplayCode, Placeholder, PlaceholderValue and SubmitOnChange
 * @return string Generated HTML field
 */
function FieldToSelectOneDepartment(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	array $Options = array()
): string {
	$SQL = "SELECT departmentid, description";
	if (!empty($Options['DisplayCode'])) {
		$SQL .= ", departmentcode";
	}
	$SQL .= " FROM departments";
	if (!empty($Options['ActiveOnly'])) {
		$SQL .= " WHERE active = '1'";
	}
	$SQL .= !empty($Options['DisplayCode']) ? " ORDER BY departmentcode" : " ORDER BY description ASC";

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '"';
	if (!empty($Options)) {
		$HTML .= ' id="' . htmlspecialchars($VariableName, ENT_QUOTES, 'UTF-8') . '"';
	}
	if (!empty($Options['SubmitOnChange'])) {
		$HTML .= ' onchange="this.form.submit()"';
	}
	$HTML .= '>';

	if (isset($Options['Placeholder'])) {
		$HTML .= '<option value="' . htmlspecialchars((string)($Options['PlaceholderValue'] ?? ''), ENT_QUOTES, 'UTF-8') .
			'">' . $Options['Placeholder'] . '</option>';
	} elseif ($Required) {
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue) OR ($SelectedValue == '')) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		$Description = $MyRow['description'];
		if (!empty($Options['DisplayCode'])) {
			$Description = $MyRow['departmentcode'] . ' - ' . $Description;
		}
		if (!empty($Options)) {
			$Description = htmlspecialchars($Description, ENT_QUOTES, 'UTF-8');
		}
		if (isset($SelectedValue) AND ($MyRow['departmentid'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['departmentid'] . '">' . $Description . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['departmentid'] . '">' . $Description . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a position dropdown.
 *
 * @param array $Options ActiveOnly, OpenOrFilled, ExcludePositionID, DisplayCode, Placeholder,
 *                       PlaceholderValue and SubmitOnChange
 */
function FieldToSelectOnePosition(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	array $Options = array()
): string {
	$SQL = "SELECT positionid, positiontitle";
	if (!empty($Options['DisplayCode'])) {
		$SQL .= ", positioncode";
	}
	$SQL .= " FROM hrpositions WHERE 1=1";
	if (!empty($Options['ActiveOnly'])) {
		$SQL .= " AND active = '1'";
	}
	if (!empty($Options['OpenOrFilled'])) {
		$SQL .= " AND positionstatus IN ('Open', 'Filled')";
	}
	if (!empty($Options['ExcludePositionID'])) {
		$SQL .= " AND positionid != '" . (int)$Options['ExcludePositionID'] . "'";
	}
	$SQL .= !empty($Options['DisplayCode']) ? " ORDER BY positioncode" : " ORDER BY positiontitle";
	$Result = DB_query($SQL);

	$VariableName = htmlspecialchars($VariableName, ENT_QUOTES, 'UTF-8');
	$HTML = '<field><label for="' . $VariableName . '">' . $Label . ':</label>
		<select' . AddAttributesToField($TabIndex, $Required, $AutoFocus) .
		'name="' . $VariableName . '" id="' . $VariableName . '"';
	if (!empty($Options['SubmitOnChange'])) {
		$HTML .= ' onchange="this.form.submit()"';
	}
	$HTML .= '><option value="' . htmlspecialchars((string)($Options['PlaceholderValue'] ?? ''), ENT_QUOTES, 'UTF-8') .
		'">' . ($Options['Placeholder'] ?? __('Select Position')) . '</option>';

	while ($PositionRow = DB_fetch_array($Result)) {
		$PositionTitle = $PositionRow['positiontitle'];
		if (!empty($Options['DisplayCode'])) {
			$PositionTitle = $PositionRow['positioncode'] . ' - ' . $PositionTitle;
		}
		$Selected = ($SelectedValue !== null and (string)$SelectedValue === (string)$PositionRow['positionid'])
			? ' selected="selected"' : '';
		$HTML .= '<option value="' . (int)$PositionRow['positionid'] . '"' . $Selected . '>' .
			htmlspecialchars($PositionTitle, ENT_QUOTES, 'UTF-8') . '</option>';
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
		$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates an employee dropdown excluding terminated employees by default.
 *
 * @param array $Options Value: id or number; Display: name, number-name, padded-number-name, name-number,
 *                       user-name, user-name-number or name-position; Order: firstname, lastname or userid.
 *                       AllEmployees includes terminated employees; ExcludeEmployeeID omits one employee;
 *                       PositionIDs limits eligible positions, including an empty array for no employees.
 *                       Placeholder and PlaceholderValue set the first option; SubmitOnChange submits the form;
 *                       Field=false returns only the select element.
 */
function FieldToSelectOneEmployee(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	array $Options = array()
): string {
	$Display = $Options['Display'] ?? 'name';
	$Order = $Options['Order'] ?? 'firstname';
	$SQL = "SELECT e.employeeid,
				e.employeenumber,
				e.userid,
				CONCAT(e.firstname, ' ', e.lastname) AS name";
	if ($Display == 'name-position') {
		$SQL .= ", p.positiontitle";
	}
	$SQL .= " FROM hremployees e";
	if ($Display == 'name-position') {
		$SQL .= " LEFT JOIN hrpositions p ON e.positionid = p.positionid";
	}
	$SQL .= " WHERE 1=1";
	if (empty($Options['AllEmployees'])) {
		$SQL .= " AND (e.employmentstatus <> 'Terminated' OR e.employmentstatus IS NULL)";
	}
	if (!empty($Options['ExcludeEmployeeID'])) {
		$SQL .= " AND e.employeeid != '" . (int)$Options['ExcludeEmployeeID'] . "'";
	}
	if (isset($Options['PositionIDs'])) {
		$PositionIDs = array_map('intval', $Options['PositionIDs']);
		$SQL .= count($PositionIDs) > 0 ? " AND e.positionid IN (" . implode(',', $PositionIDs) . ")" : " AND 1=0";
	}
	if ($Order == 'userid') {
		$SQL .= " ORDER BY e.userid, e.firstname, e.lastname";
	} elseif ($Order == 'lastname') {
		$SQL .= " ORDER BY e.lastname, e.firstname";
	} else {
		$SQL .= " ORDER BY e.firstname, e.lastname";
	}

	static $EmployeeLists = array();
	if (!isset($EmployeeLists[$SQL])) {
		$EmployeeLists[$SQL] = array();
		$Result = DB_query($SQL);
		while ($EmployeeRow = DB_fetch_array($Result)) {
			$EmployeeLists[$SQL][] = $EmployeeRow;
		}
	}

	$VariableName = htmlspecialchars($VariableName, ENT_QUOTES, 'UTF-8');
	$HTML = '';
	if ($Options['Field'] ?? true) {
		$HTML .= '<field><label for="' . $VariableName . '">' . $Label . ':</label>';
	}
	$HTML .= '<select ' . AddAttributesToField($TabIndex, $Required, $AutoFocus) .
		'name="' . $VariableName . '" id="' . $VariableName . '"';
	if (!empty($Options['SubmitOnChange'])) {
		$HTML .= ' onchange="this.form.submit()"';
	}
	$HTML .= '><option value="' . htmlspecialchars((string)($Options['PlaceholderValue'] ?? ''), ENT_QUOTES, 'UTF-8') .
		'">' . ($Options['Placeholder'] ?? __('Select Employee')) . '</option>';

	foreach ($EmployeeLists[$SQL] as $EmployeeRow) {
		$EmployeeNumber = (string)$EmployeeRow['employeenumber'];
		$EmployeeName = $EmployeeRow['name'];
		if ($Display == 'number-name' || $Display == 'padded-number-name') {
			if ($Display == 'padded-number-name') {
				require_once(__DIR__ . '/HRPerformanceHelper.php');
				$EmployeeNumber = PadEmployeeNumber($EmployeeNumber);
			}
			$EmployeeName = $EmployeeNumber . ' - ' . $EmployeeName;
		} elseif ($Display == 'name-number') {
			$EmployeeName .= ' (' . $EmployeeNumber . ')';
		} elseif ($Display == 'user-name' || $Display == 'user-name-number') {
			$EmployeeName = ($EmployeeRow['userid'] != '' ? $EmployeeRow['userid'] . ' - ' : '') . $EmployeeName;
			if ($Display == 'user-name-number') {
				require_once(__DIR__ . '/HRPerformanceHelper.php');
				$EmployeeName .= ' (' . PadEmployeeNumber($EmployeeNumber) . ')';
			}
		} elseif ($Display == 'name-position' && !empty($EmployeeRow['positiontitle'])) {
			$EmployeeName .= ' - ' . $EmployeeRow['positiontitle'];
		}
		$EmployeeValue = ($Options['Value'] ?? 'id') == 'number'
			? (string)$EmployeeRow['employeenumber'] : (string)$EmployeeRow['employeeid'];
		$HTML .= '<option value="' . htmlspecialchars($EmployeeValue, ENT_QUOTES, 'UTF-8') . '"' .
			($SelectedValue !== null && (string)$SelectedValue === $EmployeeValue ? ' selected="selected"' : '') .
			'>' . htmlspecialchars($EmployeeName, ENT_QUOTES, 'UTF-8') . '</option>';
	}
	$HTML .= '</select>';
	if (($Options['Field'] ?? true) && $HelpText != '') {
		$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	if ($Options['Field'] ?? true) {
		$HTML .= '</field>';
	}
	return $HTML;
}

function GetFeedbackStatuses(): array {
	return array('Not Started', 'In Progress', 'Completed', 'Cancelled');
}

function GetFeedbackTypes(): array {
	return array('Annual', 'Mid-Year', 'Probation');
}

function FieldToSelectOneFeedbackStatus(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	bool $IncludeAll = false
): string {
	$Entries = array();
	if ($IncludeAll) {
		$Entries[''] = __('All Statuses');
	}
	foreach (GetFeedbackStatuses() as $Status) {
		$Entries[$Status] = __($Status);
	}
	return FieldToSelectOneEntryFromArray(
		$Entries, $VariableName, $SelectedValue, $Label, $HelpText, $Filter, $TabIndex, $Required, $AutoFocus
	);
}

function FieldToSelectOneFeedbackType(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	bool $IncludeAll = false
): string {
	$Entries = array();
	if ($IncludeAll) {
		$Entries[''] = __('All Types');
	}
	foreach (GetFeedbackTypes() as $FeedbackType) {
		$Entries[$FeedbackType] = __($FeedbackType);
	}
	return FieldToSelectOneEntryFromArray(
		$Entries, $VariableName, $SelectedValue, $Label, $HelpText, $Filter, $TabIndex, $Required, $AutoFocus
	);
}

function GetAppraisalStatuses(): array {
	return array('Not Started', 'In Progress', 'Completed', 'Cancelled');
}

function GetAppraisalTypes(): array {
	return array('Annual', 'Mid-Year', 'Probation');
}

function FieldToSelectOneAppraisalStatus(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	bool $IncludeAll = false
): string {
	$Entries = array();
	if ($IncludeAll) {
		$Entries[''] = __('All Statuses');
	}
	foreach (GetAppraisalStatuses() as $Status) {
		$Entries[$Status] = __($Status);
	}
	return FieldToSelectOneEntryFromArray(
		$Entries, $VariableName, $SelectedValue, $Label, $HelpText, $Filter, $TabIndex, $Required, $AutoFocus
	);
}

function FieldToSelectOneAppraisalType(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	bool $IncludeAll = false
): string {
	$Entries = array();
	if ($IncludeAll) {
		$Entries[''] = __('All Types');
	}
	foreach (GetAppraisalTypes() as $AppraisalType) {
		$Entries[$AppraisalType] = __($AppraisalType);
	}
	return FieldToSelectOneEntryFromArray(
		$Entries, $VariableName, $SelectedValue, $Label, $HelpText, $Filter, $TabIndex, $Required, $AutoFocus
	);
}

/**
 * Creates an employee status dropdown. IncludeAll adds an empty option.
 */
function FieldToSelectOneEmployeeStatus(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	bool $IncludeAll = false
): string {
	$VariableName = htmlspecialchars($VariableName, ENT_QUOTES, 'UTF-8');
	$HTML = '<field>
		<label for="' . $VariableName . '">' . $Label . ':</label>
		<select' . AddAttributesToField($TabIndex, $Required, $AutoFocus) .
		'name="' . $VariableName . '" id="' . $VariableName . '">';

	if ($IncludeAll) {
		$Selected = $SelectedValue === '' ? ' selected="selected"' : '';
		$HTML .= '<option value=""' . $Selected . '>' . __('All') . '</option>';
	}

	foreach (array('Active', 'Terminated', 'On Leave', 'Suspended') as $EmploymentStatus) {
		$Selected = $SelectedValue === $EmploymentStatus ? ' selected="selected"' : '';
		$HTML .= '<option value="' . $EmploymentStatus . '"' . $Selected . '>' . __($EmploymentStatus) . '</option>';
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
		$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates an employment type dropdown. IncludeAll adds a search option;
 * IncludeIntern retains the additional option used by employee entry.
 */
function FieldToSelectOneEmploymentType(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	bool $IncludeAll = false,
	bool $IncludeIntern = false
): string {
	$VariableName = htmlspecialchars($VariableName, ENT_QUOTES, 'UTF-8');
	$HTML = '<field>
		<label for="' . $VariableName . '">' . $Label . ':</label>
		<select' . AddAttributesToField($TabIndex, $Required, $AutoFocus) .
		'name="' . $VariableName . '" id="' . $VariableName . '">';

	if ($IncludeAll) {
		$HTML .= '<option value="">' . __('All') . '</option>';
	}

	$EmploymentTypes = array('Full-Time', 'Part-Time', 'Contract', 'Temporary');
	if ($IncludeIntern) {
		$EmploymentTypes[] = 'Intern';
	}
	foreach ($EmploymentTypes as $EmploymentType) {
		$Selected = $SelectedValue === $EmploymentType ? ' selected="selected"' : '';
		$HTML .= '<option value="' . $EmploymentType . '"' . $Selected . '>' . __($EmploymentType) . '</option>';
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
		$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a location.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneLocation(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	if ($Filter == 'CANVIEW') {
		$SQL = "SELECT locations.loccode,
					locations.locationname
				FROM locations
				INNER JOIN locationusers
					ON locationusers.loccode=locations.loccode
					AND locationusers.userid='" .  $_SESSION['UserID'] . "'
					AND locationusers.canview=1
				ORDER BY locations.locationname";
	} elseif ($Filter == 'CANUPDATE') {
		$SQL = "SELECT locations.loccode,
					locations.locationname
				FROM locations
				INNER JOIN locationusers
					ON locationusers.loccode=locations.loccode
					AND locationusers.userid='" .  $_SESSION['UserID'] . "'
					AND locationusers.canupd=1
				ORDER BY locations.locationname";
	} else {
		$SQL = "SELECT loccode,
					locationname
				FROM locations
				ORDER BY locationname";
	}

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue) OR ($SelectedValue == '')) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['loccode'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['loccode'] . '">' . $MyRow['locationname'] . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['loccode'] . '">' . $MyRow['locationname'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting an accounting period.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOnePeriod(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	/* Select One Period, with a dropdown showing the month and Year */

	if ($Filter == 'NEWER_OR_EQUAL_THAN_SELECTED') {
		$WhereSQL = " WHERE periodno >= " . $SelectedValue . " ";
	} else {
		$WhereSQL = " ";
	}

$SQL = "SELECT periodno,
				lastdate_in_period
			FROM periods" .
			$WhereSQL . "
			ORDER BY periodno";

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue) OR ($SelectedValue == '')) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['periodno'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['periodno'] . '">' . MonthAndYearFromSQLDate($MyRow['lastdate_in_period']) . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['periodno'] . '">' . MonthAndYearFromSQLDate($MyRow['lastdate_in_period']) . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a sales area.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneSalesArea(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$SQL = "SELECT areacode,
				areadescription
			FROM areas
			ORDER BY areadescription";

	$Result = DB_query($SQL);


	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue) OR ($SelectedValue == '')) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['areacode'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['areacode'] . '">' . $MyRow['areadescription'] . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['areacode'] . '">' . $MyRow['areadescription'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a sales person.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param bool $AllowAll
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneSalesPerson(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	bool $AllowAll = false,
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($_SESSION['SalesmanLogin'] != '') {
		/* If the user is a salesman, then the salesperson is fixed */
		$HTML .=  '<fieldtext>' . $_SESSION['UsersRealName'] . '</fieldtext>
				</field>';
	} else {

	if ($Filter == 'CURRENT') {
			$SQL = "SELECT salesmancode,
						salesmanname
					FROM salesman
					WHERE current = 1
					ORDER BY salesmancode";
		}
		else {
			$SQL = "SELECT salesmancode,
						salesmanname
					FROM salesman
					ORDER BY salesmancode";
		}

		$Result = DB_query($SQL);

		if ($AllowAll) {
			if (!isset($SelectedValue)) {
				$HTML .= '<option selected="selected" value="All">' . __('All Sales Persons') . '</option>';
			}
			else {
				$HTML .= '<option value="All">' . __('All Sales Persons') . '</option>';
			}
		}
		else {
			$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
		}

		while ($MyRow = DB_fetch_array($Result)) {
			if (isset($SelectedValue) AND ($MyRow['salesmancode'] == $SelectedValue)) {
				$HTML .= '<option selected="selected" value="' . $MyRow['salesmancode'] . '">' . $MyRow['salesmancode'] . '-' . $MyRow['salesmanname'] . '</option>';
			}
			else {
				$HTML .= '<option value="' . $MyRow['salesmancode'] . '">' . $MyRow['salesmancode'] . '-' . $MyRow['salesmanname'] . '</option>';
			}
		}
		$HTML .= '</select>';
		if ($HelpText != '') {
			$HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
		}
		$HTML .= '</field>';
	}
	return $HTML;
}

/**
 * Creates a dropdown for selecting a stock category.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param bool $AllowAll
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneStockCategory(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	bool $AllowAll = false,
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$SQL = "SELECT categoryid,
				categorydescription
			FROM stockcategory
			ORDER BY categorydescription";

	$Result = DB_query($SQL);


	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($AllowAll) {
		if (!isset($SelectedValue)) {
			$HTML .= '<option selected="selected" value="All">' . __('All Stock Categories') . '</option>';
		}
		else {
			$HTML .= '<option value="All">' . __('All Stock Categories') . '</option>';
		}
	}
	else {
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['categoryid'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['categoryid'] . '">' . $MyRow['categorydescription'] . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['categoryid'] . '">' . $MyRow['categorydescription'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a system type.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneSysType(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$SQL = "SELECT typeid,
				typename
			FROM systypes
			ORDER BY typename";

	$Result = DB_query($SQL);


	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue) OR ($SelectedValue == '')) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) AND ($MyRow['typeid'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['typeid'] . '">' . $MyRow['typename'] . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['typeid'] . '">' . $MyRow['typename'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a password input field.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param int|string $Size
 * @param int|string $MaxLength
 * @param string $Label
 * @param string $HelpText
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOnePassword(
	string $VariableName,
	?string $SelectedValue,
	int|string $Size,
	int|string $MaxLength,
	string $Label = '',
	string $HelpText = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	
global $RootPath;

	$PasswordMinLenght = isset($_SESSION['PasswordMinLenght']) ? (int)$_SESSION['PasswordMinLenght'] : 5;
	if ($PasswordMinLenght < 5) {
		$PasswordMinLenght = 5;
	}

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="password" pattern=".{' . $PasswordMinLenght . ',}"';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= '" name="' . $VariableName . '" placeholder="' . __('At least') . ' ' . $PasswordMinLenght . ' ' . __('characters') . '" size="' . $Size . '" maxlength="' . $MaxLength . '" value="' . $SelectedValue . '" />';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '<img class="eye" id="eye" alt="" src="' . $RootPath . '/css/eye.png" title="' . __('Show Password') . '" />';
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a telephone number input field.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param int|string $Size
 * @param int|string $MaxLength
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneTelephoneNumber(
	string $VariableName,
	?string $SelectedValue,
	int|string $Size,
	int|string $MaxLength,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="text" pattern="[0-9+\s]*"';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= '" name="' . $VariableName . '" size="' . $Size . '" maxlength="' . $MaxLength . '" value="' . $SelectedValue . '" />';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a text input field.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param int|string $Size
 * @param int|string $MaxLength
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneText(
	string $VariableName,
	?string $SelectedValue,
	int|string $Size,
	int|string $MaxLength,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="text"';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= '" name="' . $VariableName . '" size="' . $Size . '" maxlength="' . $MaxLength . '" value="' . $SelectedValue . '" />';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates an email input field.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param int|string $Size
 * @param int|string $MaxLength
 * @param string $Label
 * @param string $HelpText
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneEmail(
	string $VariableName,
	?string $SelectedValue,
	int|string $Size,
	int|string $MaxLength,
	string $Label = '',
	string $HelpText = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="email" pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}"';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= ' name="' . $VariableName . '" size="' . $Size . '" maxlength="' . $MaxLength . '" value="' . $SelectedValue . '" placeholder="accounts@example.com" />';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a number input field.
 *
 * @param string $VariableName
 * @param int|string|float|null $SelectedValue
 * @param int|string $Size
 * @param int|string $MaxLength
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @param string $Pattern
 * @param string $InputMode
 * @return string Generated HTML field
 */
function FieldToSelectOneNumber(
	string $VariableName,
	int|string|float|null $SelectedValue,
	int|string $Size,
	int|string $MaxLength,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false,
	string $Pattern = '-?[0-9]*\.?[0-9]*',
	string $InputMode = ''
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<input type="text" class="number" pattern="' . htmlspecialchars($Pattern, ENT_QUOTES, 'UTF-8') . '"';
	if ($InputMode != '') {
		$HTML .= ' inputmode="' . htmlspecialchars($InputMode, ENT_QUOTES, 'UTF-8') . '"';
	}
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '" size="' . $Size . '" maxlength="' . $MaxLength . '" value="' . $SelectedValue . '" />';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a text area input field.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param int|string $Cols
 * @param int|string $Rows
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneTextArea(
	string $VariableName,
	?string $SelectedValue,
	int|string $Cols,
	int|string $Rows,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>';
	if ($HTML != '') {
	    $HTML .= '<label for="' . $VariableName . '">' . $Label . ':</label>';
	}
	$HTML .= '<textarea name="' . $VariableName . '" cols="' . $Cols . '" rows="' . $Rows . '">' . htmlspecialchars($SelectedValue) . '</textarea>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting a user.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param bool $AllowAll
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneUser(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	bool $AllowAll = false,
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$SQL = "SELECT userid,
				realname
			FROM www_users";

	$Result = DB_query($SQL);


	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($AllowAll) {
		if (!isset($SelectedValue)) {
			$HTML .= '<option selected="selected" value="All">' . __('All Users') . '</option>';
		}
		else {
			$HTML .= '<option value="All">' . __('All Users') . '</option>';
		}
	}
	else {
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) and ($MyRow['userid'] == $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['userid'] . '">' . $MyRow['userid'] . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['userid'] . '">' . $MyRow['userid'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a multiple selection dropdown for locations.
 *
 * @param string $VariableName
 * @param array|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectMultipleLocations(
	string $VariableName,
	?array $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	if ($Filter == 'CANVIEW') {
		$SQL = "SELECT locations.loccode,
					locations.locationname
				FROM locations
				INNER JOIN locationusers
					ON locationusers.loccode=locations.loccode
					AND locationusers.userid='" . $_SESSION['UserID'] . "'
					AND locationusers.canview=1
				ORDER BY locations.locationname";
	} elseif ($Filter == 'CANUPDATE') {
		$SQL = "SELECT locations.loccode,
					locations.locationname
				FROM locations
				INNER JOIN locationusers
					ON locationusers.loccode=locations.loccode
					AND locationusers.userid='" . $_SESSION['UserID'] . "'
					AND locationusers.canupd=1
				ORDER BY locations.locationname";
	} else {
		$SQL = "SELECT loccode,
					locationname
				FROM locations
				ORDER BY locationname";
	}

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '[]">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'minlength="1" size="12" name="' . $VariableName . '[]" multiple="multiple">';

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) and in_array($MyRow['loccode'], $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['loccode'] . '">' . $MyRow['locationname'] . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['loccode'] . '">' . $MyRow['locationname'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a multiple selection dropdown for accounting periods.
 *
 * @param string $VariableName
 * @param int|string|null $FirstSelectedValue
 * @param int|string|null $LastSelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectMultiplePeriods(
	string $VariableName,
	int|string|null $FirstSelectedValue,
	int|string|null $LastSelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = 'ASC',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	/* Select a range of Periods, showing the month and Year */
	if ($Filter == 'ASC') {
		$OrderSQL = " ORDER BY periodno";
	}
	else {
		$OrderSQL = " ORDER BY periodno DESC";
	}

	$SQL = "SELECT periodno,
				lastdate_in_period
			FROM periods"
			. $OrderSQL;

	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '[]">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'minlength="1" size="12" name="' . $VariableName . '[]" multiple="multiple">';

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($FirstSelectedValue) and $MyRow['periodno'] >= $FirstSelectedValue and $MyRow['periodno'] <= $LastSelectedValue) {
			$HTML .= '<option selected="selected" value="' . $MyRow['periodno'] . '">' . __(MonthAndYearFromSQLDate($MyRow['lastdate_in_period'])) . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['periodno'] . '">' . __(MonthAndYearFromSQLDate($MyRow['lastdate_in_period'])) . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a multiple selection dropdown for stock categories.
 *
 * @param string $VariableName
 * @param array|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectMultipleStockCategories(
	string $VariableName,
	?array $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	$SQL = "SELECT categoryid,
				categorydescription
			FROM stockcategory
			ORDER BY categorydescription";
	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '[]">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'minlength="1" size="12" name="' . $VariableName . '[]" multiple="multiple">';

	while ($MyRow = DB_fetch_array($Result)) {
		if (isset($SelectedValue) and in_array($MyRow['categoryid'], $SelectedValue)) {
			$HTML .= '<option selected="selected" value="' . $MyRow['categoryid'] . '">' . $MyRow['categorydescription'] . '</option>';
		} else {
			$HTML .= '<option value="' . $MyRow['categoryid'] . '">' . $MyRow['categorydescription'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a read-only field displaying a value.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @return string Generated HTML field
 */
function FixedField(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = ''
): string {

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<fieldhelp>' . $HelpText . '</fieldhelp>
				<fieldtext>' . $SelectedValue . '</fieldtext>
			</field>';
	return $HTML;
}

/**
 * Creates a centered form with one submit button.
 *
 * @param string $ButtonName
 * @param string $ButtonValue
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML
 */
function OneButtonCenteredForm(
	string $ButtonName,
	string $ButtonValue,
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	$HTML = '<div class="centre">
				<input type="submit" ';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $ButtonName . '" value="' . $ButtonValue . '" />
			</div>';
	return $HTML;
}

/**
 * Creates a centered form with submit and reset buttons.
 *
 * @param string $ButtonName1
 * @param string $ButtonValue1
 * @param string $ButtonName2
 * @param string $ButtonValue2
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML
 */
function TwoButtonsCenteredForm(
	string $ButtonName1,
	string $ButtonValue1,
	string $ButtonName2,
	string $ButtonValue2,
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {
	$HTML = '<div class="centre">
				<input type="submit" ';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $ButtonName1 . '" value="' . $ButtonValue1 . '" />
				<input type="reset" ';
	$HTML .= 'name="' . $ButtonName2 . '" value="' . $ButtonValue2 . '" />
			</div>';
	return $HTML;
}

/**
 * Creates a dropdown with two options.
 *
 * @param string $ValueOption1
 * @param string $LabelOption1
 * @param string $ValueOption2
 * @param string $LabelOption2
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectFromTwoOptions(
	string $ValueOption1,
	string $LabelOption1,
	string $ValueOption2,
	string $LabelOption2,
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
		<label>' . $Label . ':</label>
		<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';
	if ($SelectedValue == $ValueOption1) {
		$HTML .= '<option selected="selected" value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>';
	}
	else {
		$HTML .= '<option selected="selected" value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>';
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown with three options.
 *
 * @param string $ValueOption1
 * @param string $LabelOption1
 * @param string $ValueOption2
 * @param string $LabelOption2
 * @param string $ValueOption3
 * @param string $LabelOption3
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectFromThreeOptions(
	string $ValueOption1,
	string $LabelOption1,
	string $ValueOption2,
	string $LabelOption2,
	string $ValueOption3,
	string $LabelOption3,
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
		<label>' . $Label . ':</label>
		<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';
	if ($SelectedValue == $ValueOption1) {
		$HTML .= '<option selected="selected" value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>';
	}
	elseif ($SelectedValue == $ValueOption2) {
		$HTML .= '<option selected="selected" value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>';
	}
	else {
		$HTML .= '<option selected="selected" value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>';
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown with four options.
 *
 * @param string $ValueOption1
 * @param string $LabelOption1
 * @param string $ValueOption2
 * @param string $LabelOption2
 * @param string $ValueOption3
 * @param string $LabelOption3
 * @param string $ValueOption4
 * @param string $LabelOption4
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectFromFourOptions(
	string $ValueOption1,
	string $LabelOption1,
	string $ValueOption2,
	string $LabelOption2,
	string $ValueOption3,
	string $LabelOption3,
	string $ValueOption4,
	string $LabelOption4,
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
		<label>' . $Label . ':</label>
		<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';
	if ($SelectedValue == $ValueOption1) {
		$HTML .= '<option selected="selected" value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>';
	}
	elseif ($SelectedValue == $ValueOption2) {
		$HTML .= '<option selected="selected" value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>';
	}
	elseif ($SelectedValue == $ValueOption3) {
		$HTML .= '<option selected="selected" value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>';
	}
	else {
		$HTML .= '<option selected="selected" value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>';
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown with five options.
 *
 * @param string $ValueOption1
 * @param string $LabelOption1
 * @param string $ValueOption2
 * @param string $LabelOption2
 * @param string $ValueOption3
 * @param string $LabelOption3
 * @param string $ValueOption4
 * @param string $LabelOption4
 * @param string $ValueOption5
 * @param string $LabelOption5
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectFromFiveOptions(
	string $ValueOption1,
	string $LabelOption1,
	string $ValueOption2,
	string $LabelOption2,
	string $ValueOption3,
	string $LabelOption3,
	string $ValueOption4,
	string $LabelOption4,
	string $ValueOption5,
	string $LabelOption5,
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = '<field>
		<label>' . $Label . ':</label>
		<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';
	if ($SelectedValue == $ValueOption1) {
		$HTML .= '<option selected="selected" value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>
				<option value="' . $ValueOption5 . '">' . $LabelOption5 . '</option>';
	}
	elseif ($SelectedValue == $ValueOption2) {
		$HTML .= '<option selected="selected" value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>
				<option value="' . $ValueOption5 . '">' . $LabelOption5 . '</option>';
	}
	elseif ($SelectedValue == $ValueOption3) {
		$HTML .= '<option selected="selected" value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>
				<option value="' . $ValueOption5 . '">' . $LabelOption5 . '</option>';
	}
	elseif ($SelectedValue == $ValueOption4) {
		$HTML .= '<option selected="selected" value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption5 . '">' . $LabelOption5 . '</option>';
	}
	else {
		$HTML .= '<option selected="selected" value="' . $ValueOption5 . '">' . $LabelOption5 . '</option>
				<option value="' . $ValueOption1 . '">' . $LabelOption1 . '</option>
				<option value="' . $ValueOption2 . '">' . $LabelOption2 . '</option>
				<option value="' . $ValueOption3 . '">' . $LabelOption3 . '</option>
				<option value="' . $ValueOption4 . '">' . $LabelOption4 . '</option>';
	}

	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}

/**
 * Creates a dropdown for selecting spreadsheet formats.
 *
 * @param string $VariableName
 * @param string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectSpreadSheetFormat(
	string $VariableName,
	?string $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$HTML = FieldToSelectFromTwoOptions('xlsx', 'Excel 2007 (xlsx)',
										'ods', 'OpenDocument (ods)',
										$VariableName, $SelectedValue, $Label, $HelpText, $Filter, $TabIndex, $Required, $AutoFocus);

	return $HTML;
}

/**
 * Creates a dropdown for selecting a brand.
 *
 * @param string $VariableName
 * @param int|string|null $SelectedValue
 * @param string $Label
 * @param string $HelpText
 * @param string $Filter
 * @param int|string|null $TabIndex
 * @param bool $Required
 * @param bool $AutoFocus
 * @return string Generated HTML field
 */
function FieldToSelectOneBrand(
	string $VariableName,
	int|string|null $SelectedValue,
	string $Label = '',
	string $HelpText = '',
	string $Filter = '',
	int|string|null $TabIndex = '',
	bool $Required = true,
	bool $AutoFocus = false
): string {

	$SQL = "SELECT brands.brands_id,
					brands_name
			FROM brands
			ORDER BY brands_name";
	$Result = DB_query($SQL);

	$HTML = '<field>
				<label for="' . $VariableName . '">' . $Label . ':</label>
				<select';
	$HTML .= AddAttributesToField($TabIndex, $Required, $AutoFocus);
	$HTML .= 'name="' . $VariableName . '">';

	if ($Required){
		$HTML .= '<option value="">' . __('Not Yet Selected') . '</option>';
	} elseif (!isset($SelectedValue)) {
		$HTML .= '<option selected="selected" value="">' . __('Not Yet Selected') . '</option>';
	}

	while ($MyRow = DB_fetch_array($Result)) {
		if ($MyRow['brands_id'] == $SelectedValue) {
			$HTML .= '<option selected="selected" value="' . $MyRow['brands_id'] . '">' . $MyRow['brands_name'] . '</option>';
		}
		else {
			$HTML .= '<option value="' . $MyRow['brands_id'] . '">' . $MyRow['brands_name'] . '</option>';
		}
	}
	$HTML .= '</select>';
	if ($HelpText != '') {
	    $HTML .= '<fieldhelp>' . $HelpText . '</fieldhelp>';
	}
	$HTML .= '</field>';
	return $HTML;
}
