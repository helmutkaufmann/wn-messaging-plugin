<?php

namespace Mercator\Messaging\Classes;

use InvalidArgumentException;

/**
 * Cuts long texts into parts a service accepts.
 */
class Text
{
    public const MAX_PARTS = 5;

    /**
     * Splits at a line break if there is one in the second half of a part,
     * else at a space, else in the middle of the word.
     *
     * @param callable $length how the service counts, e.g. 'strlen' for bytes
     * @return string[]
     */
    public static function split(string $text, int $limit, callable $length): array
    {
        $parts = [];

        while ($length($text) > $limit) {
            // The longest beginning that fits
            $size = min(mb_strlen($text), $limit);
            while (($over = $length(mb_substr($text, 0, $size)) - $limit) > 0) {
                $size -= max(1, intdiv($over, 4));
            }
            $head = mb_substr($text, 0, $size);

            foreach (["\n", ' '] as $separator) {
                $at = mb_strrpos($head, $separator);
                if ($at !== false && $at >= $size / 2) {
                    $head = mb_substr($head, 0, $at);
                    break;
                }
            }

            $parts[] = rtrim($head);
            $text = ltrim(mb_substr($text, mb_strlen($head)));

            if (count($parts) >= static::MAX_PARTS && $text !== '') {
                throw new InvalidArgumentException('The message is too long: more than ' . static::MAX_PARTS . ' parts.');
            }
        }

        if ($text !== '') {
            $parts[] = $text;
        }

        return $parts;
    }

    /** Length as Telegram counts it: most emoji count twice. */
    public static function utf16Length(string $text): int
    {
        return strlen(mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')) >> 1;
    }
}
