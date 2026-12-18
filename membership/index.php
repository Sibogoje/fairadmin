<?php
require_once __DIR__ . '/../scripts/bootstrap.php';
session_start();
if (!isset($_SESSION['zid'])) {
    header('Location: ' . APP_URL);
    exit;
}
require_once '../scripts/connection.php';
require_once __DIR__ . '/../scripts/access_control.php';

// The edit/deceased/next-of-kin/guardian/files pages are not open to every
// role (e.g. Reports Viewer), so only show those buttons to roles that can use them.
$canOpenMemberPages = access_control_is_allowed($_SESSION['role'] ?? '', '/membership/edit.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>All Members View</title>
  <link href="<?= APP_URL ?>logo.png" rel="icon">
  <link href="<?= APP_URL ?>logo.png" rel="apple-touch-icon">

  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="../assets/vendor/remixicon/remixicon.css" rel="stylesheet">
  <!-- One DataTables bundle (includes jQuery, Buttons, HTML5 export and Responsive). -->
  <link rel="stylesheet" href="https://cdn.datatables.net/v/bs5/jq-3.6.0/dt-1.12.1/b-2.2.3/b-html5-2.2.3/r-2.3.0/datatables.min.css">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    #jj td { white-space: nowrap; }
    #jj .btn { padding: .15rem .45rem; }
  </style>
</head>

<body>

<?php include '../header.php'; ?>

  <main id="main" class="main">

    <div class="pagetitle">
      <h1>All Members</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="../dash.php">Dashboard</a></li>
          <li class="breadcrumb-item active">All Members</li>
        </ol>
      </nav>
    </div>

    <section class="section">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-body">
              <h5 class="card-title">All Beneficiaries</h5>
              <div id="jj-loading" class="text-muted py-3">
                <span class="spinner-border spinner-border-sm me-2" role="status"></span>Loading beneficiaries…
              </div>
              <table class="table table-striped nowrap" id="jj" style="width: 100%;">
                <thead>
                  <tr>
                    <th scope="col">ID</th>
                    <th scope="col">MemberNo</th>
                    <th scope="col">FullName</th>
                    <th scope="col">Gender</th>
                    <th scope="col">DOB</th>
                    <th scope="col">Acc Opened</th>
                    <th scope="col">Deceased</th>
                    <th scope="col">Appr. Benefit</th>
                    <th scope="col">Balance</th>
                    <th scope="col">Terminated</th>
                    <th scope="col" class="no-export">Action</th>
                  </tr>
                </thead>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>

  </main>

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <script src="https://cdn.datatables.net/v/bs5/jq-3.6.0/dt-1.12.1/b-2.2.3/b-html5-2.2.3/r-2.3.0/datatables.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
  <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/main.js"></script>
  <script>
  (function ($) {
    var canOpenMemberPages = <?= $canOpenMemberPages ? 'true' : 'false' ?>;
    var text = $.fn.dataTable.render.text().display;

    function actionLink(href, css, title, icon) {
      return '<a href="' + href + '" class="btn btn-sm ' + css + '" title="' + title + '"><i class="bi ' + icon + '"></i></a> ';
    }

    // pdfmake is about 2 MB, so it is only downloaded the first time someone exports a PDF.
    var pdfMakeLoading = null;
    function loadPdfMake() {
      if (window.pdfMake && window.pdfMake.vfs) { return $.Deferred().resolve().promise(); }
      if (!pdfMakeLoading) {
        var get = function (url) { return $.ajax({ url: url, dataType: 'script', cache: true }); };
        pdfMakeLoading = get('https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js')
          .then(function () { return get('https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js'); });
      }
      return pdfMakeLoading;
    }

    var exportColumns = { columns: ':not(.no-export)' };

    $(function () {
      $('#jj').DataTable({
        ajax: {
          url: 'members_data.php',
          error: function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Could not load the beneficiaries. Please refresh the page.';
            $('#jj-loading').removeClass('text-muted').addClass('text-danger').text(msg);
          }
        },
        deferRender: true,          // build table rows only when they are shown
        processing: true,
        order: [[0, 'asc']],
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'All']],
        pageLength: 25,
        dom: 'Blfrtip',
        responsive: true,
        language: { processing: 'Loading…' },
        columns: [
          { data: 0 },
          { data: 1, render: text },
          { data: 2, render: text },
          { data: 3, render: text },
          { data: 4, render: text },
          { data: 5, render: text },
          { data: 6, render: text },
          { data: 7, render: text },
          { data: 8, render: text },
          { data: 9, render: text },
          {
            data: null, orderable: false, searchable: false, className: 'no-export',
            render: function (row, type) {
              if (type !== 'display' || !canOpenMemberPages) { return ''; }
              var e = encodeURIComponent;
              return actionLink('edit.php?id=' + e(row[1]), 'btn-outline-primary', 'Edit', 'bi-eye-fill')
                + actionLink('dedit.php?id=' + e(row[10]), 'btn-outline-secondary', 'Deceased', 'bi-person-dash')
                + actionLink('kedit.php?id=' + e(row[11]), 'btn-outline-warning', 'N.of.Kin', 'bi-person-fill')
                + actionLink('gedit.php?id=' + e(row[12]), 'btn-outline-info', 'Guardian', 'bi-person-check-fill')
                + actionLink('file.php?id=' + e(row[1]), 'btn-outline-success', 'Files', 'bi-archive-fill');
            }
          }
        ],
        buttons: [
          { extend: 'copyHtml5', exportOptions: exportColumns },
          { extend: 'excelHtml5', exportOptions: exportColumns },
          { extend: 'csvHtml5', exportOptions: exportColumns },
          {
            extend: 'pdfHtml5',
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: exportColumns,
            available: function () { return true; },
            action: function (e, dt, node, config) {
              var self = this, args = arguments;
              $(node).prop('disabled', true);
              loadPdfMake().then(function () {
                $.fn.dataTable.ext.buttons.pdfHtml5.action.apply(self, args);
              }, function () {
                alert('Could not load the PDF tools. Please check the internet connection and try again.');
              }).always(function () { $(node).prop('disabled', false); });
            }
          }
        ],
        initComplete: function () { $('#jj-loading').remove(); }
      });
    });
  })(jQuery);
  </script>

</body>

</html>
