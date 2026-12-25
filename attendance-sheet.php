<?php
require_once './school_data.php';

$studentsById = array_column($students, null, 'id');
$attendanceCounts = ["Present" => 0, "Late" => 0, "Absent" => 0];
foreach ($attendanceRecords as $record) {
    $attendanceCounts[$record['status']]++;
}

$statusClasses = ["Present" => "success", "Late" => "warning", "Absent" => "danger"];
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Check the attendance record for each student.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example attendance for <?= htmlspecialchars($attendanceRecords[0]['date'], ENT_QUOTES, 'UTF-8') ?>. Records are not saved to a database.
        </div>
    </div>
</div>

<div class="row">
    <?php foreach ($attendanceCounts as $status => $count): ?>
        <?php $boxClass = $statusClasses[$status]; ?>
        <div class="col-md-4">
            <div class="small-box bg-<?= $boxClass ?>">
                <div class="inner">
                    <h3><?= $count ?></h3>
                    <p><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?> students</p>
                </div>
                <div class="icon"><i class="fas fa-<?= $status === 'Present' ? 'user-check' : ($status === 'Late' ? 'clock' : 'user-times') ?>"></i></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Attendance sheet</h3>
        <span class="float-right text-muted"><?= htmlspecialchars($attendanceRecords[0]['date'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Student ID</th><th>Student name</th><th>Grade</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceRecords as $record): ?>
                        <?php $student = $studentsById[$record['student_id']]; ?>
                        <tr>
                            <td><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($student['grade'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-<?= $statusClasses[$record['status']] ?>"><?= htmlspecialchars($record['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include './footer.php'; ?>
