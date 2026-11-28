<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class student
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $studentid;   // KEY ATTR. WITH AUTOINCREMENT

    public $sregnum;   // (normal Attribute)
    public $spassword;   // (normal Attribute)
    public $surname;   // (normal Attribute)
    public $othernames;   // (normal Attribute)
    public $currentclassid;   // (normal Attribute)
    public $dob;   // (normal Attribute)
    public $pob;   // (normal Attribute)
    public $gender;   // (normal Attribute)
    public $saddress;   // (normal Attribute)
    public $stel;   // (normal Attribute)
    public $semail;   // (normal Attribute)
    public $sphoto;   // (normal Attribute)
    public $gfullname;   // (normal Attribute)
    public $gaddress;   // (normal Attribute)
    public $gtel;   // (normal Attribute)
    public $gemail;   // (normal Attribute)
    public $goccupation;   // (normal Attribute)
    public $sstatusid;   // (normal Attribute)
    public $dateofenrolment;   // (normal Attribute)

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

    public function getsregnum()
    {
        return $this->sregnum;
    }

    public function getspassword()
    {
        return $this->spassword;
    }

    public function getsurname()
    {
        return $this->surname;
    }

    public function getothernames()
    {
        return $this->othernames;
    }

    public function getcurrentclassid()
    {
        return $this->currentclassid;
    }

    public function getdob()
    {
        return $this->dob;
    }

    public function getpob()
    {
        return $this->pob;
    }

    public function getgender()
    {
        return $this->gender;
    }

    public function getsaddress()
    {
        return $this->saddress;
    }

    public function getstel()
    {
        return $this->stel;
    }

    public function getsemail()
    {
        return $this->semail;
    }

    public function getsphoto()
    {
        return $this->sphoto;
    }

    public function getgfullname()
    {
        return $this->gfullname;
    }

    public function getgaddress()
    {
        return $this->gaddress;
    }

    public function getgtel()
    {
        return $this->gtel;
    }

    public function getgemail()
    {
        return $this->gemail;
    }

    public function getgoccupation()
    {
        return $this->goccupation;
    }

    public function getsstatusid()
    {
        return $this->sstatusid;
    }

    public function getdateofenrolment()
    {
        return $this->dateofenrolment;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setstudentid($val)
    {
        $this->studentid =  $val;
    }

    public function setsregnum($val)
    {
        $this->sregnum =  $val;
    }

    public function setspassword($val)
    {
        $this->spassword =  $val;
    }

    public function setsurname($val)
    {
        $this->surname =  $val;
    }

    public function setothernames($val)
    {
        $this->othernames =  $val;
    }

    public function setcurrentclassid($val)
    {
        $this->currentclassid =  $val;
    }

    public function setdob($val)
    {
        $this->dob =  $val;
    }

    public function setpob($val)
    {
        $this->pob =  $val;
    }

    public function setgender($val)
    {
        $this->gender =  $val;
    }

    public function setsaddress($val)
    {
        $this->saddress =  $val;
    }

    public function setstel($val)
    {
        $this->stel =  $val;
    }

    public function setsemail($val)
    {
        $this->semail =  $val;
    }

    public function setsphoto($val)
    {
        $this->sphoto =  $val;
    }

    public function setgfullname($val)
    {
        $this->gfullname =  $val;
    }

    public function setgaddress($val)
    {
        $this->gaddress =  $val;
    }

    public function setgtel($val)
    {
        $this->gtel =  $val;
    }

    public function setgemail($val)
    {
        $this->gemail =  $val;
    }

    public function setgoccupation($val)
    {
        $this->goccupation =  $val;
    }

    public function setsstatusid($val)
    {
        $this->sstatusid =  $val;
    }

    public function setdateofenrolment($val)
    {
        $this->dateofenrolment =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM student WHERE studentid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->studentid = $row->studentid;

        $this->sregnum = $row->sregnum;

        $this->spassword = $row->spassword;

        $this->surname = $row->surname;

        $this->othernames = $row->othernames;

        $this->currentclassid = $row->currentclassid;

        $this->dob = $row->dob;

        $this->pob = $row->pob;

        $this->gender = $row->gender;

        $this->saddress = $row->saddress;

        $this->stel = $row->stel;

        $this->semail = $row->semail;

        $this->sphoto = $row->sphoto;

        $this->gfullname = $row->gfullname;

        $this->gaddress = $row->gaddress;

        $this->gtel = $row->gtel;

        $this->gemail = $row->gemail;

        $this->goccupation = $row->goccupation;

        $this->sstatusid = $row->sstatusid;

        $this->dateofenrolment = $row->dateofenrolment;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM student WHERE studentid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->studentid = ""; // clear key for autoincrement

        $sql = "INSERT INTO student ( sregnum,spassword,surname,othernames,currentclassid,dob,pob,gender,saddress,stel,semail,sphoto,gfullname,gaddress,gtel,gemail,goccupation,sstatusid,dateofenrolment ) VALUES ( '$this->sregnum','$this->spassword','$this->surname','$this->othernames','$this->currentclassid','$this->dob','$this->pob','$this->gender','$this->saddress','$this->stel','$this->semail','$this->sphoto','$this->gfullname','$this->gaddress','$this->gtel','$this->gemail','$this->goccupation','$this->sstatusid','$this->dateofenrolment' )";
        $result = $this->database->query($sql);
        $this->studentid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE student SET  sregnum = '$this->sregnum',spassword = '$this->spassword',surname = '$this->surname',othernames = '$this->othernames',currentclassid = '$this->currentclassid',dob = '$this->dob',pob = '$this->pob',gender = '$this->gender',saddress = '$this->saddress',stel = '$this->stel',semail = '$this->semail',sphoto = '$this->sphoto',gfullname = '$this->gfullname',gaddress = '$this->gaddress',gtel = '$this->gtel',gemail = '$this->gemail',goccupation = '$this->goccupation',sstatusid = '$this->sstatusid',dateofenrolment = '$this->dateofenrolment' WHERE studentid = $id ";

        $result = $this->database->query($sql);



    }


}
