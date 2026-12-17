<?php

declare(strict_types=1);

namespace CasperLab\Internal;

use CasperLab\Response;
use CasperLab\Transport;
use CasperLab\TransportException;

/** @internal */
final class CurlTransport implements Transport
{
    public function send(string $method, #[\SensitiveParameter] string $url, #[\SensitiveParameter] string $token, int $timeout, #[\SensitiveParameter] ?array $body = null): Response
    {
        $upload = isset($body['files']) && str_ends_with($url, '/files/upload');
        $headers = ['Accept: application/json'];
        if ($token !== '') {
            $headers[] = "Authorization: Bearer {$token}";
        }
        if ($upload) {
            $form = ['path' => $body['path']];
            foreach ($body['files'] as $index => $file) {
                $form["files[$index]"] = new \CURLStringFile(base64_decode($file['base64'], true), $file['name'], 'application/octet-stream');
            }
        } else {
            $headers[] = 'Content-Type: application/json';
        }
        $curl = curl_init($url);
        $retryAfter = null;
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'casperlab-php/1.0.0',
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$retryAfter): int {
                if (stripos($line, 'Retry-After:') === 0) {
                    $retryAfter = trim(substr($line, 12));
                }

                return strlen($line);
            },
        ]);
        if ($upload) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $form);
        } elseif ($body !== null || $method === 'POST') {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR));
        }

        $body = curl_exec($curl);
        if ($body === false) {
            throw new TransportException('CasperLab request failed', curl_errno($curl));
        }

        return new Response(curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $body, $retryAfter);
    }
}
