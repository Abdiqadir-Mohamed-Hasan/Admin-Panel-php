<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/form_helpers.php';

ensureSession();
$csrfToken = getCsrfToken();

$formId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$formSlug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';

$dbError = null;
$form = null;
$fields = [];
$errors = [];
$oldValues = [];
$submittedSuccess = false;

try {
    $pdo = getDbConnection();

    if ($formId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM forms WHERE id = ? LIMIT 1');
        $stmt->execute([$formId]);
        $form = $stmt->fetch();
    } elseif ($formSlug !== '') {
        $stmt = $pdo->prepare('SELECT * FROM forms WHERE slug = ? LIMIT 1');
        $stmt->execute([$formSlug]);
        $form = $stmt->fetch();
    }

    if ($form) {
        $fStmt = $pdo->prepare('SELECT * FROM form_fields WHERE form_id = ? ORDER BY sort_order ASC, id ASC');
        $fStmt->execute([(int) $form['id']]);
        $fields = $fStmt->fetchAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $form['status'] === 'active') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['general'] = 'Invalid security token. Please refresh and try again.';
            } else {
                [$fieldErrors, $parsedValues] = validateFormSubmission($fields, $_POST, $_FILES);
                $errors = $fieldErrors;
                $oldValues = $_POST;

                if (count($errors) === 0) {
                    $pdo->beginTransaction();
                    $subStmt = $pdo->prepare('INSERT INTO form_submissions (form_id) VALUES (?)');
                    $subStmt->execute([(int) $form['id']]);
                    $submissionId = (int) $pdo->lastInsertId();

                    $valStmt = $pdo->prepare(
                        'INSERT INTO form_submission_values (submission_id, field_id, field_label, value) VALUES (?, ?, ?, ?)'
                    );
                    foreach ($fields as $field) {
                        $fid = (int) $field['id'];
                        $valStmt->execute([
                            $submissionId,
                            $fid,
                            $field['label'],
                            $parsedValues[$fid] ?? '',
                        ]);
                    }
                    $pdo->commit();
                    $submittedSuccess = true;
                    $oldValues = [];
                }
            }
        }
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $dbError = $e->getMessage();
}

