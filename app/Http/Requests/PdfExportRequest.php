<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PdfExportRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'orientation' => ['nullable', 'in:portrait,landscape'],
            'font_size' => ['nullable', 'numeric', 'between:8,18'],
            'margin' => ['nullable', 'integer', 'between:5,30'],
            'cover' => ['nullable', 'boolean'],
            'toc' => ['nullable', 'boolean'],
            'page_break' => ['nullable', 'boolean'],
            'lyrics' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'boolean'],
            'inline' => ['nullable', 'boolean'],
            'as' => ['nullable', 'in:view,pdf,docx'],
        ];
    }

    /** Padrões: A4 retrato, fonte 11, margem 15 mm, uma música por página, com letras. */
    public const DEFAULTS = [
        'orientation' => 'portrait', 'font_size' => 11.0, 'margin' => 15, 'cover' => false,
        'toc' => false, 'page_break' => true, 'lyrics' => true, 'notes' => false,
    ];

    /**
     * Opções da exportação: parte das salvas na playlist (ou dos padrões) e aplica o que vier no pedido.
     * Links antigos com ?orientation=…&cover=… continuam funcionando.
     *
     * @param  ?array<string, mixed>  $base
     * @return array{orientation: string, font_size: float, margin: int, cover: bool, toc: bool, page_break: bool, lyrics: bool, notes: bool}
     */
    public function options(?array $base = null): array
    {
        $base = [...self::DEFAULTS, ...($base ?? [])];
        $has = fn (string $key) => $this->has($key) ? $this->boolean($key) : (bool) $base[$key];

        return [
            'orientation' => $this->input('orientation', $base['orientation']),
            'font_size' => (float) $this->input('font_size', $base['font_size']),
            'margin' => (int) $this->input('margin', $base['margin']),
            'cover' => $has('cover'),
            'toc' => $has('toc'),
            'page_break' => $has('page_break'),
            'lyrics' => $has('lyrics'),
            'notes' => $has('notes'),
        ];
    }
}
