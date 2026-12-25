<?php
/**
 * Shared helpers for the Form Generator module.
 */

function ensureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function getCsrfToken(): string
{
    ensureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    ensureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function getSupportedFieldTypes(): array
{
    return [
        'text' => [
            'label' => 'Text Input',
            'icon' => 'fas fa-font',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
        'textarea' => [
            'label' => 'Text Area',
            'icon' => 'fas fa-align-left',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
        'number' => [
            'label' => 'Number',
            'icon' => 'fas fa-hashtag',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
        'email' => [
            'label' => 'Email',
            'icon' => 'fas fa-envelope',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
        'date' => [
            'label' => 'Date',
            'icon' => 'fas fa-calendar-alt',
            'hasOptions' => false,
            'hasPlaceholder' => false,
        ],
        'select' => [
            'label' => 'Dropdown Select',
            'icon' => 'fas fa-caret-square-down',
            'hasOptions' => true,
            'hasPlaceholder' => false,
        ],
        'radio' => [
            'label' => 'Radio Buttons',
            'icon' => 'far fa-dot-circle',
            'hasOptions' => true,
            'hasPlaceholder' => false,
        ],
        'checkbox' => [
            'label' => 'Checkboxes',
            'icon' => 'far fa-check-square',
            'hasOptions' => true,
            'hasPlaceholder' => false,
        ],
        'file' => [
            'label' => 'File Upload',
            'icon' => 'fas fa-file-upload',
            'hasOptions' => false,
            'hasPlaceholder' => false,
        ],
        'image' => [
            'label' => 'Image Picker',
            'icon' => 'fas fa-image',
            'hasOptions' => false,
            'hasPlaceholder' => false,
        ],
        'signature' => [
            'label' => 'Signature Pad',
            'icon' => 'fas fa-signature',
            'hasOptions' => false,
            'hasPlaceholder' => false,
        ],
        'password' => [
            'label' => 'Password',
            'icon' => 'fas fa-key',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
        'richtext' => [
            'label' => 'Rich Text Editor',
            'icon' => 'fas fa-paragraph',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
        'rating' => [
            'label' => 'Star Rating',
            'icon' => 'fas fa-star',
            'hasOptions' => false,
            'hasPlaceholder' => false,
        ],
        'url' => [
            'label' => 'URL / Website',
            'icon' => 'fas fa-link',
            'hasOptions' => false,
            'hasPlaceholder' => true,
        ],
    ];
}

function generateSlug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'form-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

function generateUniqueFormSlug(PDO $pdo, string $title, ?int $excludeFormId = null): string
{
    $base = generateSlug($title);
    $slug = $base;
    $counter = 2;

    while (true) {
        if ($excludeFormId !== null) {
            $stmt = $pdo->prepare('SELECT id FROM forms WHERE slug = ? AND id != ? LIMIT 1');
            $stmt->execute([$slug, $excludeFormId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM forms WHERE slug = ? LIMIT 1');
            $stmt->execute([$slug]);
        }

        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $counter;
        $counter++;
    }
}

function sanitizeFieldKey(string $label, int $index): string
{
    $key = strtolower(trim($label));
    $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';
    $key = trim($key, '_');
    return $key !== '' ? substr($key, 0, 80) : 'field_' . ($index + 1);
}

function decodeFieldOptions(?string $optionsJson): array
{
    if (empty($optionsJson)) {
        return [];
    }
    $decoded = json_decode($optionsJson, true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_filter(array_map('strval', $decoded), static function (string $opt): bool {
        return trim($opt) !== '';
    }));
}

function validateFormSubmission(array $fields, array $postData, array $filesData = []): array
{
    $errors = [];
    $values = [];
    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'form_files';

    foreach ($fields as $field) {
        $fieldId = (int) $field['id'];
        $inputName = 'field_' . $fieldId;
        $label = $field['label'];
        $type = $field['type'];
        $isRequired = !empty($field['is_required']);
        $options = decodeFieldOptions($field['options_json'] ?? null);

        if ($type === 'checkbox') {
            $raw = $postData[$inputName] ?? [];
            if (!is_array($raw)) {
                $raw = [$raw];
            }
            $selected = [];
            foreach ($raw as $item) {
                $itemStr = trim((string) $item);
                if ($itemStr !== '' && in_array($itemStr, $options, true)) {
                    $selected[] = $itemStr;
                }
            }
            if ($isRequired && count($selected) === 0) {
                $errors[$fieldId] = $label . ' requires at least one selection.';
            }
            $values[$fieldId] = implode(', ', $selected);
            continue;
        }

        if ($type === 'file' || $type === 'image') {
            $file = $filesData[$inputName] ?? null;
            if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                if ($isRequired) {
                    $errors[$fieldId] = $label . ' is required.';
                }
                $values[$fieldId] = '';
                continue;
            }
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errors[$fieldId] = $label . ' failed to upload.';
                $values[$fieldId] = '';
                continue;
            }
            if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                $errors[$fieldId] = $label . ' must be smaller than 5 MB.';
                $values[$fieldId] = '';
                continue;
            }
            $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            if ($type === 'image') {
                $allowedImg = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if (!in_array($ext, $allowedImg, true) || @getimagesize($file['tmp_name']) === false) {
                    $errors[$fieldId] = $label . ' must be a valid image (JPG, PNG, GIF, or WebP).';
                    $values[$fieldId] = '';
                    continue;
                }
            } else {
                $blockedExt = ['php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'exe', 'bat', 'cmd', 'sh'];
                if (in_array($ext, $blockedExt, true)) {
                    $errors[$fieldId] = $label . ' file type is not allowed.';
                    $values[$fieldId] = '';
                    continue;
                }
            }

            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $safeName = bin2hex(random_bytes(8)) . ($ext !== '' ? '.' . $ext : '');
            $destPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;
            if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
                $errors[$fieldId] = 'Could not save uploaded file for ' . $label . '.';
                $values[$fieldId] = '';
                continue;
            }
            $values[$fieldId] = 'uploads/form_files/' . $safeName;
            continue;
        }

        $rawValue = isset($postData[$inputName]) ? trim((string) $postData[$inputName]) : '';

        if ($type === 'richtext') {
            $plainText = trim(strip_tags($rawValue));
            if ($isRequired && $plainText === '') {
                $errors[$fieldId] = $label . ' is required.';
                $values[$fieldId] = '';
                continue;
            }
            $values[$fieldId] = $rawValue;
            continue;
        }

        if ($isRequired && $rawValue === '') {
            $errors[$fieldId] = $label . ' is required.';
            $values[$fieldId] = '';
            continue;
        }

        if ($rawValue !== '') {
            if ($type === 'email' && !filter_var($rawValue, FILTER_VALIDATE_EMAIL)) {
                $errors[$fieldId] = $label . ' must be a valid email address.';
            } elseif ($type === 'url' && !filter_var($rawValue, FILTER_VALIDATE_URL)) {
                $errors[$fieldId] = $label . ' must be a valid URL (e.g. https://example.com).';
            } elseif ($type === 'number' && !is_numeric($rawValue)) {
                $errors[$fieldId] = $label . ' must be a valid number.';
            } elseif ($type === 'rating' && (!ctype_digit($rawValue) || (int) $rawValue < 1 || (int) $rawValue > 5)) {
                $errors[$fieldId] = $label . ' must be between 1 and 5 stars.';
            } elseif ($type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawValue)) {
                $errors[$fieldId] = $label . ' must be a valid date.';
            } elseif (in_array($type, ['select', 'radio'], true) && !in_array($rawValue, $options, true)) {
                $errors[$fieldId] = $label . ' contains an invalid selection.';
            } elseif ($type === 'signature' && !str_starts_with($rawValue, 'data:image/png;base64,')) {
                $errors[$fieldId] = $label . ' contains an invalid signature.';
            }
        }

        $values[$fieldId] = $rawValue;
    }

    return [$errors, $values];
}

function getFormStatusBadgeClass(string $status): string
{
    switch ($status) {
        case 'active':
            return 'success';
        case 'draft':
            return 'warning';
        case 'archived':
            return 'secondary';
        default:
            return 'info';
    }
}
