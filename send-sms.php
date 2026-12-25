<?php
require_once './school_data.php';
include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Prepare a short message for a parent or guardian.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Preview only: no SMS is sent. Connect an SMS service to deliver messages.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Send SMS</h3>
    </div>
    <form id="sms-form">
        <div class="card-body">
            <div class="form-group">
                <label for="sms-recipient">Recipient</label>
                <select class="form-control" id="sms-recipient" name="recipient" required>
                    <option value="">Choose a parent or guardian</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?= htmlspecialchars($student['guardian'] . ' (' . $student['phone'] . ')', ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($student['guardian'] . ' - ' . $student['name'] . ' (' . $student['phone'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="sms-message">Message</label>
                <textarea class="form-control" id="sms-message" name="message" rows="4" maxlength="160" required
                    placeholder="Write a short message..."></textarea>
                <small class="form-text text-muted"><span id="sms-character-count">0</span>/160 characters</small>
            </div>
            <div id="sms-preview" class="alert alert-secondary mb-0" hidden>
                <h5><i class="fas fa-comment-alt mr-1"></i> Message preview</h5>
                <p class="mb-1"><strong>To:</strong> <span id="preview-recipient"></span></p>
                <p class="mb-0" id="preview-message-text"></p>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-eye mr-1"></i> Preview message
            </button>
        </div>
    </form>
</div>

<script>
    (function () {
        var form = document.getElementById('sms-form');
        var message = document.getElementById('sms-message');
        var preview = document.getElementById('sms-preview');
        var count = document.getElementById('sms-character-count');

        message.addEventListener('input', function () {
            count.textContent = message.value.length;
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            document.getElementById('preview-recipient').textContent =
                document.getElementById('sms-recipient').value;
            document.getElementById('preview-message-text').textContent = message.value;
            preview.hidden = false;
        });
    }());
</script>

<?php include './footer.php'; ?>
