<?php
declare(strict_types=1);

namespace Pingr;

/**
 * Turns what people type into safe HTML. The input is cut into tokens first, and every piece is either
 * escaped or replaced by markup written here, so no HTML from a user can ever get through.
 */
final class Text
{
    private const TAGS = ['b' => 'b', 'i' => 'i', 'u' => 'u', 's' => 's', 'quote' => 'blockquote'];
    private const SMILEYS = [
        ':)' => '🙂', ':-)' => '🙂', ':D' => '😃', ':-D' => '😃', ';)' => '😉', ';-)' => '😉', ':P' => '😛', ':-P' => '😛',
        ':(' => '🙁', ':-(' => '🙁', ":'(" => '😢', ':O' => '😮', '8)' => '😎', '8-)' => '😎', '<3' => '❤️', 'XD' => '😆', '>:(' => '😠',
    ];

    public static function format(string $text): string
    {
        $smileys = array_map(static fn (string $s): string => preg_quote($s, '~'), array_keys(self::SMILEYS));
        usort($smileys, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $parts = preg_split(
            '~(\[/?(?:b|i|u|s|quote)\]|https?://[^\s<>"\[\]]+|(?<![^\s\]])(?:' . implode('|', $smileys) . ')(?![\w/]))~iu',
            $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        );
        $html = '';
        $open = [];
        foreach ($parts === false ? [] : $parts as $part) {
            if (preg_match('~^\[(/?)(b|i|u|s|quote)\]$~i', $part, $m) === 1) {
                $tag = self::TAGS[strtolower($m[2])];
                if ($m[1] === '' && count($open) < 8) {
                    $open[] = $tag;
                    $html .= "<$tag>";
                } elseif ($m[1] === '/' && end($open) === $tag) {
                    array_pop($open);
                    $html .= "</$tag>";
                } else {
                    $html .= e($part);
                }
            } elseif (preg_match('~^https?://~i', $part) === 1) {
                $url = rtrim($part, '.,;:!?\')');
                $html .= '<a href="' . e($url) . '" rel="nofollow noopener noreferrer ugc" target="_blank">' . e($url) . '</a>'
                    . e(substr($part, strlen($url)));
            } elseif (isset(self::SMILEYS[strtoupper($part)])) {
                $html .= self::SMILEYS[strtoupper($part)];
            } else {
                $html .= nl2br(e($part), false);
            }
        }
        foreach (array_reverse($open) as $tag) {
            $html .= "</$tag>";
        }
        return $html;
    }

    public static function excerpt(string $text, int $length): string
    {
        $plain = (string) preg_replace(['~\[/?(?:b|i|u|s|quote)\]~i', '/\s+/'], ['', ' '], $text);
        return mb_strlen($plain) > $length ? rtrim(mb_substr($plain, 0, $length)) . '…' : $plain;
    }
}
