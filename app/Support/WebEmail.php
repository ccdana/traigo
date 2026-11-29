<?php

namespace App\Support;

final class WebEmail
{
    public const MESSAGE = 'Escribe un correo válido, por ejemplo nombre@dominio.com.';

    public const HTML_PATTERN = '[^@\s]+@[^@\s]+\.[^@\s.]+';

    public static function rules(): array
    {
        return ['bail', 'required', 'string', 'max:150', 'email:rfc', 'regex:/\A'.self::HTML_PATTERN.'\z/u'];
    }

    public static function messages(): array
    {
        return ['email.email' => self::MESSAGE, 'email.regex' => self::MESSAGE];
    }
}
