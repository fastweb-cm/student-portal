<?php

//new class begins
class EnterMark
{
    public $aysubjid;
    public $studentid;
    public $ca1;
    public $ca2;

    public $comment;
    public $mstatus;


    public function SaveMark()
    {
        @include("rcs_config.php");
        //if aysubjid and studentid exist modify only

        //set all empty values to null
        // if(empty($this->ca1)){$this->ca1 = -0.0001;}
        // if(empty($this->ca2)){$this->ca2 = -0.0001;}
        if ($this->ca1 == 0) {
            $this->ca1 = 0.0;
        }
        if ($this->ca2 == 0) {
            $this->ca2 = 0.0;
        }

        $this->comment = addslashes($this->comment);

        $queryss = "Select mark_id from subjectstudentmark where aysubjid='$this->aysubjid' and studentid='$this->studentid'";

        $resultss = mysqli_query($link, $queryss);
        $amarkid = mysqli_fetch_row($resultss);


        if ($amarkid[0] > 0) { //update record only
            $querydomark = "update subjectstudentmark set ca1='$this->ca1', ca2='$this->ca2',comment='$this->comment',mstatus='$this->mstatus' where (aysubjid='$this->aysubjid' and studentid='$this->studentid')";

        } else {//insert new record
            $querydomark = "insert into subjectstudentmark (aysubjid, studentid, ca1, ca2, comment,mstatus) values('$this->aysubjid', '$this->studentid', '$this->ca1', '$this->ca2', '$this->comment','$this->mstatus')";
        }

        $resultdomark = mysqli_query($link, $querydomark);

        mysqli_close($link);
        return true;

    } //end of function


    public function GetSubjectStatus() //if it is lock i.e subjstatus=2
    {
        @include("rcs_config.php");
        $aysubjid = $this->aysubjid;
        $querystatus = "select subjstatus from academicyearsubject where aysubjid = '$aysubjid'";
        $resultstatus = mysqli_query($link, $querystatus);
        $status = mysqli_fetch_row($resultstatus);
        if ($status[0] > 0) {
            return $status[0];
        } else {
            return 0;
        }
        mysqli_close($link);
    }

    public function delete($asubjid, $studentid)
    {
        @include("rcs_config.php");
        $sqldel = "delete from subjectstudentmark where aysubjid=$asubjid AND studentid=$studentid";
        //echo $sqldel; exit;
        $resultdel = mysqli_query($link, $sqldel);
        if (mysqli_affected_rows($link) >= 0) {
            return true;
        } else {
            return false;
        }
    }

}
