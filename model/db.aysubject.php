<?php

include_once("resources/class.database.php");
//include("model/rcs_config.php");
// **********************
// CLASS DECLARATION
// **********************

class aysubject
{ // class : begin

    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $aysubjid;   // KEY ATTR. WITH AUTOINCREMENT

    public $subjid;   // (normal Attribute)
    public $coefficient;   // (normal Attribute)
    public $startyear;   // (normal Attribute)
    public $endyear;   // (normal Attribute)
    public $termid;   // (normal Attribute)
    public $classid;   // (normal Attribute)
    public $subjstatus;   // (normal Attribute)
    public $teacheridarray;   // (normal Attribute)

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


    public function getaysubjid()
    {
        return $this->aysubjid;
    }

    public function getsubjid()
    {
        return $this->subjid;
    }

    public function getcoefficient()
    {
        return $this->coefficient;
    }

    public function getstartyear()
    {
        return $this->startyear;
    }

    public function getendyear()
    {
        return $this->endyear;
    }

    public function gettermid()
    {
        return $this->termid;
    }

    public function getclassid()
    {
        return $this->classid;
    }

    public function getsubjstatus()
    {
        return $this->subjstatus;
    }

    public function getteacheridarray()
    {
        return $this->teacheridarray;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setaysubjid($val)
    {
        $this->aysubjid =  $val;
    }

    public function setsubjid($val)
    {
        $this->subjid =  $val;
    }

    public function setcoefficient($val)
    {
        $this->coefficient =  $val;
    }

    public function setstartyear($val)
    {
        $this->startyear =  $val;
    }

    public function setendyear($val)
    {
        $this->endyear =  $val;
    }

    public function settermid($val)
    {
        $this->termid =  $val;
    }

    public function setclassid($val)
    {
        $this->classid =  $val;
    }

    public function setsubjstatus($val)
    {
        $this->subjstatus =  $val;
    }

    public function setteacheridarray($val)
    {
        $this->teacheridarray =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM academicyearsubject WHERE aysubjid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->aysubjid = $row->aysubjid;

        $this->subjid = $row->subjid;

        $this->coefficient = $row->coefficient;

        $this->startyear = $row->startyear;

        $this->endyear = $row->endyear;

        $this->termid = $row->termid;

        $this->classid = $row->classid;

        $this->subjstatus = $row->subjstatus;

        $this->teacheridarray = $row->teacheridarray;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM academicyearsubject WHERE aysubjid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->aysubjid = ""; // clear key for autoincrement

        $sql = "INSERT INTO academicyearsubject ( subjid,coefficient,startyear,endyear,termid,classid,subjstatus,teacheridarray ) VALUES ( '$this->subjid','$this->coefficient','$this->startyear','$this->endyear','$this->termid','$this->classid','$this->subjstatus','$this->teacheridarray' )";
        $result = $this->database->query($sql);
        $this->aysubjid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE academicyearsubject SET  subjid = '$this->subjid',coefficient = '$this->coefficient',startyear = '$this->startyear',endyear = '$this->endyear',termid = '$this->termid',classid = '$this->classid',subjstatus = '$this->subjstatus',teacheridarray = '$this->teacheridarray' WHERE aysubjid = $id ";

        $result = $this->database->query($sql);



    }



    public function alreadyExist($subjid, $classid, $termid, $startyear)
    {
        if (empty($termid) || empty($subjid) || empty($classid) || empty($startyear)) {
            return 0;
        }
        $sql = "select aysubjid from academicyearsubject where subjid=$subjid and classid=$classid and termid=$termid and startyear=$startyear";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);

        $aysubjid = (int)$row->aysubjid;
        return $aysubjid;

    }

    public function hasMarks($aysubjid)
    {
        $sql = "select count(mark_id) as tot from subjectstudentmark where aysubjid=$aysubjid";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);

        $tot = (int)$row->tot;
        if ($tot > 0) {
            return true;
        } else {
            return false;
        }

    }



    public function subjectPosition($aysubjid, $studentid) //get the position of this student for this subject
    {
        //$sqlset = "set @row_number=0;";
        //$link2 = mysqli_connect("localhost","root",'mysql','acadpackbasic_db') or die(mysqli_error($link2));
        include("model/rcs_config.php");
        $sql = "select position from (select (@row_number:=@row_number + 1) AS position, studentid, ca1+ca2 as total from subjectstudentmark,(select @row_number:=0) as row_number where aysubjid=$aysubjid order by total desc) t1 where studentid=$studentid limit 1";

        $result = mysqli_query($link, $sql);
        if ($row = mysqli_fetch_object($result)) {
            $pos = $row->position;
        }

        return $pos;

    }




}
