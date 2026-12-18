<?php
require_once __DIR__ . '/beneficiaryinfo_data.php';
if (empty($_SESSION['zid'])) {
    header('Location: ' . APP_URL);
    exit;
}

$filters = beneficiaryinfo_filters($_GET);
$funds = beneficiaryinfo_funds($conn);
$rows = beneficiaryinfo_rows($conn, $filters);
$columns = beneficiaryinfo_columns();
$query = http_build_query(['status' => $filters['status'], 'fund' => $filters['fund']]);
$h = static function ($v): string { return htmlspecialchars((string)$v, ENT_QUOTES); };
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Beneficiary Information</title>
  <link href="<?= APP_URL ?>logo.png" rel="icon">
  <link href="<?= APP_URL ?>logo.png" rel="apple-touch-icon">
  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="../assets/vendor/remixicon/remixicon.css" rel="stylesheet">
  <link href="../assets/vendor/simple-datatables/style.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>

<body>

  <?php include '../header.php'; ?>

  <main id="main" class="main">

    <div class="pagetitle">
      <h1>Beneficiary Information</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="../dash.php">Dashboard</a></li>
          <li class="breadcrumb-item">Reports</li>
          <li class="breadcrumb-item active">Beneficiary Information</li>
        </ol>
      </nav>
    </div>

    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Filter</h5>
        <form class="row g-3 align-items-end" method="get" action="beneficiaryinfo.php">
          <div class="col-md-4">
            <label for="status" class="form-label">Beneficiaries</label>
            <select class="form-select" id="status" name="status">
<?php foreach (beneficiaryinfo_statuses() as $value => $label): ?>
              <option value="<?= $h($value) ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= $h($label) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label for="fund" class="form-label">Fund</label>
            <select class="form-select" id="fund" name="fund">
              <option value="">All funds</option>
<?php foreach ($funds as $id => $name): ?>
              <option value="<?= $h($id) ?>"<?= $filters['fund'] === (string)$id ? ' selected' : '' ?>><?= $h($name) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 d-grid">
            <button type="submit" class="btn btn-warning"><b>Show</b></button>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
          <h5 class="card-title mb-0"><?= $h(beneficiaryinfo_subtitle($filters, $funds)) ?> <small class="text-muted">(<?= count($rows) ?>)</small></h5>
          <div class="my-2">
            <a class="btn btn-outline-success btn-sm" href="beneficiaryinfocsv.php?<?= $h($query) ?>"><i class="bi bi-filetype-csv"></i> Download CSV</a>
            <a class="btn btn-outline-danger btn-sm" href="beneficiaryinfopdf.php?<?= $h($query) ?>"><i class="bi bi-filetype-pdf"></i> Download PDF</a>
          </div>
        </div>
<?php if (!$rows): ?>
        <p class="text-muted mt-3">No beneficiaries match these filters.</p>
<?php else: ?>
        <div class="table-responsive">
          <table class="table table-striped table-sm" id="beneficiary-info">
            <thead>
              <tr>
<?php foreach (array_keys($columns) as $title): ?>
                <th scope="col"><?= $h($title) ?></th>
<?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
<?php foreach ($rows as $r): ?>
              <tr>
<?php foreach ($columns as $key): ?>
                <td><?= $h($r[$key] ?? '') ?></td>
<?php endforeach; ?>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
<?php endif; ?>
      </div>
    </div>

  </main>

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/vendor/simple-datatables/simple-datatables.js"></script>
  <script src="../assets/js/main.js"></script>
  <script>
    if (document.getElementById('beneficiary-info')) {
      new simpleDatatables.DataTable('#beneficiary-info', {
        perPage: 50,
        perPageSelect: [25, 50, 100, 500],
        labels: { placeholder: 'Search name, ref, fund, guardian...' }
      });
    }
  </script>
</body>

</html>
