<?php

declare(strict_types=1);

if (!isset($link) || !($link instanceof mysqli)) {
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    return;
}

require_once __DIR__ . '/../model/result_release.php';

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

// Load distinct academic scopes from tbl_uploadstudents to prevent typos/mismatches
$faculties = [];
$departments = [];
$programmes = [];

if ($resF = @$link->query("SELECT DISTINCT TRIM(faculty) AS val FROM tbl_uploadstudents WHERE TRIM(faculty) <> '' ORDER BY val ASC")) {
    while ($row = $resF->fetch_object()) {
        $faculties[] = (string) $row->val;
    }
    $resF->free();
}
if ($resD = @$link->query("SELECT DISTINCT TRIM(department) AS val FROM tbl_uploadstudents WHERE TRIM(department) <> '' ORDER BY val ASC")) {
    while ($row = $resD->fetch_object()) {
        $departments[] = (string) $row->val;
    }
    $resD->free();
}
if ($resP = @$link->query("SELECT DISTINCT TRIM(programme) AS val FROM tbl_uploadstudents WHERE TRIM(programme) <> '' ORDER BY val ASC")) {
    while ($row = $resP->fetch_object()) {
        $programmes[] = (string) $row->val;
    }
    $resP->free();
}

// Default academic year & semester
$defaultYear = '';
$defaultSem = 1;
if ($resAy = @$link->query("SELECT CONCAT(startyear, '/', endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1")) {
    if ($ayRow = $resAy->fetch_object()) {
        $defaultYear = (string) ($ayRow->acadyear ?? '');
        $defaultSem = (int) ($ayRow->semester ?? 1);
    }
    $resAy->free();
}

$releases = [];
$sqlRel = 'SELECT release_id, acadyear, semester, faculty, department, programme, is_published, published_at, remarks, updated_at
           FROM tbl_result_releases
           ORDER BY acadyear DESC, semester DESC, faculty ASC, department ASC, programme ASC';
if ($resR = @$link->query($sqlRel)) {
    while ($r = $resR->fetch_object()) {
        $releases[] = [
            'release_id' => (int) $r->release_id,
            'acadyear' => (string) $r->acadyear,
            'semester' => (int) $r->semester,
            'faculty' => (string) $r->faculty,
            'department' => (string) $r->department,
            'programme' => (string) $r->programme,
            'is_published' => (int) $r->is_published === 1,
            'published_at' => (string) ($r->published_at ?? ''),
            'remarks' => (string) ($r->remarks ?? ''),
            'updated_at' => (string) ($r->updated_at ?? ''),
        ];
    }
    $resR->free();
}

$semLabels = [
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit Semester',
];
?>

