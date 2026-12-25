<?php
require_once './school_data.php';

$statusCounts = ["Pending" => 0, "Approved" => 0, "Needs information" => 0];
foreach ($applications as $application) {
    $statusCounts[$application['status']]++;
}

include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Review new applications and check their current status.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example applications are shown. This page does not yet save or update application records.
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?= $statusCounts['Pending'] ?></h3>
                <p>Waiting for review</p>
            </div>
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-success">
            <div class="inner">
                <h3><?= $statusCounts['Approved'] ?></h3>
                <p>Approved</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?= count($applications) ?></h3>
                <p>Total applications listed</p>
            </div>
            <div class="icon"><i class="fas fa-file-alt"></i></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Admission applications</h3>
        <div class="card-tools d-flex">
            <label class="sr-only" for="admission-search">Search applications</label>
            <input id="admission-search" class="form-control form-control-sm mr-2" type="search"
                placeholder="Search applications..." aria-label="Search applications">
            <label class="sr-only" for="status-filter">Filter by status</label>
            <select id="status-filter" class="form-control form-control-sm" aria-label="Filter by status">
                <option value="">All statuses</option>
                <?php foreach (array_keys($statusCounts) as $status): ?>
                    <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="admissions-table">
                <thead>
                    <tr>
                        <th>Application ID</th>
                        <th>Applicant</th>
                        <th>Grade requested</th>
                        <th>Guardian</th>
                        <th>Applied on</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $application): ?>
                        <?php
                        $statusClass = $application['status'] === 'Approved' ? 'success' : ($application['status'] === 'Pending' ? 'warning' : 'info');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($application['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($application['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($application['grade'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($application['guardian'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($application['date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-<?= $statusClass ?>"><?= htmlspecialchars($application['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="admissions-empty" hidden>
                        <td colspan="6" class="text-center text-muted py-4">No applications match your search.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        var search = document.getElementById('admission-search');
        var statusFilter = document.getElementById('status-filter');
        var rows = Array.prototype.slice.call(document.querySelectorAll('#admissions-table tbody tr:not(#admissions-empty)'));
        var emptyRow = document.getElementById('admissions-empty');

        function filterApplications() {
            var query = search.value.trim().toLowerCase();
            var status = statusFilter.value;
            var visibleCount = 0;

            rows.forEach(function (row) {
                var matchesQuery = row.textContent.toLowerCase().indexOf(query) !== -1;
                var matchesStatus = !status || row.cells[5].textContent.trim() === status;
                row.hidden = !matchesQuery || !matchesStatus;
                if (!row.hidden) visibleCount++;
            });

            emptyRow.hidden = visibleCount > 0;
        }

        search.addEventListener('input', filterApplications);
        statusFilter.addEventListener('change', filterApplications);
    }());
</script>

<?php include './footer.php'; ?>
