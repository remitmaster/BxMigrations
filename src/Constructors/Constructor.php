<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Constructors;

class Constructor
{
    public const OBJ_USER           = 'USER';
    public const OBJ_BLOG_BLOG      = 'BLOG_BLOG';
    public const OBJ_BLOG_POST      = 'BLOG_POST';
    public const OBJ_BLOG_COMMENT   = 'BLOG_COMMENT';
    public const OBJ_TASKS_TASK     = 'TASKS_TASK';
    public const OBJ_CALENDAR_EVENT = 'CALENDAR_EVENT';
    public const OBJ_LEARN_ATTEMPT  = 'LEARN_ATTEMPT';
    public const OBJ_SONET_GROUP    = 'SONET_GROUP';
    public const OBJ_WEBDAV         = 'WEBDAV';
    public const OBJ_FORUM_MESSAGE  = 'FORUM_MESSAGE';

    public static function objHLBlock(int $id): string
    {
        return "HLBLOCK_{$id}";
    }

    public static function objIBlockSection(int $id): string
    {
        return "IBLOCK_{$id}_SECTION";
    }

    public static function objIBlock(int $id): string
    {
        return "IBLOCK_{$id}";
    }
}
