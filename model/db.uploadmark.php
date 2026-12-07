<?php

include_once('resources/class.database.php');

// **********************
// CLASS DECLARATION
// **********************

class uploadmark
{ // class : begin

    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $matnum;       // (normal Attribute) composite key
    public $coursecode;   // (normal Attribute) composite key
    public $coursetype;   // (normal Attribute)
    public $ca;           // (normal Attribute)
    public $exam;         // (normal Attribute)
    public $acadyear;     // (normal Attribute) composite key
    public $semester;     // (normal Attribute) composite key
    public $datecreated;  // (normal Attribute)
    public $datemodified; // (normal Attribute)
    public $uploadbatchno;// (normal Attribute)
    public $creditvalue;  // (normal Attribute)
    public $catotal;      // (normal Attribute)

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

    public function getuploadbatchno()
    {
        return $this->uploadbatchno;
    }

    public function getcreditvalue()
    {
        return $this->creditvalue;
    }

    public function getcatotal()
    {
        return $this->catotal;
    }

    // **********************
    // SETTER METHODS
    // **********************

    public function setmatnum($val)
    {
        $this->matnum = $val;
    }

    public function setcoursecode($val)
    {
        $this->coursecode = $val;
    }

    public function setcoursetype($val)
    {
        $this->coursetype = $val;
    }

    public function setca($val)
    {
        $this->ca = $val;
    }

    public function setexam($val)
    {
        $this->exam = $val;
    }

    public function setacadyear($val)
    {
        $this->acadyear = $val;
    }

    public function setsemester($val)
    {
        $this->semester = $val;
    }

    public function setdatecreated($val)
    {
        $this->datecreated = $val;
    }

    public function setdatemodified($val)
    {
        $this->datemodified = $val;
    }

    public function setuploadbatchno($val)
    {
        $this->uploadbatchno = $val;
    }

    public function setcreditvalue($val)
    {
        $this->creditvalue = $val;
    }

    public function setcatotal($val)
    {
        $this->catotal = $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($matnum, $ccode, $acadyear, $semester)
    {
        $sql = "SELECT * FROM tbl_uploadmarks WHERE matnum = '$matnum' AND coursecode='$ccode' AND acadyear='$acadyear' AND semester='$semester' order by markid desc limit 1";
        $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);

        if ($row) {
            $this->matnum = $row->matnum;
            $this->coursecode = $row->coursecode;
            $this->coursetype = $row->coursetype;
            $this->ca = $row->ca;
            $this->exam = $row->exam;
            $this->acadyear = $row->acadyear;
            $this->semester = $row->semester;
            $this->datecreated = $row->datecreated;
            $this->datemodified = $row->datemodified;
            $this->uploadbatchno = $row->uploadbatchno ?? null;
            $this->creditvalue = $row->creditvalue ?? 6;
            $this->catotal = $row->catotal ?? 40;
        }
    }

    // **********************
    // DELETE
    // **********************

    public function delete($matnum, $ccode, $acadyear, $semester)
    {
        $sql = "DELETE FROM tbl_uploadmarks WHERE matnum='$matnum' AND coursecode='$ccode' AND acadyear='$acadyear' AND semester='$semester'";
        $this->database->query($sql);
    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $creditVal = (int) ($this->creditvalue ?: 6);
        $caTotal = (float) ($this->catotal ?: 40);
        $sql = "INSERT INTO tbl_uploadmarks ( matnum,coursecode,coursetype,ca,exam,acadyear,semester,datecreated,datemodified,uploadbatchno,creditvalue,catotal ) VALUES ( '$this->matnum','$this->coursecode','$this->coursetype','$this->ca','$this->exam','$this->acadyear','$this->semester','$this->datecreated','$this->datemodified','$this->uploadbatchno',$creditVal,$caTotal )";
        $this->database->query($sql);
        if ($this->database->errorno == 1062) {
            return -1;
        }
        return 1;
    }

    // **********************
    // UPDATE
    // **********************

    public function update($matnum, $ccode, $acadyear, $semester)
    {
        $creditVal = (int) ($this->creditvalue ?: 6);
        $caTotal = (float) ($this->catotal ?: 40);
        $sql = "UPDATE tbl_uploadmarks SET matnum = '$this->matnum',coursecode = '$this->coursecode',coursetype = '$this->coursetype',ca = '$this->ca',exam = '$this->exam',acadyear = '$this->acadyear',semester = '$this->semester',datecreated = '$this->datecreated',datemodified = '$this->datemodified',uploadbatchno = '$this->uploadbatchno',creditvalue = $creditVal,catotal = $caTotal
WHERE matnum='$matnum' AND coursecode='$ccode' AND acadyear='$acadyear' AND semester='$semester'";

        $this->database->query($sql);
    }
}
