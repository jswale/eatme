<?php

namespace App\Composer;

/**
 * PHP 8 fixes for the locked (2016) dependencies, replayed after each composer install.
 * shortcut: string patches tied to the versions of composer.lock, drop them when the stack is upgraded.
 */
class Patches
{
    public static function apply($vendor = 'vendor')
    {
        $dbal = 'doctrine/dbal/lib/Doctrine/DBAL/Driver/';
        self::replace("$vendor/{$dbal}PDOConnection.php",
            'public function query()',
            'public function query(?string $query = null, ?int $fetchMode = null, mixed ...$fetchModeArgs): \PDOStatement|false');

        $statement = "$vendor/{$dbal}PDOStatement.php";
        self::replace($statement,
            'public function setFetchMode($fetchMode, $arg2 = null, $arg3 = null)',
            'public function setFetchMode($fetchMode, ...$args): bool');
        self::replace($statement,
            '            if ($arg2 === null && $arg3 === null) {',
            '            $arg2 = $args[0] ?? null;
            $arg3 = $args[1] ?? null;
            if ($arg2 === null && $arg3 === null) {');
        self::replace($statement,
            'public function fetchAll($fetchMode = null, $fetchArgument = null, $ctorArgs = null)',
            'public function fetchAll($fetchMode = null, ...$args): array');
        self::replace($statement,
            '            if ($fetchMode === null && $fetchArgument === null && $ctorArgs === null) {',
            '            $fetchArgument = $args[0] ?? null;
            $ctorArgs = $args[1] ?? null;
            if ($fetchMode === null && $fetchArgument === null && $ctorArgs === null) {');

        // PHP 8.1 shares static variables with child classes: annotations and DQL got the same regex
        self::replace("$vendor/doctrine/lexer/lib/Doctrine/Common/Lexer/AbstractLexer.php",
            'static $regex;', '$regex = null;');

        // array_key_exists() no longer accepts objects
        self::replace("$vendor/twig/twig/lib/Twig/Template.php",
            'array_key_exists((string) $item, $object)', 'array_key_exists((string) $item, (array) $object)');

        // count(null) is fatal
        self::replace("$vendor/symfony/validator/Validator/RecursiveContextualValidator.php",
            'count($cascadedGroups) > 0', '$cascadedGroups !== null && count($cascadedGroups) > 0');

        // $string{0} is a parse error
        foreach (array('Constraints/UuidValidator', 'Constraints/IssnValidator', 'Constraints/LuhnValidator', 'Constraints/IsbnValidator', 'Util/PropertyPath') as $name) {
            $file = "$vendor/symfony/validator/$name.php";
            file_put_contents($file, preg_replace('/(\$\w+)\{([^{}\n]+)\}/', '$1[$2]', self::read($file)));
        }

        // PHP 8.1 adds full_path to $_FILES: without this, uploaded files are not recognised
        $file = "$vendor/symfony/http-foundation/FileBag.php";
        $code = self::read($file);
        if (strpos($code, 'full_path') === false) {
            $code = preg_replace('/(function (?:fixPhpFilesArray|convertFileInformation)\(\$(\w+)\)\s*\{\n)/',
                "$1        unset(\$$2['full_path']);\n", $code, -1, $count);
            if ($count !== 2) {
                throw new \RuntimeException("Patch does not apply: $file");
            }
            file_put_contents($file, $code);
        }
    }

    private static function replace($file, $search, $replace)
    {
        $code = self::read($file);
        if (strpos($code, $replace) !== false) {
            return;
        }
        if (strpos($code, $search) === false) {
            throw new \RuntimeException("Patch does not apply: $file");
        }
        file_put_contents($file, str_replace($search, $replace, $code));
    }

    private static function read($file)
    {
        if (!is_file($file)) {
            throw new \RuntimeException("Patch target missing: $file");
        }

        return file_get_contents($file);
    }
}
