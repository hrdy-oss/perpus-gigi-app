<?php
declare(strict_types=1);

/**
 * Klien S3 minimal (AWS Signature V4) tanpa SDK.
 * Mendukung access key biasa maupun kredensial sementara (session token) ala akun lab.
 */
class S3
{
    public function __construct(
        private string $key,
        private string $secret,
        private ?string $token,
        private string $region,
        private string $bucket,
        private ?string $endpoint = null   // kosong = AWS S3 asli
    ) {}

    private function hostAndPath(string $objKey): array
    {
        $enc = implode('/', array_map('rawurlencode', explode('/', $objKey)));
        if ($this->endpoint) {                       // path-style (MinIO, R2, dll)
            $u = parse_url($this->endpoint);
            return [$u['host'] . (isset($u['port']) ? ':' . $u['port'] : ''), '/' . $this->bucket . '/' . $enc, $u['scheme'] ?? 'https'];
        }
        $host = $this->region === 'us-east-1'
            ? "{$this->bucket}.s3.amazonaws.com"
            : "{$this->bucket}.s3.{$this->region}.amazonaws.com";
        return [$host, '/' . $enc, 'https'];
    }

    private function signingKey(string $date): string
    {
        $k = hash_hmac('sha256', $date, 'AWS4' . $this->secret, true);
        $k = hash_hmac('sha256', $this->region, $k, true);
        $k = hash_hmac('sha256', 's3', $k, true);
        return hash_hmac('sha256', 'aws4_request', $k, true);
    }

    /** Request bertanda tangan lewat header (PUT/DELETE). */
    private function request(string $method, string $objKey, string $body = '', string $contentType = ''): void
    {
        [$host, $path, $scheme] = $this->hostAndPath($objKey);
        $amzDate = gmdate('Ymd\THis\Z');
        $date = substr($amzDate, 0, 8);
        $hash = hash('sha256', $body);

        $h = ['host' => $host, 'x-amz-content-sha256' => $hash, 'x-amz-date' => $amzDate];
        if ($contentType !== '') $h['content-type'] = $contentType;
        if ($this->token) $h['x-amz-security-token'] = $this->token;
        ksort($h);
        $canonHeaders = '';
        foreach ($h as $k => $v) $canonHeaders .= $k . ':' . trim($v) . "\n";
        $signed = implode(';', array_keys($h));

        $canon = "$method\n$path\n\n$canonHeaders\n$signed\n$hash";
        $scope = "$date/{$this->region}/s3/aws4_request";
        $sts = "AWS4-HMAC-SHA256\n$amzDate\n$scope\n" . hash('sha256', $canon);
        $sig = hash_hmac('sha256', $sts, $this->signingKey($date));

        $curlHeaders = [];
        foreach ($h as $k => $v) if ($k !== 'host') $curlHeaders[] = "$k: $v";
        $curlHeaders[] = "Authorization: AWS4-HMAC-SHA256 Credential={$this->key}/$scope, SignedHeaders=$signed, Signature=$sig";

        $ch = curl_init("$scheme://$host$path");
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        if ($method === 'PUT') curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) throw new RuntimeException("S3 tidak terjangkau: $err");
        if ($code >= 300) {
            preg_match('~<Code>(.*?)</Code>~', (string)$resp, $m);
            throw new RuntimeException("S3 $method gagal (HTTP $code" . (isset($m[1]) ? ", {$m[1]}" : '') . ')');
        }
    }

    public function put(string $objKey, string $body, string $contentType): void
    {
        $this->request('PUT', $objKey, $body, $contentType);
    }

    public function delete(string $objKey): void
    {
        $this->request('DELETE', $objKey);
    }

    /** Baca objek privat lewat server agar pemeriksaan izin berlaku pada tiap request/range. */
    public function get(string $objKey, ?string $range = null): array
    {
        if ($range !== null && $range !== '' && !preg_match('/^bytes=(?:[0-9]+-[0-9]*|-[0-9]+)$/D', $range)) {
            throw new InvalidArgumentException('Rentang byte tidak valid.');
        }
        [$host, $path, $scheme] = $this->hostAndPath($objKey);
        $amzDate = gmdate('Ymd\THis\Z');
        $date = substr($amzDate, 0, 8);
        $hash = hash('sha256', '');
        $h = ['host' => $host, 'x-amz-content-sha256' => $hash, 'x-amz-date' => $amzDate];
        if ($range !== null && $range !== '') $h['range'] = $range;
        if ($this->token) $h['x-amz-security-token'] = $this->token;
        ksort($h);
        $canonHeaders = '';
        foreach ($h as $k => $v) $canonHeaders .= $k . ':' . trim($v) . "\n";
        $signed = implode(';', array_keys($h));
        $canon = "GET\n$path\n\n$canonHeaders\n$signed\n$hash";
        $scope = "$date/{$this->region}/s3/aws4_request";
        $sts = "AWS4-HMAC-SHA256\n$amzDate\n$scope\n" . hash('sha256', $canon);
        $sig = hash_hmac('sha256', $sts, $this->signingKey($date));

        $curlHeaders = [];
        foreach ($h as $k => $v) if ($k !== 'host') $curlHeaders[] = "$k: $v";
        $curlHeaders[] = "Authorization: AWS4-HMAC-SHA256 Credential={$this->key}/$scope, SignedHeaders=$signed, Signature=$sig";
        $responseHeaders = [];
        $ch = curl_init("$scheme://$host$path");
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($name))] = trim($value);
                }
                return $length;
            },
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) throw new RuntimeException("S3 tidak terjangkau: $err");
        return ['status' => $code, 'body' => $body, 'headers' => $responseHeaders];
    }

    /** URL sementara untuk membaca objek dari bucket privat. */
    public function presign(string $objKey, int $expires = 300, ?int $now = null): string
    {
        [$host, $path, $scheme] = $this->hostAndPath($objKey);
        $amzDate = gmdate('Ymd\THis\Z', $now ?? time());
        $date = substr($amzDate, 0, 8);
        $scope = "$date/{$this->region}/s3/aws4_request";

        $q = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->key}/$scope",
            'X-Amz-Date' => $amzDate,
            'X-Amz-Expires' => (string)$expires,
            'X-Amz-SignedHeaders' => 'host',
        ];
        if ($this->token) $q['X-Amz-Security-Token'] = $this->token;
        ksort($q);
        $qs = http_build_query($q, '', '&', PHP_QUERY_RFC3986);

        $canon = "GET\n$path\n$qs\nhost:$host\n\nhost\nUNSIGNED-PAYLOAD";
        $sts = "AWS4-HMAC-SHA256\n$amzDate\n$scope\n" . hash('sha256', $canon);
        $sig = hash_hmac('sha256', $sts, $this->signingKey($date));
        return "$scheme://$host$path?$qs&X-Amz-Signature=$sig";
    }
}
