<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class uploadmark
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $matnum;   // (normal Attribute) composite key
    public $coursecode;   // (normal Attribute) composite key
    public $coursetype;   // (normal Attribute)
    public $ca;   // (normal Attribute)
    public $exam;   // (normal Attribute)
    public $examcode;   // (normal Attribute) composite key
    public $acadyear;   // (normal Attribute) composite key
    public $semester;   // (normal Attribute) composite key
    public $datecreated;   // (normal Attribute)
    public $datemodified;   // (normal Attribute)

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




    public function getmatnum()
    {
        return $this->matnum;
    }

    public function getcoursecode()
    {
        return $this->coursecode;
    }

    public function getcoursetype()
    {
        return $this->coursetype;
    }

    public function getca()
    {
        return $this->ca;
    }

    public function getexam()
    {
        return $this->exam;
    }

    public function getexamcode()
    {
        return $this->examcode;
    }

    public function getacadyear()
    {
        return $this->acadyear;
    }

    public function getsemester()
    {
        return $this->semester;
    }

    public function getdatecreated()
    {
        return $this->datecreated;
    }

    public function getdatemodified()
    {
        return $this->datemodified;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setmatnum($val)
    {
        $this->matnum =  $val;
    }

    public function setcoursecode($val)
    {
        $this->coursecode =  $val;
    }

    public function setcoursetype($val)
    {
        $this->coursetype =  $val;
    }

    public function setca($val)
    {
        $this->ca =  $val;
    }

    public function setexam($val)
    {
        $this->exam =  $val;
    }

    public function setexamcode($val)
    {
        $this->examcode =  $val;
    }

    public function setacadyear($val)
    {
        $this->acadyear =  $val;
    }

    public function setsemester($val)
    {
        $this->semester =  $val;
    }

    public function setdatecreated($val)
    {
        $this->datecreated =  $val;
    }

    public function setdatemodified($val)
    {
        $this->datemodified =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************


    public function select($matnum, $ccode, $acadyear, $semester)
    {

        $sql =  "SELECT * FROM tbl_uploadmarks WHERE matnum = '$matnum' AND coursecode='$ccode' AND acadyear='$acadyear' AND semester='$semester' order by markid desc limit 1";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);

        $this->matnum = $row->matnum;

        $this->coursecode = $row->coursecode;

        $this->coursetype = $row->coursetype;

        $this->ca = $row->ca;

        $this->exam = $row->exam;

        $this->examcode = $row->examcode;

        $this->acadyear = $row->acadyear;

        $this->semester = $row->semester;

        $this->datecreated = $row->datecreated;

        $this->datemodified = $row->datemodified;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($matnum, $ccode, $acadyear, $semester)
    {
        $sql = "DELETE FROM tbl_uploadmarks WHERE matnum='$matnum' AND coursecode='$ccode' AND acadyear='$acadyear' AND semester='$semester'";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $sql = "INSERT INTO tbl_uploadmarks ( matnum,coursecode,coursetype,ca,exam,examcode,acadyear,semester,datecreated,datemodified ) VALUES ( '$this->matnum','$this->coursecode','$this->coursetype','$this->ca','$this->exam','$this->examcode','$this->acadyear','$this->semester','$this->datecreated','$this->datemodified' )";
        $result = $this->database->query($sql);
        if ($this->database->errorno == 1062) {
            return -1;
            exit;
        }
        return 1;
    }

    // **********************
    // UPDATE
    // **********************

    public function update($matnum, $ccode, $acadyear, $semester)
    {
        $sql = " UPDATE tbl_uploadmarks SET  matnum = '$this->matnum',coursecode = '$this->coursecode',coursetype = '$this->coursetype',ca = '$this->ca',exam = '$this->exam',examcode = '$this->examcode',acadyear = '$this->acadyear',semester = '$this->semester',datecreated = '$this->datecreated',datemodified = '$this->datemodified' 
WHERE matnum='$matnum' AND coursecode='$ccode' AND acadyear='$acadyear' AND semester='$semester' ";

        $result = $this->database->query($sql);



    }


}
