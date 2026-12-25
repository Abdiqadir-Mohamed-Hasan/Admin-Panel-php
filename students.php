<?php
require_once './school_data.php';

$activeCount = count(array_filter($students, function ($student) {
    return $student['status'] === 'Active';
}));
$gradeCount = count(array_unique(array_column($students, 'grade')));

include './header.php';
?>

<div class="content-header px-0 pt-0">
    <div class="container-fluid px-0">
        <p class="text-muted mb-3">View student details and find a student by name, grade, or ID.</p>
        <div class="alert alert-info py-2" role="note">
            <i class="fas fa-info-circle mr-1"></i>
            Example records are shown. Connect your school database to use real student information.
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3><?= count($students) ?></h3>
                <p>Students listed</p>
            </div>
            <div class="icon"><i class="fas fa-user-graduate"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-success">
            <div class="inner">
                <h3><?= $activeCount ?></h3>
                <p>Active students</p>
            </div>
            <div class="icon"><i class="fas fa-user-check"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?= $gradeCount ?></h3>
                <p>Grades represented</p>
            </div>
            <div class="icon"><i class="fas fa-chalkboard"></i></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Student list</h3>
        <div class="card-tools d-flex">
            <label class="sr-only" for="student-search">Search students</label>
            <input id="student-search" class="form-control form-control-sm mr-2" type="search"
                placeholder="Search students..." aria-label="Search students">
            <label class="sr-only" for="grade-filter">Filter by grade</label>
            <select id="grade-filter" class="form-control form-control-sm" aria-label="Filter by grade">
                <option value="">All grades</option>
                <?php foreach (array_unique(array_column($students, 'grade')) as $grade): ?>
                    <option value="<?= htmlspecialchars($grade, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($grade, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="students-table">
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student name</th>
                        <th>Grade</th>
                        <th>Guardian</th>
                        <th>Phone</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= htmlspecialchars($student['id'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="font-weight-bold"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($student['grade'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($student['guardian'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($student['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge badge-<?= $student['status'] === 'Active' ? 'success' : 'warning' ?>"><?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="students-empty" hidden>
                        <td colspan="6" class="text-center text-muted py-4">No students match your search.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        var search = document.getElementById('student-search');
        var gradeFilter = document.getElementById('grade-filter');
        var rows = Array.prototype.slice.call(document.querySelectorAll('#students-table tbody tr:not(#students-empty)'));
        var emptyRow = document.getElementById('students-empty');

        function filterStudents() {
            var query = search.value.trim().toLowerCase();
            var grade = gradeFilter.value;
            var visibleCount = 0;

            rows.forEach(function (row) {
                var matchesQuery = row.textContent.toLowerCase().indexOf(query) !== -1;
                var matchesGrade = !grade || row.cells[2].textContent.trim() === grade;
                row.hidden = !matchesQuery || !matchesGrade;
                if (!row.hidden) visibleCount++;
            });

            emptyRow.hidden = visibleCount > 0;
        }

        search.addEventListener('input', filterStudents);
        gradeFilter.addEventListener('change', filterStudents);
    }());
</script>

<?php include './footer.php'; ?>
