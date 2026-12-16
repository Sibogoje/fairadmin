<?php
require_once __DIR__ . '/transfees_data.php';
transfees_require_access();

$rows = transfees_rows($conn, $_POST);
$d1 = (string)($_POST['date1'] ?? '');
$d2 = (string)($_POST['date2'] ?? '');
$h = static function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES); };
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Transaction Fees Print</title>
 
	 <script src="http://code.jquery.com/jquery-1.11.1.min.js"></script>

    <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css">
	

   <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
<script src="assets/bootstrap/js/bootstrap.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>



footer {
  font-size: 14px;
  color: black;
  text-align: left;
}

@page {
  size: A4;
  margin: 17mm 17mm 17mm 17mm;
  padding: 15px;
 
}

@media print {
    

  footer {
    position: fixed;
    bottom: 0;
    display: flex;
align-items: left;
justify-content: left;

  }

  .content-block, p {
    page-break-inside: avoid;
  }

  html, body {
    width: 210mm;
    height: 297mm;
    font-size: 16px;
  }
}

@media print {
@page {
           margin-top: 0;
           margin-bottom: 0;
         }
         body  {
           padding-top: 72px;
           padding-bottom: 72px ;
         }

        }
#bottom {
   
 display: flex;
align-items: left;
justify-content: left;
}
td {

  
}



@media print
{
    html
    {
		font-size: 17px;
       
    }
    
    table, th, td {
  border: 1px solid black;
  border-collapse: collapse;
  padding: 9px;
  font-size: 14;
  font-family:'Arial';

}
   
}

@media print
{
    html
    {
        zoom: 90%;
    }
}

</style>

</head>

<body>


		<table class="table datatable"  id="free" width="100%" style="text-align: left;">
			<thead>
                  <tr>
                    <th scope="col" colspan="6"><img src="header.PNG" width="100%"></th>
                   
                    </tr>
                   	
					</thead>
					
<?php if ($rows): ?>
		<div class="table-responsive">
		<table class="table datatable responsive" id="free" style="margin-top: 20px; width: 100%; text-align: left;">
			<thead>
			    <tr style="border: 0px;">
			        <td colspan="4" style="border: 0px; padding: 0mm 0mm 0mm 10mm;">
			        <h2><span style="text-align: left;">TRANSACTION FEES</span></h2>
			        </td>
			        <td colspan="3" style="border: 0px; padding: 0mm 10mm 0mm 0mm; text-align: right;">
			        <span style="font-size: 12px;">Period: <?= $h($d1 . ' - ' . $d2) ?></span>
			        </td>
			    </tr>
                <tr>
                    <th scope="col">Member No</th>
                    <th scope="col">Name</th>
                    <th scope="col">Surname</th>
                    <th scope="col">Fees Date</th>
                    <th scope="col">Fee For</th>
                    <th scope="col">Details / Comments</th>
                    <th scope="col">Amount</th>
                </tr>
            </thead>
            <tbody style="margin-top: 20mm;">
<?php $total = 0.0; foreach ($rows as $r): $total += (float)$r['Amount']; ?>
                <tr>
                    <th scope="row"><?= $h($r['MemberNo']) ?></th>
                    <th scope="row"><?= $h($r['Name']) ?></th>
                    <th><?= $h($r['Surname']) ?></th>
                    <td><?= $h($r['TransactionDate']) ?></td>
                    <td><?= $h(transfees_linked_label($r)) ?></td>
                    <td><?= $h($r['Comments']) ?></td>
                    <td><?= number_format((float)$r['Amount'], 2) ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
		</table>
		<h3 style="text-align: right;">Total Transaction Fees: E <?= number_format($total, 2) ?></h3>
		</div>
<?php else: ?>
		No Data Found
<?php endif; ?>
			</table>

<script type="text/javascript">
$(document).ready(function () {
    window.print();
});
</script>
</body>
</html>
