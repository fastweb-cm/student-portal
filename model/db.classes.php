<?php

include_once('resources/class.database.php');

// **********************
// CLASS DECLARATION
// **********************

class classes
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $classid;   // KEY ATTR. WITH AUTOINCREMENT

    public $cname;   // (normal Attribute)
    public $form;   // (normal Attribute)
    public $genre;   // (normal Attribute)
    public $maxcapacity;   // (normal Attribute)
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


    public function getclassid()
    {
        return $this->classid;
    }

    public function getcname()
    {
        return $this->cname;
    }

    public function getform()
    {
        return $this->form;
    }

    public function getgenre()
    {
        return $this->genre;
    }

    public function getmaxcapacity()
    {
        return $this->maxcapacity;
    }

    public function getschoolcode()
    {
        return $this->schoolcode;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setclassid($val)
    {
        $this->classid =  $val;
    }

    public function setcname($val)
    {
        $this->cname =  $val;
    }

    public function setform($val)
    {
        $this->form =  $val;
    }

    public function setgenre($val)
    {
        $this->genre =  $val;
    }

    public function setmaxcapacity($val)
    {
        $this->maxcapacity =  $val;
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

        $sql =  "SELECT * FROM class WHERE classid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->classid = $row->classid;

        $this->cname = $row->cname;

        $this->form = $row->form;

        $this->genre = $row->genre;

        $this->maxcapacity = $row->maxcapacity;

        $this->schoolcode = $row->schoolcode;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM class WHERE classid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->classid = ''; // clear key for autoincrement

        $sql = "INSERT INTO class ( cname,form,genre,maxcapacity,schoolcode ) VALUES ( '$this->cname','$this->form','$this->genre','$this->maxcapacity','$this->schoolcode' )";
        $result = $this->database->query($sql);
        $this->classid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE class SET  cname = '$this->cname',form = '$this->form',genre = '$this->genre',maxcapacity = '$this->maxcapacity',schoolcode = '$this->schoolcode' WHERE classid = $id ";

        $result = $this->database->query($sql);



    }


}
