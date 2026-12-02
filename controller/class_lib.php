<?php

date_default_timezone_set('Africa/Douala');
require_once __DIR__ . '/../model/rcs_config.php';

class Login
{
    public $username;
    public $password;
    public $studentid;
    public $teacherid;
    public $surname;
    public $othernames;
    public $position;
    public $regnum;
    public $success;
    public $encryptid; //use in session variable to reverse encryptions
    public $canlogin; //determine if this user can login

    public function Authenticate($user, $pwd, $category = 0) //category admin or student or teacher
    {
        include('../model/rcs_config.php');

        $rawPwd = (string) $pwd;
        $sha1Pwd = sha1($rawPwd);

        if ($category == 'Student') {
            $stmtStu = mysqli_prepare(
                $link,
                'SELECT studentid, matriculationno, fullnames, password
                 FROM tbl_uploadstudents
                 WHERE LOWER(matriculationno) = LOWER(?)
                 LIMIT 1'
            );
            $row = null;
            if ($stmtStu) {
                $userStr = (string) $user;
                mysqli_stmt_bind_param($stmtStu, 's', $userStr);
                mysqli_stmt_execute($stmtStu);
                $res = mysqli_stmt_get_result($stmtStu);
                $row = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmtStu);
            }

            if ($row && (int) ($row['studentid'] ?? 0) > 0) {
                $storedHash = (string) ($row['password'] ?? '');
                $isModernHash = str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2');

                $valid = $isModernHash
                    ? password_verify($rawPwd, $storedHash)
                    : ($storedHash !== '' && hash_equals($storedHash, $sha1Pwd));

                if ($valid) {
                    if (!$isModernHash) {
                        $upgradedHash = password_hash($rawPwd, PASSWORD_DEFAULT);
                        $sid = (int) $row['studentid'];
                        $stmtUpd = mysqli_prepare($link, 'UPDATE tbl_uploadstudents SET password = ? WHERE studentid = ?');
                        if ($stmtUpd) {
                            mysqli_stmt_bind_param($stmtUpd, 'si', $upgradedHash, $sid);
                            mysqli_stmt_execute($stmtUpd);
                            mysqli_stmt_close($stmtUpd);
                        }
                    }

                    $this->studentid = (int) $row['studentid'];
                    $this->surname = (string) ($row['fullnames'] ?? '');
                    $this->othernames = '';
                    $this->position = 'Student';
                    $this->regnum = (string) ($row['matriculationno'] ?? '');

                    $this->teacherid = 0;
                    $this->encryptid = (int) $row['studentid'];
                    $this->canlogin = 1;
                    $this->success = true;
                    return true;
                }
            }

            $this->success = false;
            return false;
        } else {
            $safeUser = mysqli_real_escape_string($link, (string) $user);
            $query = "SELECT a.teacherid, a.tusername AS username, b.role, a.tsurname, a.tothernames, a.positionheld, a.tregnum, a.canlogin, a.tpassword
                      FROM teacher a, role b
                      WHERE a.roleid = b.roleid AND a.tusername = '{$safeUser}'
                      LIMIT 1";

            $result = mysqli_query($link, $query);
            $row = $result ? mysqli_fetch_assoc($result) : null;

            if ($row && (int) ($row['teacherid'] ?? 0) > 0) {
                $storedHash = (string) ($row['tpassword'] ?? '');
                $isModernHash = str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2');

                $valid = $isModernHash
                    ? password_verify($rawPwd, $storedHash)
                    : ($storedHash !== '' && hash_equals($storedHash, $sha1Pwd));

                if ($valid) {
                    // Upgrade legacy sha1 tpassword to password_hash on login
                    if (!$isModernHash) {
                        $upgradedHash = password_hash($rawPwd, PASSWORD_DEFAULT);
                        $tid = (int) $row['teacherid'];
                        $stmtUpd = mysqli_prepare($link, 'UPDATE teacher SET tpassword = ? WHERE teacherid = ?');
                        if ($stmtUpd) {
                            mysqli_stmt_bind_param($stmtUpd, 'si', $upgradedHash, $tid);
                            mysqli_stmt_execute($stmtUpd);
                            mysqli_stmt_close($stmtUpd);
                        }
                    }

                    $this->teacherid = (int) $row['teacherid'];
                    $this->surname = $row['tsurname'];
                    $this->othernames = $row['tothernames'];
                    $this->position = $row['role'];
                    $this->regnum = $row['tregnum'];
                    $this->encryptid = (int) $row['teacherid'];
                    $this->studentid = 0;
                    $this->canlogin = (int) ($row['canlogin'] ?? 0);
                    $this->success = true;
                    return true;
                }
            }

            $this->success = false;
            return false;
        }
    }
} // end of login class

function generatePassword()
{
    $length = 6;

    // start with a blank password
    $password = '';

    // define possible characters - any character in this string can be
    // picked for use in the password, so if you want to put vowels back in
    // or add special characters such as exclamation marks, this is where
    // you should do it
    $possible = '2346789bcdfghjkmnpqrtvwxyzBCDFGHJKLMNPQRTVWXYZ';

    // we refer to the length of $possible a few times, so let's grab it now
    $maxlength = strlen($possible);

    // check for length overflow and truncate if necessary
    if ($length > $maxlength) {
        $length = $maxlength;
    }

    // set up a counter for how many characters are in the password so far
    $i = 0;

    // add random characters to $password until $length is reached
    while ($i < $length) {
        // pick a random character from the possible ones
        $char = substr($possible, mt_rand(0, $maxlength - 1), 1);

        // have we already used this character in $password?
        if (!strstr($password, $char)) {
            // no, so it's OK to add it onto the end of whatever we've already got...
            $password .= $char;
            // ... and increase the counter by one
            $i++;
        }
    }

    // done!
    return $password;
}
