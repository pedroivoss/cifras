<?php

namespace App\Support;

/**
 * Formatação do título e da passagem da capa da missa (alinhamento, negrito, itálico, fonte, tamanho).
 * Uma escolha vira o equivalente em cada saída: CSS na tela, DejaVu no PDF (Dompdf) e fontes do Word no .docx.
 * Os padrões reproduzem a capa original (título serifado à esquerda; passagem centralizada em negrito itálico).
 */
final class CoverStyle
{
    public const ALIGNS = ['left' => 'Esquerda', 'center' => 'Centro', 'right' => 'Direita', 'justify' => 'Justificado'];

    /** @var array<string, array{label: string, css: string, pdf: string, docx: string}> */
    public const FONTS = [
        'serif' => ['label' => 'Serifada (estilo Times)', 'css' => 'Georgia, "Times New Roman", serif', 'pdf' => 'DejaVu Serif', 'docx' => 'Times New Roman'],
        'sans' => ['label' => 'Sem serifa (estilo Arial)', 'css' => 'Arial, Helvetica, sans-serif', 'pdf' => 'DejaVu Sans', 'docx' => 'Arial'],
        'mono' => ['label' => 'Máquina de escrever', 'css' => '"Courier New", Courier, monospace', 'pdf' => 'DejaVu Sans Mono', 'docx' => 'Courier New'],
    ];

    /** Tamanho do título, em pontos. */
    public const SIZES = ['sm' => ['label' => 'Pequeno', 'pt' => 20], 'md' => ['label' => 'Médio', 'pt' => 26], 'lg' => ['label' => 'Grande', 'pt' => 32]];

    public const QUOTE_PT = 15;

    /** Classes de tamanho do título na tela (responsivas). */
    public const WEB_TITLE_CLASSES = ['sm' => 'text-xl sm:text-2xl', 'md' => 'text-2xl sm:text-3xl', 'lg' => 'text-3xl sm:text-4xl'];

    public const DEFAULTS = [
        'title' => ['align' => 'left', 'bold' => true, 'italic' => false, 'font' => 'serif', 'size' => 'md'],
        'quote' => ['align' => 'center', 'bold' => true, 'italic' => true, 'font' => 'serif'],
    ];

    /**
     * Estilo completo e válido a partir do salvo (valores desconhecidos voltam ao padrão).
     *
     * @param  ?array<string, mixed>  $saved
     * @return array{title: array{align: string, bold: bool, italic: bool, font: string, size: string}, quote: array{align: string, bold: bool, italic: bool, font: string}}
     */
    public static function resolve(?array $saved): array
    {
        $style = self::DEFAULTS;

        foreach ($style as $part => $defaults) {
            $values = (array) ($saved[$part] ?? []);

            foreach ($defaults as $key => $default) {
                $value = $values[$key] ?? $default;
                $style[$part][$key] = match ($key) {
                    'bold', 'italic' => filter_var($value, FILTER_VALIDATE_BOOL),
                    'align' => array_key_exists($value, self::ALIGNS) ? $value : $default,
                    'font' => array_key_exists($value, self::FONTS) ? $value : $default,
                    'size' => array_key_exists($value, self::SIZES) ? $value : $default,
                };
            }
        }

        return $style;
    }

    /** Declarações CSS de uma parte ('title' ou 'quote'), para a tela e para o PDF (na tela o tamanho vem das classes). */
    public static function css(array $style, string $part, bool $pdf = false): string
    {
        $s = $style[$part];
        $font = self::FONTS[$s['font']][$pdf ? 'pdf' : 'css'];

        return implode(' ', array_filter([
            'font-family: '.($pdf ? "'{$font}'" : $font).';',
            $pdf ? 'font-size: '.self::points($style, $part).'pt;' : null,
            'font-weight: '.($s['bold'] ? 'bold' : 'normal').';',
            'font-style: '.($s['italic'] ? 'italic' : 'normal').';',
            'text-align: '.$s['align'].';',
        ]));
    }

    public static function points(array $style, string $part): int
    {
        return $part === 'title' ? self::SIZES[$style['title']['size']]['pt'] : self::QUOTE_PT;
    }

    /** Alinhamento do Word (w:jc). */
    public static function docxAlign(string $align): string
    {
        return $align === 'justify' ? 'both' : $align;
    }
}
