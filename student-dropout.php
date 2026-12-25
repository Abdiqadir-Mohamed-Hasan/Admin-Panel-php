<?php
require_once './school_data.php';

$studentsById = array_column($students, null, 'id');
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Review students with a school withdrawal request.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example requests are shown. This page does not create or update student records.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Student DropOut requests</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Request ID</th><th>Student</th><th>Grade</th><th>Reason</th><th>Requested on</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dropoutRequests as $request): ?>
                        <?php $student = $studentsById[$request['student_id']]; ?>
                        <tr>
                            <td><?= htmlspecialchars($request['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($student['grade'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['reason'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-warning"><?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($dropoutRequests)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">There are no withdrawal requests.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include './footer.php'; ?>
