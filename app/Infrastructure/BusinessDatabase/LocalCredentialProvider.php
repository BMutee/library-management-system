<?php

namespace App\Infrastructure\BusinessDatabase;

use Throwable;

final class LocalCredentialProvider implements BusinessCredentialProvider
{
    public function __construct(private readonly BusinessConnectionIdentity $account = BusinessConnectionIdentity::Reader) {}

    public function identity(): BusinessConnectionIdentity
    {
        return $this->account;
    }

    private array $attempt = [];

    public function diagnostics(): array
    {
        return $this->attempt;
    }

    public static function category(int $exit): string
    {
        return match ($exit) {
            0 => 'parse', 11 => 'file', 12 => 'reparse', 13 => 'decrypt', 14 => 'pipe', default => 'exit'
        };
    }

    public function password(): string
    {
        $this->attempt = ['stage' => 'configuration'];
        if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Windows') {
            throw new BusinessDatabaseException(Failure::Credentials);
        }
        if ($this->account === BusinessConnectionIdentity::Reassignment &&
            (! app()->runningUnitTests() || getenv('LIBRARY_ACTOR_REHEARSAL') !== '031')) {
            throw new BusinessDatabaseException(Failure::Credentials);
        }
        app(BusinessDatabaseConfig::class)->validate();

        return $this->retrieve($this->command());
    }

    private function command(): array
    {
        $script = <<<'PS'
$ErrorActionPreference='Stop'
$startup=([DateTime]::UtcNow-[Diagnostics.Process]::GetCurrentProcess().StartTime.ToUniversalTime()).Ticks
$file='D:\LibraCoreIntegration\ACCOUNT.dpapi'
$watch=[Diagnostics.Stopwatch]::StartNew()
try {
    if ([IO.File]::GetAttributes($file) -band [IO.FileAttributes]::ReparsePoint) {exit 12}
    $encrypted=[IO.File]::ReadAllText($file).Trim()
} catch { exit 11 }
$read=$watch.Elapsed.Ticks
try {
    $secret=ConvertTo-SecureString -String $encrypted
    try { $password=[Net.NetworkCredential]::new('', $secret).Password }
    finally { $secret.Dispose() }
} catch { exit 13 }
$decrypt=$watch.Elapsed.Ticks-$read
try {
    if ($password -cnotmatch '\A[!-~]{1,255}\z') {exit 14}
    [Console]::Write(('{0}:{1}:{2}:{3}:' -f $startup,$read,$decrypt,$password.Length)+$password+':END')
} catch { exit 14 }
PS;

        return ['C:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe',
            '-NoProfile', '-NonInteractive', '-Command', str_replace('ACCOUNT', $this->account->value, $script)];
    }

    private function retrieve(#[\SensitiveParameter] array $command): string
    {
        $process = null;
        $password = null;
        $start = hrtime(true);
        $this->attempt = ['stage' => 'spawn', 'timeout' => false, 'validated' => false];
        try {
            $process = @proc_open($command, [
                0 => ['file', 'NUL', 'r'], 1 => ['pipe', 'w'], 2 => ['file', 'NUL', 'w'],
            ], $pipes, null, null, ['bypass_shell' => true, 'create_new_console' => false]);
            $created = hrtime(true);
            $this->attempt['spawn_ms'] = ($created - $start) / 1e6;
            if (is_resource($process)) {
                $this->attempt['stage'] = 'process';
                $deadline = $created + 5_000_000_000;
                do {
                    $status = proc_get_status($process);
                    $ended = hrtime(true);
                    if ($ended >= $deadline) {
                        $this->attempt['stage'] = 'timeout';
                        $this->attempt['timeout'] = true;
                        break;
                    }
                    if (! $status['running']) {
                        $this->attempt['exit'] = $status['exitcode'];
                        $this->attempt['stage'] = self::category($status['exitcode']);
                        if ($status['exitcode'] === 0) {
                            $password = $this->readFrame($pipes[1]);
                            if (hrtime(true) >= $deadline) {
                                $password = null;
                                $this->attempt['stage'] = 'timeout';
                                $this->attempt['timeout'] = true;
                            }
                        }
                        break;
                    }
                    usleep(10000);
                } while (true);
                $this->attempt['child_ms'] = ($ended - $created) / 1e6;
            }
        } catch (Throwable) {
            // Discard all process exceptions, including arguments and output.
            $password = null;
        } finally {
            $cleanup = hrtime(true);
            if (is_resource($process)) {
                try {
                    $closed = fclose($pipes[1]);
                    if (proc_get_status($process)['running']) {
                        proc_terminate($process);
                    }
                    $exit = proc_close($process);
                    $this->attempt['exit'] ??= $exit;
                    $this->attempt['closed'] = $closed && ! is_resource($process) && ! is_resource($pipes[1]);
                } catch (Throwable) {
                    $this->attempt['closed'] = false;
                }
                if (! $this->attempt['closed']) {
                    $this->attempt['stage'] = 'cleanup';
                    $password = null;
                }
            }
            $this->attempt['cleanup_ms'] = (hrtime(true) - $cleanup) / 1e6;
            $this->attempt['total_ms'] = (hrtime(true) - $start) / 1e6;
        }
        if ($password !== null) {
            $this->attempt['stage'] = 'ok';

            return $password;
        }
        throw new BusinessDatabaseException(Failure::Credentials, credentialStage: $this->attempt['stage']);
    }

    private function readFrame($pipe): ?string
    {
        // The only writer has exited. Read once, with headroom above the 315-byte
        // maximum, so a short or oversized frame cannot become a credential.
        $this->attempt['stage'] = 'pipe';
        $start = hrtime(true);
        $value = fread($pipe, 321);
        $parse = hrtime(true);
        $this->attempt['pipe_ms'] = ($parse - $start) / 1e6;
        $this->attempt['stage'] = 'parse';
        try {
            if (! is_string($value) || ! preg_match('/\A(-?\d{1,16}):(\d{1,16}):(\d{1,16}):([1-9]\d{0,2}):([!-~]{1,255}):END\z/', $value, $parts)
                || strlen($parts[5]) !== (int) $parts[4]) {
                return null;
            }
            $this->attempt += ['startup_ms' => $parts[1] / 10000, 'file_ms' => $parts[2] / 10000, 'decrypt_ms' => $parts[3] / 10000];
            $this->attempt['validated'] = true;

            return $parts[5];
        } finally {
            $this->attempt['parse_ms'] = (hrtime(true) - $parse) / 1e6;
        }
    }
}
