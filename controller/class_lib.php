<?php

date_default_timezone_set("Africa/Douala");
include("../model/rcs_config.php");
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
        include("../model/rcs_config.php");
        $pwd = sha1($pwd);
        if ($category == "Student") {
            $query = "select a.studentid,a.sregnum as username, a.surname, a.othernames from student a where a.sregnum='$user'  and a.spassword='$pwd' and a.sstatusid=1";
        } else {
            $query = "select a.teacherid,a.tusername as username, b.role, a.tsurname, a.tothernames, a.positionheld,a.tregnum, a.canlogin from teacher a, role b where (a.roleid=b.roleid) AND (a.tusername='$user' and a.tpassword='$pwd')";
        }

        $result = mysqli_query($link, $query);

        $row = mysqli_fetch_row($result);


        if ($row[0] > 0) {
            if ($category == 'Student') {
                $this->studentid = $row[0];
                $this->surname = $row[3];
                $this->othernames = $row[4];
                $this->position = "Student";
                $this->regnum = $row[1];

                $this->teacherid = 0;
                $this->encryptid = $row[0];


            } else {
                //echo 'i m here'; exit;
                //print_r($row); exit;
                $this->teacherid = $row[0];
                $this->surname = $row[3];
                $this->othernames = $row[4];
                $this->position = $row[2];
                $this->regnum = $row[6];
                $this->encryptid = $row[0];
                $this->studentid = 0;
                $this->canlogin = $row[7];
            }

            $this->success = true;
            return true;
            exit;
        } else {

            $this->success = false;
            return false;
            exit;
        }
    }

}//end of login class

function generatePassword()
{

    $length = 6;

    // start with a blank password

    $password = "";



    // define possible characters - any character in this string can be

    // picked for use in the password, so if you want to put vowels back in

    // or add special characters such as exclamation marks, this is where

    // you should do it

    $possible = "2346789bcdfghjkmnpqrtvwxyzBCDFGHJKLMNPQRTVWXYZ";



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
