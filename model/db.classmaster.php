<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class classmaster
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $classmasterid;   // KEY ATTR. WITH AUTOINCREMENT

    public $classid;   // (normal Attribute)
    public $teacherid;   // (normal Attribute)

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


    public function getclassmasterid()
    {
        return $this->classmasterid;
    }

    public function getclassid()
    {
        return $this->classid;
    }

    public function getteacherid()
    {
        return $this->teacherid;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setclassmasterid($val)
    {
        $this->classmasterid =  $val;
    }

    public function setclassid($val)
    {
        $this->classid =  $val;
    }

    public function setteacherid($val)
    {
        $this->teacherid =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM classmaster WHERE classmasterid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->classmasterid = $row->classmasterid;

        $this->classid = $row->classid;

        $this->teacherid = $row->teacherid;

    }


    public function alreadyExists($classid, $teacherid)
    {

        $sql =  "SELECT * FROM classmaster WHERE classid = $classid AND teacherid=$teacherid ";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->classmasterid = $row->classmasterid;

        $this->classid = $row->classid;

        $this->teacherid = $row->teacherid;
        $this->classmasterid = $row->classmasterid;
        return @$this->classmasterid; //classmasterid

    }


    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM classmaster WHERE classmasterid = $id;";
        $result = $this->database->query($sql);

    }



    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->classmasterid = ""; // clear key for autoincrement

        $sql = "INSERT INTO classmaster ( classid,teacherid ) VALUES ( '$this->classid','$this->teacherid' )";
        $result = $this->database->query($sql);
        $this->classmasterid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE classmaster SET  classid = '$this->classid',teacherid = '$this->teacherid' WHERE classmasterid = $id ";

        $result = $this->database->query($sql);



    }


}
