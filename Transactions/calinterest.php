<?php
require_once __DIR__ . '/../scripts/bootstrap.php';
session_start();
require_once __DIR__ . '/../scripts/access_control.php';
access_control_require_endpoint(['/transactions/interest.php']);
require_once '../scripts/connection.php';
require_once __DIR__ . '/../scripts/audit.php';
set_time_limit(0);
if(count($_POST)>0){
	 $date=$_POST['dates'];
	 $amount=$_POST['amount'];
	 $sourceid=$_POST['MemberID'];

$term = 0;
// Accounts at zero or below get no interest and are left out of the total,
// so the whole amount is shared among accounts that hold money.
$ttfundsresult = mysqli_query($conn, "SELECT SUM(`NewBalance`) AS `SS` FROM `balances` where `Term` = '0' AND `NewBalance` > 0 "); 
$ttfundsrow = mysqli_fetch_assoc($ttfundsresult); 
$ttfunds = $ttfundsrow['SS'];
if (!($ttfunds > 0)) {
	echo json_encode(array('statusCode'=>201, 'error'=>"No members with a balance above zero. No interest was allocated."));
	exit;
}


$stmt1 = $conn->prepare("SELECT `memberID`, `NewBalance` FROM `balances` where `Term` = '0' AND `NewBalance` > 0 ");
				$stmt1->execute();
				$result1 = $stmt1->get_result();
				if ($result1->num_rows > 0) {
				while($row1 = $result1->fetch_assoc()) {
					$MemberNO = $row1['memberID'];
					$ruuning_balance = $row1['NewBalance'];
					
					$fraction = ($ruuning_balance * 100) / $ttfunds;
					//$franc = $fraction * 100;
					$interest = ($fraction /100 ) *  $amount;


					
					$Newbalance = $ruuning_balance + $interest;

					$TransactionTypeID = 8;
					
					$gg = strtotime($date);
					
					$gggg = $gg -1;
					
					$gg2 =  date('F ', $gggg);
					
					$Details = "Monthly Interest  ".$gg2." Allocated";
					$Credit = 1;
					
					$Comments = "";
					$latest = 0;
					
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
$date, 
$TransactionTypeID,
$MemberNO,
$Details,
$Credit,
$ruuning_balance,
$interest,
$Newbalance,
$Comments

);
$insertnew->execute();
$allocatedCount = ($allocatedCount ?? 0) + 1;
////////////////////insert into Interest Table					
}
audit_trail_log($conn, 'interest_allocate', 'Allocated interest of ' . $amount . ' dated ' . $date . ' to ' . $allocatedCount . ' members with a balance above zero');
$response = array(
					'statusCode'=>200,
					'dones'=>"Interest Allocated to " . $allocatedCount . " members. Accounts with a balance of zero or less were skipped."
					);	
					echo json_encode($response);	

}else{
					$response = array(
						'statusCode'=>202,
						'error'=>"No Members Found"
						);
					echo json_encode($response);
				}			




}
	
	?>