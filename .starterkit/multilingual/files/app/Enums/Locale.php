<?php

declare(strict_types=1);

namespace App\Enums;

use function Safe\mb_chr;

enum Locale: string {
__KIT_LOCALE_CASES__

    /**
     * ISO 15924 code of the script the language is written in. Latin unless the language is listed.
     */
    public function script(): string {
        return match ($this->value) {
            'ar', 'fa', 'ps', 'ur' => 'Arab',
            'am' => 'Ethi',
            'bg', 'be', 'kk', 'mk', 'mn', 'ru', 'sr', 'tg', 'uk' => 'Cyrl',
            'bn' => 'Beng',
            'el' => 'Grek',
            'he', 'yi' => 'Hebr',
            'hi', 'mr', 'ne' => 'Deva',
            'hy' => 'Armn',
            'ja' => 'Jpan',
            'ka' => 'Geor',
            'ko' => 'Kore',
            'ta' => 'Taml',
            'te' => 'Telu',
            'th' => 'Thai',
            'zh' => 'Hans',
            default => 'Latn',
        };
    }

    /**
     * The language name in the language itself, led by the flag of its main country (eg "🇮🇹 Italiano"). Not translated
     * on purpose: a user must recognise their own language whatever the current locale is.
     */
    public function getLabel(): string {
        $native_name = mb_ucfirst(\Locale::getDisplayLanguage($this->value, $this->value));
        $flag = implode('', array_map(
            static fn (string $letter): string => mb_chr(0x1F1E6 + \ord($letter) - \ord('A')),
            mb_str_split($this->country()),
        ));

        return "{$flag} {$native_name}";
    }

    /**
     * ISO 3166-1 alpha-2 code of the country whose flag stands for the language: the one that gives it its name, or
     * the uppercase language code when they match (eg "it" and "IT").
     */
    private function country(): string {
        return match ($this->value) {
            'en' => 'GB',
            'ja' => 'JP',
            'zh' => 'CN',
            'ko' => 'KR',
            'he' => 'IL',
            'uk' => 'UA',
            'el' => 'GR',
            'cs' => 'CZ',
            'da' => 'DK',
            'sv' => 'SE',
            'et' => 'EE',
            'sl' => 'SI',
            'ga' => 'IE',
            'hi' => 'IN',
            'ar' => 'SA',
            'fa' => 'IR',
            'ur' => 'PK',
            'bn' => 'BD',
            'ms' => 'MY',
            'sq' => 'AL',
            'hy' => 'AM',
            'ka' => 'GE',
            'kk' => 'KZ',
            'be' => 'BY',
            'ca' => 'ES',
            'eu' => 'ES',
            'gl' => 'ES',
            'af' => 'ZA',
            'sw' => 'KE',
            'vi' => 'VN',
            default => strtoupper($this->value),
        };
    }
}
