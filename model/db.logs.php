<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class logs
{ // class : begin
    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $id;   // KEY ATTR. WITH AUTOINCREMENT

    public $category;   // (normal Attribute)
    public $description;   // (normal Attribute)
    public $userid;   // (normal Attribute)
    public $datetime;   // (normal Attribute)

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


    public function getid()
    {
        return $this->id;
    }

    public function getcategory()
    {
        return $this->category;
    }

    public function getdescription()
    {
        return $this->description;
    }

    public function getuserid()
    {
        return $this->userid;
    }

    public function getdatetime()
    {
        return $this->datetime;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setid($val)
    {
        $this->id =  $val;
    }

    public function setcategory($val)
    {
        $this->category =  $val;
    }

    public function setdescription($val)
    {
        $this->description =  $val;
    }

    public function setuserid($val)
    {
        $this->userid =  $val;
    }

    public function setdatetime($val)
    {
        $this->datetime =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM tbl_logs WHERE id = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->id = $row->id;

        $this->category = $row->category;

        $this->description = $row->description;

        $this->userid = $row->userid;

        $this->datetime = $row->datetime;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM tbl_logs WHERE id = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->id = ""; // clear key for autoincrement

        $sql = "INSERT INTO tbl_logs ( category,description,userid,datetime ) VALUES ( '$this->category','$this->description','$this->userid','$this->datetime' )";
        $result = $this->database->query($sql);
        $this->id = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE tbl_logs SET  category = '$this->category',description = '$this->description',userid = '$this->userid',datetime = '$this->datetime' WHERE id = $id ";

        $result = $this->database->query($sql);



    }


}
