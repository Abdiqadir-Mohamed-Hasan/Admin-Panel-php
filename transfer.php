<?php
require_once './school_data.php';

$studentsById = array_column($students, null, 'id');
$statusClasses = ["Pending" => "warning", "Approved" => "success"];

include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Review example requests to transfer students between schools.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example transfer requests are shown. Changes are not saved to a database.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Transfer requests</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Request ID</th><th>Student</th><th>From school</th><th>To school</th><th>Requested on</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($transferRequests as $request): ?>
                        <?php $student = $studentsById[$request['student_id']]; ?>
                        <tr>
                            <td><?= htmlspecialchars($request['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['current_school'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['destination'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-<?= $statusClasses[$request['status']] ?>"><?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($transferRequests)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">There are no transfer requests.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include './footer.php'; ?>
