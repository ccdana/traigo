<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\HtmlString;

final class Highlight
{
    /**
     * Marca en un texto las palabras buscadas, sin distinguir tildes ni
     * mayúsculas. El texto sale escapado.
     *
     * @param  list<string>  $words  ya sin tildes ni mayúsculas
     */
    public static function words(string $text, array $words): HtmlString
    {
        $chars = mb_str_split($text);
        // Letra por letra: la posición en el texto plegado es la del original.
        $folded = implode('', array_map(function (string $char): string {
            $plain = trim($char) === '' ? ' ' : Product::fold($char);

            return mb_strlen($plain) === 1 ? $plain : $char;
        }, $chars));

        $marked = [];
        foreach ($words as $word) {
            $length = mb_strlen($word);
            for ($at = mb_strpos($folded, $word); $length > 0 && $at !== false; $at = mb_strpos($folded, $word, $at + $length)) {
                $marked += array_fill($at, $length, true);
            }
        }

        $html = '';
        foreach ($chars as $index => $char) {
            if (isset($marked[$index]) && ! isset($marked[$index - 1])) {
                $html .= '<mark>';
            }
            $html .= e($char);
            if (isset($marked[$index]) && ! isset($marked[$index + 1])) {
                $html .= '</mark>';
            }
        }

        return new HtmlString($html);
    }
}
