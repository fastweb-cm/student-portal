CREATE TABLE `currentacademicyear` (
    `startyear` int(11) NOT NULL,
    `endyear` int(11) NOT NULL,
    `termid` int(11) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

CREATE TABLE `gender` (
    `genderid` varchar(1) NOT NULL,
    `gender` varchar(1) NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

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
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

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
) ENGINE = InnoDB DEFAULT CHARSET = latin1;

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

CREATE TABLE `tbl_pass_batches` (
    `batchid` int(11) NOT NULL AUTO_INCREMENT,
    `batch_code` varchar(32) NOT NULL,
    `total_passes` int(11) NOT NULL,
    `expiry_days` int(11) NOT NULL DEFAULT 90,
    `generated_at` datetime NOT NULL,
    `expires_at` datetime NOT NULL,
    `created_by` int(11) DEFAULT NULL,
    `notes` varchar(255) DEFAULT NULL,
    PRIMARY KEY (`batchid`),
    UNIQUE KEY `uq_pass_batches_code` (`batch_code`),
    KEY `idx_pass_batches_generated_at` (`generated_at`),
    KEY `idx_pass_batches_expires_at` (`expires_at`),
    KEY `idx_pass_batches_created_by` (`created_by`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE `tbl_pass_tokens` (
    `tokenid` int(11) NOT NULL AUTO_INCREMENT,
    `batchid` int(11) NOT NULL,
    `pass_no` int(11) NOT NULL,
    `token_code` varchar(24) NOT NULL,
    `token_hash` char(64) NOT NULL,
    `status` enum(
        'unused',
        'used',
        'expired',
        'revoked'
    ) NOT NULL DEFAULT 'unused',
    `matnum` varchar(20) DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `expires_at` datetime NOT NULL,
    `used_at` datetime DEFAULT NULL,
    `used_by_credential_id` int(11) DEFAULT NULL,
    PRIMARY KEY (`tokenid`),
    UNIQUE KEY `uq_pass_tokens_code` (`token_code`),
    UNIQUE KEY `uq_pass_tokens_hash` (`token_hash`),
    UNIQUE KEY `uq_pass_tokens_batch_passno` (`batchid`, `pass_no`),
    KEY `idx_pass_tokens_batch_status` (`batchid`, `status`),
    KEY `idx_pass_tokens_status_expiry` (`status`, `expires_at`),
    KEY `idx_pass_tokens_matnum` (`matnum`),
    CONSTRAINT `fk_pass_tokens_batch` FOREIGN KEY (`batchid`) REFERENCES `tbl_pass_batches` (`batchid`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8;

ALTER TABLE `tbl_uploadstudents`
DROP COLUMN `regionoforiginid`,
DROP COLUMN `divisionoforiginid`,
ADD COLUMN `option` varchar(200) DEFAULT NULL AFTER `faculty`;

-- Remove students.restrict (id = 5) from Admin (role_id = 4)
DELETE FROM `role_permissions`
WHERE
    `role_id` = 4
    AND `permission_id` = 5;

-- Ensure Finance (role_id = 5) has students.view (2), students.restrict (5), and profile.edit (check exact id in permissions table)
INSERT IGNORE INTO
    `role_permissions` (
        `role_id`,
        `permission_id`,
        `assigned_at`
    )
VALUES (5, 2, NOW()),
    (5, 5, NOW());

INSERT INTO
    `teacher` (
        `tregnum`,
        `tusername`,
        `tpassword`,
        `tsurname`,
        `tothernames`,
        `ttitleid`,
        `qualification`,
        `roleid`,
        `positionheld`,
        `email`,
        `telephone`,
        `associatedschoolcode`,
        `canlogin`
    )
VALUES (
        'T00013',
        'finance',
        '$2y$10$G2FIRORxn0Ckl1ChT08Smu2MnW.6/W6QVb7NSPCfpnVvdsRCeUrXu',
        'Bursary',
        'Account',
        1,
        NULL,
        5,
        'Finance Officer',
        'finance@huibcm.cm',
        '237600000000',
        NULL,
        1
    );

-- Grant profile.edit, students.view, and students.restrict to Finance (role_id = 5)
INSERT IGNORE INTO
    `role_permissions` (
        `role_id`,
        `permission_id`,
        `assigned_at`
    )
SELECT 5, `id`, NOW()
FROM `permissions`
WHERE
    `slug` IN (
        'profile.edit',
        'students.view',
        'students.restrict'
    );

ALTER TABLE `tbl_studentcredentials`
DROP COLUMN `securityquestion1`,
DROP COLUMN `securityanswer1`,
DROP COLUMN `securityquestion2`,
DROP COLUMN `securityanswer2`

ALTER TABLE `tbl_uploadmarks`
DROP COLUMN `examcode`,
ADD COLUMN `creditvalue` int NOT NULL DEFAULT '6' AFTER `uploadbatchno`,
ADD COLUMN `catotal` float NOT NULL DEFAULT '30' AFTER `creditvalue`;

TRUNCATE TABLE `tbl_uploadmarks`;

DROP TABLE student;

DROP TABLE status;

DROP TABLE gender;

CREATE TABLE `tbl_result_releases` (
    `release_id` int NOT NULL AUTO_INCREMENT,
    `acadyear` varchar(20) NOT NULL,
    `semester` tinyint NOT NULL,
    `faculty` varchar(150) NOT NULL DEFAULT '',
    `department` varchar(150) NOT NULL DEFAULT '',
    `programme` varchar(150) NOT NULL DEFAULT '',
    `is_published` tinyint(1) NOT NULL DEFAULT '0',
    `published_at` datetime DEFAULT NULL,
    `published_by` int DEFAULT NULL,
    `remarks` varchar(255) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`release_id`),
    UNIQUE KEY `uq_result_release_scope` (
        `acadyear`,
        `semester`,
        `faculty`,
        `department`,
        `programme`
    ),
    KEY `idx_release_lookup` (
        `acadyear`,
        `semester`,
        `is_published`
    ),
    KEY `idx_release_scope_filter` (
        `faculty`,
        `department`,
        `programme`
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 1) Ensure the permission exists (adjust table/column names if your RBAC tables use prefixes)
INSERT IGNORE INTO
    `permissions` (`name`, `description`)
VALUES (
        'results.publish',
        'Publish or unpublish student result slips by academic period and scope'
    );

-- 1) Insert the permission using `feature` and `slug`
INSERT IGNORE INTO
    `permissions` (
        `feature`,
        `slug`,
        `description`
    )
VALUES (
        'results',
        'results.publish',
        'Publish or unpublish student result slips by academic period and scope'
    );

-- 2) Grant results.publish to Admin role (role_id = 4)
INSERT IGNORE INTO
    `role_permissions` (`role_id`, `permission_id`)
SELECT 4, `id`
FROM `permissions`
WHERE
    `slug` = 'results.publish';

CREATE TABLE IF NOT EXISTS `tbl_result_slip_verifications` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `verification_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
    `matnum` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
    `acadyear` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
    `semester` tinyint unsigned NOT NULL,
    `faculty` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    `department` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    `programme` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    `gpa` decimal(4, 2) NOT NULL DEFAULT 0.00,
    `credits_attempted` decimal(6, 2) NOT NULL DEFAULT 0.00,
    `credits_earned` decimal(6, 2) NOT NULL DEFAULT 0.00,
    `courses_count` int unsigned NOT NULL DEFAULT 0,
    `marks_digest` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
    `payload` text COLLATE utf8mb4_unicode_ci NOT NULL,
    `signature` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
    `status` enum('active', 'revoked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
    `revoked_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `issued_by_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
    `issued_by_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `issued_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `verified_count` int unsigned NOT NULL DEFAULT 0,
    `last_verified_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rsv_verification_code` (`verification_code`),
    KEY `idx_rsv_student_period` (
        `matnum`,
        `acadyear`,
        `semester`
    ),
    KEY `idx_rsv_status` (`status`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
