<?php

namespace App\Services;

class ScriptDisplayService
{
    /**
     * @var array<string, string>
     */
    private array $latinToCyrillic = [
        'Dž' => 'Џ',
        'DŽ' => 'Џ',
        'dž' => 'џ',
        'Lj' => 'Љ',
        'LJ' => 'Љ',
        'lj' => 'љ',
        'Nj' => 'Њ',
        'NJ' => 'Њ',
        'nj' => 'њ',
        'A' => 'А', 'a' => 'а',
        'B' => 'Б', 'b' => 'б',
        'V' => 'В', 'v' => 'в',
        'G' => 'Г', 'g' => 'г',
        'D' => 'Д', 'd' => 'д',
        'Đ' => 'Ђ', 'đ' => 'ђ',
        'E' => 'Е', 'e' => 'е',
        'Ž' => 'Ж', 'ž' => 'ж',
        'Z' => 'З', 'z' => 'з',
        'I' => 'И', 'i' => 'и',
        'J' => 'Ј', 'j' => 'ј',
        'K' => 'К', 'k' => 'к',
        'L' => 'Л', 'l' => 'л',
        'M' => 'М', 'm' => 'м',
        'N' => 'Н', 'n' => 'н',
        'O' => 'О', 'o' => 'о',
        'P' => 'П', 'p' => 'п',
        'R' => 'Р', 'r' => 'р',
        'S' => 'С', 's' => 'с',
        'T' => 'Т', 't' => 'т',
        'Ć' => 'Ћ', 'ć' => 'ћ',
        'U' => 'У', 'u' => 'у',
        'F' => 'Ф', 'f' => 'ф',
        'H' => 'Х', 'h' => 'х',
        'C' => 'Ц', 'c' => 'ц',
        'Č' => 'Ч', 'č' => 'ч',
        'Š' => 'Ш', 'š' => 'ш',
        'Q' => 'Q', 'q' => 'q',
        'W' => 'W', 'w' => 'w',
        'X' => 'X', 'x' => 'x',
        'Y' => 'Y', 'y' => 'y',
    ];

    public function display(?string $value, ?string $locale = null): string
    {
        if ($value === null || $value === '') {
            return (string) $value;
        }

        $locale ??= app()->getLocale();

        if ($locale !== 'sr_Cyrl') {
            return $value;
        }

        return str_replace(array_keys($this->latinToCyrillic), array_values($this->latinToCyrillic), $value);
    }
}