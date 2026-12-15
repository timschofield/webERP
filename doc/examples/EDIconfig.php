<?php

// webERP's first example script! :-)

// This file appears to be a standalone prototype or possible test/demo for generating one EDI message from
// a partner’s database template. It was moved from the root directory as not used and broken, but potentially
// still useful as a template. The script:
// 
// - sets EDI header/reference and directory values
// - selects the hard-coded partner WALMON and message type INVOIC
// - fetches that partner’s ordered message lines from edimessageformat
// - substitutes bracketed placeholders
// - prints each generated line and writes the lines to an output file
// 
// There are several issues with the script as written:
// 
// - It opens a file using $EDI_Pending, but that variable is never defined; the nearby configured variable
//   is $EDI_MsgPending (EDIconfig.php:24, EDIconfig.php:54).
// 
// - The placeholder loop never advances its search position. A [ located after the first character
//   can therefore make the loop repeat indefinitely; a [ at position zero is also missed because the
//   condition treats 0 like false (EDIconfig.php:62, EDIconfig.php:73).
// 
// - Its hard-coded test partner and message type make it unsuitable as a general EDI sender.
// 
// The configured EDI values are also represented in company configuration (GetConfig.php:165). The active
// invoice-sending path instead reads session configuration, selects templates per customer, and uses a
// separate substitution include (EDISendInvoices.php:67, EDISendInvoices.php:101). 
// 
// That being said, it seems this file could be useful as an example to help anyone attempting to use webERP
// EDI functionality. If anyone is so inclined, it would be good to update this script so that it works and
// also update the EDI section in the Manual to reference this script as a working example and elaborate on
// its function.
//

require(__DIR__ . '/session.php');

include(__DIR__ . '/header.php');

include(__DIR__ . '/SQL_CommonFunctions.php');

/* EDI configuration variables definition */

/* EDI Draft version 01B - Controlling agency is the UN - EAN version control number (EAN Code)
this info is required in the header record of every message sent - prepended with the message type*/

$EDIHeaderMsgId = 'D:01B:UN:EAN010';

/* EDI Reference of the company */

$EDIReference = 'WEBERP';

/* EDI Messages for sending directory */

$EDI_MsgPending = 'EDI_Pending';

/* EDI Messages sent directory */

$EDI_MsgSent = 'EDI_Sent';

// Testing variables

$PartnerCode='WALMON';
$MessageType ='INVOIC';

// end of testing variables / code

$EDITrans = GetNextTransNo(99);

/* Get the message lines for the heading
replace variable names with data
write the output to a file one line at a time

Need code of supplier or customer and the type of message INVOIC or ORDERS*/

$SQL = "SELECT section,
		linetext
	FROM edimessageformat
	WHERE partnercode='" . $PartnerCode . "'
	AND messagetype='" . $MessageType . "'
	ORDER BY sequenceno";

$MessageLinesResult = DB_query($SQL);

/// @bug undefined variable $EDI_Pending
$fp = fopen( $EDI_Pending . '/EDI_' . $MessageType . '_' . $EDITrans , 'w');

while ($LineDetails = DB_fetch_array($MessageLinesResult)){

	$PoistionPointer = 0;
	$NewLineText ='';
	/* now get each occurence of [ in the line */
	while (mb_strpos ($LineDetails['linetext'],'[',$PoistionPointer)!=false){
		$LastPositionPointer = $PoistionPointer;
		$PositionPointer = mb_strpos ($LineDetails['linetext'],'[',$PoistionPointer);

		$NewLineText = $NewLineText .  mb_substr($LineDetails['linetext'],$LastPositionPointer,$PoistionPointer-$LastPositionPointer);

		$LastPositionPointer = $PoistionPointer;
		$PositionPointer = mb_strpos ($LineDetails['linetext'],']',$PoistionPointer);

		$VariableName = mb_substr($LineDetails['linetext'],$LastPositionPointer,$PoistionPointer-$LastPositionPointer);

		$NewLineText = $NewLineText . $$VariableName;

	}
	/* now add the text from the last ] to the end of the line */
	$LastPositionPointer = $PoistionPointer;
	$NewLineText = $NewLineText .  mb_substr($LineDetails['linetext'],$LastPositionPointer);

	echo "<BR>$NewLineText";

	fputs($fp, $NewLineText ."\n");
}

fclose($fp);

include(__DIR__ . '/footer.php');
