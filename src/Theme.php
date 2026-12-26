<?php
declare(strict_types=1);

namespace Pingr;

/**
 * Profile colours. People pick colours rather than write CSS: free-form CSS can cover the page with
 * a fake login form or leak data to other sites, and no filter reliably stops that.
 */
final class Theme
{
    public const PARTS = [
        'page' => 'Page edges', 'box' => 'Background behind text', 'head' => 'Heading bars',
        'headtext' => 'Heading text', 'text' => 'Text', 'link' => 'Links',
    ];
    private const PLAIN = ['page' => '#ffffff', 'box' => '#ffffff', 'head' => '#dddddd', 'headtext' => '#000000', 'text' => '#000000', 'link' => '#0033aa'];
    public const PRESETS = [
        'Plain' => self::PLAIN,
        'Pink' => ['page' => '#ffb6d9', 'box' => '#fff0f8', 'head' => '#cc2277', 'headtext' => '#ffffff', 'text' => '#660033', 'link' => '#cc0066'],
        'Black and red' => ['page' => '#000000', 'box' => '#1a1a1a', 'head' => '#990000', 'headtext' => '#ffffff', 'text' => '#dddddd', 'link' => '#ff5555'],
        'Green screen' => ['page' => '#001100', 'box' => '#000000', 'head' => '#003300', 'headtext' => '#66ff66', 'text' => '#33dd33', 'link' => '#99ff99'],
        'Beach' => ['page' => '#33bbcc', 'box' => '#fffbe6', 'head' => '#ff9933', 'headtext' => '#222222', 'text' => '#224455', 'link' => '#0077aa'],
        'Purple' => ['page' => '#4b2a7b', 'box' => '#efe6ff', 'head' => '#8855cc', 'headtext' => '#ffffff', 'text' => '#2a1a44', 'link' => '#5522aa'],
    ];

    /** @return array<string, string> always complete, always valid #rrggbb values */
    public static function colours(array $user): array
    {
        $saved = json_decode($user['theme'], true);
        $colours = [];
        foreach (self::PLAIN as $part => $default) {
            $value = $saved[$part] ?? null;
            $colours[$part] = is_string($value) && self::valid($value) ? $value : $default;
        }
        return $colours;
    }

    private static function valid(string $colour): bool
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/D', $colour) === 1;
    }

    /** Anything that is not a plain colour is dropped here, and again when it is read back. */
    public static function encode(array $colours): string
    {
        $clean = array_filter(array_intersect_key($colours, self::PARTS), static fn (string $c): bool => self::valid($c));
        return array_map('strtolower', $clean) === self::PLAIN ? '' : (string) json_encode($clean);
    }

    public static function css(array $user): string
    {
        $css = ":root {\n";
        foreach (self::colours($user) as $part => $colour) {
            $css .= "  --$part: $colour;\n";
        }
        return $css . "}\n";
    }
}
