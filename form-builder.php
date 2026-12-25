<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/form_helpers.php';

ensureSession();
$csrfToken = getCsrfToken();
$supportedTypes = getSupportedFieldTypes();

// Handle AJAX JSON save request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    header('Content-Type: application/json; charset=utf-8');

    $rawBody = file_get_contents('php://input');
    $payload = json_decode($rawBody ?: '', true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid JSON payload.']);
        exit;
    }

    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? null);
    if (!verifyCsrfToken($headerToken)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Invalid security token. Please refresh the page.']);
        exit;
    }

    $formId = isset($payload['id']) && (int) $payload['id'] > 0 ? (int) $payload['id'] : null;
    $title = trim((string) ($payload['title'] ?? ''));
    $description = trim((string) ($payload['description'] ?? ''));
    $status = (string) ($payload['status'] ?? 'active');
    $fields = $payload['fields'] ?? [];

    if ($title === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Form title is required.']);
        exit;
    }

    if (!in_array($status, ['active', 'draft', 'archived'], true)) {
        $status = 'active';
    }

    if (!is_array($fields) || count($fields) === 0) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Please add at least one field to the form.']);
        exit;
    }

    $normalizedFields = [];
    foreach ($fields as $idx => $field) {
        if (!is_array($field)) {
            continue;
        }
        $label = trim((string) ($field['label'] ?? ''));
        $type = (string) ($field['type'] ?? 'text');
        if ($label === '') {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Field #' . ($idx + 1) . ' is missing a label.']);
            exit;
        }
        if (!array_key_exists($type, $supportedTypes)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Unsupported field type: ' . $type]);
            exit;
        }

        $options = [];
        if ($supportedTypes[$type]['hasOptions']) {
            $rawOpts = $field['options'] ?? [];
            if (is_array($rawOpts)) {
                foreach ($rawOpts as $opt) {
                    $optStr = trim((string) $opt);
                    if ($optStr !== '') {
                        $options[] = $optStr;
                    }
                }
            }
            if (count($options) === 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'message' => 'Field "' . $label . '" requires at least one option.']);
                exit;
            }
        }

        $normalizedFields[] = [
            'id' => isset($field['id']) && (int) $field['id'] > 0 ? (int) $field['id'] : null,
            'field_key' => sanitizeFieldKey($label, $idx),
            'label' => $label,
            'type' => $type,
            'placeholder' => $supportedTypes[$type]['hasPlaceholder'] ? trim((string) ($field['placeholder'] ?? '')) : '',
            'options_json' => count($options) > 0 ? json_encode(array_values($options), JSON_UNESCAPED_UNICODE) : null,
            'is_required' => !empty($field['is_required']) ? 1 : 0,
            'sort_order' => $idx + 1,
        ];
    }

    try {
        $pdo = getDbConnection();
        $pdo->beginTransaction();

        if ($formId !== null) {
            $existsStmt = $pdo->prepare('SELECT id FROM forms WHERE id = ? LIMIT 1');
            $existsStmt->execute([$formId]);
            if (!$existsStmt->fetch()) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['ok' => false, 'message' => 'Form not found.']);
                exit;
            }
            $slug = generateUniqueFormSlug($pdo, $title, $formId);
            $updateStmt = $pdo->prepare('UPDATE forms SET title = ?, slug = ?, description = ?, status = ? WHERE id = ?');
            $updateStmt->execute([$title, $slug, $description, $status, $formId]);
        } else {
            $slug = generateUniqueFormSlug($pdo, $title, null);
            $insertStmt = $pdo->prepare('INSERT INTO forms (title, slug, description, status) VALUES (?, ?, ?, ?)');
            $insertStmt->execute([$title, $slug, $description, $status]);
            $formId = (int) $pdo->lastInsertId();
        }

        // Preserve existing field IDs where possible so submission links stay intact
        $keptIds = [];
        $updateFieldStmt = $pdo->prepare(
            'UPDATE form_fields SET field_key = ?, label = ?, type = ?, placeholder = ?, options_json = ?, is_required = ?, sort_order = ? WHERE id = ? AND form_id = ?'
        );
        $insertFieldStmt = $pdo->prepare(
            'INSERT INTO form_fields (form_id, field_key, label, type, placeholder, options_json, is_required, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($normalizedFields as $nf) {
            if ($nf['id'] !== null) {
                $updateFieldStmt->execute([
                    $nf['field_key'],
                    $nf['label'],
                    $nf['type'],
                    $nf['placeholder'],
                    $nf['options_json'],
                    $nf['is_required'],
                    $nf['sort_order'],
                    $nf['id'],
                    $formId,
                ]);
                $keptIds[] = $nf['id'];
            } else {
                $insertFieldStmt->execute([
                    $formId,
                    $nf['field_key'],
                    $nf['label'],
                    $nf['type'],
                    $nf['placeholder'],
                    $nf['options_json'],
                    $nf['is_required'],
                    $nf['sort_order'],
                ]);
                $keptIds[] = (int) $pdo->lastInsertId();
            }
        }

        if (count($keptIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($keptIds), '?'));
            $delStmt = $pdo->prepare("DELETE FROM form_fields WHERE form_id = ? AND id NOT IN ($placeholders)");
            $delStmt->execute(array_merge([$formId], $keptIds));
        } else {
            $delStmt = $pdo->prepare('DELETE FROM form_fields WHERE form_id = ?');
            $delStmt->execute([$formId]);
        }

        $pdo->commit();
        echo json_encode(['ok' => true, 'id' => $formId, 'message' => 'Form saved successfully.']);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Load existing form if editing
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$dbError = null;
$formData = [
    'id' => null,
    'title' => '',
    'description' => '',
    'status' => 'active',
];
$initialFields = [];