<section id="result-releases-section">
    <div class="row match-height">
        <div class="col-lg-4 col-md-5 col-12 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h4 class="card-title mb-0 font-weight-bold text-primary">Publish / Gate Results</h4>
                </div>
                <div class="card-body">
                    <form action="controller/admin.saveresultrelease.php" method="post">
                        <div class="form-group">
                            <label for="rel_acadyear" class="font-weight-bold">Academic Year *</label>
                            <input
                                type="text"
                                id="rel_acadyear"
                                name="acadyear"
                                class="form-control"
                                value="<?= $e($defaultYear) ?>"
                                placeholder="e.g. 2025/2026"
                                required
                            />
                        </div>

                        <div class="form-group">
                            <label for="rel_semester" class="font-weight-bold">Semester *</label>
                            <select id="rel_semester" name="semester" class="form-control" required>
                                <?php foreach ($semLabels as $sNum => $sName): ?>
                                    <option value="<?= $sNum ?>" <?= $defaultSem === $sNum ? 'selected' : '' ?>>
                                        <?= $e($sName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="rel_faculty" class="font-weight-bold">Faculty / School</label>
                            <select id="rel_faculty" name="faculty" class="form-control">
                                <option value="">-- All Faculties --</option>
                                <?php foreach ($faculties as $fac): ?>
                                    <option value="<?= $e($fac) ?>"><?= $e($fac) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="rel_department" class="font-weight-bold">Department</label>
                            <select id="rel_department" name="department" class="form-control">
                                <option value="">-- All Departments --</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $e($dept) ?>"><?= $e($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="rel_programme" class="font-weight-bold">Programme</label>
                            <select id="rel_programme" name="programme" class="form-control">
                                <option value="">-- All Programmes --</option>
                                <?php foreach ($programmes as $prog): ?>
                                    <option value="<?= $e($prog) ?>"><?= $e($prog) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Leave scope fields blank to apply across broader groups. Specific rules override broader ones.</small>
                        </div>

                        <div class="form-group">
                            <label for="rel_status" class="font-weight-bold">Publication Status *</label>
                            <select id="rel_status" name="is_published" class="form-control" required>
                                <option value="1">Published (Visible to Students)</option>
                                <option value="0">Unpublished / Hold (Hidden from Students)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="rel_remarks" class="font-weight-bold">Remarks (Optional)</label>
                            <input
                                type="text"
                                id="rel_remarks"
                                name="remarks"
                                class="form-control"
                                maxlength="255"
                                placeholder="e.g. Senate approved Sem 1 release"
                            />
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="feather icon-check-circle mr-1"></i> Save Release Rule
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-7 col-12 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0 font-weight-bold">Result Release Rules</h4>
                    <span class="badge badge-light border"><?= count($releases) ?> Rules</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Scope</th>
                                    <th>Status</th>
                                    <th>Updated</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($releases)): ?>
                                    <?php foreach ($releases as $rel): ?>
                                        <?php
                                        $scopeBits = [];
                                        if ($rel['faculty'] !== '') {
                                            $scopeBits[] = '<strong>Fac:</strong> ' . $e($rel['faculty']);
                                        }
                                        if ($rel['department'] !== '') {
                                            $scopeBits[] = '<strong>Dept:</strong> ' . $e($rel['department']);
                                        }
                                        if ($rel['programme'] !== '') {
                                            $scopeBits[] = '<strong>Prog:</strong> ' . $e($rel['programme']);
                                        }
                                        $scopeHtml = !empty($scopeBits)
                                            ? implode('<br>', $scopeBits)
                                            : '<span class="text-muted">All Faculties &amp; Programmes</span>';
                                        ?>
                                        <tr>
                                            <td class="text-nowrap">
                                                <strong><?= $e($rel['acadyear']) ?></strong><br>
                                                <small class="text-muted"><?= $e($semLabels[$rel['semester']] ?? ('Sem ' . $rel['semester'])) ?></small>
                                            </td>
                                            <td>
                                                <?= $scopeHtml ?>
                                                <?php if ($rel['remarks'] !== ''): ?>
                                                    <br><small class="text-info"><?= $e($rel['remarks']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap">
                                                <?php if ($rel['is_published']): ?>
                                                    <span class="badge badge-success">Published</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Unpublished</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap">
                                                <small><?= $e(substr($rel['updated_at'], 0, 16)) ?></small>
                                            </td>
                                            <td class="text-right text-nowrap">
                                                <form action="controller/admin.saveresultrelease.php" method="post" class="d-inline">
                                                    <input type="hidden" name="acadyear" value="<?= $e($rel['acadyear']) ?>">
                                                    <input type="hidden" name="semester" value="<?= (int) $rel['semester'] ?>">
                                                    <input type="hidden" name="faculty" value="<?= $e($rel['faculty']) ?>">
                                                    <input type="hidden" name="department" value="<?= $e($rel['department']) ?>">
                                                    <input type="hidden" name="programme" value="<?= $e($rel['programme']) ?>">
                                                    <input type="hidden" name="remarks" value="<?= $e($rel['remarks']) ?>">
                                                    <input type="hidden" name="is_published" value="<?= $rel['is_published'] ? '0' : '1' ?>">
                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm <?= $rel['is_published'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                                    >
                                                        <?= $rel['is_published'] ? 'Unpublish' : 'Publish' ?>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No release rules configured yet. Student result slips remain gated until published.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
