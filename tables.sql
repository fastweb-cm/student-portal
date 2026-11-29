CREATE TABLE `currentacademicyear` (
    `startyear` int(11) NOT NULL,
    `endyear` int(11) NOT NULL,
    `termid` int(11) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

CREATE TABLE `gender` (
  `genderid` varchar(1) NOT NULL,
  `gender` varchar(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `lkup_coursetitle` (
    `courseid` int(11) NOT NULL,
    `ccode` varchar(20) NOT NULL,
    `ctitle` varchar(300) NOT NULL,
    `creditvalue` float NOT NULL DEFAULT '6'
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `lkup_securityquestions` (
    `sqid` int(11) NOT NULL,
    `question` varchar(200) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `mstatus` (
  `msid` int NOT NULL,
  `mstatus` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `role` (
    `roleid` int(11) NOT NULL,
    `role` varchar(20) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

CREATE TABLE `status` (
    `statusid` int(11) NOT NULL,
    `status` varchar(20) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

CREATE TABLE `student` (
  `studentid` int NOT NULL,
  `sregnum` char(12) NOT NULL,
  `spassword` varchar(25) NOT NULL,
  `surname` varchar(50) NOT NULL,
  `othernames` varchar(100) DEFAULT NULL,
  `currentclassid` int NOT NULL,
  `dob` date DEFAULT NULL,
  `pob` varchar(50) DEFAULT NULL,
  `gender` varchar(1) NOT NULL,
  `saddress` varchar(100) DEFAULT NULL,
  `stel` varchar(20) DEFAULT NULL,
  `semail` varchar(50) DEFAULT NULL,
  `sphoto` varchar(200) DEFAULT NULL,
  `gfullname` varchar(100) DEFAULT NULL,
  `gaddress` varchar(100) DEFAULT NULL,
  `gtel` varchar(20) DEFAULT NULL,
  `gemail` varchar(50) DEFAULT NULL,
  `goccupation` varchar(50) DEFAULT NULL,
  `sstatusid` int NOT NULL,
  `dateofenrolment` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `tbl_logs` (
    `id` int(11) NOT NULL,
    `category` varchar(100) NOT NULL DEFAULT 'info',
    `description` varchar(200) NOT NULL,
    `userid` int(11) DEFAULT NULL,
    `datetime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `tbl_restrictedstudents` (
    `rsid` int(11) NOT NULL,
    `matnum` varchar(20) NOT NULL,
    `reason` varchar(200) NOT NULL,
    `status` enum('restricted', 'uplifted') NOT NULL,
    `datecreated` date NOT NULL,
    `datemodified` date NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `tbl_studentcomplaints` (
    `complaintid` int(11) NOT NULL,
    `subject` varchar(200) NOT NULL,
    `description` text NOT NULL,
    `datetimesubmitted` datetime NOT NULL,
    `replydatetime` datetime DEFAULT NULL,
    `replymessage` text NOT NULL,
    `status` enum(
        'Pending',
        'Being Treated',
        'Treated',
        'Closed',
        'Cancelled'
    ) NOT NULL DEFAULT 'Pending',
    `matnum` varchar(20) NOT NULL,
    `startyear` int(11) NOT NULL,
    `semester` enum('1', '2', '3') NOT NULL,
    `adminid` int(11) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `tbl_studentcredentials` (
    `credentialid` int(11) NOT NULL,
    `matnum` varchar(20) NOT NULL,
    `email` varchar(300) NOT NULL,
    `tel` varchar(100) DEFAULT NULL,
    `activationcode` varchar(100) DEFAULT NULL,
    `password` varchar(200) DEFAULT NULL,
    `datemodified` date DEFAULT NULL,
    `status` enum(
        'signup',
        'activate',
        'active',
        'disabled'
    ) NOT NULL DEFAULT 'signup',
    `securityquestion1` int(11) DEFAULT NULL,
    `securityanswer1` varchar(300) DEFAULT NULL,
    `securityquestion2` int(11) DEFAULT NULL,
    `securityanswer2` varchar(300) DEFAULT NULL,
    `prooffilepath` varchar(300) DEFAULT NULL,
    `comment` varchar(300) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `tbl_uploadmarks` (
    `matnum` varchar(20) NOT NULL,
    `coursecode` varchar(10) NOT NULL,
    `coursetype` char(1) NOT NULL DEFAULT 'C',
    `ca` float NOT NULL DEFAULT '0',
    `exam` float NOT NULL DEFAULT '0',
    `examcode` varchar(20) NOT NULL,
    `acadyear` varchar(9) NOT NULL,
    `semester` int(11) NOT NULL,
    `datecreated` datetime NOT NULL,
    `datemodified` datetime NOT NULL,
    `uploadbatchno` varchar(30) DEFAULT NULL,
    `creditvalue` int(11) NOT NULL DEFAULT '6',
    `catotal` float NOT NULL DEFAULT '40'
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `tbl_uploadstudents` (
    `studentid` int(11) NOT NULL,
    `matriculationno` varchar(20) NOT NULL,
    `fullnames` varchar(300) NOT NULL,
    `gender` enum('M', 'F') NOT NULL DEFAULT 'F',
    `dob` date DEFAULT NULL,
    `pob` varchar(200) DEFAULT NULL,
    `regionoforiginid` int(11) DEFAULT NULL,
    `divisionoforiginid` int(11) DEFAULT NULL,
    `programme` varchar(200) NOT NULL,
    `department` varchar(200) NOT NULL,
    `faculty` varchar(200) NOT NULL,
    `admissiondate` date DEFAULT NULL,
    `password` varchar(200) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `teacher` (
    `teacherid` int(11) NOT NULL,
    `tregnum` varchar(12) NOT NULL COMMENT 'a code generated to id staff',
    `tusername` varchar(25) NOT NULL,
    `tpassword` varchar(100) NOT NULL,
    `tsurname` varchar(50) NOT NULL,
    `tothernames` varchar(100) DEFAULT NULL,
    `ttitleid` int(11) NOT NULL,
    `qualification` varchar(100) DEFAULT NULL,
    `roleid` int(11) DEFAULT NULL,
    `positionheld` varchar(50) DEFAULT NULL,
    `tphoto` longblob,
    `email` varchar(200) DEFAULT NULL,
    `telephone` varchar(100) DEFAULT NULL,
    `associatedschoolcode` varchar(20) DEFAULT NULL,
    `canlogin` tinyint(4) NOT NULL DEFAULT '0'
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

CREATE TABLE `title` (
    `titleid` int(11) NOT NULL,
    `title` varchar(30) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = latin1;
