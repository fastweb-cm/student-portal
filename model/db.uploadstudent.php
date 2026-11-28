<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class uploadstudent
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $studentid;   // KEY ATTR. WITH AUTOINCREMENT

    public $matriculationno;   // (normal Attribute)
    public $fullnames;   // (normal Attribute)
    public $gender;   // (normal Attribute)
    public $dob;   // (normal Attribute)
    public $pob;   // (normal Attribute)
    public $regionoforiginid;   // (normal Attribute)
    public $divisionoforiginid;   // (normal Attribute)
    public $programme;   // (normal Attribute)
    public $department;   // (normal Attribute)
    public $faculty;   // (normal Attribute)
    public $admissiondate;   // (normal Attribute)
    public $password;   // (normal Attribute)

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


    public function getstudentid()
    {
        return $this->studentid;
    }

    public function getmatriculationno()
    {
        return $this->matriculationno;
    }

    public function getfullnames()
    {
        return $this->fullnames;
    }

    public function getgender()
    {
        return $this->gender;
    }

    public function getdob()
    {
        return $this->dob;
    }

    public function getpob()
    {
        return $this->pob;
    }

    public function getregionoforiginid()
    {
        return $this->regionoforiginid;
    }

    public function getdivisionoforiginid()
    {
        return $this->divisionoforiginid;
    }

    public function getprogramme()
    {
        return $this->programme;
    }

    public function getdepartment()
    {
        return $this->department;
    }

    public function getfaculty()
    {
        return $this->faculty;
    }

    public function getadmissiondate()
    {
        return $this->admissiondate;
    }

    public function getpassword()
    {
        return $this->password;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setstudentid($val)
    {
        $this->studentid =  $val;
    }

    public function setmatriculationno($val)
    {
        $this->matriculationno =  $val;
    }

    public function setfullnames($val)
    {
        $this->fullnames =  $val;
    }

    public function setgender($val)
    {
        $this->gender =  $val;
    }

    public function setdob($val)
    {
        $this->dob =  $val;
    }

    public function setpob($val)
    {
        $this->pob =  $val;
    }

    public function setregionoforiginid($val)
    {
        $this->regionoforiginid =  $val;
    }

    public function setdivisionoforiginid($val)
    {
        $this->divisionoforiginid =  $val;
    }

    public function setprogramme($val)
    {
        $this->programme =  $val;
    }

    public function setdepartment($val)
    {
        $this->department =  $val;
    }

    public function setfaculty($val)
    {
        $this->faculty =  $val;
    }

    public function setadmissiondate($val)
    {
        $this->admissiondate =  $val;
    }

    public function setpassword($val)
    {
        $this->password =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM tbl_uploadstudents WHERE studentid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->studentid = $row->studentid;

        $this->matriculationno = $row->matriculationno;

        $this->fullnames = $row->fullnames;

        $this->gender = $row->gender;

        $this->dob = $row->dob;

        $this->pob = $row->pob;

        $this->regionoforiginid = $row->regionoforiginid;

        $this->divisionoforiginid = $row->divisionoforiginid;

        $this->programme = $row->programme;

        $this->department = $row->department;

        $this->faculty = $row->faculty;

        $this->admissiondate = $row->admissiondate;

        $this->password = $row->password;

    }

    public function selectbymatricule($matnum)
    {
        $sql =  "SELECT * FROM tbl_uploadstudents WHERE matriculationno = '$matnum';";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->studentid = $row->studentid;

        $this->matriculationno = $row->matriculationno;

        $this->fullnames = $row->fullnames;

        $this->gender = $row->gender;

        $this->dob = $row->dob;

        $this->pob = $row->pob;

        $this->regionoforiginid = $row->regionoforiginid;

        $this->divisionoforiginid = $row->divisionoforiginid;

        $this->programme = $row->programme;

        $this->department = $row->department;

        $this->faculty = $row->faculty;

        $this->admissiondate = $row->admissiondate;

        $this->password = $row->password;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM tbl_uploadstudents WHERE studentid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->studentid = ""; // clear key for autoincrement

        $sql = "INSERT INTO tbl_uploadstudents ( matriculationno,fullnames,gender,dob,pob,regionoforiginid,divisionoforiginid,programme,department,faculty,admissiondate,password ) VALUES ( '$this->matriculationno','$this->fullnames','$this->gender','$this->dob','$this->pob','$this->regionoforiginid','$this->divisionoforiginid','$this->programme','$this->department','$this->faculty','$this->admissiondate','$this->password' )";
        $result = $this->database->query($sql);
        $this->studentid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE tbl_uploadstudents SET  matriculationno = '$this->matriculationno',fullnames = '$this->fullnames',gender = '$this->gender',dob = '$this->dob',pob = '$this->pob',regionoforiginid = '$this->regionoforiginid',divisionoforiginid = '$this->divisionoforiginid',programme = '$this->programme',department = '$this->department',faculty = '$this->faculty',admissiondate = '$this->admissiondate',password = '$this->password' WHERE studentid = $id ";

        $result = $this->database->query($sql);



    }


}
