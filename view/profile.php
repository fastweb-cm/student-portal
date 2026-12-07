<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../controller/class_lib.php';

use App\Auth\AuthManager;

/**
 * Fetch a single associative row from a mysqli_stmt without requiring mysqlnd.
 *
 * @return array<string, mixed>|null
 */
function fetchSingleAssoc(mysqli_stmt $stmt): ?array
{
    $stmt->store_result();
    if ($stmt->num_rows < 1) {
        $stmt->free_result();
        return null;
    }

    $meta = $stmt->result_metadata();
    if (!$meta) {
        $stmt->free_result();
        return null;
    }

    $row = [];
    $bindParams = [];
    while ($field = $meta->fetch_field()) {
        $row[$field->name] = null;
        $bindParams[] = &$row[$field->name];
    }
    $meta->free();

    $stmt->bind_result(...$bindParams);
    $fetched = $stmt->fetch();
    $stmt->free_result();

    if ($fetched !== true) {
        return null;
    }

    return $row;
}

$auth = new AuthManager($link);
if (!$auth->isAuthenticated()) {
    header('Location: index.php?loginrequest=1');
    exit;
}

$role = (string) ($_SESSION['role'] ?? 'Student');
$isStudent = ($role === 'Student');
$activeTab = (string) ($_GET['tab'] ?? 'overview');

$profile = [];
$titles = [];
$restriction = null;

if ($isStudent) {
    $matnum = trim((string) ($_SESSION['matnum'] ?? $_SESSION['sregnum'] ?? ''));
    $credId = (int) ($_SESSION['credential_id'] ?? 0);

    if ($matnum === '' && $credId > 0) {
        $stmtC = $link->prepare('SELECT matnum FROM tbl_studentcredentials WHERE credentialid = ? LIMIT 1');
        if ($stmtC) {
            $stmtC->bind_param('i', $credId);
            $stmtC->execute();
            $cRow = fetchSingleAssoc($stmtC);
            $stmtC->close();
            if ($cRow) {
                $matnum = trim((string) ($cRow['matnum'] ?? ''));
            }
        }
    }

    if ($matnum !== '') {
        $stmt = $link->prepare(
            'SELECT u.*,
                    c.credentialid,
                    c.matnum AS cred_matnum,
                    c.email AS cred_email,
                    c.tel AS cred_tel,
                    c.status AS cred_status,
                    c.prooffilepath
             FROM tbl_uploadstudents u
             LEFT JOIN tbl_studentcredentials c
               ON LOWER(c.matnum) = LOWER(u.matriculationno)
             WHERE LOWER(u.matriculationno) = LOWER(?)
             LIMIT 1'
        );
        if ($stmt) {
            $stmt->bind_param('s', $matnum);
            $stmt->execute();
            $profile = fetchSingleAssoc($stmt) ?? [];
            $stmt->close();
        }

        if (empty($profile)) {
            $stmtFallback = $link->prepare(
                'SELECT credentialid, matnum AS matriculationno, email AS cred_email, tel AS cred_tel, status AS cred_status, prooffilepath
                 FROM tbl_studentcredentials
                 WHERE LOWER(matnum) = LOWER(?)
                 LIMIT 1'
            );
            if ($stmtFallback) {
                $stmtFallback->bind_param('s', $matnum);
                $stmtFallback->execute();
                $profile = fetchSingleAssoc($stmtFallback) ?? [];
                $stmtFallback->close();
            }
        }

        $stmtRes = $link->prepare(
            "SELECT reason, status, datecreated
             FROM tbl_restrictedstudents
             WHERE LOWER(matnum) = LOWER(?) AND status = 'restricted'
             ORDER BY rsid DESC LIMIT 1"
        );
        if ($stmtRes) {
            $stmtRes->bind_param('s', $matnum);
            $stmtRes->execute();
            $restriction = fetchSingleAssoc($stmtRes);
            $stmtRes->close();
        }
    }
} else {
    $tid = (int) ($_SESSION['tid'] ?? $_SESSION['auth_user_id'] ?? 0);
    $stmt = $link->prepare(
        'SELECT t.*, r.role AS role_name, ti.title AS title_name
         FROM teacher t
         LEFT JOIN role r ON r.roleid = t.roleid
         LEFT JOIN title ti ON ti.titleid = t.ttitleid
         WHERE t.teacherid = ?
         LIMIT 1'
    );
    if ($stmt) {
        $stmt->bind_param('i', $tid);
        $stmt->execute();
        $profile = fetchSingleAssoc($stmt) ?? [];
        $stmt->close();
    }

    $resTitles = $link->query('SELECT titleid, title FROM title ORDER BY title ASC');
    if ($resTitles) {
        while ($tRow = $resTitles->fetch_assoc()) {
            $titles[] = $tRow;
        }
    }
}

