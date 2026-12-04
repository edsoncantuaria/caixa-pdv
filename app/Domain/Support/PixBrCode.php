<?php

namespace App\Domain\Support;

use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final class PixBrCode
{
    public static function generate(
        string $pixKey,
        string $merchantName,
        string $merchantCity,
        int $amountCents = 0,
        string $txid = '***',
    ): string {
        $key = trim($pixKey);
        $name = self::sanitize($merchantName, 25) ?: 'LOJA';
        $city = self::sanitize($merchantCity, 15) ?: 'BRASIL';
        $cleanTxid = preg_replace('/[^A-Za-z0-9]/', '', $txid) ?: '***';
        $cleanTxid = substr($cleanTxid, 0, 25);

        $gui = self::tlv('00', 'br.gov.bcb.pix');
        $keyField = self::tlv('01', $key);
        $merchantAccount = self::tlv('26', $gui.$keyField);

        $payload = self::tlv('00', '01')
            .$merchantAccount
            .self::tlv('52', '0000')
            .self::tlv('53', '986');

        if ($amountCents > 0) {
            $payload .= self::tlv('54', number_format($amountCents / 100, 2, '.', ''));
        }

        $payload .= self::tlv('58', 'BR')
            .self::tlv('59', $name)
            .self::tlv('60', $city)
            .self::tlv('62', self::tlv('05', $cleanTxid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    public static function crc16(string $payload): string
    {
        $crc = 0xFFFF;
        $len = strlen($payload);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= (ord($payload[$i]) << 8);
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    public static function toSvg(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'scale' => 5,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($payload);
    }

    private static function tlv(string $id, string $value): string
    {
        $len = str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT);

        return $id.$len.$value;
    }

    private static function sanitize(string $text, int $maxLength): string
    {
        $trans = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $clean = preg_replace('/[^A-Za-z0-9 ]/', '', $trans !== false ? $trans : $text) ?? '';

        return strtoupper(substr(trim($clean), 0, $maxLength));
    }
}
