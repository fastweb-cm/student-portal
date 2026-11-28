<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class restrictedstudents
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $rsid;   // KEY ATTR. WITH AUTOINCREMENT

    public $matnum;   // (normal Attribute)
    public $reason;   // (normal Attribute)
    public $status;   // (normal Attribute)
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


    public function getrsid()
    {
        return $this->rsid;
    }

    public function getmatnum()
    {
        return $this->matnum;
    }

    public function getreason()
    {
        return $this->reason;
    }

    public function getstatus()
    {
        return $this->status;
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


    public function setrsid($val)
    {
        $this->rsid =  $val;
    }

    public function setmatnum($val)
    {
        $this->matnum =  $val;
    }

    public function setreason($val)
    {
        $this->reason =  $val;
    }

    public function setstatus($val)
    {
        $this->status =  $val;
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

    public function select($id)
    {

        $sql =  "SELECT * FROM tbl_restrictedstudents WHERE rsid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->rsid = $row->rsid;

        $this->matnum = $row->matnum;

        $this->reason = $row->reason;

        $this->status = $row->status;

        $this->datecreated = $row->datecreated;

        $this->datemodified = $row->datemodified;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM tbl_restrictedstudents WHERE rsid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->rsid = ""; // clear key for autoincrement

        $sql = "INSERT INTO tbl_restrictedstudents ( matnum,reason,status,datecreated,datemodified ) VALUES ( '$this->matnum','$this->reason','$this->status','$this->datecreated','$this->datemodified' )";
        $result = $this->database->query($sql);
        $this->rsid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE tbl_restrictedstudents SET  matnum = '$this->matnum',reason = '$this->reason',status = '$this->status',datecreated = '$this->datecreated',datemodified = '$this->datemodified' WHERE rsid = $id ";

        $result = $this->database->query($sql);



    }


}
