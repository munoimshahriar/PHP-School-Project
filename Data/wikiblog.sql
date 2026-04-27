-- =====================================================================
--  Wiki Blog  -  corrected schema
--  Drop + recreate for a clean install on XAMPP / MariaDB / MySQL.
--  Import via phpMyAdmin or:  mysql -u root < wikiblog.sql
-- =====================================================================

DROP DATABASE IF EXISTS `wikiblog`;
CREATE DATABASE `wikiblog` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `wikiblog`;

-- ---------------------------------------------------------------------
-- users
--   role       : 1 = administrator, 2 = regular user
--   superuser  : 0 = no, 1 = yes         (can create subjects)
--   status     : 1 = active, 0 = blocked
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `userid`        INT(11)        NOT NULL AUTO_INCREMENT,
  `firstname`     VARCHAR(40)    NOT NULL,
  `lastname`      VARCHAR(40)    NOT NULL,
  `username`      VARCHAR(40)    NOT NULL,
  `emailaddress`  VARCHAR(150)   NOT NULL,
  `password`      VARCHAR(255)   NOT NULL,
  `role`          TINYINT(1)     NOT NULL DEFAULT 2,
  `superuser`     TINYINT(1)     NOT NULL DEFAULT 0,
  `status`        TINYINT(1)     NOT NULL DEFAULT 1,
  `creationdate`  DATE           NOT NULL,
  PRIMARY KEY (`userid`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_email`    (`emailaddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- secretquestions
-- ---------------------------------------------------------------------
CREATE TABLE `secretquestions` (
  `questionid` INT(11)      NOT NULL AUTO_INCREMENT,
  `question`   VARCHAR(150) NOT NULL,
  `status`     TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`questionid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `secretquestions` (`question`, `status`) VALUES
 ('What was your first pet''s name',     1),
 ('What was your first job',             1),
 ('When did you finish high school',     1),
 ('What is your favorite color',         1),
 ('What is your favorite vacation spot', 1);

-- ---------------------------------------------------------------------
-- userquestions  (link a user to their chosen secret question + answer)
-- ---------------------------------------------------------------------
CREATE TABLE `userquestions` (
  `uquestionid` INT(11)      NOT NULL AUTO_INCREMENT,
  `userid`      INT(11)      NOT NULL,
  `questionid`  INT(11)      NOT NULL,
  `answer`      VARCHAR(150) NOT NULL,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`uquestionid`),
  KEY `idx_userquestions_user` (`userid`),
  CONSTRAINT `fk_uq_user`     FOREIGN KEY (`userid`)     REFERENCES `users`(`userid`)          ON DELETE CASCADE,
  CONSTRAINT `fk_uq_question` FOREIGN KEY (`questionid`) REFERENCES `secretquestions`(`questionid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- subjects
-- ---------------------------------------------------------------------
CREATE TABLE `subjects` (
  `subjectid`    INT(11)      NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(140) NOT NULL,
  `datecreated`  DATE         NOT NULL,
  `status`       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`subjectid`),
  UNIQUE KEY `uk_subject_title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- blogs
-- ---------------------------------------------------------------------
CREATE TABLE `blogs` (
  `blogid`       INT(11)      NOT NULL AUTO_INCREMENT,
  `subjectid`    INT(11)      NOT NULL,
  `title`        VARCHAR(140) NOT NULL,
  `body`         TEXT         NOT NULL,
  `postdate`     DATE         NOT NULL,
  `posttime`     TIME         NOT NULL,
  `status`       TINYINT(1)   NOT NULL DEFAULT 1,
  `posteduser`   INT(11)      NOT NULL,
  PRIMARY KEY (`blogid`),
  KEY `idx_blogs_subject` (`subjectid`),
  KEY `idx_blogs_user`    (`posteduser`),
  CONSTRAINT `fk_blogs_subject` FOREIGN KEY (`subjectid`)   REFERENCES `subjects`(`subjectid`),
  CONSTRAINT `fk_blogs_user`    FOREIGN KEY (`posteduser`)  REFERENCES `users`(`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- comments
-- ---------------------------------------------------------------------
CREATE TABLE `comments` (
  `commentid`    INT(11)    NOT NULL AUTO_INCREMENT,
  `blogid`       INT(11)    NOT NULL,
  `commentuser`  INT(11)    NOT NULL,
  `comment`      TEXT       NOT NULL,
  `commentdate`  DATE       NOT NULL,
  `commenttime`  TIME       NOT NULL,
  `status`       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`commentid`),
  KEY `idx_comments_blog` (`blogid`),
  KEY `idx_comments_user` (`commentuser`),
  CONSTRAINT `fk_comments_blog` FOREIGN KEY (`blogid`)      REFERENCES `blogs`(`blogid`)    ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`commentuser`) REFERENCES `users`(`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- expert_subjects  (maps a user -> subject(s) they are an expert in)
-- ---------------------------------------------------------------------
CREATE TABLE `expert_subjects` (
  `expertid`   INT(11) NOT NULL AUTO_INCREMENT,
  `userid`     INT(11) NOT NULL,
  `subjectid`  INT(11) NOT NULL,
  `assigned`   DATE    NOT NULL,
  PRIMARY KEY (`expertid`),
  UNIQUE KEY `uk_expert_user_subject` (`userid`,`subjectid`),
  CONSTRAINT `fk_ex_user`    FOREIGN KEY (`userid`)    REFERENCES `users`(`userid`)       ON DELETE CASCADE,
  CONSTRAINT `fk_ex_subject` FOREIGN KEY (`subjectid`) REFERENCES `subjects`(`subjectid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- user_messages  (admin posts warnings / messages to a user)
-- ---------------------------------------------------------------------
CREATE TABLE `user_messages` (
  `messageid`  INT(11)    NOT NULL AUTO_INCREMENT,
  `userid`     INT(11)    NOT NULL,
  `message`    TEXT       NOT NULL,
  `postdate`   DATETIME   NOT NULL,
  `isread`     TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`messageid`),
  KEY `idx_msg_user` (`userid`),
  CONSTRAINT `fk_msg_user` FOREIGN KEY (`userid`) REFERENCES `users`(`userid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Seed data: one administrator + one subject
--   admin login  -> username: admin   password: Admin123!
--   (hash generated with password_hash('Admin123!', PASSWORD_DEFAULT))
-- ---------------------------------------------------------------------
INSERT INTO `users`
  (`firstname`,`lastname`,`username`,`emailaddress`,`password`,`role`,`superuser`,`status`,`creationdate`)
VALUES
  ('Site','Admin','admin','admin@wikiblog.local',
   '$2y$10$oreit.RxlrH6Ucvam4Y0w.0gqv7mA23xvD6DI8pcq4MjLloQPVL96',
   1, 1, 1, CURRENT_DATE);

INSERT INTO `subjects` (`title`,`datecreated`,`status`)
VALUES ('General', CURRENT_DATE, 1);
