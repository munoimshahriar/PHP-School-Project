<?php
/*
 |  utility.php
 |  --------------------------------------------------------------------
 |  The project-wide Utility class.
 |  Per the assignment:
 |    - Holds validation helpers and any reusable method.
 |    - All database activity for the app lives here.
 |    - No Get_Data-style form-capture methods.
 |
 |  This file is ALWAYS included via an absolute path using __DIR__,
 |  which makes it work from any sub-folder and is case-safe on Linux.
 */

require_once __DIR__ . '/Data/dbfile.php';

class myfunctions
{
    /** @var mysqli */
    private $db;

    public function __construct()
    {
        global $connection;
        $this->db = $connection;
    }

    /* =================================================================
     | VALIDATION HELPERS
     | ================================================================= */

    /** Returns 1 if non-empty after trim, 0 otherwise. */
    public function validate_input($string)
    {
        return (trim((string)$string) === '') ? 0 : 1;
    }

    public function validate_email($email)
    {
        return filter_var(trim((string)$email), FILTER_VALIDATE_EMAIL) ? 1 : 0;
    }

    public function validate_match($a, $b)
    {
        return ($a === $b) ? 1 : 0;
    }

    public function validate_length($string, $min, $max)
    {
        $len = strlen(trim((string)$string));
        return ($len >= $min && $len <= $max) ? 1 : 0;
    }

    /** Strong-enough password for a school project: 6+ chars. */
    public function validate_password_strength($pswd)
    {
        return (strlen($pswd) >= 6) ? 1 : 0;
    }

    /** Escape a value for safe HTML output. */
    public function escape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /* =================================================================
     | USERS
     | ================================================================= */

