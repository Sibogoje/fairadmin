<?php
require_once __DIR__ . '/../scripts/bootstrap.php';
session_start();
require_once __DIR__ . '/../scripts/access_control.php';
access_control_require_endpoint(['/transactions/adhoc.php']);
require_once '../scripts/connection.php';
require_once __DIR__ . '/../scripts/audit.php';
require_once __DIR__ . '/../scripts/balance_guard.php';
if(count($_POST)>0){
$rr = $_POST['id'];
/////////////retrieve adhoc record for corresponding adhoc id ///////////////////////////////////
$stmt = $conn->prepare("SELECT * FROM `tbltempadhocpayments` WHERE `adhocPaymentID`=?");
$stmt->bind_param("s", $rr);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $adhocPaymentID = $row['adhocPaymentID'];
        $MemberID = $row['MemberID'];
        $PaymentDate = $row['PaymentDate'];
        $Details = $row['Details'];
        $AdHocPayment = $row['AdHocPayment'];
        $Comments = $row['Comments'];
        $pdate = date("d-m-Y");	
        $TransactionTypeID = 4;
        $Credit = 0;

        $stmtb = $conn->prepare("SELECT NewBalance FROM `balances` WHERE memberID=?");
        $stmtb->bind_param("s", $MemberID);
        $stmtb->execute();
        $resultb = $stmtb->get_result();

        if ($resultb->num_rows > 0) {
            while($rowb = $resultb->fetch_assoc()) {
                $prebalance = $rowb['NewBalance'];
                $newb = $prebalance - $AdHocPayment;

                // No transactions on accounts at zero or below.
                if (!balance_guard_has_funds($prebalance)) {
                    echo json_encode(array(
                        'statusCode' => 201,
                        'datas' => balance_guard_message('Adhoc payment of ' . $AdHocPayment, (string)$MemberID, $prebalance)
                    ));
                    exit;
                }

                // Check if prebalance is less than 0
                if ($newb < 0) {
                    $response = array(
                        'statusCode' => 220,
                        'datas' => "Adhoc Payment for Member =" . $MemberID . " of " . $AdHocPayment . " was Not Successful due to insufficient balance"
                    );
                    echo json_encode($response);
                    exit; // Terminate the script
                }

                $insertnew = $conn->prepare("INSERT INTO `tblmemberaccounts` (
                    `TransactionDate`,
                    `TransactionTypeID`,
                    `memberID`,
                    `Details`,
                    `Credit`,
                    `StartingBalance`,
                    `Amount`,
                    `NewBalance`,
                    `Comments`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?);");

                $insertnew->bind_param("sssssssss", 
                    $PaymentDate, 
                    $TransactionTypeID,
                    $MemberID,
                    $Details,
                    $Credit,
                    $prebalance,
                    $AdHocPayment,
                    $newb,
                    $Comments
                );

                $insertnew->execute();
                audit_trail_log($conn, 'adhoc_process', 'Posted adhoc payment for member ' . $MemberID . ' amount ' . $AdHocPayment);

                $TransactionTypeID = 5;
                $AdHocPayment1 = ($AdHocPayment * 0.02);
                $newbb = $newb - $AdHocPayment1;
                $Details = "Adhoc Transaction Fee";

                $insertnew->bind_param("sssssssss", 
                    $PaymentDate, 
                    $TransactionTypeID,
                    $MemberID,
                    $Details,
                    $Credit,
                    $prebalance,
                    $AdHocPayment1,
                    $newbb,
                    $Comments
                );

                if ($insertnew->execute()) { 
                    audit_trail_log($conn, 'adhoc_fee_post', 'Posted adhoc fee for member ' . $MemberID . ' fee amount ' . $AdHocPayment1);
                    $deleteadhoc = $conn->prepare("DELETE FROM `tbltempadhocpayments` WHERE adhocPaymentID=? ");
                    $deleteadhoc->bind_param("s", $adhocPaymentID);
                    $deleteadhoc->execute();
                    audit_trail_log($conn, 'adhoc_stage_delete', 'Deleted staged adhoc payment ID ' . $adhocPaymentID);

                    $response = array(
                        'statusCode' => 200,
                        'datas' => "Adhoc Payment for Member =" . $MemberID . " of " . $AdHocPayment . " was processed Successfully"
                    );
                    echo json_encode($response);
                } else {
                    $response = array(
                        'statusCode' => 220,
                        'datas' => "Adhoc Payment for Member =" . $MemberID . " of " . $AdHocPayment . " was Not Successful"
                    );
                    echo json_encode($response);
                }
            }
        } else {
            $response = array(
                'statusCode' => 210,
                'retrieveerror' => "Could not Retrieve Balance for member " . $MemberID
            );
            echo json_encode($response);
        }
    }
} else {
    $response = array(
        'statusCode' => 201,
        'datas' => "Member " . $MemberID . " does not exist"
    );
    echo json_encode($response);
}


	
	
}


?>