<?php

class ReportCardSummary
{
    public $rcs_id;
    public $startyear;
    public $classid;
    public $studentid;
    public $avg1;
    public $cavg1;
    public $position1;
    public $avg2;   // (normal Attribute)
    public $cavg2;   // (normal Attribute)
    public $position2;   // (normal Attribute)
    public $avg3;   // (normal Attribute)
    public $cavg3;   // (normal Attribute)
    public $position3;   // (normal Attribute)
    public $acommentid;   // (normal Attribute)
    public $dcommentid;   // (normal Attribute)
    public $ocomment;   // (normal Attribute)
    public $enabled;   // (normal Attribute)
    public $acomment;
    public $dcomment;

    public $acommentid2;
    public $dcommentid2;
    public $ocomment2;

    public $acommentid3;
    public $dcommentid3;
    public $ocomment3;


    public function __construct()
    {
        include("rcs_config.php");
    }


    public function FindwithStartYear($fstartyear, $fclassid, $fstudentid, $frcs_id) //search for a record
    {
        @include_once("rcs_config.php");
        if (!empty($frcs_id)) {
            $query = "SELECT * FROM reportcardsummary WHERE rcs_id = $frcs_id";
        } else {
            $query = "SELECT * FROM reportcardsummary WHERE startyear=$fstartyear and classid=$fclassid and studentid=$fstudentid";
        }
        $result = mysqli_query($link, $query);
        $rows = mysqli_fetch_object($result);

        $this->rcs_id = $rows->rcs_id;
        $this->startyear = $rows->startyear;
        $this->classid = $rows->classid;
        $this->studentid = $rows->studentid;
        $this->avg1 = $rows->avg1;
        $this->cavg1 = $rows->cavg1;
        $this->position1 = $rows->position1;
        $this->avg2 = $rows->avg2;
        $this->cavg2 = $rows->cavg2;
        $this->position2 = $rows->position2;
        $this->avg3 = $rows->avg3;
        $this->cavg3 = $rows->cavg3;
        $this->position3 = $rows->position3;
        $this->acommentid = $rows->acommentid;
        $this->dcommentid = $rows->dcommentid;
        $this->ocomment = $rows->ocomment;
        $this->enabled = $rows->enabled;

        $this->acommentid2 = $rows->acommentid2;
        $this->acommentid3 = $rows->acommentid3;
        $this->dcommentid2 = $rows->dcommentid2;
        $this->dcommentid3 = $rows->dcommentid3;

        $this->ocomment2 = $rows->ocomment2;
        $this->ocomment3 = $rows->ocomment3;

        if ($this->rcs_id > 0) {
            return true;
            exit;
        } else {
            return false;
            exit;
        }

    }

    public function Find($fclassid, $fstudentid, $frcs_id) //search for a record using currentyear
    {
        include("rcs_config.php");
        if (!empty($frcs_id)) {
            $query = "select  a.rcs_id, a.startyear, a.classid, a.studentid, a.avg1, a.cavg1, a.position1, a.avg2, a.cavg2, a.position2, a.avg3, a.cavg3, a.position3, a.acommentid, a.dcommentid, a.ocomment, a.enabled,a.acommentid2, a.acommentid3,  a.dcommentid2, a.dcommentid3, a.ocomment2, a.ocomment3 from reportcardsummary a where  a.rcs_id = $frcsid";
        } else {
            $query = "select  a.rcs_id, a.startyear, a.classid, a.studentid, a.avg1, a.cavg1, a.position1, a.avg2, a.cavg2, a.position2, a.avg3, a.cavg3, a.position3, a.acommentid, a.dcommentid, a.ocomment, a.enabled, a.acommentid2, a.acommentid3,  a.dcommentid2, a.dcommentid3, a.ocomment2, a.ocomment3 from reportcardsummary a  where  a.startyear=(select startyear from currentacademicyear) and a.classid=$fclassid and a.studentid=$fstudentid";
        }
        //	echo $query; exit;
        $result = mysqli_query($link, $query);
        $rows = mysqli_fetch_object($result);

        $this->rcs_id = $rows->rcs_id;
        $this->startyear = $rows->startyear;
        $this->classid = $rows->classid;
        $this->studentid = $rows->studentid;
        $this->avg1 = $rows->avg1;
        $this->cavg1 = $rows->cavg1;
        $this->position1 = $rows->position1;
        $this->avg2 = $rows->avg2;
        $this->cavg2 = $rows->cavg2;
        $this->position2 = $rows->position2;
        $this->avg3 = $rows->avg3;
        $this->cavg3 = $rows->cavg3;
        $this->position3 = $rows->position3;
        $this->acommentid = $rows->acommentid;
        $this->dcommentid = $rows->dcommentid;
        $this->ocomment = $rows->ocomment;
        $this->enabled = $rows->enabled;

        $this->acommentid2 = $rows->acommentid2;
        $this->acommentid3 = $rows->acommentid3;
        $this->dcommentid2 = $rows->dcommentid2;
        $this->dcommentid3 = $rows->dcommentid3;
        $this->ocomment2 = $rows->ocomment2;
        $this->ocomment3 = $rows->ocomment3;

        if ($this->rcs_id > 0) {
            return true;
            exit;
        } else {
            return false;
            exit;
        }

    }

