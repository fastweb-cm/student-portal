<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class school
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $schoolcode;   // KEY ATTR. WITH AUTOINCREMENT

    public $schoolname;   // (normal Attribute)
    public $schooltype;   // (normal Attribute)
    public $address;   // (normal Attribute)
    public $telephone;   // (normal Attribute)
    public $email;   // (normal Attribute)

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


    public function getschoolcode()
    {
        return $this->schoolcode;
    }

    public function getschoolname()
    {
        return $this->schoolname;
    }

    public function getschooltype()
    {
        return $this->schooltype;
    }

    public function getaddress()
    {
        return $this->address;
    }

    public function gettelephone()
    {
        return $this->telephone;
    }

    public function getemail()
    {
        return $this->email;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setschoolcode($val)
    {
        $this->schoolcode =  $val;
    }

    public function setschoolname($val)
    {
        $this->schoolname =  $val;
    }

    public function setschooltype($val)
    {
        $this->schooltype =  $val;
    }

    public function setaddress($val)
    {
        $this->address =  $val;
    }

    public function settelephone($val)
    {
        $this->telephone =  $val;
    }

    public function setemail($val)
    {
        $this->email =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM lkup_school WHERE schoolcode = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->schoolcode = $row->schoolcode;

        $this->schoolname = $row->schoolname;

        $this->schooltype = $row->schooltype;

        $this->address = $row->address;

        $this->telephone = $row->telephone;

        $this->email = $row->email;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM lkup_school WHERE schoolcode = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->schoolcode = ""; // clear key for autoincrement

        $sql = "INSERT INTO lkup_school ( schoolname,schooltype,address,telephone,email ) VALUES ( '$this->schoolname','$this->schooltype','$this->address','$this->telephone','$this->email' )";
        $result = $this->database->query($sql);
        $this->schoolcode = mysqli_insert_id($this->database->link);

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE lkup_school SET  schoolname = '$this->schoolname',schooltype = '$this->schooltype',address = '$this->address',telephone = '$this->telephone',email = '$this->email' WHERE schoolcode = $id ";

        $result = $this->database->query($sql);



    }


}
