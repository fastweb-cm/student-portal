<?php

class Database
{ // Class : begin

    public $host;          //Hostname, Server
    public $password;     //Passwort MySQL
    public $user;         //User MySQL
    public $database;     //Datenbankname MySQL
    public $link;
    public $query;
    public $result;
    public $rows;
    public $lastid;
    public $affectedrows;

    public function __construct()
    { // Method : begin
        //Konstruktor



        $config = require __DIR__ . '/../../../config/database.env.php';

        $this->host = $config['host'];
        $this->user = $config['user'];
        $this->password = $config['password'];
        $this->database = $config['database'];
        $this->rows = 0;


        // **********************************************
        // **********************************************



    } // Method : end

    public function OpenLink()
    { // Method : begin
        $this->link = @mysqli_connect($this->host, $this->user, $this->password, $this->database) or die(print "Class Database: Error while connecting to DB (link)");
    } // Method : end



    public function CloseDB()
    { // Method : begin
        mysqli_close($this->link);
    } // Method : end

    public function Query($query)
    { // Method : begin
        $this->OpenLink();
        //$this->SelectDB();
        $this->query = $query;
        $this->result = mysqli_query($this->link, $this->query) or die(print "Class Database: Error while executing Query: " . $query);
        $this->affectedrows = mysqli_affected_rows($this->link);

        // $rows=mysql_affected_rows();

        if (@preg_match('/SELECT/', $query)) {            //eregi("SELECT",$query)
            $this->rows = mysqli_num_rows($this->result);
        }
        if (@preg_match('/INSERT/', $query)) {            //if query contains an insert, then keep lastly inserted id
            $this->lastid = mysqli_insert_id($this->link);
        }

        $this->CloseDB();
    } // Method : end

} // Class : end
