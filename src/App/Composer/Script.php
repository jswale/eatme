<?php

namespace App\Composer;

class Script
{
    public static function install()
    {
        @mkdir('var/cache', 0777);
        @mkdir('var/log', 0777);
        @mkdir('web/upload', 0777);
        @mkdir('web/upload/images', 0777);
        chmod('bin/console', 0755);
        Patches::apply();
    }
}
