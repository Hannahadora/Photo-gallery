<?php
class User
{
    public $id;
    public $username;
    public $password;
    public $first_name;
    public $last_name;



    public static function find_all_users()
    {

        return self::find_this_query("SELECT * FROM users");
    }

    public static function get_user_by_id($id)
    {
        global $database;

        $connection = $database->get_connection();
        $statement = $connection->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $statement->bind_param("i", $id);
        $statement->execute();
        $result = $statement->get_result();
        $row = $result->fetch_assoc();
        $statement->close();

        return $row ? self::instantiation($row) : null;
    }

    public static function find_this_query($sql)
    {
        global $database;

        $result_set = $database->query($sql);
        $the_object_array = array();

        while ($row = mysqli_fetch_array($result_set)) {
            $the_object_array[] = self::instantiation($row);
        }


        return $the_object_array;
    }

    public static function verify_user($username, $password)
    {
        global $database;

        $connection = $database->get_connection();
        $statement = $connection->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $statement->bind_param("s", $username);
        $statement->execute();
        $result = $statement->get_result();
        $row = $result->fetch_assoc();
        $statement->close();

        /**
         * Checks if the provided user row exists and if the password is a valid string.
         *
         * @param mixed $row The user data row, which can be an associative array or null.
         * @param string $password The password to validate, expected to be a string.
         * 
         * @return void
         */
        if (!$row || !is_string($password)) {
            return false;
        }

        $user = self::instantiation($row);
        if (!is_string($user->password) || $user->password === '') {
            return false;
        }

        // password_verify() accepts only password hashes. A plain-text database
        // value therefore cannot authenticate, and no comparison fallback is used.
        if (password_verify($password, $user->password)) {
            return $user;
        }

        return false;
    }

    public static function username_exists($username)
    {
        global $database;

        $connection = $database->get_connection();
        $statement = $connection->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $statement->bind_param("s", $username);
        $statement->execute();
        $statement->store_result();
        $exists = $statement->num_rows > 0;
        $statement->close();

        return $exists;
    }

    public static function create($username, $password, $first_name, $last_name)
    {
        global $database;

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        if ($hashed_password === false) {
            return false;
        }

        $connection = $database->get_connection();

        try {
            $statement = $connection->prepare(
                "INSERT INTO users (username, password, first_name, last_name) VALUES (?, ?, ?, ?)"
            );
            $statement->bind_param("ssss", $username, $hashed_password, $first_name, $last_name);
            $statement->execute();
            $insert_id = $statement->insert_id;
            $statement->close();
        } catch (mysqli_sql_exception $exception) {
            error_log('User registration failed: ' . $exception->getMessage());
            return false;
        }

        if (!$insert_id) {
            return false;
        }

        $user = new self;
        $user->id = $insert_id;
        $user->username = $username;
        $user->password = $hashed_password;
        $user->first_name = $first_name;
        $user->last_name = $last_name;

        return $user;
    }

    public static function instantiation($the_record)
    {
        $the_object = new self;

        // $the_object->id         = $found_user['id'];
        // $the_object->username   = $found_user['username'];
        // $the_object->password   = $found_user['password'];
        // $the_object->first_name = $found_user['first_name'];
        // $the_object->last_name  = $found_user['last_name'];

        foreach ($the_record as $key => $value) {
            if ($the_object->has_the_attribute($key)) {
                $the_object->$key = $value;
            }
        }

        return $the_object;
    }

    private function has_the_attribute($attribute)
    {
        $object_properties = get_object_vars($this);
        return array_key_exists($attribute, $object_properties);
    }
}
