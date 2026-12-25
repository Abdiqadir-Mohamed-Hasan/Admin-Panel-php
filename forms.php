<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/form_helpers.php';

ensureSession();
$csrfToken = getCsrfToken();

$dbError = null;
$forms = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

try {
    $pdo = getDbConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_form') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'Invalid security token. Please try again.';
        } else {
            $deleteId = (int) ($_POST['form_id'] ?? 0);
            if ($deleteId > 0) {
                $stmt = $pdo->prepare('DELETE FROM forms WHERE id = ?');
                $stmt->execute([$deleteId]);
                $_SESSION['flash_success'] = 'Form deleted successfully.';
            }
        }
        header('Location: forms.php');
        exit;
    }

    $sql = "
        SELECT
            f.id,
            f.title,
            f.slug,
            f.description,
            f.status,
            f.created_at,
            f.updated_at,
            (SELECT COUNT(*) FROM form_fields ff WHERE ff.form_id = f.id) AS field_count,
            (SELECT COUNT(*) FROM form_submissions fs WHERE fs.form_id = f.id) AS submission_count
        FROM forms f
        ORDER BY f.updated_at DESC, f.id DESC
    ";
    $forms = $pdo->query($sql)->fetchAll();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'All Forms';
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-center mb-3">
        <p class="text-muted mb-2 mb-sm-0">Create, manage, and collect responses from custom forms.</p>
        <a href="form-builder.php" class="btn btn-primary">
            <i class="fas fa-plus mr-1"></i> Create New Form
        </a>
    </div>
</div>

<?php if ($flashSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle mr-1"></i> <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="close" data-bs-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<?php if ($flashError): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="close" data-bs-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<?php if ($dbError !== null): ?>
    <div class="card card-warning">
        <div class="card-header">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-database mr-1"></i> Database Setup Required
            </h3>
        </div>
        <div class="card-body">
            <p>Could not load forms from MySQL. Please make sure:</p>
            <ol class="mb-3">
                <li>MySQL / MariaDB is running in XAMPP.</li>
                <li>You have imported <code>database/php_admin_panel.sql</code> (via phpMyAdmin or MySQL CLI).</li>
                <li>Your credentials in <code>config/db.php</code> match your local MySQL server.</li>
            </ol>
            <div class="alert alert-light border mb-0">
                <strong>Error details:</strong> <code><?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?></code>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold">Generated Forms (<?= count($forms) ?>)</h3>
        </div>
        <div class="card-body p-0">
            <?php if (count($forms) === 0): ?>
                <div class="text-center py-5 px-3">
                    <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                    <h5>No forms created yet</h5>
                    <p class="text-muted mb-3">Use the drag-and-drop Form Builder to create your first custom form.</p>
                    <a href="form-builder.php" class="btn btn-primary">
                        <i class="fas fa-tools mr-1"></i> Open Form Builder
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Form Title</th>
                                <th>Status</th>
                                <th class="text-center">Fields</th>
                                <th class="text-center">Submissions</th>
                                <th>Last Updated</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($forms as $form): ?>
                                <?php $badgeClass = getFormStatusBadgeClass($form['status']); ?>
                                <tr>
                                    <td>
                                        <span class="font-weight-bold d-block">
                                            <?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!empty($form['description'])): ?>
                                            <small class="text-muted">
                                                <?= htmlspecialchars(mb_strimwidth($form['description'], 0, 80, '...'), ENT_QUOTES, 'UTF-8') ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $badgeClass ?>">
                                            <?= htmlspecialchars(ucfirst($form['status']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-light border"><?= (int) $form['field_count'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <a href="form-submissions.php?id=<?= (int) $form['id'] ?>" class="badge badge-info">
                                            <?= (int) $form['submission_count'] ?> responses
                                        </a>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?= htmlspecialchars(date('M j, Y g:i A', strtotime($form['updated_at'])), ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </td>
                                    <td class="text-right text-nowrap">
                                        <a href="form-view.php?id=<?= (int) $form['id'] ?>"
                                           class="btn btn-sm btn-outline-success"
                                           title="Fill Form">
                                            <i class="fas fa-play mr-1"></i> Open
                                        </a>
                                        <a href="form-submissions.php?id=<?= (int) $form['id'] ?>"
                                           class="btn btn-sm btn-outline-info"
                                           title="View Submissions">
                                            <i class="fas fa-table"></i>
                                        </a>
                                        <a href="form-builder.php?id=<?= (int) $form['id'] ?>"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Edit Form">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger btn-delete-form"
                                                data-id="<?= (int) $form['id'] ?>"
                                                data-title="<?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                title="Delete Form">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <form id="delete-form-post" method="POST" action="forms.php" class="d-none">
        <input type="hidden" name="action" value="delete_form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="form_id" id="delete-form-id" value="">
    </form>

    <script>
        document.querySelectorAll('.btn-delete-form').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var formId = this.getAttribute('data-id');
                var formTitle = this.getAttribute('data-title');
                Swal.fire({
                    title: 'Delete "' + formTitle + '"?',
                    text: 'This will permanently delete the form, its fields, and all collected submissions.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        document.getElementById('delete-form-id').value = formId;
                        document.getElementById('delete-form-post').submit();
                    }
                });
            });
        });
    </script>
<?php endif; ?>

<?php include './footer.php'; ?>
