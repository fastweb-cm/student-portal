<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class studentcomplaints
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $complaintid;   // KEY ATTR. WITH AUTOINCREMENT

    public $subject;   // (normal Attribute)
    public $description;   // (normal Attribute)
    public $datetimesubmitted;   // (normal Attribute)
    public $replydatetime;   // (normal Attribute)
    public $replymessage;   // (normal Attribute)
    public $status;   // (normal Attribute)
    public $matnum;   // (normal Attribute)
    public $startyear;   // (normal Attribute)
    public $semester;   // (normal Attribute)
    public $adminid;   // (normal Attribute)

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


    public function getcomplaintid()
    {
        return $this->complaintid;
    }

    public function getsubject()
    {
        return $this->subject;
    }

    public function getdescription()
    {
        return $this->description;
    }

    public function getdatetimesubmitted()
    {
        return $this->datetimesubmitted;
    }

    public function getreplydatetime()
    {
        return $this->replydatetime;
    }

    public function getreplymessage()
    {
        return $this->replymessage;
    }

    public function getstatus()
    {
        return $this->status;
    }

    public function getmatnum()
    {
        return $this->matnum;
    }

    public function getstartyear()
    {
        return $this->startyear;
    }

    public function getsemester()
    {
        return $this->semester;
    }

    public function getadminid()
    {
        return $this->adminid;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setcomplaintid($val)
    {
        $this->complaintid =  $val;
    }

    public function setsubject($val)
    {
        $this->subject =  $val;
    }

    public function setdescription($val)
    {
        $this->description =  $val;
    }

    public function setdatetimesubmitted($val)
    {
        $this->datetimesubmitted =  $val;
    }

    public function setreplydatetime($val)
    {
        $this->replydatetime =  $val;
    }

    public function setreplymessage($val)
    {
        $this->replymessage =  $val;
    }

    public function setstatus($val)
    {
        $this->status =  $val;
    }

    public function setmatnum($val)
    {
        $this->matnum =  $val;
    }

    public function setstartyear($val)
    {
        $this->startyear =  $val;
    }

    public function setsemester($val)
    {
        $this->semester =  $val;
    }

    public function setadminid($val)
    {
        $this->adminid =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM tbl_studentcomplaints WHERE complaintid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->complaintid = $row->complaintid;

        $this->subject = $row->subject;

        $this->description = $row->description;

        $this->datetimesubmitted = $row->datetimesubmitted;

        $this->replydatetime = $row->replydatetime;

        $this->replymessage = $row->replymessage;

        $this->status = $row->status;

        $this->matnum = $row->matnum;

        $this->startyear = $row->startyear;

        $this->semester = $row->semester;

        $this->adminid = $row->adminid;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM tbl_studentcomplaints WHERE complaintid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->complaintid = ""; // clear key for autoincrement

        $sql = "INSERT INTO tbl_studentcomplaints ( subject,description,datetimesubmitted,replydatetime,replymessage,status,matnum,startyear,semester,adminid ) VALUES ( '$this->subject','$this->description','$this->datetimesubmitted','$this->replydatetime','$this->replymessage','$this->status','$this->matnum','$this->startyear','$this->semester','$this->adminid' )";
        $result = $this->database->query($sql);
        $this->complaintid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE tbl_studentcomplaints SET  subject = '$this->subject',description = '$this->description',datetimesubmitted = '$this->datetimesubmitted',replydatetime = '$this->replydatetime',replymessage = '$this->replymessage',status = '$this->status',matnum = '$this->matnum',startyear = '$this->startyear',semester = '$this->semester',adminid = '$this->adminid' WHERE complaintid = $id ";

        $result = $this->database->query($sql);



    }


}