if ($editId > 0) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare('SELECT id, title, description, status FROM forms WHERE id = ? LIMIT 1');
        $stmt->execute([$editId]);
        $row = $stmt->fetch();
        if ($row) {
            $formData = $row;
            $fStmt = $pdo->prepare('SELECT id, label, type, placeholder, options_json, is_required FROM form_fields WHERE form_id = ? ORDER BY sort_order ASC, id ASC');
            $fStmt->execute([$editId]);
            foreach ($fStmt->fetchAll() as $fRow) {
                $initialFields[] = [
                    'id' => (int) $fRow['id'],
                    'label' => $fRow['label'],
                    'type' => $fRow['type'],
                    'placeholder' => $fRow['placeholder'] ?? '',
                    'options' => decodeFieldOptions($fRow['options_json']),
                    'is_required' => (bool) $fRow['is_required'],
                ];
            }
        } else {
            $dbError = 'Form #' . $editId . ' was not found.';
        }
    } catch (Throwable $e) {
        $dbError = $e->getMessage();
    }
}

$pageTitle = $formData['id'] ? 'Edit Form' : 'Form Builder';
include './header.php';
?>

<style>
    .drag-handle {
        cursor: grab;
        color: #6c757d;
    }
    .drag-handle:active {
        cursor: grabbing;
    }
    .field-card.sortable-ghost {
        opacity: 0.45;
        border: 2px dashed #007bff;
    }
    .palette-btn {
        text-align: left;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0 d-flex flex-wrap justify-content-between align-items-center mb-3">
        <p class="text-muted mb-2 mb-sm-0">Add fields, drag to reorder, and configure validation rules.</p>
        <div>
            <a href="forms.php" class="btn btn-default mr-1">
                <i class="fas fa-arrow-left mr-1"></i> Back to Forms
            </a>
            <?php if ($formData['id']): ?>
                <a href="form-view.php?id=<?= (int) $formData['id'] ?>" class="btn btn-outline-success">
                    <i class="fas fa-play mr-1"></i> Open Form
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($dbError !== null): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php else: ?>
    <div class="row">
        <!-- Left Column: Settings & Field Palette -->
        <div class="col-lg-4">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-sliders-h mr-1"></i> Form Settings</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="form-title">Form Title <span class="text-danger">*</span></label>
                        <input type="text" id="form-title" class="form-control"
                               placeholder="e.g. Student Feedback Form"
                               value="<?= htmlspecialchars($formData['title'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="form-description">Description</label>
                        <textarea id="form-description" class="form-control" rows="3"
                                  placeholder="Optional instructions shown above the form"><?= htmlspecialchars($formData['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label for="form-status">Status</label>
                        <select id="form-status" class="form-control">
                            <option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active (Accepting responses)</option>
                            <option value="draft" <?= $formData['status'] === 'draft' ? 'selected' : '' ?>>Draft (Hidden from runner)</option>
                            <option value="archived" <?= $formData['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card card-secondary card-outline">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Add Field</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($supportedTypes as $typeKey => $meta): ?>
                            <div class="col-6 mb-2">
                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm btn-block palette-btn add-field-btn"
                                        data-type="<?= htmlspecialchars($typeKey, ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="<?= htmlspecialchars($meta['icon'], ENT_QUOTES, 'UTF-8') ?> mr-1"></i>
                                    <?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Drag-and-Drop Canvas -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-layer-group mr-1"></i> Form Fields
                        <span class="badge badge-primary ml-1" id="field-count-badge">0</span>
                    </h3>
                    <div class="ml-auto">
                        <button type="button" id="btn-preview-form" class="btn btn-outline-info btn-sm mr-1">
                            <i class="fas fa-eye mr-1"></i> Preview
                        </button>
                        <button type="button" id="btn-save-form" class="btn btn-primary btn-sm">
                            <i class="fas fa-save mr-1"></i> Save Form
                        </button>
                    </div>
                </div>
                <div class="card-body bg-light">
                    <div id="empty-canvas" class="text-center py-5 text-muted">
                        <i class="fas fa-hand-pointer fa-2x mb-2"></i>
                        <p class="mb-0">Click a field type on the left to add it here, then drag to reorder.</p>
                    </div>
                    <div id="field-list"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="previewModalTitle">Form Preview</h5>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="previewModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        (function () {
            var SUPPORTED_TYPES = <?= json_encode($supportedTypes, JSON_UNESCAPED_UNICODE) ?>;
            var FORM_ID = <?= json_encode($formData['id'] ? (int) $formData['id'] : null) ?>;
            var CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
            var fields = <?= json_encode($initialFields, JSON_UNESCAPED_UNICODE) ?>;

            var fieldListEl = document.getElementById('field-list');
            var emptyCanvasEl = document.getElementById('empty-canvas');
            var countBadgeEl = document.getElementById('field-count-badge');

            function escapeHtml(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function syncDomToState() {
                var cards = fieldListEl.querySelectorAll('.field-card');
                var updated = [];
                cards.forEach(function (card) {
                    var idx = parseInt(card.getAttribute('data-index'), 10);
                    var existing = fields[idx] || {};
                    var type = card.getAttribute('data-type');
                    var labelInput = card.querySelector('.field-label-input');
                    var placeholderInput = card.querySelector('.field-placeholder-input');
                    var requiredInput = card.querySelector('.field-required-input');
                    var optionInputs = card.querySelectorAll('.field-option-input');

                    var options = [];
                    optionInputs.forEach(function (optEl) {
                        var val = optEl.value.trim();
                        if (val !== '') {
                            options.push(val);
                        }
                    });

                    updated.push({
                        id: existing.id || null,
                        label: labelInput ? labelInput.value : '',
                        type: type,
                        placeholder: placeholderInput ? placeholderInput.value : '',
                        options: options,
                        is_required: requiredInput ? requiredInput.checked : false
                    });
                });
                fields = updated;
            }

            function renderFields() {
                countBadgeEl.textContent = fields.length;
                emptyCanvasEl.style.display = fields.length === 0 ? 'block' : 'none';

                if (fields.length === 0) {
                    fieldListEl.innerHTML = '';
                    return;
                }

                var html = '';
                fields.forEach(function (field, index) {
                    var meta = SUPPORTED_TYPES[field.type] || { label: field.type, icon: 'fas fa-question', hasOptions: false, hasPlaceholder: false };
                    var optionsHtml = '';
                    if (meta.hasOptions) {
                        var opts = (field.options && field.options.length) ? field.options : ['Option 1', 'Option 2'];
                        field.options = opts;
                        optionsHtml = '<div class="form-group mb-0 mt-2">' +
                            '<label class="small font-weight-bold">Options</label>' +
                            '<div class="options-container">';
                        opts.forEach(function (opt, optIdx) {
                            optionsHtml += '<div class="input-group input-group-sm mb-1 option-row">' +
                                '<input type="text" class="form-control field-option-input" value="' + escapeHtml(opt) + '" placeholder="Option ' + (optIdx + 1) + '">' +
                                '<div class="input-group-append">' +
                                '<button type="button" class="btn btn-outline-danger btn-remove-option" title="Remove option">&times;</button>' +
                                '</div></div>';
                        });
                        optionsHtml += '</div>' +
                            '<button type="button" class="btn btn-xs btn-outline-primary btn-add-option mt-1">' +
                            '<i class="fas fa-plus mr-1"></i> Add Option</button></div>';
                    }

                    var placeholderHtml = '';
                    if (meta.hasPlaceholder) {
                        placeholderHtml = '<div class="col-md-6">' +
                            '<div class="form-group mb-2">' +
                            '<label class="small font-weight-bold">Placeholder</label>' +
                            '<input type="text" class="form-control form-control-sm field-placeholder-input" value="' + escapeHtml(field.placeholder || '') + '" placeholder="Optional hint text">' +
                            '</div></div>';
                    }

                    html += '<div class="card mb-3 field-card shadow-sm" data-index="' + index + '" data-type="' + escapeHtml(field.type) + '">' +
                        '<div class="card-header bg-white py-2 d-flex align-items-center justify-content-between">' +
                        '<div>' +
                        '<i class="fas fa-grip-vertical drag-handle mr-2" title="Drag to reorder"></i>' +
                        '<span class="badge badge-light border mr-2"><i class="' + escapeHtml(meta.icon) + ' mr-1"></i>' + escapeHtml(meta.label) + '</span>' +
                        '<strong class="field-header-label">' + escapeHtml(field.label || 'Untitled Field') + '</strong>' +
                        '</div>' +
                        '<div class="ml-auto">' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary btn-duplicate-field mr-1" title="Duplicate"><i class="fas fa-copy"></i></button>' +
                        '<button type="button" class="btn btn-xs btn-outline-danger btn-remove-field" title="Remove"><i class="fas fa-trash"></i></button>' +
                        '</div>' +
                        '</div>' +
                        '<div class="card-body py-2">' +
                        '<div class="row">' +
                        '<div class="' + (meta.hasPlaceholder ? 'col-md-6' : 'col-md-12') + '">' +
                        '<div class="form-group mb-2">' +
                        '<label class="small font-weight-bold">Field Label <span class="text-danger">*</span></label>' +
                        '<input type="text" class="form-control form-control-sm field-label-input" value="' + escapeHtml(field.label || '') + '" placeholder="Enter field label">' +
                        '</div></div>' +
                        placeholderHtml +
                        '</div>' +
                        '<div class="custom-control custom-switch mt-1">' +
                        '<input type="checkbox" class="custom-control-input field-required-input" id="req-' + index + '" ' + (field.is_required ? 'checked' : '') + '>' +
                        '<label class="custom-control-label small" for="req-' + index + '">Required field</label>' +
                        '</div>' +
                        optionsHtml +
                        '</div></div>';
                });

                fieldListEl.innerHTML = html;
            }

            // Initialize SortableJS for drag-and-drop reordering
            Sortable.create(fieldListEl, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: function () {
                    syncDomToState();
                    renderFields();
                }
            });

            // Add new field from palette
            document.querySelectorAll('.add-field-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    syncDomToState();
                    var type = this.getAttribute('data-type');
                    var meta = SUPPORTED_TYPES[type];
                    fields.push({
                        id: null,
                        label: meta.label,
                        type: type,
                        placeholder: '',
                        options: meta.hasOptions ? ['Option 1', 'Option 2'] : [],
                        is_required: false
                    });
                    renderFields();
                });
            });

            // Event delegation inside field list
            fieldListEl.addEventListener('input', function (e) {
                if (e.target.classList.contains('field-label-input')) {
                    var card = e.target.closest('.field-card');
                    card.querySelector('.field-header-label').textContent = e.target.value.trim() || 'Untitled Field';
                }
            });

            fieldListEl.addEventListener('click', function (e) {
                var removeBtn = e.target.closest('.btn-remove-field');
                if (removeBtn) {
                    syncDomToState();
                    var idx = parseInt(removeBtn.closest('.field-card').getAttribute('data-index'), 10);
                    fields.splice(idx, 1);
                    renderFields();
                    return;
                }

                var dupBtn = e.target.closest('.btn-duplicate-field');
                if (dupBtn) {
                    syncDomToState();
                    var dIdx = parseInt(dupBtn.closest('.field-card').getAttribute('data-index'), 10);
                    var copy = JSON.parse(JSON.stringify(fields[dIdx]));
                    copy.id = null;
                    copy.label = copy.label + ' (Copy)';
                    fields.splice(dIdx + 1, 0, copy);
                    renderFields();
                    return;
                }

                var addOptBtn = e.target.closest('.btn-add-option');
                if (addOptBtn) {
                    var container = addOptBtn.previousElementSibling;
                    var count = container.querySelectorAll('.option-row').length + 1;
                    var row = document.createElement('div');
                    row.className = 'input-group input-group-sm mb-1 option-row';
                    row.innerHTML = '<input type="text" class="form-control field-option-input" value="Option ' + count + '" placeholder="Option ' + count + '">' +
                        '<div class="input-group-append">' +
                        '<button type="button" class="btn btn-outline-danger btn-remove-option" title="Remove option">&times;</button>' +
                        '</div>';
                    container.appendChild(row);
                    return;
                }

                var remOptBtn = e.target.closest('.btn-remove-option');
                if (remOptBtn) {
                    var optContainer = remOptBtn.closest('.options-container');
                    if (optContainer.querySelectorAll('.option-row').length > 1) {
                        remOptBtn.closest('.option-row').remove();
                    } else {
                        Swal.fire({ icon: 'info', title: 'At least one option is required', timer: 1500, showConfirmButton: false });
                    }
                }
            });

            // Live Preview
            document.getElementById('btn-preview-form').addEventListener('click', function () {
                syncDomToState();
                var title = document.getElementById('form-title').value.trim() || 'Untitled Form';
                var desc = document.getElementById('form-description').value.trim();

                document.getElementById('previewModalTitle').textContent = title;
                var bodyHtml = desc ? '<p class="text-muted">' + escapeHtml(desc) + '</p><hr>' : '';

                if (fields.length === 0) {
                    bodyHtml += '<p class="text-muted text-center my-4">No fields added yet.</p>';
                } else {
                    fields.forEach(function (f, i) {
                        var reqMark = f.is_required ? ' <span class="text-danger">*</span>' : '';
                        bodyHtml += '<div class="form-group">';
                        bodyHtml += '<label class="font-weight-bold">' + escapeHtml(f.label || 'Untitled') + reqMark + '</label>';

                        if (f.type === 'textarea') {
                            bodyHtml += '<textarea class="form-control" rows="3" placeholder="' + escapeHtml(f.placeholder || '') + '"></textarea>';
                        } else if (f.type === 'richtext') {
                            bodyHtml += '<div class="border rounded">' +
                                '<div class="bg-light border-bottom px-2 py-1 small text-muted d-flex flex-wrap align-items-center" style="gap: 8px;">' +
                                '<i class="fas fa-undo"></i><i class="fas fa-redo"></i>' +
                                '<span class="border-left" style="height:14px;"></span>' +
                                '<i class="fas fa-bold"></i><i class="fas fa-italic"></i><i class="fas fa-underline"></i><i class="fas fa-strikethrough"></i>' +
                                '<span class="border-left" style="height:14px;"></span>' +
                                '<i class="fas fa-align-left"></i><i class="fas fa-align-center"></i><i class="fas fa-align-right"></i>' +
                                '<span class="border-left" style="height:14px;"></span>' +
                                '<i class="fas fa-list-ul"></i><i class="fas fa-list-ol"></i><i class="fas fa-link"></i><i class="fas fa-eraser"></i>' +
                                '</div>' +
                                '<div class="p-2 text-muted" style="min-height: 100px;" contenteditable="true">' + escapeHtml(f.placeholder || 'Write formatted text here...') + '</div>' +
                                '</div>';
                        } else if (f.type === 'file') {
                            bodyHtml += '<input type="file" class="form-control">';
                        } else if (f.type === 'image') {
                            bodyHtml += '<input type="file" class="form-control" accept="image/*">' +
                                '<small class="text-muted">Supports JPG, PNG, GIF, WebP</small>';
                        } else if (f.type === 'signature') {
                            bodyHtml += '<div class="border rounded bg-white p-2 text-center text-muted" style="height: 110px; border-style: dashed !important;">' +
                                '<i class="fas fa-signature fa-2x mt-3 d-block"></i><small>Signature Pad (draw here when filling)</small></div>';
                        } else if (f.type === 'rating') {
                            bodyHtml += '<div class="text-warning" style="font-size: 1.4rem;">' +
                                '<i class="far fa-star mr-1"></i><i class="far fa-star mr-1"></i><i class="far fa-star mr-1"></i><i class="far fa-star mr-1"></i><i class="far fa-star"></i>' +
                                '</div>';
                        } else if (f.type === 'select') {
                            bodyHtml += '<select class="form-control"><option value="">Choose...</option>';
                            (f.options || []).forEach(function (o) {
                                bodyHtml += '<option>' + escapeHtml(o) + '</option>';
                            });
                            bodyHtml += '</select>';
                        } else if (f.type === 'radio' || f.type === 'checkbox') {
                            (f.options || []).forEach(function (o, oi) {
                                bodyHtml += '<div class="form-check">' +
                                    '<input class="form-check-input" type="' + f.type + '" name="prev_' + i + '" id="prev_' + i + '_' + oi + '">' +
                                    '<label class="form-check-label" for="prev_' + i + '_' + oi + '">' + escapeHtml(o) + '</label>' +
                                    '</div>';
                            });
                        } else {
                            bodyHtml += '<input type="' + escapeHtml(f.type) + '" class="form-control" placeholder="' + escapeHtml(f.placeholder || '') + '">';
                        }
                        bodyHtml += '</div>';
                    });
                }

                document.getElementById('previewModalBody').innerHTML = bodyHtml;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('previewModal')).show();
            });

            // Save Form
            document.getElementById('btn-save-form').addEventListener('click', function () {
                syncDomToState();
                var title = document.getElementById('form-title').value.trim();
                var description = document.getElementById('form-description').value.trim();
                var status = document.getElementById('form-status').value;

                if (!title) {
                    Swal.fire({ icon: 'warning', title: 'Form title required', text: 'Please enter a title for your form.' });
                    return;
                }
                if (fields.length === 0) {
                    Swal.fire({ icon: 'warning', title: 'No fields added', text: 'Please add at least one field before saving.' });
                    return;
                }

                var saveBtn = this;
                saveBtn.disabled = true;

                fetch('form-builder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF_TOKEN
                    },
                    body: JSON.stringify({
                        id: FORM_ID,
                        title: title,
                        description: description,
                        status: status,
                        fields: fields
                    })
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    saveBtn.disabled = false;
                    if (!data.ok) {
                        Swal.fire({ icon: 'error', title: 'Could not save form', text: data.message || 'Unknown error' });
                        return;
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Saved!',
                        text: data.message,
                        showCancelButton: true,
                        confirmButtonText: 'Open Form',
                        cancelButtonText: 'Keep Editing'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            window.location.href = 'form-view.php?id=' + data.id;
                        } else if (!FORM_ID) {
                            window.location.href = 'form-builder.php?id=' + data.id;
                        }
                    });
                })
                .catch(function () {
                    saveBtn.disabled = false;
                    Swal.fire({ icon: 'error', title: 'Network Error', text: 'Failed to communicate with the server.' });
                });
            });

            renderFields();
        }());
    </script>
<?php endif; ?>

<?php include './footer.php'; ?>
