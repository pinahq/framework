<?php

namespace Pina;

use InvalidArgumentException;

use function sprintf;

/**
 * Работа с IP-адресами независимо от версии протокола: канонизация,
 * определение семейства (IPv4/IPv6), разбор подсетей в формате CIDR
 * и сравнение адресов
 */
class IpRange
{
    /** максимальная длина текстового представления адреса (IPv4-mapped IPv6) */
    public const MAX_TEXT_LENGTH = 45;

    /** длина упакованного адреса IPv4 в байтах */
    private const IPV4_PACKED_LENGTH = 4;

    /** длина упакованного адреса IPv6 в байтах */
    private const IPV6_PACKED_LENGTH = 16;

    /** префикс IPv4-mapped IPv6-адреса: 10 нулевых байт и два байта 0xFF */
    private const IPV4_MAPPED_PREFIX = "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xFF\xFF";

    /** количество бит в байте адреса */
    private const BITS_PER_BYTE = 8;

    /** маска одного байта */
    private const BYTE_MASK = 0xFF;

    /**
     * Приводит адрес к каноническому виду: IPv4-mapped IPv6 (::ffff:192.0.2.1)
     * сворачивается в IPv4, IPv6 приводится к сжатой записи в нижнем регистре.
     * Возвращает null, если адрес некорректен
     */
    public static function canonicalize(string $ip): ?string
    {
        $packed = self::pack($ip);
        if (null === $packed) {
            return null;
        }

        return self::unpack($packed);
    }

    /**
     * Упаковывает адрес в бинарное представление: 4 байта для IPv4
     * (включая IPv4-mapped IPv6) и 16 байт для IPv6.
     * Возвращает null, если адрес некорректен
     */
    public static function pack(string $ip): ?string
    {
        $ip = trim($ip);
        if ('' === $ip || false === filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }

        $packed = inet_pton($ip);
        if (false === $packed) {
            return null;
        }

        return self::unwrapMapped($packed);
    }

    /**
     * Возвращает длину упакованного адреса в байтах (4 для IPv4, 16 для IPv6)
     * или null, если адрес некорректен
     */
    public static function packedLength(string $ip): ?int
    {
        $packed = self::pack($ip);

        return null === $packed ? null : strlen($packed);
    }

    /**
     * Проверяет, что оба адреса корректны и относятся к одной версии протокола
     */
    public static function isSameFamily(string $first, string $second): bool
    {
        $firstLength = self::packedLength($first);
        $secondLength = self::packedLength($second);

        return null !== $firstLength && $firstLength === $secondLength;
    }

    /**
     * Сравнивает адреса одной версии протокола так же, как их сравнивает СУБД:
     * побайтово по упакованному представлению
     *
     * @throws InvalidArgumentException если адрес некорректен или версии протокола различаются
     */
    public static function compare(string $first, string $second): int
    {
        $packedFirst = self::pack($first);
        $packedSecond = self::pack($second);

        if (null === $packedFirst || null === $packedSecond) {
            throw new InvalidArgumentException(
                sprintf('Cannot compare invalid IP addresses: %s and %s.', $first, $second)
            );
        }

        if (strlen($packedFirst) !== strlen($packedSecond)) {
            throw new InvalidArgumentException(
                sprintf('Cannot compare IP addresses of different families: %s and %s.', $first, $second)
            );
        }

        return strcmp($packedFirst, $packedSecond);
    }

    /**
     * Преобразует подсеть в формате CIDR (IPv4 или IPv6) в диапазон
     * [первый адрес; последний адрес] в канонической записи.
     * Возвращает null, если подсеть некорректна
     *
     * @return array{0: string, 1: string}|null
     */
    public static function parseCidr(string $cidr): ?array
    {
        $parts = explode('/', trim($cidr));
        if (2 !== count($parts)) {
            return null;
        }

        [$subnet, $prefix] = $parts;

        if ('' === $prefix || !ctype_digit($prefix)) {
            return null;
        }

        $packed = self::pack($subnet);
        if (null === $packed) {
            return null;
        }

        $length = strlen($packed);
        $prefix = (int)$prefix;
        if ($prefix > $length * self::BITS_PER_BYTE) {
            return null;
        }

        $first = '';
        $last = '';
        for ($i = 0; $i < $length; $i++) {
            $mask = self::makeByteMask($prefix - $i * self::BITS_PER_BYTE);
            $byte = ord($packed[$i]) & $mask;
            $first .= chr($byte);
            $last .= chr($byte | (~$mask & self::BYTE_MASK));
        }

        $firstAddress = self::unpack($first);
        $lastAddress = self::unpack($last);
        if (null === $firstAddress || null === $lastAddress) {
            return null;
        }

        return [$firstAddress, $lastAddress];
    }

    /**
     * Возвращает маску очередного байта адреса по количеству оставшихся
     * значащих бит префикса
     */
    private static function makeByteMask(int $remainingBits): int
    {
        if ($remainingBits >= self::BITS_PER_BYTE) {
            return self::BYTE_MASK;
        }

        if ($remainingBits <= 0) {
            return 0;
        }

        return (self::BYTE_MASK << (self::BITS_PER_BYTE - $remainingBits)) & self::BYTE_MASK;
    }

    /**
     * Сворачивает IPv4-mapped IPv6-адрес до четырех байт, чтобы адреса одной
     * сети всегда сравнивались в одном представлении
     */
    private static function unwrapMapped(string $packed): string
    {
        if (self::IPV6_PACKED_LENGTH !== strlen($packed)) {
            return $packed;
        }

        if (0 !== strncmp($packed, self::IPV4_MAPPED_PREFIX, strlen(self::IPV4_MAPPED_PREFIX))) {
            return $packed;
        }

        return substr($packed, -self::IPV4_PACKED_LENGTH);
    }

    /**
     * Разворачивает упакованный адрес в текст или возвращает null,
     * если представление некорректно
     */
    private static function unpack(string $packed): ?string
    {
        $address = inet_ntop($packed);

        return false === $address ? null : $address;
    }
}
