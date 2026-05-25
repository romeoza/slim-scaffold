<?php


namespace Core\Utils;


class Session
{
    public static function get(string $key)
    {
        if (!self::exists($key)) return null;
        return $_SESSION[$key];
    }

    public static function put(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function delete(string $key): void
    {
        if (self::exists($key)) unset($_SESSION[$key]);
    }

    public static function exists(string $key): bool
    {
        if (!isset($_SESSION[$key])){
            return false;
        }
        return true;
    }

    /**
     * DESC: Time session activity and logout after specified interval
     * @return bool
     */
    public static function SessionInActive(): bool
    {
        $logLength = 1800; # time in seconds :: 1800 = 30 minutes
        $ctime = strtotime("now");
        # If no session time is created, create one
        if(!Session::exists('activity')){
            Session::put('activity', $ctime);
        } else {
            # Check if they have exceded the time limit of inactivity
            if((strtotime("now") - Session::get('activity') > $logLength)){
                self::destroy();
                return true;
            }else{
                # If they have not exceded the time limit of inactivity, keep them logged in
                Session::put('activity',$ctime);
            }
        }
        return false;
    }

    public static function regenerate(){
        session_regenerate_id();
    }

    public static function destroy()
    {
        session_destroy();
    }

    /**
     * @param $id
     */
    public static function init($id): void
    {
        self::regenerate();
        self::put('__fingerprint_', self::generateFingerprint($id));
    }

    /**
     * DESC: Fingerprint validation
     * @param $id
     * @return bool
     */
    public static function validate($id): bool
    {
        if (self::exists('__fingerprint_')){
            //validate
            if (self::get('__fingerprint_') === self::generateFingerprint($id)){
                return true;
            }
        }

        self::destroy();
        return false;
    }

    private static function generateFingerprint($id): string
    {
        $string = $_SERVER['HTTP_USER_AGENT'];
        $string .= $id;
        return md5($string);
    }

}