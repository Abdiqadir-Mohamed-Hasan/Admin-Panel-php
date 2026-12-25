<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/form_helpers.php';

ensureSession();
$csrfToken = getCsrfToken();

$formId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$dbError = null;
$form = null;
$columns = [];
$submissions = [];
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

try {
    $pdo = getDbConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_submission') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'Invalid security token.';
        } else {
            $subId = (int) ($_POST['submission_id'] ?? 0);
            if ($subId > 0) {
                $del = $pdo->prepare('DELETE FROM form_submissions WHERE id = ? AND form_id = ?');
                $del->execute([$subId, $formId]);
                $_SESSION['flash_success'] = 'Submission deleted.';
            }
        }
        header('Location: form-submissions.php?id=' . $formId);
        exit;
    }

    if ($formId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM forms WHERE id = ? LIMIT 1');
        $stmt->execute([$formId]);
        $form = $stmt->fetch();
    }

    if ($form) {
        // Current fields define primary columns
        $fStmt = $pdo->prepare('SELECT id, label FROM form_fields WHERE form_id = ? ORDER BY sort_order ASC, id ASC');
        $fStmt->execute([$formId]);
        foreach ($fStmt->fetchAll() as $f) {
            $columns[$f['label']] = true;
        }

        // Load submissions & their values
        $sStmt = $pdo->prepare('SELECT id, submitted_at FROM form_submissions WHERE form_id = ? ORDER BY submitted_at DESC, id DESC');
        $sStmt->execute([$formId]);
        $subRows = $sStmt->fetchAll();

        if (count($subRows) > 0) {
            $subIds = array_column($subRows, 'id');
            $placeholders = implode(',', array_fill(0, count($subIds), '?'));
            $vStmt = $pdo->prepare("SELECT submission_id, field_label, value FROM form_submission_values WHERE submission_id IN ($placeholders)");
            $vStmt->execute($subIds);

            $valuesBySub = [];
            foreach ($vStmt->fetchAll() as $valRow) {
                $sid = (int) $valRow['submission_id'];
                $lbl = $valRow['field_label'];
                $columns[$lbl] = true; // Include any historical labels
                $valuesBySub[$sid][$lbl] = $valRow['value'] ?? '';
            }

            foreach ($subRows as $sub) {
                $sid = (int) $sub['id'];
                $submissions[] = [
                    'id' => $sid,
                    'submitted_at' => $sub['submitted_at'],
                    'values' => $valuesBySub[$sid] ?? [],
                ];
            }
        }
    }
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$columnNames = array_keys($columns);
$pageTitle = $form ? ($form['title'] . ' — Submissions') : 'Form Submissions';
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-center mb-3">
        <p class="text-muted mb-2 mb-sm-0">Review and manage collected responses.</p>
        <div>
            <a href="forms.php" class="btn btn-default mr-1">
                <i class="fas fa-arrow-left mr-1"></i> All Forms
            </a>
            <?php if ($form): ?>
                <a href="form-view.php?id=<?= (int) $form['id'] ?>" class="btn btn-outline-success mr-1">
                    <i class="fas fa-play mr-1"></i> Fill Form
                </a>
                <a href="form-builder.php?id=<?= (int) $form['id'] ?>" class="btn btn-outline-primary">
                    <i class="fas fa-edit mr-1"></i> Edit Form
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($flashSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle mr-1"></i> <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="close" data-bs-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>

<?php if ($flashError): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="close" data-bs-dismiss="alert">&times;</button>
    </div>
<?php endif; ?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php elseif (!$form): ?>
    <div class="alert alert-warning">
        <i class="fas fa-search mr-1"></i> Form not found. <a href="forms.php">Return to All Forms</a>.
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold">
                Responses (<?= count($submissions) ?>)
            </h3>
        </div>
        <div class="card-body p-0">
            <?php if (count($submissions) === 0): ?>
                <div class="text-center py-5 px-3">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5>No responses yet</h5>
                    <p class="text-muted mb-3">Open the form to submit the first response.</p>
                    <a href="form-view.php?id=<?= (int) $form['id'] ?>" class="btn btn-success">
                        <i class="fas fa-play mr-1"></i> Open Form
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Submitted At</th>
                                <?php foreach ($columnNames as $col): ?>
                                    <th><?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?></th>
                                <?php endforeach; ?>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissions as $sub): ?>
                                <tr>
                                    <td><span class="badge badge-light border">#<?= (int) $sub['id'] ?></span></td>
                                    <td class="text-nowrap">
                                        <small class="text-muted">
                                            <?= htmlspecialchars(date('M j, Y g:i A', strtotime($sub['submitted_at'])), ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </td>
                                    <?php foreach ($columnNames as $col): ?>
                                        <?php $val = strip_tags($sub['values'][$col] ?? ''); ?>
                                        <td><?= htmlspecialchars(mb_strimwidth($val, 0, 60, '...'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                    <td class="text-right text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-info btn-view-submission"
                                                data-submission="<?= htmlspecialchars(json_encode($sub, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                                                title="View Full Response">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger btn-delete-submission"
                                                data-id="<?= (int) $sub['id'] ?>"
                                                title="Delete Submission">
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

    <!-- Submission Details Modal -->
    <div class="modal fade" id="submissionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="submissionModalTitle">Submission Details</h5>
                    <button type="button" class="close" data-bs-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="submissionModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <form id="delete-submission-form" method="POST" action="form-submissions.php?id=<?= (int) $form['id'] ?>" class="d-none">
        <input type="hidden" name="action" value="delete_submission">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="submission_id" id="delete-submission-id" value="">
    </form>

    <script>
        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatCellValue(val) {
            if (!val) return '—';
            if (val.indexOf('data:image/png;base64,') === 0) {
                return '<img src="' + escapeHtml(val) + '" alt="Signature" style="max-height: 60px; border: 1px solid #dee2e6; background: #fff;">';
            }
            if (val.indexOf('uploads/form_files/') === 0) {
                var isImg = /\.(jpg|jpeg|png|gif|webp)$/i.test(val);
                if (isImg) {
                    return '<a href="' + escapeHtml(val) + '" target="_blank"><img src="' + escapeHtml(val) + '" alt="Uploaded" style="max-height: 60px; border-radius: 4px;"></a>';
                }
                return '<a href="' + escapeHtml(val) + '" target="_blank" class="btn btn-xs btn-outline-primary"><i class="fas fa-download mr-1"></i> View File</a>';
            }
            return escapeHtml(val).replace(/\n/g, '<br>');
        }

        document.querySelectorAll('.btn-view-submission').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var sub = JSON.parse(this.getAttribute('data-submission'));
                document.getElementById('submissionModalTitle').textContent = 'Submission #' + sub.id;
                var html = '<p class="text-muted small mb-3">Submitted at: ' + escapeHtml(sub.submitted_at) + '</p>';
                html += '<table class="table table-bordered mb-0"><tbody>';
                Object.keys(sub.values).forEach(function (key) {
                    html += '<tr><th style="width: 35%;">' + escapeHtml(key) + '</th><td>' +
                        formatCellValue(sub.values[key] || '') + '</td></tr>';
                });
                html += '</tbody></table>';
                document.getElementById('submissionModalBody').innerHTML = html;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('submissionModal')).show();
            });
        });

        document.querySelectorAll('.btn-delete-submission').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var subId = this.getAttribute('data-id');
                Swal.fire({
                    title: 'Delete Submission #' + subId + '?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        document.getElementById('delete-submission-id').value = subId;
                        document.getElementById('delete-submission-form').submit();
                    }
                });
            });
        });
    </script>
<?php endif; ?>

<?php include './footer.php'; ?>
