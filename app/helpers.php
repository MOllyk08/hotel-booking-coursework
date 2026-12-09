<?php

if (! function_exists('plural_uk')) {
    /**
     * Українська форма множини: plural_uk(5, 'готель|готелі|готелів') → «готелів».
     */
    function plural_uk(int $number, string $forms): string
    {
        [$one, $few, $many] = array_pad(explode('|', $forms), 3, '');
        $mod10 = $number % 10;
        $mod100 = $number % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return $one;
        }
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20)) {
            return $few;
        }

        return $many;
    }
}
