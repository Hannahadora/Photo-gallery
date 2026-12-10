<?php

class Session {
    private $signed_in;
    public $user_id;
    public $message;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? '') == 443);

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            session_start();
        }

        $this->check_the_login();
        $this->check_message();
    }

    /**
     * A getter method to check if the user is signed in
     * @return bool
     */
    public function is_signed_in() {
        return $this->signed_in;
    }

    /**
     * Log the user in and regenerate the session ID to prevent fixation.
     * @return void
     */
    public function login($user) {
        if ($user) {
            session_regenerate_id(true);
            $this->user_id = $_SESSION['user_id'] = $user->id;
            $this->signed_in = true;
        }
    }

    /**
     * Remove authentication and all other data associated with the session.
     * @return void
     */
    public function logout() {
        $_SESSION = [];
        $this->user_id = null;
        $this->signed_in = false;

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        if (isset($_COOKIE[session_name()])) {
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? '') == 443);

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            unset($_COOKIE[session_name()]);
        }
    }

    /**
     * Check if the user is logged in and set the session variables accordingly
     * If the user is not logged in, unset the session variables
     * and set the signed_in property to false
     * @return void
     */
    private function check_the_login() {
        if (isset($_SESSION['user_id'])) {
            $this->user_id = $_SESSION['user_id'];
            $this->signed_in = true;
        } else {
            unset($this->user_id);
            $this->signed_in = false;
        }
    }

    public function message($msg="") {
        if(!empty($msg)) {
            $_SESSION['message'] = $msg;
        } else {
            return $this->message;
        }
    }

    private function check_message() {
        if(isset($_SESSION['message'])) {
            $this->message = $_SESSION['message'];
            unset($_SESSION['message']);
        } else {
            $this->message = "";
        }
    }
}

$session = new Session();

?>