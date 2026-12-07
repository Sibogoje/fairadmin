<?php
require_once __DIR__ . '/../scripts/bootstrap.php';
session_start();
require_once __DIR__ . '/../scripts/access_control.php';
access_control_require_endpoint(['/transactions/scheduled.php']);
require_once '../scripts/connection.php';
require_once __DIR__ . '/../scripts/audit.php';
require_once __DIR__ . '/../scripts/balance_guard.php';
if(count($_POST)>0){
	$rr = "0";
	$val = 0;
	$null = NULL;
	// Get the date from the POST data (from the date picker)
	$update_date = isset($_POST['scheduledDate']) ? $_POST['scheduledDate'] : date("Y-m-d");
	/////////////retrieve all records that are not terminated ///////////////////////////////////
	$stmt = $conn->prepare("SELECT `MemberID`, `TransactionPercent`, `FixedPaymentAmount`, `balance` FROM `member_fees` WHERE `FixedPaymentAmount`>? and `Terminated` = 0 ");
	$stmt->bind_param("s", $val);
	$stmt->execute();
	$result = $stmt->get_result();
	if ($result->num_rows > 0) {
		$postedCount = 0;
		$failedCount = 0;
		$skippedEmpty = [];
		while($row = $result->fetch_assoc()) {
			$MemberNo = $row['MemberID'];
			// Use the picked date for all transactions
			// $update_date already set above
			$FixedPaymentAmount = $row['FixedPaymentAmount'];
			$TransactionPercent = $row['TransactionPercent'];
			$prevbalance = $row['balance'];

			// No transactions on accounts at zero or below.
			if (!balance_guard_has_funds($prevbalance)) {
				$skippedEmpty[] = $MemberNo;
				audit_trail_log($conn, 'scheduled_skip_no_funds', balance_guard_message('Scheduled payment of ' . $FixedPaymentAmount, (string)$MemberNo, $prevbalance));
				continue;
			}


$Details = "Regular Payments";
$Credit = "0";
$Comments = "";

$TransactionTypeID = 3;

$newest = $prevbalance - $FixedPaymentAmount;

//////insert account transaction from adhoc/////////////////////////////////////////////////////////////

$insertnew = $conn->prepare("insert into `tblmemberaccounts` (

  `TransactionDate`,
  `TransactionTypeID`,
  `memberID`,
  `Details`,
  `Credit`,
  `StartingBalance`,
  `Amount`,
  `NewBalance`,
  `Comments`

)

VALUES
  (

    ?,
    ?,
    ?,
    ?,
	?,
	?,
	?,
	?,
	?
  );");
$insertnew->bind_param("sssssssss", 
$update_date, 
$TransactionTypeID,
$MemberNo,
$Details,
$Credit,
$prevbalance,
$FixedPaymentAmount,
$newest,
$Comments
);

if($insertnew->execute()){
	audit_trail_log($conn, 'scheduled_fee_process', 'Posted scheduled payment for member ' . $MemberNo . ' amount ' . $FixedPaymentAmount);


	$transactionfee = $FixedPaymentAmount * ($TransactionPercent/100);
	$newest1 = $newest - $transactionfee;
	$TransactionTypeID1 = 5;
	$Details2 = "Scheduled Transaction Fee";
	
	
	$insertnew->bind_param("sssssssss", 
	$update_date, 
	$TransactionTypeID1,
	$MemberNo,
	$Details2,
	$Credit,
	$newest,
	$transactionfee,
	$newest1,
	$Comments
	);
	$insertnew->execute();
	audit_trail_log($conn, 'scheduled_fee_post', 'Posted scheduled transaction fee for member ' . $MemberNo . ' amount ' . $transactionfee);
	$postedCount++;



}else{
	$failedCount++;
}




}
$message = "Scheduled payments posted for {$postedCount} members.";
if ($skippedEmpty) {
	$message .= ' ' . count($skippedEmpty) . ' members were skipped because their balance is zero or less (member IDs: ' . implode(', ', $skippedEmpty) . ').';
}
if ($failedCount > 0) {
	$message .= " {$failedCount} payments could not be saved; please check them.";
}
$response = array(
	'statusCode'=>($postedCount > 0 && $failedCount === 0) ? 200 : 201,
	'datas'=>($postedCount > 0 && $failedCount === 0 ? 'Success: ' : 'Error: ') . $message
	);
echo json_encode($response);


}else{
	$response = array(
		'statusCode'=>201,
		'datas'=>"Error: No Members Found"
		);
	echo json_encode($response);
}


}else{
	$response = array(
		'statusCode'=>201,
		'datas'=>"Error: Error Occured, Please Contact Developer"
		);
	echo json_encode($response);
}
?>			
