<?php

namespace App\Services;

use App\Models\PushSubscriptionModel;

/**
 * Envío de notificaciones Web Push (RFC 8291 aes128gcm + VAPID RFC 8292)
 * implementado con ext-openssl/ext-curl nativos, sin dependencias de Composer
 * (el hosting de despliegue no tiene terminal para correr `composer install`).
 */
class WebPushService
{
    private const EC_SPKI_PREFIX_HEX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /**
     * @param array{endpoint:string,p256dh:string,auth:string} $subscription
     * @param array<string,mixed> $payload Se serializa a JSON (title, body, url, ...)
     */
    public static function send(array $subscription, array $payload): bool
    {
        return self::enviarDetallado($subscription, $payload)['ok'];
    }

    /**
     * Igual que send(), pero devuelve el detalle completo de la respuesta
     * (status HTTP, body, error de curl) en vez de solo bool — para poder
     * mostrarlo directo en pantalla sin depender de los logs del servidor
     * (que en algunos hostings quedan cacheados por OPcache y no reflejan
     * cambios recientes al instante).
     *
     * @return array{ok:bool, status:int, body:string, error:string}
     */
    public static function enviarDetallado(array $subscription, array $payload): array
    {
        try {
            $privatePem   = base64_decode((string) env('webpush.vapidPrivateKey', ''));
            $vapidPublic  = (string) env('webpush.vapidPublicKey', '');
            $vapidSubject = (string) env('webpush.vapidSubject', 'mailto:hola@acces.com.ar');

            if ($privatePem === '' || $vapidPublic === '') {
                throw new \RuntimeException('Faltan las claves VAPID en .env (correr php spark push:generar-claves)');
            }

            $jwt = self::firmarVapid($subscription['endpoint'], $privatePem, $vapidSubject);

            $uaPublic   = self::b64urlDecode($subscription['p256dh']);
            $authSecret = self::b64urlDecode($subscription['auth']);
            $plaintext  = json_encode($payload, JSON_UNESCAPED_UNICODE);

            $ephKey     = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
            $ephDetails = openssl_pkey_get_details($ephKey);
            $asPublic   = "\x04"
                . str_pad($ephDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT)
                . str_pad($ephDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);

            $uaPubKey   = self::rawPointAPublicKey($uaPublic);
            $ecdhSecret = openssl_pkey_derive($uaPubKey, $ephKey, 32);

            $keyInfo = "WebPush: info\x00" . $uaPublic . $asPublic;
            $ikm     = self::hkdf($authSecret, $ecdhSecret, $keyInfo, 32);

            $salt  = random_bytes(16);
            $cek   = self::hkdf($salt, $ikm, "Content-Encoding: aes128gcm\x00", 16);
            $nonce = self::hkdf($salt, $ikm, "Content-Encoding: nonce\x00", 12);

            $ciphertext = openssl_encrypt($plaintext . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
            if ($ciphertext === false) {
                throw new \RuntimeException('No se pudo cifrar el payload push');
            }

            $body = $salt . pack('N', 4096) . chr(strlen($asPublic)) . $asPublic . $ciphertext . $tag;

            $ch = curl_init($subscription['endpoint']);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/octet-stream',
                    'Content-Encoding: aes128gcm',
                    'TTL: 2419200',
                    'Authorization: vapid t=' . $jwt . ', k=' . $vapidPublic,
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);
            $respBody = curl_exec($ch);
            $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error    = curl_error($ch);
            curl_close($ch);

            if (in_array($status, [404, 410], true)) {
                (new PushSubscriptionModel())->eliminarPorEndpoint($subscription['endpoint']);
            }

            $ok = $status >= 200 && $status < 300;
            if (!$ok) {
                log_message('error', "[WebPushService] HTTP {$status} enviando a {$subscription['endpoint']}: {$error}");
            }

            return ['ok' => $ok, 'status' => $status, 'body' => (string) $respBody, 'error' => $error];
        } catch (\Throwable $e) {
            log_message('error', '[WebPushService] ' . $e->getMessage());
            return ['ok' => false, 'status' => 0, 'body' => '', 'error' => $e->getMessage()];
        }
    }

    // ── VAPID (RFC 8292) ─────────────────────────────────────────────────────

    private static function firmarVapid(string $endpoint, string $privatePem, string $subject): string
    {
        $privKey = openssl_pkey_get_private($privatePem);
        if ($privKey === false) {
            throw new \RuntimeException('Clave privada VAPID inválida');
        }

        $parts = parse_url($endpoint);
        $aud   = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '')
            . (isset($parts['port']) ? ':' . $parts['port'] : '');

        $header = self::b64urlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64urlEncode(json_encode([
            'aud' => $aud,
            'exp' => time() + 12 * 3600,
            'sub' => $subject,
        ]));

        $signingInput = $header . '.' . $claims;
        openssl_sign($signingInput, $derSignature, $privKey, OPENSSL_ALGO_SHA256);

        return $signingInput . '.' . self::b64urlEncode(self::derToRawRS($derSignature));
    }

    /** Convierte una firma ECDSA DER (ASN.1) al formato raw R||S de 64 bytes que exige JWS ES256. */
    private static function derToRawRS(string $der): string
    {
        if (ord($der[0]) !== 0x30) {
            throw new \RuntimeException('Firma DER inválida');
        }
        $offset = 2;
        if (ord($der[1]) & 0x80) {
            $offset = 2 + (ord($der[1]) & 0x7f);
        }

        $offset++; // tag 0x02 de r
        $rLen = ord($der[$offset]);
        $offset++;
        $r = substr($der, $offset, $rLen);
        $offset += $rLen;

        $offset++; // tag 0x02 de s
        $sLen = ord($der[$offset]);
        $offset++;
        $s = substr($der, $offset, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return $r . $s;
    }

    // ── Helpers criptográficos ───────────────────────────────────────────────

    private static function rawPointAPublicKey(string $rawPoint): \OpenSSLAsymmetricKey
    {
        $der = hex2bin(self::EC_SPKI_PREFIX_HEX) . $rawPoint;
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $key = openssl_pkey_get_public($pem);
        if ($key === false) {
            throw new \RuntimeException('Clave pública (p256dh) inválida en la suscripción');
        }
        return $key;
    }

    private static function hkdf(string $salt, string $ikm, string $info, int $length): string
    {
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $t   = '';
        $okm = '';
        $i   = 1;
        while (strlen($okm) < $length) {
            $t   = hash_hmac('sha256', $t . $info . chr($i), $prk, true);
            $okm .= $t;
            $i++;
        }
        return substr($okm, 0, $length);
    }

    private static function b64urlDecode(string $data): string
    {
        $data = strtr($data, '-_', '+/');
        $pad  = strlen($data) % 4;
        if ($pad) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return base64_decode($data);
    }

    private static function b64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
