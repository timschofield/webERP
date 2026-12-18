<?php

/*
 * includes/HRPerformanceHelper.php
 * Helper functions for HR appraisal criteria and scoring
 */

require_once(__DIR__ . '/HRScoringEngine.php');

/*
 * GetAppraisalCriteria
 * Return an associative array of active criteria keyed by criteriaid
 */
function GetAppraisalCriteria(int $AppraisalID = 0, int $PositionID = 0) {
	$Criteria = array();

	if ($AppraisalID == 0){
		// it is a new appraisal, load criteria based on position
		$SQL = "SELECT criteriaid,
					criterianame,
					weight
				FROM hrperformancecriteria
				WHERE isactive = 1
					AND positionid = " . (int)$PositionID . "
				ORDER BY displayorder,
					weight DESC,
					criterianame";
	}else{
		// existing appraisal, load criteria based on the criteria used at the time of appraisal creation
		$SQL = "SELECT pc.criteriaid,
					pc.criterianame,
					pc.weight
				FROM hrperformancecriteria pc
				INNER JOIN hrperfcriteriascores pcs
					ON pc.criteriaid = pcs.criteriaid
				WHERE pcs.appraisalid = " . (int)$AppraisalID . "
				ORDER BY pc.displayorder,
					pc.weight DESC,
					pc.criterianame";
	}

	$Result = DB_query($SQL);
	while ($Row = DB_fetch_array($Result)) {
		$Criteria[$Row['criteriaid']] = $Row;
	}
	return $Criteria;
}

/* GetPositionIDFromEmployeeNumber
 * Helper to get positionid for a given employee number
 */
function GetPositionIDFromEmployeeNumber(string $EmployeeNumber) {
	$PositionID = 0;
	$SQL = "SELECT positionid FROM hremployees WHERE employeenumber = '" . DB_escape_string($EmployeeNumber) . "'";
	$Result = DB_query($SQL);
	if (DB_num_rows($Result) > 0) {
		$Row = DB_fetch_array($Result);
		$PositionID = (int)$Row['positionid'];
	}
	return $PositionID;
}

/* GetEmployeeIDFromUserID
 * Helper to get employeeid for a given webERP user id
 */
function GetEmployeeIDFromUserID(string $UserID) {
	$EmployeeID = 0;
	$SQL = "SELECT employeeid FROM hremployees WHERE userid = '" . DB_escape_string($UserID) . "'";
	$Result = DB_query($SQL);
	if (DB_num_rows($Result) > 0) {
		$Row = DB_fetch_array($Result);
		$EmployeeID = (int)$Row['employeeid'];
	}
	return $EmployeeID;
}

/* GetAncestorPositionIDs
 * Returns all positions above the supplied position by walking reportstopositionid up the tree
 */
function GetAncestorPositionIDs(int $PositionID) {
	$Ancestors = array();
	$Visited = array();
	$CurrentPositionID = (int)$PositionID;

	while ($CurrentPositionID > 0 and !isset($Visited[$CurrentPositionID])) {
		$Visited[$CurrentPositionID] = true;
		$SQL = "SELECT reportstopositionid
				FROM hrpositions
				WHERE positionid = " . $CurrentPositionID;
		$Result = DB_query($SQL);
		if (DB_num_rows($Result) == 0) {
			break;
		}

		$Row = DB_fetch_array($Result);
		$ParentPositionID = isset($Row['reportstopositionid']) ? (int)$Row['reportstopositionid'] : 0;
		if ($ParentPositionID <= 0) {
			break;
		}

		$Ancestors[] = $ParentPositionID;
		$CurrentPositionID = $ParentPositionID;
	}

	return $Ancestors;
}

/* PadEmployeeNumber
 * Left-pads employee number with zeros up to 6 characters
 */
function PadEmployeeNumber(string $EmployeeNumber) {
	return str_pad($EmployeeNumber, 6, '0', STR_PAD_LEFT);
}

/* NormalizeEmployeeNumber
 * Returns a six-character employee number, or null when it cannot fit
 */
