<?php

namespace App\Modules\NoiDung\Support;

use DOMDocument;
use Illuminate\Support\Str;

final class NoiDungBaiViet
{
    /** Giu dinh dang an toan cua bo soan, khong cho CSS che giao dien hoac tai du lieu ngoai. */
    public static function hien(?string $noiDung): string
    {
        $safe = Str::sanitizeHtml((string) $noiDung);
        if ($safe === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $cu = libxml_use_internal_errors(true);
        try {
            $doc->loadHTML('<html><head><meta charset="UTF-8"></head><body>'.$safe.'</body></html>', LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($cu);
        }
        foreach ($doc->getElementsByTagName('*') as $element) {
            if ($element->hasAttribute('style')) {
                $styles = [];
                foreach (explode(';', $element->getAttribute('style')) as $part) {
                    $pair = explode(':', $part, 2);
                    if (count($pair) !== 2) {
                        continue;
                    }
                    [$key, $value] = array_map(trim(...), $pair);
                    $key = strtolower($key);
                    $valid = match ($key) {
                        'text-align' => in_array($value, ['left', 'right', 'center', 'justify', 'start', 'end'], true),
                        'color', 'background-color', '--color', '--dark-color' => Str::sanitizeCssColor($value) !== null,
                        'width', 'height' => $element->tagName === 'img' && preg_match('/^\d+(\.\d+)?(px|%|rem|em)?$/', $value) === 1,
                        default => false,
                    };
                    if ($valid) {
                        $styles[] = $key.': '.$value;
                    }
                }
                $element->removeAttribute('style');
                if ($styles !== []) {
                    $element->setAttribute('style', implode('; ', $styles));
                }
            }
        }
        $html = '';
        foreach ($doc->getElementsByTagName('body')->item(0)->childNodes as $child) {
            $html .= $doc->saveHTML($child);
        }

        return $html;
    }
}
