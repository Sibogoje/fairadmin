<?php
require_once __DIR__ . '/transfees_data.php';
transfees_require_access();

$rows = transfees_rows($conn, $_POST);
$h = static function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES); };

if (!$rows) {
    echo 'No Data Found';
    exit;
}
?>
<div class="table-responsive">
  <table class="table datatable responsive" id="free">
    <thead>
      <tr>
        <th scope="col">Member No</th>
        <th scope="col">Name</th>
        <th scope="col">Surname</th>
        <th scope="col">Date</th>
        <th scope="col">Fee For</th>
        <th scope="col">Details / Comments</th>
        <th scope="col">Fee Amount</th>
      </tr>
    </thead>
    <tbody>
<?php foreach ($rows as $r): ?>
      <tr>
        <th scope="row"><?= $h($r['MemberNo']) ?></th>
        <td><?= $h($r['Name']) ?></td>
        <td><?= $h($r['Surname']) ?></td>
        <td><?= $h($r['TransactionDate']) ?></td>
        <td><?= $h(transfees_linked_label($r)) ?></td>
        <td><?= $h($r['Comments']) ?></td>
        <td><?= number_format((float)$r['Amount'], 2) ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
<script src="../assets/vendor/simple-datatables/simple-datatables.js"></script>