function NormalizeEmployeeNumber(string $EmployeeNumber): ?string {
	$EmployeeNumber = trim($EmployeeNumber);
	if ($EmployeeNumber === '' || strlen($EmployeeNumber) > 6) {
		return null;
	}

	return PadEmployeeNumber($EmployeeNumber);
}

/* GetRatingLabels
 * Returns an array of core 1-5 appraisal rating levels with localized labels
 */
function GetRatingLabels() {
	return array(
		5 => __('Outstanding'),
		4 => __('Exceeds Expectations'),
		3 => __('Meets Expectations'),
		2 => __('Needs Improvement'),
		1 => __('Unsatisfactory'),
	);
}

function FormatHRMarkdownCell($Value) {
	$Value = str_replace(
		array('\\', '|', '`', '*', '_', '[', ']', '~', '<', '>'),
		array('\\\\', '\\|', '\\`', '\\*', '\\_', '\\[', '\\]', '\\~', '\\<', '\\>'),
		(string)$Value
	);
	$Value = preg_replace(
		'~&(?=(?:#[0-9]{1,7}|#[xX][0-9a-fA-F]{1,6}|[A-Za-z][A-Za-z0-9]{1,31});)~',
		'\\\\&',
		$Value
	);
	return str_replace(array("\r\n", "\r", "\n"), ' ', $Value);
}

function CleanHRMarkdownComment($Value) {
	return preg_replace('~<br\s*/?>~i', ' ', CleanCommentText((string)$Value));
}

/*
 * GetCriteriaScores
 * Returns associative array keyed by criteriaid for a given appraisal
 */
function GetCriteriaScores(int $AppraisalID) {
	$Scores = array();
	$SQL = "SELECT criteriascoreid,
				criteriaid,
				rating,
				score,
				weightedscore,
				comments
			FROM hrperfcriteriascores
			WHERE appraisalid = " . (int)$AppraisalID;
	$Result = DB_query($SQL);
	while ($Row = DB_fetch_array($Result)) {
		$Scores[$Row['criteriaid']] = $Row;
	}
	return $Scores;
}

/*
 * SaveCriteriaScore
 * Upsert a single criterion score for an appraisal
 */
function SaveCriteriaScore(int $AppraisalID, int $CriteriaID, ?int $Rating = null, string $Comments = '') {
	$AppraisalID = (int)$AppraisalID;
	$CriteriaID = (int)$CriteriaID;
	$RatingVal = is_null($Rating) ? 'NULL' : (int)$Rating;
	$CommentsEsc = DB_escape_string($Comments);

	$SQL = "SELECT criteriascoreid
			FROM hrperfcriteriascores
			WHERE appraisalid = " . $AppraisalID . "
				AND criteriaid = " . $CriteriaID;
	$Result = DB_query($SQL);
	if (DB_num_rows($Result) > 0) {
		$Row = DB_fetch_array($Result);
		$SQL = "UPDATE hrperfcriteriascores
				SET rating = " . $RatingVal . ", comments = '" . $CommentsEsc . "', modifieddate = NOW()
				WHERE criteriascoreid = " . $Row['criteriascoreid'];
	} else {
		$SQL = "INSERT INTO hrperfcriteriascores (
								appraisalid,
								criteriaid,
								rating,
								comments,
								createdby,
								createddate)
				VALUES (" . $AppraisalID . ",
						" . $CriteriaID . ",
						" . $RatingVal . ",
						'" . $CommentsEsc . "',
						'" . DB_escape_string(isset($_SESSION['UserID']) ? $_SESSION['UserID'] : '') . "',
						NOW())";
	}
	return DB_query($SQL);
}

/*
 * SaveCriteriaScoreAdvanced
 * Upsert a single criterion score for an appraisal and compute per-row weighted values
 */
