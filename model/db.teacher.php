<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class teacher
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $teacherid;   // KEY ATTR. WITH AUTOINCREMENT

    public $tregnum;   // (normal Attribute)
    public $tusername;   // (normal Attribute)
    public $tpassword;   // (normal Attribute)
    public $tsurname;   // (normal Attribute)
    public $tothernames;   // (normal Attribute)
    public $ttitleid;   // (normal Attribute)
    public $qualification;   // (normal Attribute)
    public $roleid;   // (normal Attribute)
    public $positionheld;   // (normal Attribute)
    public $tphoto;   // (normal Attribute)
    public $email;   // (normal Attribute)
    public $telephone;   // (normal Attribute)
    public $associatedschoolcode;   // (normal Attribute)
    public $canlogin; //use to track if teacher can login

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


    public function getteacherid()
    {
        return $this->teacherid;
    }

    public function gettregnum()
    {
        return $this->tregnum;
    }

    public function gettusername()
    {
        return $this->tusername;
    }

    public function gettpassword()
    {
        return $this->tpassword;
    }

    public function gettsurname()
    {
        return $this->tsurname;
    }

    public function gettothernames()
    {
        return $this->tothernames;
    }

    public function getttitleid()
    {
        return $this->ttitleid;
    }

    public function getqualification()
    {
        return $this->qualification;
    }

    public function getroleid()
    {
        return $this->roleid;
    }

    public function getpositionheld()
    {
        return $this->positionheld;
    }

    public function gettphoto()
    {
        return $this->tphoto;
    }

    public function getemail()
    {
        return $this->email;
    }

    public function gettelephone()
    {
        return $this->telephone;
    }

    public function getassociatedschoolcode()
    {
        return $this->associatedschoolcode;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setteacherid($val)
    {
        $this->teacherid =  $val;
    }

    public function settregnum($val)
    {
        $this->tregnum =  $val;
    }

    public function settusername($val)
    {
        $this->tusername =  $val;
    }

    public function settpassword($val)
    {
        $this->tpassword =  $val;
    }

    public function settsurname($val)
    {
        $this->tsurname =  $val;
    }

    public function settothernames($val)
    {
        $this->tothernames =  $val;
    }

    public function setttitleid($val)
    {
        $this->ttitleid =  $val;
    }

    public function setqualification($val)
    {
        $this->qualification =  $val;
    }

    public function setroleid($val)
    {
        $this->roleid =  $val;
    }

    public function setpositionheld($val)
    {
        $this->positionheld =  $val;
    }

    public function settphoto($val)
    {
        $this->tphoto =  $val;
    }

    public function setemail($val)
    {
        $this->email =  $val;
    }

    public function settelephone($val)
    {
        $this->telephone =  $val;
    }

    public function setassociatedschoolcode($val)
    {
        $this->associatedschoolcode =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM teacher WHERE teacherid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->teacherid = $row->teacherid;

        $this->tregnum = $row->tregnum;

        $this->tusername = $row->tusername;

        $this->tpassword = $row->tpassword;

        $this->tsurname = $row->tsurname;

        $this->tothernames = $row->tothernames;

        $this->ttitleid = $row->ttitleid;

        $this->qualification = $row->qualification;

        $this->roleid = $row->roleid;

        $this->positionheld = $row->positionheld;

        $this->tphoto = $row->tphoto;

        $this->email = $row->email;

        $this->telephone = $row->telephone;

        $this->associatedschoolcode = $row->associatedschoolcode;
        $this->canlogin = $row->canlogin;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM teacher WHERE teacherid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->teacherid = ""; // clear key for autoincrement

        $sql = "INSERT INTO teacher ( tregnum,tusername,tpassword,tsurname,tothernames,ttitleid,qualification,roleid,positionheld,tphoto,email,telephone,associatedschoolcode,canlogin ) VALUES ( '$this->tregnum','$this->tusername','$this->tpassword','$this->tsurname','$this->tothernames','$this->ttitleid','$this->qualification','$this->roleid','$this->positionheld','$this->tphoto','$this->email','$this->telephone','$this->associatedschoolcode','$this->canlogin' )";
        $result = $this->database->query($sql);
        $this->teacherid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE teacher SET  tregnum = '$this->tregnum',tusername = '$this->tusername',tpassword = '$this->tpassword',tsurname = '$this->tsurname',tothernames = '$this->tothernames',ttitleid = '$this->ttitleid',qualification = '$this->qualification',roleid = '$this->roleid',positionheld = '$this->positionheld',tphoto = '$this->tphoto',email = '$this->email',telephone = '$this->telephone',associatedschoolcode = '$this->associatedschoolcode', canlogin='$this->canlogin' WHERE teacherid = $id ";

        $result = $this->database->query($sql);



    }


}
