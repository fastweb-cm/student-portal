<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';

use App\Auth\AuthManager;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if (!$auth->isAuthenticated() || (!$auth->hasRole('Admin') && (int) ($_SESSION['aid'] ?? 0) <= 0)) {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0">Unauthorized access.</div>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<div class="alert alert-warning mb-0">Invalid request method.</div>';
    exit;
}

$studentId = (int) ($_POST['id'] ?? 0);
if ($studentId <= 0) {
    echo '<div class="alert alert-warning mb-0">No valid student selected.</div>';
    exit;
}

$stmt = $link->prepare(
    'SELECT a.credentialid,
            b.matriculationno AS matnum,
            a.email,
            a.tel,
            a.activationcode,
            a.status,
            b.fullnames,
            b.studentid
     FROM tbl_studentcredentials a
     RIGHT JOIN tbl_uploadstudents b ON (a.matnum = b.matriculationno)
     WHERE b.studentid = ?
     LIMIT 1'
);

$row = null;
if ($stmt) {
    $stmt->bind_param('i', $studentId);
    $stmt->execute();

    $colCredentialId = null;
    $colMatnum = null;
    $colEmail = null;
    $colTel = null;
    $colActivationCode = null;
    $colStatus = null;
    $colFullnames = null;
    $colStudentId = null;

    $stmt->bind_result(
        $colCredentialId,
        $colMatnum,
        $colEmail,
        $colTel,
        $colActivationCode,
        $colStatus,
        $colFullnames,
        $colStudentId
    );

    if ($stmt->fetch() === true) {
        $row = [
            'credentialid' => $colCredentialId,
            'matnum' => $colMatnum,
            'email' => $colEmail,
            'tel' => $colTel,
            'activationcode' => $colActivationCode,
            'status' => $colStatus,
            'fullnames' => $colFullnames,
            'studentid' => $colStudentId,
        ];
    }

    $stmt->close();
}

if (!$row) {
    echo '<div class="alert alert-secondary mb-0">No student credential record found.</div>';
    exit;
}

$credentialId = (int) ($row['credentialid'] ?? 0);
$credLabel = $credentialId > 0 ? 'Update Credential' : 'Create Credential';
$matnum = (string) ($row['matnum'] ?? '');
$fullnames = strtoupper(urldecode((string) ($row['fullnames'] ?? '')));
$email = (string) ($row['email'] ?? '');
$tel = (string) ($row['tel'] ?? '');
$status = (string) ($row['status'] ?? '');

$eFullnames = htmlspecialchars($fullnames, ENT_QUOTES, 'UTF-8');
$eMatnum = htmlspecialchars($matnum, ENT_QUOTES, 'UTF-8');
$eStatus = htmlspecialchars($status !== '' ? $status : 'Not Registered', ENT_QUOTES, 'UTF-8');
$eEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$eTel = htmlspecialchars($tel, ENT_QUOTES, 'UTF-8');
?>
<style>
    .bold {
        font-weight: bold;
    }
</style>

<form action="controller/action.updatestudentcredentials.php" method="post">
    <table class="table table-responsive mb-0">
        <tr>
            <th colspan="2" style="color:blue;">
                <span id="resultmsg" style="color:brown; font-weight:bold;"></span>
            </th>
        </tr>
        <tr>
            <td class="bold">Student Name:</td>
            <td><?php echo $eFullnames; ?></td>
        </tr>
        <tr>
            <td class="bold">Registration #:</td>
            <td><?php echo $eMatnum; ?></td>
        </tr>
        <tr>
            <td class="bold">Account Status:</td>
            <td><?php echo $eStatus; ?></td>
        </tr>
        <tr>
            <td class="bold">Email:</td>
            <td>
                <input class="form-control" name="email" type="email" value="<?php echo $eEmail; ?>" required />
                <input type="hidden" name="credentialid" value="<?php echo $credentialId; ?>" />
                <input type="hidden" name="matnum" value="<?php echo $eMatnum; ?>" />
            </td>
        </tr>
        <tr>
            <td class="bold">Telephone:</td>
            <td>
                <input type="text" class="form-control" name="tel" value="<?php echo $eTel; ?>" />
            </td>
        </tr>
        <tr>
            <td class="bold"></td>
            <td>
                <button type="submit" name="btncredential" class="btn btn-success">
                    <?php echo htmlspecialchars($credLabel, ENT_QUOTES, 'UTF-8'); ?>
                </button>
            </td>
        </tr>
        <?php if ($credentialId > 0 && $status === 'activate'): ?>
        <tr>
            <td class="bold"></td>
            <td>
                <button type="button"
                        class="btn btn-warning btn-resend-activation"
                        data-credentialid="<?php echo $credentialId; ?>"
                        data-email="<?php echo $eEmail; ?>"
                        data-fullnames="<?php echo $eFullnames; ?>">
                    Resend Activation Email
                </button>
                <span id="activationprogress" style="color:green; font-weight:bold;"></span>
            </td>
        </tr>
        <?php endif; ?>
        <?php if ($credentialId > 0 && $status === 'active'): ?>
        <tr>
            <td class="bold"></td>
            <td>
                <button type="button"
                        class="btn btn-danger btn-reset-password"
                        data-credentialid="<?php echo $credentialId; ?>"
                        data-email="<?php echo $eEmail; ?>"
                        data-fullnames="<?php echo $eFullnames; ?>">
                    Reset Password
                </button>
                <span id="resetprogress" style="color:green; font-weight:bold;"></span>
            </td>
        </tr>
        <?php endif; ?>
    </table>
</form>