function SaveCriteriaScoreAdvanced(int $AppraisalID, int $CriteriaID, ?int $Rating = null, string $Comments = '') {
	$AppraisalID = (int)$AppraisalID;
	$CriteriaID = (int)$CriteriaID;
	$RatingVal = is_null($Rating) ? 'NULL' : (int)$Rating;
	$CommentsEsc = DB_escape_string($Comments);

	/* Determine criteria weight to calculate weighted score for this row */
	$Weight = 0.0;
	$WSQL = "SELECT weight FROM hrperformancecriteria WHERE criteriaid = " . $CriteriaID;
	$WRes = DB_query($WSQL);
	if (DB_num_rows($WRes) > 0) {
		$WRow = DB_fetch_array($WRes);
		$Weight = (float)$WRow['weight'];
	}

	$ScoreVal = is_null($Rating) ? 'NULL' : (float)$Rating;
	$WeightedVal = is_null($Rating) ? 'NULL' : round($ScoreVal * ($Weight / 100.0), 2);

	$SQL = "SELECT criteriascoreid FROM hrperfcriteriascores WHERE appraisalid = " . $AppraisalID . " AND criteriaid = " . $CriteriaID;
	$Result = DB_query($SQL);
	if (DB_num_rows($Result) > 0) {
		$Row = DB_fetch_array($Result);
		$SQL = "UPDATE hrperfcriteriascores SET rating = " . $RatingVal . ", score = " . (is_null($Rating) ? 'NULL' : $ScoreVal) . ", weightedscore = " . (is_null($Rating) ? 'NULL' : $WeightedVal) . ", comments = '" . $CommentsEsc . "', modifieddate = NOW() WHERE criteriascoreid = " . $Row['criteriascoreid'];
	} else {
		$SQL = "INSERT INTO hrperfcriteriascores (appraisalid, criteriaid, rating, score, weightedscore, comments, createdby, createddate) VALUES (" . $AppraisalID . ", " . $CriteriaID . ", " . $RatingVal . ", " . (is_null($Rating) ? 'NULL' : $ScoreVal) . ", " . (is_null($Rating) ? 'NULL' : $WeightedVal) . ", '" . $CommentsEsc . "', '" . DB_escape_string(isset(
			$_SESSION['UserID']
		) ? $_SESSION['UserID'] : '') . "', NOW())";
	}
	return DB_query($SQL);
}

/*
 * DeleteAppraisalCriteria
 */
function DeleteAppraisalCriteria(int $AppraisalID) {
	$SQL = "DELETE FROM hrperfcriteriascores WHERE appraisalid = " . $AppraisalID;
	return DB_query($SQL);
}

/*
 * CalculateWeightedScoreForAppraisal
 * Loads criteria and scores and returns array(weightedscore => float, mappedrating => int)
 */
function CalculateWeightedScoreForAppraisal(int $AppraisalID, int $PositionID = 0) {
	$Criteria = GetAppraisalCriteria($AppraisalID, $PositionID);
	$ScoreRows = GetCriteriaScores($AppraisalID);
	$ScoresMap = array();
	foreach ($ScoreRows as $cid => $row) {
		$ScoresMap[$cid] = isset($row['rating']) ? $row['rating'] : null;
	}
	$weighted = CalculateWeightedScore($ScoresMap, $Criteria);
	$rating = MapScoreToRating($weighted);
	return array('weightedscore' => $weighted, 'mappedrating' => $rating);
}

/*
 * GetFeedbackCriteria
 * Return an associative array of active colleague feedback criteria keyed by criteriaid
 */
function GetFeedbackCriteria() {
	$Criteria = array();
	$SQL = "SELECT criteriaid,
					criterianame,
					weight
				FROM hrfeedbackcriteria
				WHERE isactive = 1
				ORDER BY displayorder,
					weight DESC,
					criterianame";
	$Result = DB_query($SQL);
	while ($Row = DB_fetch_array($Result)) {
		$Criteria[$Row['criteriaid']] = $Row;
	}
	return $Criteria;
}

/*
 * GetFeedbackCriteriaScores
 * Returns associative array keyed by criteriaid for a given colleague feedback record
 */
