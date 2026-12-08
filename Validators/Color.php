<?php

/**
 * @file    Validators/Color.php
 * @brief   color validator
 **/

namespace Depage\HtmlForm\Validators;

/**
 * @brief default validator for color input elements
 **/
class Color extends Validator
{
    // {{{ validate()
    /**
     * @brief   color validator
     *
     * @param  string $color      color to be validated
     * @param  array  $parameters validation parameters
     * @return bool   validation result
     **/
    public function validate($color, $parameters = []): bool
    {
        return (bool) preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', self::normalizeColor($color));
    }
    // }}}

    // {{{ normalizeColor()
    /**
     * @brief   normalizes color
     *
     * Adds a missing leading "#" to valid hex colors. This allows values
     * like "ff9933" to be stored as "#ff9933".
     *
     * @param  string $color color to be normalized
     * @return string normalized color
     **/
    public static function normalizeColor($color): string
    {
        $color = trim((string) $color);

        if ($color === '') {
            return '';
        }

        if ($color[0] !== '#' && preg_match('/^(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)) {
            return '#' . $color;
        }

        return $color;
    }
    // }}}
}

/* vim:set ft=php sw=4 sts=4 fdm=marker et : */
