<?php

namespace Tests\Unit;

use App\Business\CommandOutcome;
use App\BusinessIdentity\CredentialReference;
use App\Infrastructure\BusinessDatabase as B;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystemFamily;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[RequiresOperatingSystemFamily('Windows')]
final class CredentialProcessTest extends TestCase
{
    private function runChild(B\LocalCredentialProvider $provider, array $command): string
    {
        return (new ReflectionMethod($provider, 'retrieve'))->invoke($provider, $command);
    }

    private function reject(array $command, string $stage): array
    {
        $provider = new B\LocalCredentialProvider;
        try {
            $this->runChild($provider, $command);
            self::fail('Unexpected success');
        } catch (B\BusinessDatabaseException $e) {
            $this->assertSame(B\Failure::Credentials, $e->reason);
            $this->assertSame(CommandOutcome::BeforeDispatch, $e->outcome);
            $this->assertSame($stage, $e->credentialStage);
            $this->assertNull($e->getPrevious());
            $sample = $provider->diagnostics();
            $this->assertFalse($sample['validated']);
            $this->assertStringNotContainsString('synthetic-marker', json_encode($sample).$e->getMessage());
            if ($stage !== 'spawn') {
                $this->assertTrue($sample['closed']);
            }

            return $sample;
        }
    }

    public static function badChildren(): array
    {
        return [
            'unexpected exit' => ['echo "1:2:3:1:a:END";exit(71);', 'exit', 71],
            'empty' => ['', 'parse', 0],
            'partial' => ['echo "1:2:3:16:synthetic-marker";', 'parse', 0],
            'wrong length' => ['echo "1:2:3:17:synthetic-marker:END";', 'parse', 0],
            'extra' => ['echo "1:2:3:1:a:END\n";', 'parse', 0],
            'nonprintable' => ['echo "1:2:3:1:\x01:END";', 'parse', 0],
            'oversize' => ['echo "1:2:3:256:",str_repeat("a",256),":END";', 'parse', 0],
            'stderr only' => ['fwrite(STDERR,"synthetic-marker");', 'parse', 0],
            'write error' => ['exit(14);', 'pipe', 14],
            'reparse' => ['exit(12);', 'reparse', 12],
        ];
    }

    #[DataProvider('badChildren')]
    public function test_rejection(string $script, string $stage, int $exit): void
    {
        $sample = $this->reject([PHP_BINARY, '-n', '-r', $script], $stage);
        $this->assertSame($exit, $sample['exit']);
        $this->assertFalse($sample['timeout']);
    }

    public function test_invalid_reference(): void
    {
        $this->assertNull(CredentialReference::tryFrom('../synthetic-marker'));
        $this->assertNull(B\BusinessConnectionIdentity::tryFrom('../synthetic-marker'));
    }

    public function test_missing_executable(): void
    {
        $this->reject([sys_get_temp_dir().'/'.bin2hex(random_bytes(12)).'.exe'], 'spawn');
    }

    public function test_missing_and_corrupt_synthetic_files(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'lcb');
        try {
            file_put_contents($file, 'synthetic-marker');
            $provider = new B\LocalCredentialProvider;
            $command = (new ReflectionMethod($provider, 'command'))->invoke($provider);
            $command[4] = str_replace('D:\LibraCoreIntegration\lc023_reader.dpapi', str_replace("'", "''", $file), $command[4], $count);
            $this->assertSame(1, $count);
            $this->reject($command, 'decrypt');
        } finally {
            unlink($file);
        }
        $this->reject($command, 'file');
    }

    public function test_hung_writer_terminated_and_pipe_disposed(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'lcb');
        try {
            $script = '$f=fopen($argv[1],"w");flock($f,LOCK_EX);fwrite($f,"started");fflush($f);echo "1:2:3:1:a:END";sleep(20);';
            $sample = $this->reject([PHP_BINARY, '-n', '-r', $script, '--', $file], 'timeout');
            $this->assertTrue($sample['timeout']);
            $this->assertGreaterThanOrEqual(5000, $sample['child_ms']);
            $this->assertLessThan(10000, $sample['total_ms']);
            $this->assertSame('started', file_get_contents($file));
        } finally {
            unlink($file);
        }
    }

    public function test_concurrent_requests_receive_only_their_own_frame(): void
    {
        $worker = <<<'PHP'
require 'vendor/autoload.php';
$provider = new App\Infrastructure\BusinessDatabase\LocalCredentialProvider;
$script = 'usleep(900000);echo "1:2:3:1:",$argv[1],":END";';
echo hrtime(true)."\n";
$value = (new ReflectionMethod($provider, 'retrieve'))->invoke($provider, [PHP_BINARY, '-n', '-r', $script, '--', $argv[1]]);
if ($value === $argv[1] && $provider->diagnostics()['closed']) {
    echo hrtime(true)."\n";
}
PHP;
        $workers = [];
        foreach (['a', 'b'] as $label) {
            $process = proc_open([PHP_BINARY, '-r', $worker, '--', $label], [
                ['file', 'NUL', 'r'], ['pipe', 'w'], ['file', 'NUL', 'w'],
            ], $pipes, dirname(__DIR__, 2));
            $workers[] = [$process, $pipes[1]];
        }
        foreach ($workers as [$process, $pipe]) {
            $starts[] = (int) fgets($pipe);
            $ends[] = (int) fgets($pipe);
            fclose($pipe);
            $statuses[] = proc_close($process);
        }
        $this->assertSame([0, 0], $statuses);
        $this->assertGreaterThan(0, min($starts));
        $this->assertLessThan(min($ends), max($starts));
    }

    public function test_split_frame_and_stderr_are_isolated(): void
    {
        $provider = new B\LocalCredentialProvider;
        $script = 'fwrite(STDERR,str_repeat("synthetic-marker",8192));echo "1:2:3:3:";usleep(5000);echo "a:b:END";';
        $this->assertTrue($this->runChild($provider, [PHP_BINARY, '-n', '-r', $script]) === 'a:b');
        $this->assertTrue($provider->diagnostics()['closed']);
    }
}