function GetFeedbackCriteriaScores(int $FeedbackID) {
	$Scores = array();
	$SQL = "SELECT criteriascoreid,
					criteriaid,
					rating,
					score,
					weightedscore,
					comments
				FROM hrfeedbackcriteriascores
				WHERE feedbackid = " . (int)$FeedbackID;
	$Result = DB_query($SQL);
	while ($Row = DB_fetch_array($Result)) {
		$Scores[$Row['criteriaid']] = $Row;
	}
	return $Scores;
}

/*
 * SaveFeedbackCriteriaScoreAdvanced
 * Upsert a single criterion score for a colleague feedback record and compute per-row weighted values
 */
function SaveFeedbackCriteriaScoreAdvanced(int $FeedbackID, int $CriteriaID, ?int $Rating = null, string $Comments = '') {
	$FeedbackID = (int)$FeedbackID;
	$CriteriaID = (int)$CriteriaID;
	$RatingVal = is_null($Rating) ? 'NULL' : (int)$Rating;
	$CommentsEsc = DB_escape_string($Comments);

	$Weight = 0.0;
	$WSQL = "SELECT weight FROM hrfeedbackcriteria WHERE criteriaid = " . $CriteriaID;
	$WRes = DB_query($WSQL);
	if (DB_num_rows($WRes) > 0) {
		$WRow = DB_fetch_array($WRes);
		$Weight = (float)$WRow['weight'];
	}

	$ScoreVal = is_null($Rating) ? 'NULL' : (float)$Rating;
	$WeightedVal = is_null($Rating) ? 'NULL' : round($ScoreVal * ($Weight / 100.0), 2);

	$SQL = "SELECT criteriascoreid
			FROM hrfeedbackcriteriascores
			WHERE feedbackid = " . $FeedbackID . "
				AND criteriaid = " . $CriteriaID;
	$Result = DB_query($SQL);
	if (DB_num_rows($Result) > 0) {
		$Row = DB_fetch_array($Result);
		$SQL = "UPDATE hrfeedbackcriteriascores
				SET rating = " . $RatingVal . ",
					score = " . (is_null($Rating) ? 'NULL' : $ScoreVal) . ",
					weightedscore = " . (is_null($Rating) ? 'NULL' : $WeightedVal) . ",
					comments = '" . $CommentsEsc . "',
					modifiedby = '" . DB_escape_string(isset($_SESSION['UserID']) ? $_SESSION['UserID'] : '') . "',
					modifieddate = NOW()
				WHERE criteriascoreid = " . $Row['criteriascoreid'];
	} else {
		$SQL = "INSERT INTO hrfeedbackcriteriascores (
						feedbackid,
						criteriaid,
						rating,
						score,
						weightedscore,
						comments,
						createdby,
						createddate
					) VALUES (
						" . $FeedbackID . ",
						" . $CriteriaID . ",
						" . $RatingVal . ",
						" . (is_null($Rating) ? 'NULL' : $ScoreVal) . ",
						" . (is_null($Rating) ? 'NULL' : $WeightedVal) . ",
						'" . $CommentsEsc . "',
						'" . DB_escape_string(isset($_SESSION['UserID']) ? $_SESSION['UserID'] : '') . "',
						NOW()
					)";
	}
	return DB_query($SQL);
}

/*
 * DeleteFeedbackCriteria
 */
function DeleteFeedbackCriteria(int $FeedbackID) {
	$SQL = "DELETE FROM hrfeedbackcriteriascores WHERE feedbackid = " . (int)$FeedbackID;
	return DB_query($SQL);
}

/*
 * CalculateWeightedScoreForFeedback
 * Loads feedback criteria and scores and returns array(weightedscore => float, mappedrating => int)
 */
function CalculateWeightedScoreForFeedback(int $FeedbackID) {
	$Criteria = GetFeedbackCriteria();
	$ScoreRows = GetFeedbackCriteriaScores($FeedbackID);
	$ScoresMap = array();
	foreach ($ScoreRows as $cid => $row) {
		$ScoresMap[$cid] = isset($row['rating']) ? $row['rating'] : null;
	}
	$weighted = CalculateWeightedScore($ScoresMap, $Criteria);
	$rating = MapScoreToRating($weighted);
	return array('weightedscore' => $weighted, 'mappedrating' => $rating);
}
