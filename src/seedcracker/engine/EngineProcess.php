<?php

declare(strict_types=1);

namespace seedcracker\engine;

/**
 * The native seedcracker-engine, started in the background on the first request. It answers over a tcp connection
 * on 127.0.0.1, one json line per request, in order: a socket can be read without blocking on Windows, a pipe
 * can't, so the game never waits for a search. poll() runs every tick.
 */
final class EngineProcess {

    // how long the engine gets to start listening
    private const CONNECT_TIMEOUT = 10.0;

    /** @var resource|null */
    private $process = null;
    /** @var resource|null */
    private $socket = null;
    private int $port = 0;
    private float $startedAt = 0.0;
    private string $pending = '';
    /** @var list<string> requests written once connected */
    private array $outgoing = [];
    /** @var list<\Closure(array<string, mixed>): void> answers still to come, oldest first */
    private array $waiting = [];

    public function __construct(private readonly string $binary) {
    }

    public function isAvailable(): bool {
        return is_file($this->binary);
    }

    /**
     * @param \Closure(array<string, mixed>): void $onAnswer
     */
    public function request(string $line, \Closure $onAnswer): void {
        $this->start();
        $this->outgoing[] = $line . "\n";
        $this->waiting[] = $onAnswer;
        $this->flush();
    }

    public function isBusy(): bool {
        return $this->waiting !== [];
    }

    public function poll(): void {
        if ($this->process === null) {
            return;
        }
        if ($this->socket === null && !$this->connect()) {
            return;
        }
        $this->flush();
        $chunk = fread($this->socket, 65536);
        if (is_string($chunk)) {
            $this->pending .= $chunk;
        }
        while (($end = strpos($this->pending, "\n")) !== false) {
            $line = substr($this->pending, 0, $end);
            $this->pending = substr($this->pending, $end + 1);
            $onAnswer = array_shift($this->waiting);
            $answer = json_decode($line, true);
            $onAnswer?->__invoke(is_array($answer) ? $answer : ['ok' => false, 'error' => 'bad answer']);
        }
        if (feof($this->socket)) {
            $this->fail('the engine stopped');
        }
    }

    public function stop(): void {
        if ($this->socket !== null) {
            fclose($this->socket);
            $this->socket = null;
        }
        if ($this->process !== null) {
            proc_terminate($this->process);
            proc_close($this->process);
            $this->process = null;
        }
        $this->pending = '';
        $this->outgoing = [];
    }

    private function start(): void {
        if ($this->process !== null) {
            return;
        }
        if (!$this->isAvailable()) {
            throw new EngineException('the engine is missing: ' . $this->binary);
        }
        $this->port = self::freePort();
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $process = proc_open([$this->binary, '--port', (string) $this->port],
            [0 => ['file', $null, 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']], $pipes, null, null,
            ['bypass_shell' => true]);
        if (!is_resource($process)) {
            throw new EngineException('the engine could not start');
        }
        $this->process = $process;
        $this->startedAt = microtime(true);
    }

    /**
     * one attempt per tick: a refused connection on 127.0.0.1 comes back at once
     */
    private function connect(): bool {
        $socket = @stream_socket_client('tcp://127.0.0.1:' . $this->port, $errorCode, $errorMessage, 0.05);
        if ($socket === false) {
            if (microtime(true) - $this->startedAt > self::CONNECT_TIMEOUT) {
                $this->fail('the engine did not start');
            }
            return false;
        }
        stream_set_blocking($socket, false);
        $this->socket = $socket;
        return true;
    }

    private function flush(): void {
        if ($this->socket === null) {
            return;
        }
        while ($this->outgoing !== []) {
            $written = fwrite($this->socket, $this->outgoing[0]);
            if ($written === false || $written === 0) {
                return;
            }
            $this->outgoing[0] = substr($this->outgoing[0], $written);
            if ($this->outgoing[0] === '') {
                array_shift($this->outgoing);
            }
        }
    }

    private function fail(string $reason): void {
        $waiting = $this->waiting;
        $this->waiting = [];
        $this->stop();
        foreach ($waiting as $onAnswer) {
            $onAnswer(['ok' => false, 'error' => $reason]);
        }
    }

    private static function freePort(): int {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        if ($server === false) {
            throw new EngineException('no free port for the engine: ' . $errorMessage);
        }
        $name = (string) stream_socket_get_name($server, false);
        fclose($server);
        return (int) substr($name, strrpos($name, ':') + 1);
    }
}
