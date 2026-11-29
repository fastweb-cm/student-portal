<?php

if (!class_exists('Database')) {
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

        public $isInTransaction = false; // Flag to track transaction state

        public function __construct()
        {

            $config = require __DIR__ . '/../../config/database.env.php';

            $this->host = $config['host'];
            $this->user = $config['user'];
            $this->password = $config['password'];
            $this->database = $config['database'];
            $this->rows = 0;


        } // Method : end

        public function OpenLink()
        { // Method : begin
            $this->link = @mysqli_connect($this->host, $this->user, $this->password, $this->database) or die(print 'Class Database: Error while connecting to DB (link)');
        } // Method : end



        public function CloseDB()
        { // Method : begin
            mysqli_close($this->link);
        } // Method : end

        public function Query($query)
        { // Method : begin
            // Only open a link if we are not currently preserving a transaction block
            if (!$this->isInTransaction) {
                $this->OpenLink();
            }

            $this->query = $query;
            $this->result = mysqli_query($this->link, $this->query) or die(print 'Class Database: Error while executing Query: ' . $query);
            $this->affectedrows = mysqli_affected_rows($this->link);

            if (@preg_match('/SELECT/', $query)) {
                $this->rows = mysqli_num_rows($this->result);
            }
            if (@preg_match('/INSERT/', $query)) {
                $this->lastid = mysqli_insert_id($this->link);
            }

            // Only close the database if we are not in a transaction
            if (!$this->isInTransaction) {
                $this->CloseDB();
            }
            return $this->result;
        } // Method : end

        // Begins a database transaction
        public function BeginTransaction()
        {
            $this->OpenLink();
            $this->isInTransaction = true;
            mysqli_begin_transaction($this->link);
        }

        public function Commit()
        {
            mysqli_commit($this->link);
            $this->isInTransaction = false;
            $this->CloseDB();
        }

        public function Rollback()
        {
            mysqli_rollback($this->link);
            $this->isInTransaction = false;
            $this->CloseDB();
        }

        // Escapes a string for use in a SQL query
        public function EscapeString($string)
        {
            // If we are mid-transaction, reuse the open link so we don't drop context
            if ($this->isInTransaction) {
                return mysqli_real_escape_string($this->link, $string);
            }
            $this->OpenLink();
            $escapedString = mysqli_real_escape_string($this->link, $string);
            $this->CloseDB();
            return $escapedString;
        }
        public function FetchAssoc($query)
        {
            $result = $this->Query($query);

            if ($result && is_object($result) && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                mysqli_free_result($result);
                return $row;
            }

            return null;
        }

        public function FetchAll($query)
        {
            $result = $this->Query($query);

            $rows = [];

            if (!$result || !is_object($result)) {
                return $rows;
            }

            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }

            mysqli_free_result($result);

            return $rows;
        }

    } // Class : end
}
