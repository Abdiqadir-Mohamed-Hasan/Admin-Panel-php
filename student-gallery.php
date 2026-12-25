<?php
require_once './school_data.php';
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Browse the students in the school records.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example student profiles are shown. Add student photos when your school records are connected.
        </div>
    </div>
</div>

<div class="row">
    <?php foreach ($students as $student): ?>
        <?php
        $nameParts = explode(' ', trim($student['name']));
        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr(end($nameParts), 0, 1));
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-primary text-white"
                        style="width: 76px; height: 76px; font-size: 24px;">
                        <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <h5 class="mb-1"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></h5>
                    <p class="text-muted mb-2"><?= htmlspecialchars($student['grade'], ENT_QUOTES, 'UTF-8') ?></p>
                    <span class="badge badge-<?= $student['status'] === 'Active' ? 'success' : 'warning' ?>">
                        <?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <p class="small text-muted mt-3 mb-0"><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include './footer.php'; ?>