$pageTitle = $form ? $form['title'] : 'Fill Form';
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <?php if ($form && !empty($form['description'])): ?>
                <p class="text-muted mb-0"><?= htmlspecialchars($form['description'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <p class="text-muted mb-0">Complete the fields below and submit your response.</p>
            <?php endif; ?>
        </div>
        <div class="mt-2 mt-sm-0">
            <a href="forms.php" class="btn btn-default mr-1">
                <i class="fas fa-arrow-left mr-1"></i> All Forms
            </a>
            <?php if ($form): ?>
                <a href="form-submissions.php?id=<?= (int) $form['id'] ?>" class="btn btn-outline-info">
                    <i class="fas fa-table mr-1"></i> Submissions
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($dbError !== null): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php elseif (!$form): ?>
    <div class="alert alert-warning">
        <i class="fas fa-search mr-1"></i> Form not found. <a href="forms.php">Return to All Forms</a>.
    </div>
<?php elseif ($form['status'] !== 'active'): ?>
    <div class="alert alert-warning">
        <i class="fas fa-lock mr-1"></i>
        This form is currently marked as <strong><?= htmlspecialchars(ucfirst($form['status']), ENT_QUOTES, 'UTF-8') ?></strong>
        and is not accepting submissions.
        <a href="form-builder.php?id=<?= (int) $form['id'] ?>" class="alert-link ml-1">Edit form status</a>.
    </div>
<?php else: ?>
    <?php if ($submittedSuccess): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <h5><i class="fas fa-check-circle mr-1"></i> Response Submitted!</h5>
            <p class="mb-2">Your response to <strong><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?></strong> has been saved.</p>
            <a href="form-submissions.php?id=<?= (int) $form['id'] ?>" class="btn btn-sm btn-light text-dark mr-1">
                <i class="fas fa-table mr-1"></i> View Submissions
            </a>
            <a href="form-view.php?id=<?= (int) $form['id'] ?>" class="btn btn-sm btn-outline-light">
                Submit Another Response
            </a>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><?= htmlspecialchars($form['title'], ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <form method="POST" action="form-view.php?id=<?= (int) $form['id'] ?>" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="card-body">
                <?php if (count($fields) === 0): ?>
                    <p class="text-muted mb-0">This form has no fields yet. <a href="form-builder.php?id=<?= (int) $form['id'] ?>">Add fields</a>.</p>
                <?php else: ?>
                    <?php foreach ($fields as $field): ?>
                        <?php
                        $fid = (int) $field['id'];
                        $inputName = 'field_' . $fid;
                        $type = $field['type'];
                        $isRequired = !empty($field['is_required']);
                        $hasError = isset($errors[$fid]);
                        $options = decodeFieldOptions($field['options_json'] ?? null);
                        $oldVal = $oldValues[$inputName] ?? ($type === 'checkbox' ? [] : '');
                        ?>
                        <div class="form-group">
                            <label class="font-weight-bold" for="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($field['label'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($isRequired): ?><span class="text-danger">*</span><?php endif; ?>
                            </label>

                            <?php if ($type === 'textarea'): ?>
                                <textarea class="form-control <?= $hasError ? 'is-invalid' : '' ?>"
                                          id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                          name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                          rows="3"
                                          placeholder="<?= htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                          <?= $isRequired ? 'required' : '' ?>><?= htmlspecialchars((string) $oldVal, ENT_QUOTES, 'UTF-8') ?></textarea>

                            <?php elseif ($type === 'richtext'): ?>
                                <div class="richtext-wrapper border rounded <?= $hasError ? 'border-danger' : '' ?>">
                                    <div class="bg-light border-bottom px-2 py-1 d-flex flex-wrap align-items-center" style="gap: 4px;">
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="undo" title="Undo"><i class="fas fa-undo"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="redo" title="Redo"><i class="fas fa-redo"></i></button>
                                        <span class="border-left mx-1" style="height: 18px;"></span>
                                        <select class="form-control form-control-sm rt-format" style="width: auto; height: 26px; padding: 0 6px; font-size: 0.78rem;" title="Text Format">
                                            <option value="P">Normal</option>
                                            <option value="H1">Heading 1</option>
                                            <option value="H2">Heading 2</option>
                                            <option value="H3">Heading 3</option>
                                            <option value="BLOCKQUOTE">Quote</option>
                                        </select>
                                        <span class="border-left mx-1" style="height: 18px;"></span>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="bold" title="Bold"><i class="fas fa-bold"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="italic" title="Italic"><i class="fas fa-italic"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="underline" title="Underline"><i class="fas fa-underline"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="strikeThrough" title="Strikethrough"><i class="fas fa-strikethrough"></i></button>
                                        <span class="border-left mx-1" style="height: 18px;"></span>
                                        <label class="mb-0 btn btn-xs btn-outline-secondary" title="Text Color" style="cursor: pointer;">
                                            <i class="fas fa-font"></i>
                                            <input type="color" class="d-none rt-color" data-cmd="foreColor" value="#000000">
                                        </label>
                                        <label class="mb-0 btn btn-xs btn-outline-secondary" title="Highlight Color" style="cursor: pointer;">
                                            <i class="fas fa-highlighter"></i>
                                            <input type="color" class="d-none rt-color" data-cmd="hiliteColor" value="#ffff00">
                                        </label>
                                        <span class="border-left mx-1" style="height: 18px;"></span>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="justifyLeft" title="Align Left"><i class="fas fa-align-left"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="justifyCenter" title="Align Center"><i class="fas fa-align-center"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="justifyRight" title="Align Right"><i class="fas fa-align-right"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="justifyFull" title="Justify"><i class="fas fa-align-justify"></i></button>
                                        <span class="border-left mx-1" style="height: 18px;"></span>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="insertUnorderedList" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="insertOrderedList" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="outdent" title="Outdent"><i class="fas fa-outdent"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="indent" title="Indent"><i class="fas fa-indent"></i></button>
                                        <span class="border-left mx-1" style="height: 18px;"></span>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-link" title="Insert Link"><i class="fas fa-link"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="unlink" title="Remove Link"><i class="fas fa-unlink"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="insertHorizontalRule" title="Horizontal Line"><i class="fas fa-minus"></i></button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary rt-cmd" data-cmd="removeFormat" title="Clear Formatting"><i class="fas fa-eraser"></i></button>
                                    </div>
                                    <div class="p-3 bg-white richtext-editor"
                                         contenteditable="true"
                                         style="min-height: 140px; outline: none; overflow-y: auto;"
                                         data-target="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"><?= (string) $oldVal ?></div>
                                </div>
                                <input type="hidden"
                                       id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       value="<?= htmlspecialchars((string) $oldVal, ENT_QUOTES, 'UTF-8') ?>">

                            <?php elseif ($type === 'file'): ?>
                                <input class="form-control <?= $hasError ? 'is-invalid' : '' ?>"
                                       type="file"
                                       id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       <?= $isRequired ? 'required' : '' ?>>
                                <small class="form-text text-muted">Max file size: 5 MB.</small>

                            <?php elseif ($type === 'image'): ?>
                                <input class="form-control image-picker-input <?= $hasError ? 'is-invalid' : '' ?>"
                                       type="file"
                                       accept="image/*"
                                       id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       data-preview="img-prev-<?= $fid ?>"
                                       <?= $isRequired ? 'required' : '' ?>>
                                <small class="form-text text-muted">Allowed: JPG, PNG, GIF, WebP (max 5 MB).</small>
                                <div class="mt-2">
                                    <img id="img-prev-<?= $fid ?>" src="" alt="Preview" class="img-thumbnail d-none" style="max-height: 140px;">
                                </div>

                            <?php elseif ($type === 'signature'): ?>
                                <div class="signature-pad-container border rounded p-2 bg-light <?= $hasError ? 'border-danger' : '' ?>">
                                    <canvas class="signature-canvas bg-white border rounded w-100"
                                            height="150"
                                            style="touch-action: none; cursor: crosshair;"
                                            data-target="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"></canvas>
                                    <div class="mt-1 d-flex justify-content-between align-items-center">
                                        <small class="text-muted">Draw your signature above</small>
                                        <button type="button" class="btn btn-xs btn-outline-secondary btn-clear-signature">
                                            <i class="fas fa-eraser mr-1"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <input type="hidden"
                                       id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       value="<?= htmlspecialchars((string) $oldVal, ENT_QUOTES, 'UTF-8') ?>">

                            <?php elseif ($type === 'rating'): ?>
                                <?php $currentRating = ctype_digit((string) $oldVal) ? (int) $oldVal : 0; ?>
                                <div class="star-rating-group" data-target="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <button type="button"
                                                class="btn btn-link p-0 mr-1 star-btn text-warning"
                                                data-value="<?= $star ?>"
                                                style="font-size: 1.6rem; text-decoration: none;"
                                                aria-label="<?= $star ?> stars">
                                            <i class="<?= $star <= $currentRating ? 'fas' : 'far' ?> fa-star"></i>
                                        </button>
                                    <?php endfor; ?>
                                    <span class="ml-2 small text-muted rating-label">
                                        <?= $currentRating > 0 ? $currentRating . ' / 5' : 'Select a rating' ?>
                                    </span>
                                </div>
                                <input type="hidden"
                                       id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       value="<?= $currentRating > 0 ? $currentRating : '' ?>">

                            <?php elseif ($type === 'select'): ?>
                                <select class="form-control <?= $hasError ? 'is-invalid' : '' ?>"
                                        id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                        name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $isRequired ? 'required' : '' ?>>
                                    <option value="">Choose an option...</option>
                                    <?php foreach ($options as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= (string) $oldVal === $opt ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                            <?php elseif ($type === 'radio'): ?>
                                <div class="<?= $hasError ? 'is-invalid' : '' ?>">
                                    <?php foreach ($options as $optIdx => $opt): ?>
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="radio"
                                                   name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                                   id="<?= htmlspecialchars($inputName . '_' . $optIdx, ENT_QUOTES, 'UTF-8') ?>"
                                                   value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>"
                                                   <?= (string) $oldVal === $opt ? 'checked' : '' ?>
                                                   <?= $isRequired ? 'required' : '' ?>>
                                            <label class="form-check-label" for="<?= htmlspecialchars($inputName . '_' . $optIdx, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                            <?php elseif ($type === 'checkbox'): ?>
                                <?php $oldArr = is_array($oldVal) ? $oldVal : []; ?>
                                <div class="<?= $hasError ? 'is-invalid' : '' ?>">
                                    <?php foreach ($options as $optIdx => $opt): ?>
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>[]"
                                                   id="<?= htmlspecialchars($inputName . '_' . $optIdx, ENT_QUOTES, 'UTF-8') ?>"
                                                   value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>"
                                                   <?= in_array($opt, $oldArr, true) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="<?= htmlspecialchars($inputName . '_' . $optIdx, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                            <?php else: ?>
                                <input class="form-control <?= $hasError ? 'is-invalid' : '' ?>"
                                       type="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>"
                                       id="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       name="<?= htmlspecialchars($inputName, ENT_QUOTES, 'UTF-8') ?>"
                                       value="<?= htmlspecialchars((string) $oldVal, ENT_QUOTES, 'UTF-8') ?>"
                                       placeholder="<?= htmlspecialchars($field['placeholder'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                       <?= $isRequired ? 'required' : '' ?>>
                            <?php endif; ?>

                            <?php if ($hasError): ?>
                                <div class="invalid-feedback d-block">
                                    <?= htmlspecialchars($errors[$fid], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (count($fields) > 0): ?>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane mr-1"></i> Submit Response
                    </button>
                    <button type="reset" class="btn btn-default">Clear</button>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <script>
        (function () {
            // Image Picker live preview
            document.querySelectorAll('.image-picker-input').forEach(function (input) {
                input.addEventListener('change', function () {
                    var preview = document.getElementById(this.getAttribute('data-preview'));
                    if (this.files && this.files[0]) {
                        var reader = new FileReader();
                        reader.onload = function (e) {
                            preview.src = e.target.result;
                            preview.classList.remove('d-none');
                        };
                        reader.readAsDataURL(this.files[0]);
                    } else {
                        preview.src = '';
                        preview.classList.add('d-none');
                    }
                });
            });

            // Star Rating interactive widget
            document.querySelectorAll('.star-rating-group').forEach(function (group) {
                var targetInput = document.getElementById(group.getAttribute('data-target'));
                var labelEl = group.querySelector('.rating-label');
                var buttons = group.querySelectorAll('.star-btn');

                buttons.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var val = parseInt(this.getAttribute('data-value'), 10);
                        targetInput.value = val;
                        labelEl.textContent = val + ' / 5';
                        buttons.forEach(function (b) {
                            var icon = b.querySelector('i');
                            var bVal = parseInt(b.getAttribute('data-value'), 10);
                            icon.className = (bVal <= val ? 'fas' : 'far') + ' fa-star';
                        });
                    });
                });
            });

            // Rich Text Editor sync & full toolbar
            document.querySelectorAll('.richtext-wrapper').forEach(function (wrapper) {
                var editor = wrapper.querySelector('.richtext-editor');
                var hidden = document.getElementById(editor.getAttribute('data-target'));
                var cmdButtons = wrapper.querySelectorAll('.rt-cmd');
                var formatSelect = wrapper.querySelector('.rt-format');

                function syncEditor() {
                    hidden.value = editor.innerHTML;
                }

                function updateActiveStates() {
                    cmdButtons.forEach(function (btn) {
                        var cmd = btn.getAttribute('data-cmd');
                        try {
                            if (document.queryCommandState(cmd)) {
                                btn.classList.add('active');
                            } else {
                                btn.classList.remove('active');
                            }
                        } catch (err) {
                            btn.classList.remove('active');
                        }
                    });
                }

                editor.addEventListener('input', syncEditor);
                editor.addEventListener('keyup', updateActiveStates);
                editor.addEventListener('mouseup', updateActiveStates);

                // Prevent mousedown from stealing focus/selection from the editor
                cmdButtons.forEach(function (btn) {
                    btn.addEventListener('mousedown', function (e) {
                        e.preventDefault();
                    });
                    btn.addEventListener('click', function () {
                        editor.focus();
                        document.execCommand(this.getAttribute('data-cmd'), false, null);
                        syncEditor();
                        updateActiveStates();
                    });
                });

                if (formatSelect) {
                    formatSelect.addEventListener('change', function () {
                        editor.focus();
                        document.execCommand('formatBlock', false, '<' + this.value + '>');
                        syncEditor();
                    });
                }

                wrapper.querySelectorAll('.rt-color').forEach(function (colorInput) {
                    colorInput.addEventListener('input', function () {
                        editor.focus();
                        document.execCommand(this.getAttribute('data-cmd'), false, this.value);
                        syncEditor();
                    });
                });

                var linkBtn = wrapper.querySelector('.rt-link');
                if (linkBtn) {
                    linkBtn.addEventListener('mousedown', function (e) {
                        e.preventDefault();
                    });
                    linkBtn.addEventListener('click', function () {
                        var selection = window.getSelection();
                        var savedRange = selection.rangeCount > 0 ? selection.getRangeAt(0).cloneRange() : null;
                        Swal.fire({
                            title: 'Insert Link',
                            input: 'url',
                            inputLabel: 'URL',
                            inputPlaceholder: 'https://example.com',
                            showCancelButton: true,
                            confirmButtonText: 'Insert'
                        }).then(function (result) {
                            if (result.isConfirmed && result.value) {
                                editor.focus();
                                if (savedRange) {
                                    selection.removeAllRanges();
                                    selection.addRange(savedRange);
                                }
                                document.execCommand('createLink', false, result.value);
                                syncEditor();
                            }
                        });
                    });
                }

                var parentForm = editor.closest('form');
                if (parentForm) {
                    parentForm.addEventListener('submit', syncEditor);
                    parentForm.addEventListener('reset', function () {
                        editor.innerHTML = '';
                        hidden.value = '';
                    });
                }
            });

            // Signature Pad canvas
            document.querySelectorAll('.signature-pad-container').forEach(function (container) {
                var canvas = container.querySelector('.signature-canvas');
                var ctx = canvas.getContext('2d');
                var hidden = document.getElementById(canvas.getAttribute('data-target'));
                var clearBtn = container.querySelector('.btn-clear-signature');
                var drawing = false;
                var hasDrawn = false;

                function resizeCanvas() {
                    var rect = canvas.getBoundingClientRect();
                    if (rect.width > 0) {
                        canvas.width = rect.width;
                    }
                    ctx.strokeStyle = '#111827';
                    ctx.lineWidth = 2;
                    ctx.lineCap = 'round';
                }
                resizeCanvas();

                if (hidden.value && hidden.value.indexOf('data:image/png;base64,') === 0) {
                    var img = new Image();
                    img.onload = function () { ctx.drawImage(img, 0, 0); };
                    img.src = hidden.value;
                    hasDrawn = true;
                }

                function getPos(e) {
                    var rect = canvas.getBoundingClientRect();
                    var clientX = e.touches ? e.touches[0].clientX : e.clientX;
                    var clientY = e.touches ? e.touches[0].clientY : e.clientY;
                    return { x: clientX - rect.left, y: clientY - rect.top };
                }

                function startDraw(e) {
                    drawing = true;
                    hasDrawn = true;
                    var pos = getPos(e);
                    ctx.beginPath();
                    ctx.moveTo(pos.x, pos.y);
                }

                function moveDraw(e) {
                    if (!drawing) return;
                    e.preventDefault();
                    var pos = getPos(e);
                    ctx.lineTo(pos.x, pos.y);
                    ctx.stroke();
                }

                function endDraw() {
                    if (!drawing) return;
                    drawing = false;
                    if (hasDrawn) {
                        hidden.value = canvas.toDataURL('image/png');
                    }
                }

                canvas.addEventListener('mousedown', startDraw);
                canvas.addEventListener('mousemove', moveDraw);
                window.addEventListener('mouseup', endDraw);
                canvas.addEventListener('touchstart', startDraw, { passive: false });
                canvas.addEventListener('touchmove', moveDraw, { passive: false });
                canvas.addEventListener('touchend', endDraw);

                clearBtn.addEventListener('click', function () {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    hidden.value = '';
                    hasDrawn = false;
                });
            });
        }());
    </script>
<?php endif; ?>

<?php include './footer.php'; ?>
