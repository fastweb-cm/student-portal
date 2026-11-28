<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class guardian
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $guardianid;   // KEY ATTR. WITH AUTOINCREMENT

    public $studentid;   // (normal Attribute)
    public $gtitle;   // (normal Attribute)
    public $gname;   // (normal Attribute)
    public $gtelephone;   // (normal Attribute)
    public $gemail;   // (normal Attribute)
    public $relationship;   // (normal Attribute)
    public $datetimeadded;   // (normal Attribute)

    public $database; // Instance of class database


    // **********************
    // CONSTRUCTOR METHOD
    // **********************

    public function __construct()
    {

        $this->database = new Database();

    }


    // **********************
    // GETTER METHODS
    // **********************


    public function getguardianid()
    {
        return $this->guardianid;
    }

    public function getstudentid()
    {
        return $this->studentid;
    }

    public function getgtitle()
    {
        return $this->gtitle;
    }

    public function getgname()
    {
        return $this->gname;
    }

    public function getgtelephone()
    {
        return $this->gtelephone;
    }

    public function getgemail()
    {
        return $this->gemail;
    }

    public function getrelationship()
    {
        return $this->relationship;
    }

    public function getdatetimeadded()
    {
        return $this->datetimeadded;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setguardianid($val)
    {
        $this->guardianid =  $val;
    }

    public function setstudentid($val)
    {
        $this->studentid =  $val;
    }

    public function setgtitle($val)
    {
        $this->gtitle =  $val;
    }

    public function setgname($val)
    {
        $this->gname =  $val;
    }

    public function setgtelephone($val)
    {
        $this->gtelephone =  $val;
    }

    public function setgemail($val)
    {
        $this->gemail =  $val;
    }

    public function setrelationship($val)
    {
        $this->relationship =  $val;
    }

    public function setdatetimeadded($val)
    {
        $this->datetimeadded =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM tbl_guardian WHERE guardianid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->guardianid = $row->guardianid;

        $this->studentid = $row->studentid;

        $this->gtitle = $row->gtitle;

        $this->gname = $row->gname;

        $this->gtelephone = $row->gtelephone;

        $this->gemail = $row->gemail;

        $this->relationship = $row->relationship;

        $this->datetimeadded = $row->datetimeadded;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM tbl_guardian WHERE guardianid = $id;";
        $result = $this->database->query($sql);

    }

    public function deleteForStudent($studentid)
    {
        $sql = "DELETE FROM tbl_guardian WHERE studentid = $studentid;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->guardianid = ""; // clear key for autoincrement

        $sql = "INSERT INTO tbl_guardian ( studentid,gtitle,gname,gtelephone,gemail,relationship,datetimeadded ) VALUES ( '$this->studentid','$this->gtitle','$this->gname','$this->gtelephone','$this->gemail','$this->relationship','$this->datetimeadded' )";
        $result = $this->database->query($sql);
        $this->guardianid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE tbl_guardian SET  studentid = '$this->studentid',gtitle = '$this->gtitle',gname = '$this->gname',gtelephone = '$this->gtelephone',gemail = '$this->gemail',relationship = '$this->relationship',datetimeadded = '$this->datetimeadded' WHERE guardianid = $id ";

        $result = $this->database->query($sql);



    }



    public function selectForStudent($studentid)
    {
        $sql =  "SELECT * FROM tbl_guardian WHERE studentid = $studentid";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        return $result;
        //$row = mysqli_fetch_object($result);

    }


}