    public function user_email_exists($email)
    {
        $stmt = $this->db->prepare('SELECT userid FROM users WHERE emailaddress = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function user_username_exists($username)
    {
        $stmt = $this->db->prepare('SELECT userid FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    /**
     * Create a regular user + their secret question.
     * Returns new userid on success, 0 on failure.
     */
    public function create_user($fname, $lname, $username, $email, $password, $questionid, $answer)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users
                   (firstname, lastname, username, emailaddress, password,
                    role, superuser, status, creationdate)
                 VALUES (?, ?, ?, ?, ?, 2, 0, 1, CURDATE())'
            );
            $stmt->bind_param('sssss', $fname, $lname, $username, $email, $hash);
            $stmt->execute();
            $uid = $stmt->insert_id;
            $stmt->close();

            $stmt = $this->db->prepare(
                'INSERT INTO userquestions (userid, questionid, answer, status) VALUES (?,?,?,1)'
            );
            $stmt->bind_param('iis', $uid, $questionid, $answer);
            $stmt->execute();
            $stmt->close();

            $this->db->commit();
            return $uid;
        } catch (Exception $ex) {
            $this->db->rollback();
            return 0;
        }
    }

    /** Return full user row by username OR email; null if not found. */
    public function find_user_for_login($loginId)
    {
        $stmt = $this->db->prepare(
            'SELECT userid, firstname, lastname, username, emailaddress,
                    password, role, superuser, status
               FROM users
              WHERE username = ? OR emailaddress = ?
              LIMIT 1'
        );
        $stmt->bind_param('ss', $loginId, $loginId);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $res ?: null;
    }

    public function get_user_by_id($userid)
    {
        $stmt = $this->db->prepare(
            'SELECT userid, firstname, lastname, username, emailaddress,
                    role, superuser, status
               FROM users WHERE userid = ? LIMIT 1'
        );
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $res ?: null;
    }

    public function update_user_profile($userid, $fname, $lname, $username, $email)
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET firstname=?, lastname=?, username=?, emailaddress=? WHERE userid=?'
        );
        $stmt->bind_param('ssssi', $fname, $lname, $username, $email, $userid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function update_user_password($userid, $newPassword)
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('UPDATE users SET password=? WHERE userid=?');
        $stmt->bind_param('si', $hash, $userid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function get_all_users()
    {
        $res = $this->db->query(
            'SELECT userid, firstname, lastname, username, emailaddress,
                    role, superuser, status, creationdate
               FROM users ORDER BY userid DESC'
        );
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function set_user_blocked($userid, $blocked)
    {
        $val = $blocked ? 0 : 1; // status=0 blocked, 1 active
        $stmt = $this->db->prepare('UPDATE users SET status=? WHERE userid=?');
        $stmt->bind_param('ii', $val, $userid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function set_super_user($userid, $isSuper)
    {
        $val = $isSuper ? 1 : 0;
        $stmt = $this->db->prepare('UPDATE users SET superuser=? WHERE userid=?');
        $stmt->bind_param('ii', $val, $userid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* =================================================================
     | SECRET QUESTIONS / PASSWORD RECOVERY
     | ================================================================= */

    public function get_secret_questions()
    {
        $res = $this->db->query(
            'SELECT questionid, question FROM secretquestions WHERE status=1 ORDER BY questionid'
        );
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function verify_secret_answer($email, $questionid, $answer)
    {
        $stmt = $this->db->prepare(
            'SELECT u.userid
               FROM users u
               JOIN userquestions q ON q.userid = u.userid
              WHERE u.emailaddress = ?
                AND q.questionid   = ?
                AND q.answer       = ?
              LIMIT 1'
        );
        $stmt->bind_param('sis', $email, $questionid, $answer);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? (int)$row['userid'] : 0;
    }

    /* =================================================================
     | SUBJECTS
     | ================================================================= */

    public function get_active_subjects()
    {
        $res = $this->db->query(
            'SELECT subjectid, title FROM subjects WHERE status=1 ORDER BY title'
        );
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function subject_exists($title)
    {
        $stmt = $this->db->prepare('SELECT subjectid FROM subjects WHERE title = ? LIMIT 1');
        $stmt->bind_param('s', $title);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function create_subject($title)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO subjects (title, datecreated, status) VALUES (?, CURDATE(), 1)'
        );
        $stmt->bind_param('s', $title);
        $ok = $stmt->execute();
        $id = $stmt->insert_id;
        $stmt->close();
        return $ok ? $id : 0;
    }

    /* =================================================================
     | BLOGS
     | ================================================================= */

    /** Returns every visible blog with author + subject name. */
    public function get_visible_blogs()
    {
        $sql = 'SELECT b.blogid, b.title, b.body, b.postdate, b.posttime,
                       b.subjectid, s.title AS subject_title,
                       u.userid, u.firstname, u.lastname, u.username,
                       u.superuser
                  FROM blogs b
                  JOIN users    u ON u.userid    = b.posteduser
                  JOIN subjects s ON s.subjectid = b.subjectid
                 WHERE b.status = 1
                 ORDER BY b.postdate DESC, b.posttime DESC';
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /** Same as get_visible_blogs but includes blocked/removed rows for admin. */
    public function get_all_blogs_for_admin()
    {
        $sql = 'SELECT b.blogid, b.title, b.body, b.postdate, b.posttime,
                       b.status, b.subjectid, s.title AS subject_title,
                       u.userid, u.firstname, u.lastname, u.username
                  FROM blogs b
                  JOIN users    u ON u.userid    = b.posteduser
                  JOIN subjects s ON s.subjectid = b.subjectid
                 ORDER BY b.postdate DESC, b.posttime DESC';
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function get_blog_by_id($blogid)
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, s.title AS subject_title,
                    u.firstname, u.lastname, u.username, u.superuser
               FROM blogs b
               JOIN users    u ON u.userid    = b.posteduser
               JOIN subjects s ON s.subjectid = b.subjectid
              WHERE b.blogid = ? LIMIT 1'
        );
        $stmt->bind_param('i', $blogid);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $res ?: null;
    }

    public function create_blog($subjectid, $title, $body, $userid)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO blogs
              (subjectid, title, body, postdate, posttime, status, posteduser)
              VALUES (?,?,?,CURDATE(),CURTIME(),1,?)'
        );
        $stmt->bind_param('issi', $subjectid, $title, $body, $userid);
        $ok = $stmt->execute();
        $id = $stmt->insert_id;
        $stmt->close();
        return $ok ? $id : 0;
    }

    public function remove_blog($blogid)
    {
        $stmt = $this->db->prepare('UPDATE blogs SET status=0 WHERE blogid=?');
        $stmt->bind_param('i', $blogid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function restore_blog($blogid)
    {
        $stmt = $this->db->prepare('UPDATE blogs SET status=1 WHERE blogid=?');
        $stmt->bind_param('i', $blogid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* =================================================================
     | COMMENTS
     | ================================================================= */

    public function get_comments_for_blog($blogid)
    {
        $stmt = $this->db->prepare(
            'SELECT c.commentid, c.comment, c.commentdate, c.commenttime,
                    c.status,
                    u.userid, u.firstname, u.lastname, u.username, u.superuser,
                    b.subjectid
               FROM comments c
               JOIN users u ON u.userid = c.commentuser
               JOIN blogs b ON b.blogid = c.blogid
              WHERE c.blogid = ? AND c.status = 1
              ORDER BY c.commentdate, c.commenttime'
        );
        $stmt->bind_param('i', $blogid);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function get_all_comments_for_admin()
    {
        $sql = 'SELECT c.commentid, c.comment, c.commentdate, c.commenttime,
                       c.status, c.blogid,
                       u.userid, u.username,
                       b.title AS blog_title
                  FROM comments c
                  JOIN users u ON u.userid = c.commentuser
                  JOIN blogs b ON b.blogid = c.blogid
                 ORDER BY c.commentdate DESC, c.commenttime DESC';
        $res = $this->db->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function create_comment($blogid, $userid, $commentText)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO comments
                (blogid, commentuser, comment, commentdate, commenttime, status)
                VALUES (?,?,?,CURDATE(),CURTIME(),1)'
        );
        $stmt->bind_param('iis', $blogid, $userid, $commentText);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function remove_comment($commentid)
    {
        $stmt = $this->db->prepare('UPDATE comments SET status=0 WHERE commentid=?');
        $stmt->bind_param('i', $commentid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* =================================================================
     | SUBJECT EXPERTS
     | ================================================================= */

    public function assign_expert($userid, $subjectid)
    {
        $stmt = $this->db->prepare(
            'INSERT IGNORE INTO expert_subjects (userid, subjectid, assigned)
             VALUES (?,?,CURDATE())'
        );
        $stmt->bind_param('ii', $userid, $subjectid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function remove_expert($userid, $subjectid)
    {
        $stmt = $this->db->prepare(
            'DELETE FROM expert_subjects WHERE userid=? AND subjectid=?'
        );
        $stmt->bind_param('ii', $userid, $subjectid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function is_expert($userid, $subjectid)
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM expert_subjects WHERE userid=? AND subjectid=? LIMIT 1'
        );
        $stmt->bind_param('ii', $userid, $subjectid);
        $stmt->execute();
        $stmt->store_result();
        $found = $stmt->num_rows > 0;
        $stmt->close();
        return $found;
    }

    public function get_expert_subjects_for_user($userid)
    {
        $stmt = $this->db->prepare(
            'SELECT es.subjectid, s.title
               FROM expert_subjects es
               JOIN subjects s ON s.subjectid = es.subjectid
              WHERE es.userid = ?'
        );
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /* =================================================================
     | ADMIN MESSAGES / WARNINGS
     | ================================================================= */

    public function post_user_message($userid, $text)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_messages (userid, message, postdate, isread)
             VALUES (?,?,NOW(),0)'
        );
        $stmt->bind_param('is', $userid, $text);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function get_user_messages($userid)
    {
        $stmt = $this->db->prepare(
            'SELECT messageid, message, postdate, isread
               FROM user_messages
              WHERE userid=?
              ORDER BY postdate DESC'
        );
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function mark_message_read($messageid)
    {
        $stmt = $this->db->prepare('UPDATE user_messages SET isread=1 WHERE messageid=?');
        $stmt->bind_param('i', $messageid);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* =================================================================
     | SESSION / AUTH HELPERS
     | ================================================================= */

    /** Ensures a session is started. Safe to call repeatedly. */
    public static function start_session()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /** True if a user is currently logged in. */
    public static function is_logged_in()
    {
        self::start_session();
        return !empty($_SESSION['user_id']);
    }

    public static function current_user_id()
    {
        self::start_session();
        return $_SESSION['user_id'] ?? 0;
    }

    public static function is_admin()
    {
        self::start_session();
        return !empty($_SESSION['is_admin']);
    }

    public static function is_super_user()
    {
        self::start_session();
        return !empty($_SESSION['is_super_user']);
    }

    /** Redirects to Login page when not authenticated. */
    public static function require_login($redirect = '../Account/login.php')
    {
        if (!self::is_logged_in()) {
            header('Location: ' . $redirect);
            exit;
        }
    }

    /** Redirects non-admins away. */
    public static function require_admin($redirect = '../Account/login.php')
    {
        self::require_login($redirect);
        if (!self::is_admin()) {
            header('Location: ../Customer/landing.php');
            exit;
        }
    }
} // end of class
?>
