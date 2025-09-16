<?php
declare(strict_types=1);


namespace Passafe;


final class Vault
{
    public const VERSION = 1;


    private string $path;


    public function __construct(?string $path = null)
    {
        $home = rtrim(getenv('HOME') ?: sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        $defaultDir = $home . DIRECTORY_SEPARATOR . '.passafe';
        $this->path = $path ?: $defaultDir . DIRECTORY_SEPARATOR . 'vault.psf';
    }


    public function getPath(): string
    {
        return $this->path;
    }


    public function exists(): bool
    {
        return is_file($this->path);
    }

    public function init(string $masterPassword): void
    {
        if ($this->exists()) {
            throw new \RuntimeException('Vault exists already at ' . $this->path);
        }
        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create directory: ' . $dir);
        }
        @chmod($dir, 0700);

        $salt = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $key  = $this->deriveKey($masterPassword, $salt);
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);

        $data = [
            'version' => self::VERSION,
            'entries' => []
        ];
        $plaintext = json_encode($data, JSON_THROW_ON_ERROR);
        $aad = 'passafe-v' . self::VERSION;

        try {
            $cipher = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $aad, $nonce, $key);
        } finally {
            sodium_memzero($plaintext);
            sodium_memzero($key);
        }

        $fileArr = [
            'v'          => self::VERSION,
            'kdf'        => 'argon2id',
            'salt'       => base64_encode($salt),
            'nonce'      => base64_encode($nonce),
            'aad'        => $aad,
            'ciphertext' => base64_encode($cipher)
        ];

        file_put_contents(
            $this->path,
            json_encode($fileArr, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
        @chmod($this->path, 0600);
    }

    public function load(string $masterPassword): array
    {
        if (!$this->exists()) {
            throw new \RuntimeException('Vault not found at ' . $this->path);
        }

        $raw = file_get_contents($this->path);
        if ($raw === false) {
            throw new \RuntimeException('Cannot read vault file: ' . $this->path);
        }

        $meta = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $salt       = base64_decode($meta['salt'], true);
        $nonce      = base64_decode($meta['nonce'], true);
        $ciphertext = base64_decode($meta['ciphertext'], true);
        $aad        = $meta['aad'] ?? ('passafe-v' . ($meta['v'] ?? self::VERSION));

        $key = $this->deriveKey($masterPassword, $salt);
        try {
            $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($ciphertext, $aad, $nonce, $key);
        } finally {
            sodium_memzero($key);
        }

        if ($plaintext === false) {
            throw new \RuntimeException('Wrong master password or corrupted vault.');
        }

        $data = json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR);
        return $data;
    }

    public function save(string $masterPassword, array $data): void
    {
        $raw = file_get_contents($this->path);
        if ($raw === false) {
            throw new \RuntimeException('Cannot read vault file: ' . $this->path);
        }

        $meta = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $salt = base64_decode($meta['salt'], true);
        $aad  = $meta['aad'] ?? ('passafe-v' . ($meta['v'] ?? self::VERSION));

        $key       = $this->deriveKey($masterPassword, $salt);
        $nonce     = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $plaintext = json_encode($data, JSON_THROW_ON_ERROR);

        try {
            $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plaintext, $aad, $nonce, $key);
        } finally {
            sodium_memzero($key);
            sodium_memzero($plaintext);
        }

        $meta['nonce']      = base64_encode($nonce);
        $meta['ciphertext'] = base64_encode($ciphertext);

        $bytes = file_put_contents($this->path, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        if ($bytes === false) {
            throw new \RuntimeException('Failed to write vault file: ' . $this->path);
        }
    }

    private function deriveKey(string $password, string $salt): string
    {
        return sodium_crypto_pwhash(
            SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES,
            $password,
            $salt,
            SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE,
            SODIUM_CRYPTO_PWHASH_MEMLIMIT_MODERATE,
            SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
        );
    }

}
