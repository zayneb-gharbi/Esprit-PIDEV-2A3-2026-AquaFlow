<?php
namespace App\Controllers;
use DomainException;
use RuntimeException;
class TotpC
{
    public function base32($bytes)
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $result = '';
        foreach (str_split($bits, 5) as $part) {
            $result .= $alphabet[bindec(str_pad($part, 5, '0'))];
        }
        return $result;
    }

    private function decoder($secret)
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $index = strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char);
            if ($index === false) {
                throw new DomainException('Clé incorrecte.');
            }
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $part) {
            if (strlen($part) === 8) {
                $bytes .= chr(bindec($part));
            }
        }
        return $bytes;
    }

    public function code($secret, $step, $digits = 6)
    {
        $counter = pack('N2', (int) floor($step / 4294967296), $step % 4294967296);
        $hash = hash_hmac('sha1', $counter, $this->decoder($secret), true);
        $offset = ord($hash[19]) & 15;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
        return str_pad((string) ($number % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    private function cle()
    {
        $key = authConfig()['encryption_key'];
        if (!preg_match('/^[a-f0-9]{64}$/', $key)) {
            throw new DomainException('L’installation de la sécurité doit être terminée.');
        }
        return hex2bin($key);
    }

    public function chiffrer($secret)
    {
        $iv = random_bytes(12);
        $tag = '';
        $data = openssl_encrypt($secret, 'aes-256-gcm', $this->cle(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($data === false) {
            throw new RuntimeException('Chiffrement indisponible.');
        }
        return base64_encode($iv . $tag . $data);
    }

    public function dechiffrer($value)
    {
        $data = base64_decode($value, true);
        if ($data === false || strlen($data) < 29) {
            throw new RuntimeException('Clé illisible.');
        }
        $secret = openssl_decrypt(substr($data, 28), 'aes-256-gcm', $this->cle(), OPENSSL_RAW_DATA, substr($data,
            0, 12), substr($data, 12, 16));
        if ($secret === false) {
            throw new RuntimeException('Clé illisible.');
        }
        return $secret;
    }

    public function trouver($secret, $code, $last = -1)
    {
        if (!is_string($code) || !preg_match('/^[0-9]{6}$/', $code)) {
            return null;
        }
        $now = intdiv(time(), 30);
        for ($i = -1; $i <= 1; $i++) {
            $step = $now + $i;
            if ($step > $last && hash_equals($this->code($secret, $step), $code)) {
                return $step;
            }
        }
        return null;
    }

}
