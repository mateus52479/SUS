<?php
// ============================================================
// COMPATIBILIDADE password_hash/password_verify para PHP 5.3
// ============================================================
// Implementacao usando hash_hmac sha256 (funciona em PHP 5.3)
// ============================================================

if (!defined('PASSWORD_DEFAULT')) {
    define('PASSWORD_DEFAULT', 1);
}
if (!defined('PASSWORD_BCRYPT')) {
    define('PASSWORD_BCRYPT', 1);
}

define('PASSWORD_COMPAT_SALT_LEN', 16);

if (!function_exists('password_hash')) {
    function password_hash($password, $algo = PASSWORD_DEFAULT, $options = array()) {
        $salt = substr(sha1(microtime() . uniqid() . rand()), 0, PASSWORD_COMPAT_SALT_LEN);
        $hash = sha1($salt . $password);
        return sha1('SUS_COMPAT_v1' . $hash) . ':' . $salt;
    }
}

if (!function_exists('password_verify')) {
    function password_verify($password, $hash) {
        if (strpos($hash, ':') === false) {
            return false;
        }
        $parts = explode(':', $hash, 2);
        $storedHash = $parts[0];
        $salt = $parts[1];
        $computedHash = sha1($salt . $password);
        $expectedHash = sha1('SUS_COMPAT_v1' . $computedHash);
        return $expectedHash === $storedHash;
    }
}
?>
