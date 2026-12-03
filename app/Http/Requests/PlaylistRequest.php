<?php

namespace App\Http\Requests;

use App\Support\CoverStyle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaylistRequest extends FormRequest
{
    public function authorize(): bool
    {
        $playlist = $this->route('playlist');

        return $playlist === null || $this->user()->can('update', $playlist);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'event_date' => ['nullable', 'date'],
            'cover_title' => ['nullable', 'string', 'max:255'],
            'cover_quote' => ['nullable', 'string', 'max:1000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:max_width=8000,max_height=8000'],
            'remove_cover_image' => ['nullable', 'boolean'],
            'cover_style' => ['nullable', 'array'],
            'cover_style.*.align' => ['nullable', Rule::in(array_keys(CoverStyle::ALIGNS))],
            'cover_style.*.font' => ['nullable', Rule::in(array_keys(CoverStyle::FONTS))],
            'cover_style.*.bold' => ['nullable', 'boolean'],
            'cover_style.*.italic' => ['nullable', 'boolean'],
            'cover_style.title.size' => ['nullable', Rule::in(array_keys(CoverStyle::SIZES))],
        ];
    }

    /**
     * Campos salvos direto no model (a imagem é tratada à parte).
     *
     * @return array<string, mixed>
     */
    public function playlistAttributes(): array
    {
        $attributes = $this->safe()->only(['name', 'description', 'event_date', 'cover_title', 'cover_quote']);

        if ($this->has('cover_style')) {
            $attributes['cover_style'] = CoverStyle::resolve($this->input('cover_style'));
        }

        return $attributes;
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'event_date' => 'data do evento',
            'cover_title' => 'título da capa',
            'cover_quote' => 'passagem',
            'cover_image' => 'imagem da capa',
        ];
    }
}
