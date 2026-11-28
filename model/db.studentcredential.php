<?php

include_once("resources/class.database.php");

// **********************
// CLASS DECLARATION
// **********************

class studentcredential
{ // class : begin


    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $credentialid;   // KEY ATTR. WITH AUTOINCREMENT

    public $matnum;   // (normal Attribute)
    public $email;   // (normal Attribute)
    public $tel;   // (normal Attribute)
    public $activationcode;   // (normal Attribute)
    public $password;   // (normal Attribute)
    public $datemodified;   // (normal Attribute)
    public $status;   // (normal Attribute)
    public $securityquestion1;   // (normal Attribute)
    public $securityanswer1;   // (normal Attribute)
    public $securityquestion2;   // (normal Attribute)
    public $securityanswer2;   // (normal Attribute)
    public $prooffilepath;   // (normal Attribute)
    public $comment;   // (normal Attribute)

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


    public function getcredentialid()
    {
        return $this->credentialid;
    }

    public function getmatnum()
    {
        return $this->matnum;
    }

    public function getemail()
    {
        return $this->email;
    }

    public function gettel()
    {
        return $this->tel;
    }

    public function getactivationcode()
    {
        return $this->activationcode;
    }

    public function getpassword()
    {
        return $this->password;
    }

    public function getdatemodified()
    {
        return $this->datemodified;
    }

    public function getstatus()
    {
        return $this->status;
    }

    public function getsecurityquestion1()
    {
        return $this->securityquestion1;
    }

    public function getsecurityanswer1()
    {
        return $this->securityanswer1;
    }

    public function getsecurityquestion2()
    {
        return $this->securityquestion2;
    }

    public function getsecurityanswer2()
    {
        return $this->securityanswer2;
    }

    public function getprooffilepath()
    {
        return $this->prooffilepath;
    }

    public function getcomment()
    {
        return $this->comment;
    }

    // **********************
    // SETTER METHODS
    // **********************


    public function setcredentialid($val)
    {
        $this->credentialid =  $val;
    }

    public function setmatnum($val)
    {
        $this->matnum =  $val;
    }

    public function setemail($val)
    {
        $this->email =  $val;
    }

    public function settel($val)
    {
        $this->tel =  $val;
    }

    public function setactivationcode($val)
    {
        $this->activationcode =  $val;
    }

    public function setpassword($val)
    {
        $this->password =  $val;
    }

    public function setdatemodified($val)
    {
        $this->datemodified =  $val;
    }

    public function setstatus($val)
    {
        $this->status =  $val;
    }

    public function setsecurityquestion1($val)
    {
        $this->securityquestion1 =  $val;
    }

    public function setsecurityanswer1($val)
    {
        $this->securityanswer1 =  $val;
    }

    public function setsecurityquestion2($val)
    {
        $this->securityquestion2 =  $val;
    }

    public function setsecurityanswer2($val)
    {
        $this->securityanswer2 =  $val;
    }

    public function setprooffilepath($val)
    {
        $this->prooffilepath =  $val;
    }

    public function setcomment($val)
    {
        $this->comment =  $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {

        $sql =  "SELECT * FROM tbl_studentcredentials WHERE credentialid = $id;";
        $result =  $this->database->query($sql);
        $result = $this->database->result;
        $row = mysqli_fetch_object($result);


        $this->credentialid = $row->credentialid;

        $this->matnum = $row->matnum;

        $this->email = $row->email;

        $this->tel = $row->tel;

        $this->activationcode = $row->activationcode;

        $this->password = $row->password;

        $this->datemodified = $row->datemodified;

        $this->status = $row->status;

        $this->securityquestion1 = $row->securityquestion1;

        $this->securityanswer1 = $row->securityanswer1;

        $this->securityquestion2 = $row->securityquestion2;

        $this->securityanswer2 = $row->securityanswer2;

        $this->prooffilepath = $row->prooffilepath;

        $this->comment = $row->comment;

    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $sql = "DELETE FROM tbl_studentcredentials WHERE credentialid = $id;";
        $result = $this->database->query($sql);

    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->credentialid = ""; // clear key for autoincrement

        $sql = "INSERT INTO tbl_studentcredentials ( matnum,email,tel,activationcode,password,datemodified,status,securityquestion1,securityanswer1,securityquestion2,securityanswer2,prooffilepath,comment ) VALUES ( '$this->matnum','$this->email','$this->tel','$this->activationcode','$this->password','$this->datemodified','$this->status','$this->securityquestion1','$this->securityanswer1','$this->securityquestion2','$this->securityanswer2','$this->prooffilepath','$this->comment' )";
        $result = $this->database->query($sql);
        $this->credentialid = $this->database->lastid;

    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {



        $sql = " UPDATE tbl_studentcredentials SET  matnum = '$this->matnum',email = '$this->email',tel = '$this->tel',activationcode = '$this->activationcode',password = '$this->password',datemodified = '$this->datemodified',status = '$this->status',securityquestion1 = '$this->securityquestion1',securityanswer1 = '$this->securityanswer1',securityquestion2 = '$this->securityquestion2',securityanswer2 = '$this->securityanswer2',prooffilepath = '$this->prooffilepath',comment = '$this->comment' WHERE credentialid = $id ";

        $result = $this->database->query($sql);



    }


}
