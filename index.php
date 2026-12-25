<?php
require_once './school_data.php';

$activeCount = count(array_filter($students, function ($student) {
    return $student['status'] === 'Active';
}));
$pendingCount = count(array_filter($applications, function ($application) {
    return $application['status'] === 'Pending';
}));
$approvedCount = count(array_filter($applications, function ($application) {
    return $application['status'] === 'Approved';
}));
$statusClasses = [
    'Pending' => 'warning',
    'Approved' => 'success',
    'Needs information' => 'info'
];

include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">A quick overview of students and admission applications.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example data is shown. Connect a database to display your school's records.
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3><?= count($students) ?></h3>
                <p>Students listed</p>
            </div>
            <div class="icon"><i class="fas fa-user-graduate"></i></div>
            <a href="students.php" class="small-box-footer">View students <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3><?= $activeCount ?></h3>
                <p>Active students</p>
            </div>
            <div class="icon"><i class="fas fa-user-check"></i></div>
            <a href="students.php" class="small-box-footer">View students <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?= $pendingCount ?></h3>
                <p>Applications to review</p>
            </div>
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
            <a href="admissions.php" class="small-box-footer">View admissions <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?= $approvedCount ?></h3>
                <p>Approved applications</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
            <a href="admissions.php" class="small-box-footer">View admissions <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Students</h3>
                <div class="card-tools"><a href="students.php">View all</a></div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Student</th><th>Grade</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($students, 0, 4) as $student): ?>
                                <tr>
                                    <td>
                                        <span class="font-weight-bold"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <small class="d-block text-muted"><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($student['grade'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge badge-<?= $student['status'] === 'Active' ? 'success' : 'warning' ?>">
                                            <?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Recent admissions</h3>
                <div class="card-tools"><a href="admissions.php">View all</a></div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Applicant</th><th>Applied on</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($applications, 0, 4) as $application): ?>
                                <tr>
                                    <td>
                                        <span class="font-weight-bold"><?= htmlspecialchars($application['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <small class="d-block text-muted"><?= htmlspecialchars($application['id'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($application['date'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge badge-<?= $statusClasses[$application['status']] ?>">
                                            <?= htmlspecialchars($application['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include './footer.php'; ?>