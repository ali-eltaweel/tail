<?php

namespace Files;

use Files\Handles\RegularFileHandle;

use Logger\{ EmitsLogs, Logger };

use BadMethodCallException, Generator, InvalidArgumentException, RuntimeException;

/**
 * @api
 * @final
 * @package tail
 * @author Ali M. Kamel <ali.kamel.dev@gmail.com>
 */
final class Tail {

    use EmitsLogs;

    /**
     * The logger instance.
     * 
     * @internal
     * @since 1.0.0
     * 
     * @var Logger|null $logger
     */
    protected ?Logger $logger = null;

    /**
     * Sets the logger instance.
     * 
     * @api
     * @since 1.0.0
     * @version 1.0.0
     * 
     * @param Logger|null $logger
     * @return void
     */
    public function setLogger(?Logger $logger): void {

        $this->logger = $logger;
    }

    /**
     * Retrieves lines from the end of a file.
     * 
     * @api
     * @final
     * 
     * @param string $path                  The path to the file to read.
     * @param ?int  $lines                  Output the last $lines lines.
     * @param mixed $startLine              Output starting with line $startLine.
     * @param bool  $follow                 Output appended data as the file grows.
     * @param mixed $timeoutMicros          Terminate after waiting for a single line for approximately $timeoutMicros microseconds.
     * @param mixed $pid                    Terminate after process ID $pid dies.
     * @param int $sleepMicros              Sleep for approximately $sleepMicros microseconds between iterations.
     * @throws RuntimeException             If the file doesnot exist.
     * @throws BadMethodCallException       If both $lines and $startLine were specified.
     * @throws InvalidArgumentException     If either $lines or $startLine is invalid.
     * @return Generator
     */
    public final function tail(
        string $path,
        ?int   $lines         = null,
        ?int   $startLine     = null,
        bool   $follow        = false,
        ?int   $timeoutMicros = null,
        ?int   $pid           = null,
        int    $sleepMicros   = 1_000_000
    ): Generator {

        $logUnit = static::class . '::' . __FUNCTION__;

        $file = new RegularFile($path);
        $file->setLogger($this->logger);

        $this->infoLog(fn () => [
            'Tailing file' => [
                'path' => $path, 'lines' => $lines, 'startLine' => $startLine, 'follow' => $follow, 'pid' => $pid,
                'timeoutMicros' => $timeoutMicros, 'sleepMicros' => $sleepMicros, 'file' => [ 'type' => $file::class, 'id' => spl_object_id($file) ]
            ]
        ], $logUnit);

        if (!$file->path->exists()) {

            $this->errorLog(fn () => [ 'No such file' => [ 'path' => $path ] ], $logUnit);

            throw new RuntimeException('No such file');
        }

        $fd = $file->open('r');

        $this->debugLog(fn () => [
            'Seeking file describtor' => [ 'lines' => $lines, 'startLine' => $startLine ]
        ], $logUnit);

        $this->seekFileDescribtor($fd, $lines, $startLine);
        
        $cursor = $fd->position;
        $originalTimeoutMicros = $timeoutMicros;

        while (is_null($timeoutMicros) || $timeoutMicros > 0) {

            $this->debugLog(fn () => [
                'Checking for new lines' => [ 'path' => $path ]
            ], $logUnit);

            $file->path->clearStatCache();

            if ($file->size <= $cursor) {

                if (!$follow) {

                    $this->infoLog(fn () => [ 'EOF reached' ], $logUnit);
                    return;
                }

                if (!is_null($pid) && !posix_kill($pid, 0)) {

                    $this->infoLog(fn () => [ 'PID died' => [ 'pid' => $pid ] ], $logUnit);
                    return;
                }

                $this->sleep($sleepMicros, $timeoutMicros);
                continue;
            }

            $line = $fd->readline();

            if (is_null($line)) {

                if (!$follow) {

                    $this->infoLog(fn () => [ 'EOF reached' ], $logUnit);
                    return;
                }

                if (!is_null($pid) && !posix_kill($pid, 0)) {

                    $this->infoLog(fn () => [ 'PID died' => [ 'pid' => $pid ] ], $logUnit);
                    return;
                }

                $this->sleep($sleepMicros, $timeoutMicros);
                continue;
            }

            yield $line;

            $cursor = $fd->position;

            if (!is_null($timeoutMicros)) {

                $timeoutMicros = $originalTimeoutMicros;
            }
        }
    }

    /**
     * Sleep for the specified duration.
     * 
     * @internal
     * 
     * @param int $sleepMicros
     * @param int $timeoutMicros
     * @return void
     */
    private function sleep(int $sleepMicros, ?int &$timeoutMicros): void {

        $logUnit = static::class . '::' . __FUNCTION__;

        $this->debugLog(fn () => [
            'Sleeping' => [ 'sleepMicros' => $sleepMicros ]
        ], $logUnit);

        usleep($sleepMicros);
        if (!is_null($timeoutMicros)) {

            $timeoutMicros -= $sleepMicros;
        }

        if ($timeoutMicros < 0) {

            $this->debugLog(fn () => [ 'Timeout reached' ], $logUnit);
        }
    }

    /**
     * Seek the specified file descriptor to the specified line.
     * 
     * @internal
     * 
     * @param RegularFileHandle $fd
     * @param mixed $lines
     * @param mixed $startLine
     * @throws BadMethodCallException
     * @throws InvalidArgumentException
     * @return void
     */
    private function seekFileDescribtor(RegularFileHandle $fd, ?int $lines, ?int $startLine): void {

        if (!is_null($lines) && !is_null($startLine)) {

            throw new BadMethodCallException('Either `lines` or `startLine` must be specified');
        }

        $logUnit = static::class . '::' . __FUNCTION__;

        $this->debugLog(fn () => [
            'Seeking file pointer' => [
                'fd' => [ 'type' => $fd::class, 'id' => spl_object_id($fd) ], 'lines' => $lines, 'startLine' => $startLine
            ]
        ], $logUnit);

        if (!is_null($startLine)) {

            if ($startLine <= 0) {

                throw new InvalidArgumentException('`startLine` must be a positive integer greater than zero');
            }

            $fd->position = 0;

            if ($startLine === 1) {

                return;
            }

            for ($i = 1; $i < $startLine; $i++) {

                $fd->readline();
            }

            return;
        }

        if (!is_null($lines)) {

            if ($startLine < 0) {

                throw new InvalidArgumentException('`startLine` must be a positive integer');
            }

            for ($position = $fd->stat->size - 1; $position >= 0; $position--) {

                $fd->position = $position;

                if ($fd->read(1) === "\n") {

                    $lines--;
                }

                if ($lines === -1) {

                    return;
                }
            }

            $fd->position = 0;
            return;
        }
    }
}