$e = static fn (?string $v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$cleanText = static function (?string $v): string {
    $str = (string) ($v ?? '');
    $str = preg_replace('/<br\s*\/?>/i', ' ', $str) ?? $str;
    $str = preg_replace('/\s+/', ' ', strip_tags($str)) ?? $str;
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
};

$displayName = $isStudent
    ? trim((string) ($profile['fullnames'] ?? (($_SESSION['surname'] ?? '') . ' ' . ($_SESSION['othernames'] ?? ''))))
    : trim(((string) ($profile['title_name'] ?? '')) . ' ' . ((string) ($profile['tsurname'] ?? '')) . ' ' . ((string) ($profile['tothernames'] ?? '')));

$avatarSrc = 'assets/defaults/default-avatar.png';
if ($isStudent && !empty($profile['prooffilepath'])) {
    $avatarFile = basename((string) $profile['prooffilepath']);
    if ($avatarFile !== '' && is_file(__DIR__ . '/../assets/uploads/avatars/' . $avatarFile)) {
        $avatarSrc = 'assets/uploads/avatars/' . $avatarFile;
    }
} elseif (!$isStudent && !empty($profile['tphoto'])) {
    $avatarSrc = 'data:image/jpeg;base64,' . base64_encode((string) $profile['tphoto']);
}

$pwdDraft = $_SESSION['profile_pwd_draft'] ?? [];
$draftCurrentPwd = (string) ($pwdDraft['current_password'] ?? '');
$draftNewPwd = (string) ($pwdDraft['password'] ?? '');
$draftConfirmPwd = (string) ($pwdDraft['cpassword'] ?? '');
unset($_SESSION['profile_pwd_draft']);
?>

<?php if ($isStudent && $restriction): ?>
    <div class="alert alert-warning mb-2" role="alert">
        <strong>Account Restriction Notice:</strong> <?= $cleanText((string) $restriction['reason']) ?>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Left Summary Card -->
    <div class="col-md-4 mb-2">
        <div class="card text-center p-2">
            <img src="<?= $e($avatarSrc) ?>" alt="Profile Photo" class="rounded-circle mx-auto mb-1" style="width:110px;height:110px;object-fit:cover;">
            <h5 class="mb-25"><?= $cleanText($displayName !== '' ? $displayName : $role) ?></h5>
            <?php if ($isStudent): ?>
                <p class="text-muted small mb-50">Matricule: <strong><?= $cleanText((string) ($profile['matriculationno'] ?? $_SESSION['matnum'] ?? '')) ?></strong></p>
                <p class="text-muted small mb-50"><?= $cleanText((string) ($profile['programme'] ?? '')) ?></p>
                <p class="text-muted small mb-50"><?= $cleanText((string) ($profile['option'] ?? '')) ?></p>
                <p class="text-muted small mb-0">Credential Status: <strong><?= $cleanText((string) ($profile['cred_status'] ?? 'active')) ?></strong></p>
            <?php else: ?>
                <p class="text-muted small mb-50">Staff Code: <strong><?= $cleanText((string) ($profile['tregnum'] ?? '')) ?></strong></p>
                <p class="text-muted small mb-50">Username: <strong><?= $cleanText((string) ($profile['tusername'] ?? '')) ?></strong></p>
                <p class="text-muted small mb-0">Position: <strong><?= $cleanText((string) ($profile['positionheld'] ?? $profile['role_name'] ?? $role)) ?></strong></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Forms Card -->
    <div class="col-md-8">
        <ul class="nav nav-tabs mb-2" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'overview' ? 'active' : '' ?>" data-toggle="tab" href="#tab-overview">Overview</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'edit' ? 'active' : '' ?>" data-toggle="tab" href="#tab-edit">Edit Details</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'photo' ? 'active' : '' ?>" data-toggle="tab" href="#tab-photo">Profile Photo</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'security' ? 'active' : '' ?>" data-toggle="tab" href="#tab-security">Change Password</a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Overview (Read-only) -->
            <div class="tab-pane <?= $activeTab === 'overview' ? 'active show' : '' ?>" id="tab-overview">
                <div class="card p-2">
                    <?php if ($isStudent): ?>
                        <div class="row small">
                            <div class="col-sm-6 mb-1"><strong>Matricule:</strong> <?= $cleanText((string) ($profile['matriculationno'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Gender:</strong> <?= $cleanText((string) ($profile['gender'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Faculty:</strong> <?= $cleanText((string) ($profile['faculty'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Department:</strong> <?= $cleanText((string) ($profile['department'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Programme:</strong> <?= $cleanText((string) ($profile['programme'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Option:</strong> <?= $cleanText((string) ($profile['option'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Date of Birth:</strong> <?= $cleanText((string) ($profile['dob'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Place of Birth:</strong> <?= $cleanText((string) ($profile['pob'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Admission Date:</strong> <?= $cleanText((string) ($profile['admissiondate'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Email:</strong> <?= $cleanText((string) ($profile['cred_email'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Telephone:</strong> <?= $cleanText((string) ($profile['cred_tel'] ?? '')) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="row small">
                            <div class="col-sm-6 mb-1"><strong>Staff Code:</strong> <?= $cleanText((string) ($profile['tregnum'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Username:</strong> <?= $cleanText((string) ($profile['tusername'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Qualification:</strong> <?= $cleanText((string) ($profile['qualification'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Position Held:</strong> <?= $cleanText((string) ($profile['positionheld'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Email:</strong> <?= $cleanText((string) ($profile['email'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Telephone:</strong> <?= $cleanText((string) ($profile['telephone'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>School Code:</strong> <?= $cleanText((string) ($profile['associatedschoolcode'] ?? '')) ?></div>
                            <div class="col-sm-6 mb-1"><strong>Login Access:</strong> <?= ((int) ($profile['canlogin'] ?? 0)) === 1 ? 'Enabled' : 'Disabled' ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Edit Profile -->
            <div class="tab-pane <?= $activeTab === 'edit' ? 'active show' : '' ?>" id="tab-edit">
                <div class="card p-2">
                    <form action="controller/profile_action.php" method="post">
                        <input type="hidden" name="action" value="update_profile">
                        <?php if ($isStudent): ?>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= $cleanText((string) ($profile['cred_email'] ?? '')) ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Telephone</label>
                                    <input type="text" name="tel" class="form-control" value="<?= $cleanText((string) ($profile['cred_tel'] ?? '')) ?>">
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label>Title</label>
                                    <select name="ttitleid" class="form-control">
                                        <option value="0">-- Select --</option>
                                        <?php foreach ($titles as $t): ?>
                                            <option value="<?= (int) $t['titleid'] ?>" <?= ((int) ($profile['ttitleid'] ?? 0)) === (int) $t['titleid'] ? 'selected' : '' ?>>
                                                <?= $cleanText((string) $t['title']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Surname *</label>
                                    <input type="text" name="tsurname" class="form-control" value="<?= $cleanText((string) ($profile['tsurname'] ?? '')) ?>" required>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Other Names</label>
                                    <input type="text" name="tothernames" class="form-control" value="<?= $cleanText((string) ($profile['tothernames'] ?? '')) ?>">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= $cleanText((string) ($profile['email'] ?? '')) ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Telephone</label>
                                    <input type="text" name="telephone" class="form-control" value="<?= $cleanText((string) ($profile['telephone'] ?? '')) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Qualification</label>
                                <input type="text" name="qualification" class="form-control" value="<?= $cleanText((string) ($profile['qualification'] ?? '')) ?>">
                            </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Profile Photo Upload (Student -> uploads/avatars/<filename> in prooffilepath, Staff -> teacher.tphoto) -->
            <div class="tab-pane <?= $activeTab === 'photo' ? 'active show' : '' ?>" id="tab-photo">
                <div class="card p-2">
                    <form action="controller/profile_action.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_photo">
                        <div class="form-group">
                            <label>Choose Photo (JPG, PNG, WEBP — max 2MB)</label>
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="form-control-file" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Upload Photo</button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="tab-pane <?= $activeTab === 'security' ? 'active show' : '' ?>" id="tab-security">
                <div class="card p-2">
                    <form action="controller/profile_action.php" method="post">
                        <input type="hidden" name="action" value="change_password">

                        <fieldset class="form-label-group form-group position-relative has-icon-left">
                            <input type="password"
                                   class="form-control pr-3"
                                   id="profile-current-password"
                                   name="current_password"
                                   value="<?= $e($draftCurrentPwd) ?>"
                                   placeholder="Current Password"
                                   required>
                            <div class="form-control-position">
                                <i class="feather icon-lock"></i>
                            </div>
                            <button type="button"
                                    class="password-toggle-icon"
                                    data-toggle="password"
                                    data-target="#profile-current-password"
                                    aria-label="Show password"
                                    aria-pressed="false">
                                <i class="feather icon-eye"></i>
                            </button>
                            <label for="profile-current-password">Current Password *</label>
                        </fieldset>

                        <div class="row">
                            <div class="col-md-6 col-12">
                                <fieldset class="form-label-group form-group position-relative has-icon-left">
                                    <input type="password"
                                           class="form-control pr-3"
                                           id="profile-new-password"
                                           name="password"
                                           value="<?= $e($draftNewPwd) ?>"
                                           placeholder="New Password"
                                           minlength="6"
                                           required>
                                    <div class="form-control-position">
                                        <i class="feather icon-lock"></i>
                                    </div>
                                    <button type="button"
                                            class="password-toggle-icon"
                                            data-toggle="password"
                                            data-target="#profile-new-password"
                                            aria-label="Show password"
                                            aria-pressed="false">
                                        <i class="feather icon-eye"></i>
                                    </button>
                                    <label for="profile-new-password">New Password *</label>
                                </fieldset>
                            </div>
                            <div class="col-md-6 col-12">
                                <fieldset class="form-label-group form-group position-relative has-icon-left">
                                    <input type="password"
                                           class="form-control pr-3"
                                           id="profile-cpassword"
                                           name="cpassword"
                                           value="<?= $e($draftConfirmPwd) ?>"
                                           placeholder="Confirm Password"
                                           data-password-match="#profile-new-password"
                                           data-password-feedback="#profile-password-match-msg"
                                           minlength="6"
                                           required>
                                    <div class="form-control-position">
                                        <i class="feather icon-lock"></i>
                                    </div>
                                    <button type="button"
                                            class="password-toggle-icon"
                                            data-toggle="password"
                                            data-target="#profile-cpassword"
                                            aria-label="Show password"
                                            aria-pressed="false">
                                        <i class="feather icon-eye"></i>
                                    </button>
                                    <label for="profile-cpassword">Confirm Password *</label>
                                    <small id="profile-password-match-msg" class="d-block small" aria-live="polite"></small>
                                </fieldset>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
