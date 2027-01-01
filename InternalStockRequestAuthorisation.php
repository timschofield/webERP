<?php

require(__DIR__ . '/includes/session.php');

$Title = __('Authorise Internal Stock Requests');
$ViewTopic = 'Inventory';
$BookMark = 'AuthoriseRequest';
include(__DIR__ . '/includes/header.php');

echo '<p class="page_title_text"><img src="'.$RootPath.'/css/'.$Theme.'/images/transactions.png" title="' . $Title . '" alt="" />' . ' ' . $Title . '</p>';

if (isset($_POST['UpdateAll'])) {
	$Requests = array();
	foreach ($_POST as $POSTVariableName => $POSTValue) {
		if (preg_match('/^status([0-9]+)$/D', (string)$POSTVariableName, $Matches)) {
			$Requests[$Matches[1]]['authorise'] = true;
		} elseif (preg_match('/^([0-9]+)cancel([0-9]+)$/D', (string)$POSTVariableName, $Matches)) {
			$Requests[$Matches[1]]['cancel'][] = $Matches[2];
		} elseif (strpos((string)$POSTVariableName, 'status') === 0 or strpos((string)$POSTVariableName, 'cancel') !== false) {
			prnMsg(__('Invalid stock request identifier'), 'error');
		}
	}

	foreach ($Requests as $RequestNo => $Request) {
		DB_Txn_Begin();
		$SQL = "SELECT stockrequest.dispatchid
				FROM stockrequest
				INNER JOIN departments ON departments.departmentid=stockrequest.departmentid
				INNER JOIN locationusers ON locationusers.loccode=stockrequest.loccode
				WHERE stockrequest.dispatchid='" . $RequestNo . "'
					AND stockrequest.authorised=0
					AND stockrequest.closed=0
					AND departments.authoriser='" . $_SESSION['UserID'] . "'
					AND locationusers.userid='" . $_SESSION['UserID'] . "'
					AND locationusers.canupd=1
				FOR UPDATE";
		$Result = DB_query($SQL, '', '', true);
		if (DB_num_rows($Result) == 0) {
			DB_Txn_Rollback();
			prnMsg(__('The stock request is not available for authorisation'), 'error');
			continue;
		}
		if (isset($Request['cancel'])) {
			foreach ($Request['cancel'] as $ItemNo) {
				$SQL = "UPDATE stockrequestitems SET completed=1
						WHERE dispatchid='" . $RequestNo . "' AND dispatchitemsid='" . $ItemNo . "'";
				DB_query($SQL, '', '', true);
			}
			$Result = DB_query("SELECT stockid FROM stockrequestitems WHERE completed=0 AND dispatchid='" . $RequestNo . "'", '', '', true);
		}
		if (isset($Request['authorise']) or (isset($Request['cancel']) and DB_num_rows($Result) == 0)) {
			DB_query("UPDATE stockrequest SET authorised='1' WHERE dispatchid='" . $RequestNo . "'", '', '', true);
		}
		DB_Txn_Commit();
	}
}

/* Retrieve the requisition header information
 */
$SQL="SELECT stockrequest.dispatchid,
			locations.locationname,
			stockrequest.despatchdate,
			stockrequest.narrative,
			departments.description,
			www_users.realname,
			www_users.email
		FROM stockrequest INNER JOIN departments
			ON stockrequest.departmentid=departments.departmentid
		INNER JOIN locations
			ON stockrequest.loccode=locations.loccode
		INNER JOIN locationusers ON locationusers.loccode=locations.loccode AND locationusers.userid='" .  $_SESSION['UserID'] . "' AND locationusers.canupd=1
		INNER JOIN www_users
			ON www_users.userid=departments.authoriser
		WHERE stockrequest.authorised=0
		AND stockrequest.closed=0
		AND www_users.userid='".$_SESSION['UserID']."'";
$Result = DB_query($SQL);

echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '">';
echo '<div>';
echo '<input type="hidden" name="FormID" value="' . $_SESSION['FormID'] . '" />';
echo '<table class="selection">
	<tr>
		<th>' . __('Request Number') . '</th>
		<th>' . __('Department') . '</th>
		<th>' . __('Location Of Stock') . '</th>
		<th>' . __('Requested Date') . '</th>
		<th>' . __('Narrative') . '</th>
		<th>' . __('Authorise') . '</th>
	</tr>';

while ($MyRow=DB_fetch_array($Result)) {

	echo '<tr>
			<td>' . $MyRow['dispatchid'] . '</td>
			<td>' . $MyRow['description'] . '</td>
			<td>' . $MyRow['locationname'] . '</td>
			<td>' . ConvertSQLDate($MyRow['despatchdate']) . '</td>
			<td>' . $MyRow['narrative'] . '</td>
			<td><input type="checkbox" name="status'.$MyRow['dispatchid'].'" /></td>
		</tr>';
	$LinesSQL="SELECT stockrequestitems.dispatchitemsid,
						stockrequestitems.stockid,
						stockrequestitems.decimalplaces,
						stockrequestitems.uom,
						stockmaster.description,
						stockrequestitems.quantity
				FROM stockrequestitems
				INNER JOIN stockmaster
				ON stockmaster.stockid=stockrequestitems.stockid
			WHERE dispatchid='".$MyRow['dispatchid'] . "'
			AND completed=0";
	$LineResult = DB_query($LinesSQL);

	echo '<tr>
			<td></td>
			<td colspan="5" align="left">
				<table class="selection" align="left">
				<tr>
					<th>' . __('Product') . '</th>
					<th>' . __('Quantity Required') . '</th>
					<th>' . __('Units') . '</th>
					<th>' . __('Cancel Line') . '</th>
				</tr>';

	while ($LineRow=DB_fetch_array($LineResult)) {
		echo '<tr>
				<td>' . $LineRow['description'] . '</td>
				<td class="number">' . locale_number_format($LineRow['quantity'],$LineRow['decimalplaces']) . '</td>
				<td>' . $LineRow['uom'] . '</td>
				<td><input type="checkbox" name="' . $MyRow['dispatchid'] . 'cancel' . $LineRow['dispatchitemsid'] . '" /></td
			</tr>';
	} // end while order line detail
	echo '</table>
			</td>
		</tr>';
} //end while header loop
echo '</table>';
echo '<br /><div class="centre"><input type="submit" name="UpdateAll" value="' . __('Update'). '" /></div>
      </div>
      </form>';

include(__DIR__ . '/includes/footer.php');
