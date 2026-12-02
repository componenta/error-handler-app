<?php

declare(strict_types=1);

use Componenta\Error\App\Listener\PrivateLogStorage;

it('appends private log records on the existing file and releases the lock', function (): void {
    $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'componenta-log-' . bin2hex(random_bytes(6));
    $path = $directory . DIRECTORY_SEPARATOR . 'records.jsonl';
    $storage = new PrivateLogStorage($directory);
    $reader = null;

    try {
        $storage->append('records.jsonl', "{\"event\":\"first\"}\n");
        $reader = fopen($path, 'r+b');
        expect(is_resource($reader))->toBeTrue();

        $storage->append('records.jsonl', "{\"event\":\"second\"}\n");

        expect(stream_get_contents($reader))->toBe("{\"event\":\"first\"}\n{\"event\":\"second\"}\n")
            ->and(flock($reader, LOCK_EX | LOCK_NB))->toBeTrue();
        flock($reader, LOCK_UN);

        if (DIRECTORY_SEPARATOR === '/') {
            expect(fileperms($directory) & 0077)->toBe(0)
                ->and(fileperms($path) & 0777)->toBe(0600);
        }
    } finally {
        if (is_resource($reader)) {
            fclose($reader);
        }
        if (is_file($path)) {
            unlink($path);
        }
        if (is_dir($directory)) {
            rmdir($directory);
        }
    }
});
