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
        $key = $this->deriveKey($masterPassword, $salt);
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);


        $data = [
            'version' => self::VERSION,
            'entries' => []
        ];
        $plaintext = json_encode($data, JSON_THROW_ON_ERROR);
        $aad = 'passafe-v' . self::VERSION;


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
