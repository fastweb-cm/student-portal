<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class subject
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $subjid;   // KEY ATTR. WITH AUTOINCREMENT

    public $subjname;   // (normal Attribute)
    public $cycle;   // (normal Attribute)
    public $subjsummary;   // (normal Attribute)
    public $schoolcode;   // (normal Attribute)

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


    public function getsubjid()
    {
        return $this->subjid;
    }

    public function getsubjname()
    {
        return $this->subjname;
    }

    public function getcycle()
    {
        return $this->cycle;
    }

    public function getsubjsummary()
    {
        return $this->subjsummary;
    }

    public function getschoolcode()
    {
        return $this->schoolcode;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setsubjid($val)
    {
        $this->subjid =  $val;
    }

    public function setsubjname($val)
    {
        $this->subjname =  $val;
    }

    public function setcycle($val)
    {
        $this->cycle =  $val;
    }

    public function setsubjsummary($val)
    {
        $this->subjsummary =  $val;
    }

    public function setschoolcode($val)
    {
        $this->schoolcode =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM subject WHERE subjid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->subjid = $row->subjid;

        $this->subjname = $row->subjname;

        $this->cycle = $row->cycle;

        $this->subjsummary = $row->subjsummary;

        $this->schoolcode = $row->schoolcode;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM subject WHERE subjid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->subjid = ""; // clear key for autoincrement

        $sql = "INSERT INTO subject ( subjname,cycle,subjsummary,schoolcode ) VALUES ( '$this->subjname','$this->cycle','$this->subjsummary','$this->schoolcode' )";
        $result = $this->database->query($sql);
        $this->subjid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE subject SET  subjname = '$this->subjname',cycle = '$this->cycle',subjsummary = '$this->subjsummary',schoolcode = '$this->schoolcode' WHERE subjid = $id ";

        $result = $this->database->query($sql);



    }


}
