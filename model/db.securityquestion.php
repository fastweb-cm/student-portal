<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class securityquestion
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $sqid;   // KEY ATTR. WITH AUTOINCREMENT

    public $question;   // (normal Attribute)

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


    public function getsqid()
    {
        return $this->sqid;
    }

    public function getquestion()
    {
        return $this->question;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setsqid($val)
    {
        $this->sqid =  $val;
    }

    public function setquestion($val)
    {
        $this->question =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM lkup_securityquestions WHERE sqid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->sqid = $row->sqid;

        $this->question = $row->question;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM lkup_securityquestions WHERE sqid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->sqid = ""; // clear key for autoincrement

        $sql = "INSERT INTO lkup_securityquestions ( question ) VALUES ( '$this->question' )";
        $result = $this->database->query($sql);
        $this->sqid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE lkup_securityquestions SET  question = '$this->question' WHERE sqid = $id ";

        $result = $this->database->query($sql);



    }


}
