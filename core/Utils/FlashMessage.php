<?php


namespace Core\Utils;


class FlashMessage
{
    public static function put(array $msg): void
    {
        Session::delete(FLASH_MSG_KEY);
        Session::put(FLASH_MSG_KEY, $msg);
    }

    public static function get(): array {
        if (Session::exists(FLASH_MSG_KEY)) return Session::get(FLASH_MSG_KEY);
        return [];
    }

    public static function clear(): void {
        Session::delete(FLASH_MSG_KEY);
    }

    public static function exists(): bool {
        return Session::exists(FLASH_MSG_KEY);
    }

}