    public function getAcademicComment($acommentid)
    {
        include("rcs_config.php");
        $sqlac = "select acomment from acomment where acommendid=$acommentid";
        $resultac = mysqli_query($link, $sqlac);
        $rac = mysqli_fetch_object($resultac);
        return $rac->acomment;

    }

    public function getDisciplinaryComment($dcommentid)
    {
        include("rcs_config.php");
        $sqldc = "select dcomment from dcomment where dcommentid=$dcommentid";
        $resultdc = mysqli_query($link, $sqldc);
        $rdc = mysqli_fetch_object($resultdc);
        return $rdc->dcomment;

    }

    public function SaveModify($id) //save record. if srcs=0 then insert, else modify
    {
        include("rcs_config.php");
        if ($id > 0) {

            $sql = " UPDATE reportcardsummary SET  startyear = '$this->startyear',classid = '$this->classid',studentid = '$this->studentid',avg1 = '$this->avg1',cavg1 = '$this->cavg1',position1 = '$this->position1',avg2 = '$this->avg2',cavg2 = '$this->cavg2',position2 = '$this->position2',avg3 = '$this->avg3',cavg3 = '$this->cavg3',position3 = '$this->position3',acommentid = '$this->acommentid',dcommentid = '$this->dcommentid',ocomment = '$this->ocomment',enabled = '$this->enabled', acommentid2='$this->acommentid2', dcommentid2='$this->dcommentid2', acommentid3='$this->acommentid3', dcommentid3='$this->dcommentid3', ocomment2='$this->ocomment2', ocomment3='$this->ocomment3' WHERE rcs_id = $id ";
        } else {
            $sql = "INSERT INTO reportcardsummary( startyear,classid,studentid,avg1,cavg1,position1,avg2,cavg2,position2,avg3,cavg3,position3,acommentid,dcommentid,ocomment,enabled,acommentid2,dcommentid2,ocomment2, acommentid3,dcommentid3, ocomment3 ) VALUES ( '$this->startyear','$this->classid','$this->studentid','$this->avg1','$this->cavg1','$this->position1','$this->avg2','$this->cavg2','$this->position2','$this->avg3','$this->cavg3','$this->position3','1','1','$this->ocomment','$this->enabled','$this->acommentid2','$this->dcommentid2','$this->ocomment2', '$this->acommentid3','$this->dcommentid3', '$this->ocomment3' )";

        }

        $result = mysqli_query($link, $sql);
        if ($result) {
            return true;
            exit;
        } else {
            return false;
            exit;
        }

    }

    public function GetCurrentStartYear()
    {
        include("rcs_config.php");
        $sql = "select startyear from currentacademicyear";
        $result = mysqli_query($link, $sql);

        if ($rr = mysqli_fetch_row($result)) {
            return $rr[0];
            exit;
        } else {
            return 0;
            exit;
        }

    }

    public function delete($id)
    {
        include("rcs_config.php");
        $sql = "DELETE FROM reportcardsummary WHERE rcs_id = $id;";
        $result = mysqli_query($link, $sql);
        if ($result) {
            return true;
            exit;
        } else {
            return false;
            exit;
        }

    }


    public function FindClassAvg($fclassid) //search for a record using currentyear
    {
        include("rcs_config.php");
        $query = "select  max(a.cavg1) as cavg1, max(a.cavg2) as cavg2, max(a.cavg3) as cavg3 from reportcardsummary a  where  a.startyear=(select startyear from currentacademicyear) and a.classid=$fclassid";
        //	echo $query; exit;
        $result = mysqli_query($link, $query);
        $rows = mysqli_fetch_object($result);

        $this->rcs_id = $rows->rcs_id;
        $this->startyear = $rows->startyear;
        $this->classid = $rows->classid;
        $this->studentid = $rows->studentid;
        $this->avg1 = $rows->avg1;
        $this->cavg1 = $rows->cavg1;
        $this->position1 = $rows->position1;
        $this->avg2 = $rows->avg2;
        $this->cavg2 = $rows->cavg2;
        $this->position2 = $rows->position2;
        $this->avg3 = $rows->avg3;
        $this->cavg3 = $rows->cavg3;
        $this->position3 = $rows->position3;
        $this->acommentid = $rows->acommentid;
        $this->dcommentid = $rows->dcommentid;
        $this->ocomment = $rows->ocomment;
        $this->enabled = $rows->enabled;

        $this->acommentid2 = $rows->acommentid2;
        $this->acommentid3 = $rows->acommentid3;
        $this->dcommentid2 = $rows->dcommentid2;
        $this->dcommentid3 = $rows->dcommentid3;
        $this->ocomment2 = $rows->ocomment2;
        $this->ocomment3 = $rows->ocomment3;

        if ($this->rcs_id > 0) {
            return true;
            exit;
        } else {
            return false;
            exit;
        }

    }

}
