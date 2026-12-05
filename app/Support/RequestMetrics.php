<?php

namespace App\Support;

/**
 * Penghitung permintaan HTTP sederhana dalam format teks Prometheus.
 * Disimpan di satu file dengan kunci (flock) supaya aman dari penulisan bersamaan.
 */
final class RequestMetrics
{
    private static function path(): string
    {
        return storage_path('framework/cache/request_metrics.json');
    }

    public static function record(string $method, int $status): void
    {
        try {
            $handle = @fopen(self::path(), 'c+');
            if ($handle === false) {
                return;
            }

            if (flock($handle, LOCK_EX)) {
                $raw = stream_get_contents($handle);
                $data = json_decode($raw === false || $raw === '' ? '{}' : $raw, true);
                if (! is_array($data)) {
                    $data = [];
                }

                $key = preg_replace('/[^A-Z]/', '', strtoupper($method)).'|'.$status;
                $data[$key] = ($data[$key] ?? 0) + 1;

                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, json_encode($data));
                fflush($handle);
                flock($handle, LOCK_UN);
            }

            fclose($handle);
        } catch (\Throwable) {
            // Pencatatan metrik tidak boleh membuat aplikasi gagal melayani permintaan.
        }
    }

    public static function render(): string
    {
        $data = [];
        $path = self::path();

        if (is_file($path)) {
            $decoded = json_decode((string) @file_get_contents($path), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        ksort($data);

        $lines = [
            '# HELP http_requests_total Jumlah permintaan HTTP yang diterima aplikasi.',
            '# TYPE http_requests_total counter',
        ];

        foreach ($data as $key => $count) {
            [$method, $status] = array_pad(explode('|', (string) $key, 2), 2, '');
            $lines[] = sprintf(
                'http_requests_total{method="%s",status="%s"} %d',
                $method,
                $status,
                $count
            );
        }

        return implode("\n", $lines)."\n";
    }
}
