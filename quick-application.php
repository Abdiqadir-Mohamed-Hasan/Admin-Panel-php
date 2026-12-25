<?php include './header.php'; ?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">Enter a new student's details and review the application.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Demo form only: the preview is not saved. Connect a database to store applications.
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Quick application</h3>
    </div>
    <form id="quick-application-form">
        <div class="card-body">
            <div class="row">
                <div class="form-group col-md-6">
                    <label for="applicant-name">Student full name</label>
                    <input class="form-control" id="applicant-name" name="student_name" type="text" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="applicant-dob">Date of birth</label>
                    <input class="form-control" id="applicant-dob" name="date_of_birth" type="date" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="applicant-grade">Grade applying for</label>
                    <select class="form-control" id="applicant-grade" name="grade" required>
                        <option value="">Choose a grade</option>
                        <?php for ($grade = 1; $grade <= 12; $grade++): ?>
                            <option value="Grade <?= $grade ?>">Grade <?= $grade ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label for="guardian-name">Parent or guardian</label>
                    <input class="form-control" id="guardian-name" name="guardian_name" type="text" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="guardian-phone">Guardian phone</label>
                    <input class="form-control" id="guardian-phone" name="guardian_phone" type="tel" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="previous-school">Previous school <span class="text-muted">(optional)</span></label>
                    <input class="form-control" id="previous-school" name="previous_school" type="text">
                </div>
            </div>
            <div id="application-preview" class="alert alert-success mb-0" hidden>
                <h5><i class="fas fa-clipboard-check mr-1"></i> Application preview</h5>
                <p class="mb-1"><strong>Student:</strong> <span id="preview-student"></span></p>
                <p class="mb-1"><strong>Grade:</strong> <span id="preview-grade"></span></p>
                <p class="mb-1"><strong>Guardian:</strong> <span id="preview-guardian"></span></p>
                <p class="mb-0"><strong>Phone:</strong> <span id="preview-phone"></span></p>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-eye mr-1"></i> Preview application
            </button>
            <button type="reset" class="btn btn-default">Clear form</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var form = document.getElementById('quick-application-form');
        var preview = document.getElementById('application-preview');

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var formData = new FormData(form);
            document.getElementById('preview-student').textContent = formData.get('student_name');
            document.getElementById('preview-grade').textContent = formData.get('grade');
            document.getElementById('preview-guardian').textContent = formData.get('guardian_name');
            document.getElementById('preview-phone').textContent = formData.get('guardian_phone');
            preview.hidden = false;
        });

        form.addEventListener('reset', function () {
            preview.hidden = true;
        });
    }());
</script>

<?php include './footer.php'; ?>
