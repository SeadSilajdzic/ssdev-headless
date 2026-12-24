<?php

namespace Ssdev\Headless\Setup;

use Symfony\Component\Process\PhpExecutableFinder;

/**
 * What Composer and npm expect to find, which a web server often does not pass on to PHP.
 */
final class SetupEnvironment
{
    private const CONSOLE_SAPIS = ['cli', 'cli-server', 'phpdbg'];

    private const WINDOWS_PROFILE_KEY = 'HKCU\Volatile Environment';

    private const EXTRA_PATHS = ['/usr/local/bin', '/opt/homebrew/bin'];

    public function phpBinary(): string
    {
        if (in_array(PHP_SAPI, self::CONSOLE_SAPIS, true)) {
            return PHP_BINARY;
        }

        $version = [PHP_MAJOR_VERSION, PHP_MINOR_VERSION];
        $suffix = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';

        foreach ([dirname(PHP_BINARY), PHP_BINDIR] as $directory) {
            foreach (['php'.implode('', $version), 'php'.implode('.', $version), 'php'] as $name) {
                if (is_file("{$directory}/{$name}{$suffix}")) {
                    return "{$directory}/{$name}{$suffix}";
                }
            }
        }

        return (new PhpExecutableFinder)->find(false) ?: 'php';
    }

    /**
     * @return array<string, string|false> false removes a variable
     */
    public function variables(): array
    {
        return [
            ...$this->requestHeaders(),
            ...(PHP_OS_FAMILY === 'Windows' ? $this->windowsProfile() : $this->unixProfile()),
        ];
    }

    /**
     * FastCGI puts request headers in the environment, where a "Proxy" header would become Composer's HTTP_PROXY.
     *
     * @return array<string, false>
     */
    private function requestHeaders(): array
    {
        $names = array_filter(array_keys(getenv()), fn (string $name) => str_starts_with($name, 'HTTP_'));

        return array_fill_keys($names, false);
    }

    /**
     * @return array<string, string>
     */
    private function windowsProfile(): array
    {
        if (getenv('APPDATA') !== false && getenv('LOCALAPPDATA') !== false) {
            return [];
        }

        // Not through Process: it writes output to the temporary directory, which is among the missing variables.
        exec('reg query "'.self::WINDOWS_PROFILE_KEY.'"', $registry);
        preg_match_all('/^\s+(APPDATA|LOCALAPPDATA|USERPROFILE)\s+REG_SZ\s+(.+?)\s*$/m', implode("\n", $registry), $matches);
        $profile = array_combine($matches[1], $matches[2]);

        if (isset($profile['LOCALAPPDATA'])) {
            $profile['TEMP'] = $profile['TMP'] = $profile['LOCALAPPDATA'].'\Temp';
        }

        return $profile;
    }

    /**
     * @return array<string, string>
     */
    private function unixProfile(): array
    {
        $paths = array_unique([...explode(PATH_SEPARATOR, (string) getenv('PATH')), dirname($this->phpBinary()), ...self::EXTRA_PATHS]);
        $variables = ['PATH' => implode(PATH_SEPARATOR, array_filter($paths))];

        if (getenv('HOME') === false && function_exists('posix_getpwuid')) {
            $variables['HOME'] = (string) (posix_getpwuid(posix_geteuid())['dir'] ?? '');
        }

        return array_filter($variables);
    }
}
