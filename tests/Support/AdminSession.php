<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Database;

/** One browser session against the disposable test server, with its own cookie jar. */
final class AdminSession
{
    private string $cookieJar;
    private string $csrf = '';

    public function __construct(private readonly string $baseUrl)
    {
        $this->cookieJar = (string) tempnam(sys_get_temp_dir(), 'vb_iso_');
    }

    public function __destruct()
    {
        if (is_file($this->cookieJar)) {
            unlink($this->cookieJar);
        }
    }

    /** Sign in through the real login form; returns the post-login redirect target. */
    public function login(string $email, string $password): string
    {
        $form = $this->get('/admin/login');
        preg_match('/name="_csrf_token" value="([^"]+)"/', $form['body'], $match);
        $response = $this->post('/admin/login', ['email' => $email, 'password' => $password, '_csrf_token' => $match[1] ?? '']);
        return $response['location'];
    }

    /** Read the session's CSRF token from an admin page so refused writes are not CSRF refusals. */
    public function csrfFrom(string $path): string
    {
        $page = $this->get($path);
        if (!preg_match('/name="_csrf_token" value="([^"]+)"/', $page['body'], $match)) {
            throw new \RuntimeException("No CSRF token on {$path} (HTTP {$page['code']}).");
        }
        return $this->csrf = $match[1];
    }

    public function csrf(): string
    {
        return $this->csrf;
    }

    /** @return array{code: int, body: string, location: string} */
    public function get(string $path): array
    {
        return $this->send($path, null);
    }

    /** @return array{code: int, body: string, location: string} */
    public function post(string $path, array $data): array
    {
        return $this->send($path, $data);
    }

    /**
     * Multipart form post with file uploads.
     *
     * @param array<string, string> $fields
     * @param array<string, array{path: string, mime: string, name: string}> $files
     * @return array{code: int, body: string, location: string}
     */
    public function postMultipart(string $path, array $fields, array $files): array
    {
        foreach ($files as $field => $file) {
            $fields[$field] = new \CURLFile($file['path'], $file['mime'], $file['name']);
        }
        return $this->send($path, $fields, true);
    }

    /** @return array{code: int, body: string, location: string} */
    private function send(string $path, ?array $data, bool $multipart = false): array
    {
        // The admin group allows 120 requests a minute per IP; this suite walks every route.
        Database::execute('DELETE FROM `rate_limits`');
        $curl = curl_init($this->baseUrl . $path);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->cookieJar,
            CURLOPT_COOKIEFILE => $this->cookieJar,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Accept: text/html'],
        ];
        if ($data !== null) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $multipart ? $data : http_build_query($data);
        }
        curl_setopt_array($curl, $options);
        $raw = (string) curl_exec($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $headerSize);
        $location = preg_match('/^Location:\s*(.+)$/mi', $headers, $match) ? trim($match[1]) : '';
        return ['code' => $code, 'body' => substr($raw, $headerSize), 'location' => $location];
    }
}
