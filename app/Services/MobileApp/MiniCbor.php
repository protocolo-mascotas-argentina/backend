<?php

namespace App\Services\MobileApp;

use InvalidArgumentException;

/**
 * Reads the small CBOR values the phone app signs (knock tuples): unsigned and
 * negative integers, byte and text strings, arrays, null, booleans and floats.
 * No maps, tags or indefinite lengths: the app never writes them in a tuple,
 * so anything else is refused. Byte strings come back wrapped in
 * {@see CborBytes} so they cannot be mistaken for text.
 */
class MiniCbor
{
    private const int MAX_DEPTH = 4;

    private int $pos = 0;

    private function __construct(private readonly string $data) {}

    /**
     * Decodes one value that must take up the whole input.
     */
    public static function decode(string $data): mixed
    {
        $reader = new self($data);
        $value = $reader->read(0);

        if ($reader->pos !== strlen($data)) {
            throw new InvalidArgumentException('Trailing bytes after the CBOR value.');
        }

        return $value;
    }

    private function read(int $depth): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('CBOR nested too deep.');
        }

        $head = ord($this->take(1));
        $major = $head >> 5;
        $info = $head & 0x1F;

        if ($major === 7) {
            return match ($info) {
                20 => false,
                21 => true,
                22 => null,
                25 => $this->half($this->take(2)),
                26 => unpack('G', $this->take(4))[1],
                27 => unpack('E', $this->take(8))[1],
                default => throw new InvalidArgumentException('Unsupported CBOR simple value.'),
            };
        }

        $arg = $this->argument($info);

        return match ($major) {
            0 => $arg,
            1 => -1 - $arg,
            2 => new CborBytes($this->take($arg)),
            3 => $this->text($this->take($arg)),
            4 => $this->array($arg, $depth),
            default => throw new InvalidArgumentException('Unsupported CBOR type.'),
        };
    }

    private function argument(int $info): int
    {
        if ($info < 24) {
            return $info;
        }

        $value = match ($info) {
            24 => ord($this->take(1)),
            25 => unpack('n', $this->take(2))[1],
            26 => unpack('N', $this->take(4))[1],
            27 => unpack('J', $this->take(8))[1],
            default => throw new InvalidArgumentException('Unsupported CBOR length.'),
        };

        if ($value < 0) {
            throw new InvalidArgumentException('CBOR integer too large.');
        }

        return $value;
    }

    /**
     * @return list<mixed>
     */
    private function array(int $count, int $depth): array
    {
        if ($count > 64) {
            throw new InvalidArgumentException('CBOR array too long.');
        }

        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = $this->read($depth + 1);
        }

        return $out;
    }

    private function text(string $bytes): string
    {
        if (! mb_check_encoding($bytes, 'UTF-8')) {
            throw new InvalidArgumentException('CBOR text is not UTF-8.');
        }

        return $bytes;
    }

    private function half(string $bytes): float
    {
        $h = unpack('n', $bytes)[1];
        $exp = ($h >> 10) & 0x1F;
        $mant = $h & 0x3FF;
        $value = match (true) {
            $exp === 0 => $mant * 2 ** -24,
            $exp === 31 => $mant === 0 ? INF : NAN,
            default => (1 + $mant / 1024) * 2 ** ($exp - 15),
        };

        return ($h & 0x8000) ? -$value : $value;
    }

    private function take(int $length): string
    {
        if ($length < 0 || $this->pos + $length > strlen($this->data)) {
            throw new InvalidArgumentException('CBOR value cut short.');
        }

        $out = substr($this->data, $this->pos, $length);
        $this->pos += $length;

        return $out;
    }
}
