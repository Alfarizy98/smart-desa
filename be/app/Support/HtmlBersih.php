<?php

namespace App\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMProcessingInstruction;

/**
 * Pembersih HTML berbasis allowlist untuk konten yang tampil di web publik
 * (isi artikel & halaman statis dari editor TinyMCE).
 *
 * - Tag di luar allowlist dibuka (isinya dipertahankan); tag berbahaya
 *   (script, style, iframe, form, svg, …) dibuang beserta isinya.
 * - Atribut di luar allowlist dibuang, termasuk semua on* (onclick, onerror, …).
 * - href/src hanya http(s), mailto, tel, atau relatif; gambar boleh data:image base64.
 * - style hanya properti tata letak/teks yang aman (tanpa url()/expression).
 */
final class HtmlBersih
{
    /** tag => atribut khusus yang boleh. */
    private const TAG = [
        'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [],
        'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [], 's' => [], 'strike' => [],
        'sub' => [], 'sup' => [], 'small' => [], 'mark' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'blockquote' => [], 'pre' => [], 'code' => [],
        'ul' => [], 'ol' => ['start', 'type'], 'li' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'figure' => [], 'figcaption' => [],
        'details' => ['open'], 'summary' => [],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width'],
        'caption' => [], 'colgroup' => [], 'col' => ['span', 'width'],
        'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
    ];

    private const ATRIBUT_UMUM = ['style', 'class'];

    /** Dibuang beserta seluruh isinya. */
    private const BUANG_ISI = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'textarea', 'select', 'option', 'noscript',
        'svg', 'math', 'template', 'link', 'meta', 'base', 'head', 'title',
    ];

    private const GAYA = [
        'text-align', 'text-decoration', 'font-weight', 'font-style', 'color', 'background-color',
        'width', 'height', 'max-width', 'float', 'vertical-align', 'list-style-type',
        'margin', 'margin-left', 'margin-right', 'margin-top', 'margin-bottom',
        'padding', 'padding-left', 'padding-right', 'padding-top', 'padding-bottom',
        'border', 'border-collapse', 'border-width', 'border-style', 'border-color',
    ];

    public static function bersihkan(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $sebelumnya = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"?><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        $akar = $doc->getElementsByTagName('div')->item(0);
        if (! $akar) {
            return '';
        }
        self::saring($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $doc->saveHTML($anak);
        }

        return trim($hasil);
    }

    /** Dibuang dari HTML surat: semua yang bisa menjalankan skrip atau memuat halaman lain. */
    private const BUANG_DARI_SURAT = [
        'script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button',
        'textarea', 'select', 'noscript', 'noembed', 'noframes', 'xmp', 'plaintext', 'svg', 'math',
        'template', 'link', 'meta', 'base', 'title', 'audio', 'video', 'marquee',
    ];

    /**
     * Untuk template & isi surat. Tata letak surat (tabel, style, class) dibiarkan utuh;
     * hanya skrip, atribut on*, URL berbahaya, komentar, dan elemen aktif yang dibuang.
     */
    public static function suratAman(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $sebelumnya = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        $akar = $doc->getElementsByTagName('div')->item(0);
        if (! $akar) {
            return '';
        }
        self::buangAktif($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $doc->saveHTML($anak);
        }

        return trim($hasil);
    }

    private static function buangAktif(DOMNode $induk): void
    {
        foreach (iterator_to_array($induk->childNodes) as $anak) {
            if ($anak instanceof DOMComment || $anak instanceof DOMProcessingInstruction
                || ($anak instanceof DOMElement && in_array(strtolower($anak->tagName), self::BUANG_DARI_SURAT, true))) {
                $induk->removeChild($anak);

                continue;
            }
            if (! $anak instanceof DOMElement) {
                continue;
            }
            foreach (iterator_to_array($anak->attributes) as $atribut) {
                $nama = strtolower($atribut->nodeName);
                $buang = str_starts_with($nama, 'on')
                    || in_array($nama, ['srcdoc', 'action', 'formaction'], true)
                    || (in_array($nama, ['href', 'xlink:href'], true) && ! self::urlAman($atribut->value))
                    || (in_array($nama, ['src', 'background', 'poster'], true) && ! self::urlAman($atribut->value, true))
                    || ($nama === 'style' && preg_match('/expression\s*\(|javascript:/i', $atribut->value));
                if ($buang) {
                    $anak->removeAttributeNode($atribut);
                }
            }
            self::buangAktif($anak);
        }
    }

    /** Teks polos (untuk ringkasan otomatis / cek "isi kosong"). */
    public static function teks(?string $html): string
    {
        $teks = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
    }

    private static function saring(DOMNode $induk): void
    {
        foreach (iterator_to_array($induk->childNodes) as $anak) {
            if ($anak instanceof DOMComment || $anak instanceof DOMProcessingInstruction) {
                $induk->removeChild($anak);

                continue;
            }
            if (! $anak instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($anak->tagName);
            if (in_array($tag, self::BUANG_ISI, true)) {
                $induk->removeChild($anak);

                continue;
            }

            self::saring($anak);

            if (! array_key_exists($tag, self::TAG)) {
                // Tag tak dikenal: buka bungkusnya, isi (yang sudah bersih) dipertahankan
                while ($anak->firstChild) {
                    $induk->insertBefore($anak->firstChild, $anak);
                }
                $induk->removeChild($anak);

                continue;
            }

            self::saringAtribut($anak, $tag);
        }
    }

    private static function saringAtribut(DOMElement $el, string $tag): void
    {
        foreach (iterator_to_array($el->attributes) as $atribut) {
            $nama = strtolower($atribut->name);
            $nilai = $atribut->value;
            $boleh = in_array($nama, self::TAG[$tag], true) || in_array($nama, self::ATRIBUT_UMUM, true);

            if ($boleh && ($nama === 'href' || $nama === 'src')) {
                $boleh = self::urlAman($nilai, $nama === 'src');
            }
            if ($boleh && $nama === 'style') {
                $nilai = self::gayaAman($nilai);
                $boleh = $nilai !== '';
                if ($boleh) {
                    $el->setAttribute('style', $nilai);
                }
            }
            if ($boleh && $nama === 'target') {
                $boleh = $nilai === '_blank';
            }

            if (! $boleh) {
                $el->removeAttribute($atribut->name);
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    public static function urlAman(string $url, bool $gambar = false): bool
    {
        // Buang spasi & karakter kontrol yang dipakai untuk menyamarkan "java script:"
        $url = strtolower(preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($url === '') {
            return false;
        }
        if ($gambar && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $url)) {
            return true;
        }
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/', $url, $m)) {
            return in_array($m[1], $gambar ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'], true);
        }

        return true; // relatif: /halaman, #bagian, gambar.jpg
    }

    private static function gayaAman(string $gaya): string
    {
        $aman = [];
        foreach (explode(';', $gaya) as $deklarasi) {
            [$prop, $nilai] = array_pad(explode(':', $deklarasi, 2), 2, '');
            $prop = strtolower(trim($prop));
            $nilai = trim($nilai);
            if ($prop === '' || $nilai === '' || ! in_array($prop, self::GAYA, true)) {
                continue;
            }
            if (preg_match('/url\s*\(|expression|javascript|\\\\|[<>]/i', $nilai)) {
                continue;
            }
            $aman[] = "{$prop}: {$nilai}";
        }

        return implode('; ', $aman);
    }
}
