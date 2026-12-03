<?php

namespace App\Models;

use App\Http\Requests\PdfExportRequest;
use App\Support\CoverStyle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'description', 'event_date', 'cover_title', 'cover_image', 'cover_quote', 'cover_style', 'is_public', 'allow_public_pdf', 'export_options'])]
class Playlist extends Model
{
    use HasFactory;

    /** Imagens de capa ficam no disco privado e são servidas por rota (dono ou link público). */
    public const COVER_DISK = 'local';

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_public' => 'boolean',
            'allow_public_pdf' => 'boolean',
            'cover_style' => 'array',
            'export_options' => 'array',
        ];
    }

    /** URL amigável: /playlists/10-missa-2-domingo-advento (só o número no começo importa). */
    public function getRouteKey(): string
    {
        return $this->getKey().'-'.Str::slug(Str::limit($this->name, 60, ''));
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $field !== null
            ? parent::resolveRouteBinding($value, $field)
            : $this->whereKey((int) $value)->first();
    }

    /**
     * Opções de PDF/Word salvas na playlist (as últimas usadas). Sem nada salvo, capa ligada só se houver capa da missa.
     *
     * @return array<string, mixed>
     */
    public function exportOptions(): array
    {
        $options = [...PdfExportRequest::DEFAULTS, 'cover' => $this->hasCustomCover(), ...($this->export_options ?? [])];

        return [
            ...$options,
            'font_size' => (float) $options['font_size'],
            'margin' => (int) $options['margin'],
            ...array_map('boolval', array_intersect_key($options, array_flip(['cover', 'toc', 'page_break', 'lyrics', 'notes']))),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Playlist $playlist) {
            $playlist->share_token ??= self::newShareToken();
        });

        static::deleted(function (Playlist $playlist) {
            $playlist->deleteCoverImage();
        });
    }

    /** 40 caracteres hex de random_bytes (160 bits): não previsível. */
    public static function newShareToken(): string
    {
        return bin2hex(random_bytes(20));
    }

    public function regenerateShareToken(): void
    {
        $this->forceFill(['share_token' => self::newShareToken()])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlaylistItem::class)->orderBy('position')->orderBy('id');
    }

    public function slug(): string
    {
        return Str::slug($this->name) ?: 'playlist-'.$this->id;
    }

    public function pdfFilename(): string
    {
        return 'repertorio-'.$this->slug().'.pdf';
    }

    public function docxFilename(): string
    {
        return 'repertorio-'.$this->slug().'.docx';
    }

    /** Capa personalizada da missa: título, imagem ou passagem. */
    public function hasCustomCover(): bool
    {
        return filled($this->cover_title) || filled($this->cover_image) || filled($this->cover_quote);
    }

    /**
     * @return array{title: array<string, mixed>, quote: array<string, mixed>}
     */
    public function coverStyle(): array
    {
        return CoverStyle::resolve($this->cover_style);
    }

    public function coverHeading(): string
    {
        return filled($this->cover_title) ? $this->cover_title : $this->name;
    }

    public function coverImagePath(): ?string
    {
        return $this->cover_image && Storage::disk(self::COVER_DISK)->exists($this->cover_image)
            ? Storage::disk(self::COVER_DISK)->path($this->cover_image)
            : null;
    }

    /** Imagem embutida (data URI) para o PDF, que não acessa arquivos nem URLs externas. */
    public function coverImageDataUri(): ?string
    {
        $path = $this->coverImagePath();

        return $path ? 'data:'.mime_content_type($path).';base64,'.base64_encode((string) file_get_contents($path)) : null;
    }

    public function deleteCoverImage(): void
    {
        if ($this->cover_image) {
            Storage::disk(self::COVER_DISK)->delete($this->cover_image);
        }
    }

    public function nextPosition(): int
    {
        return (int) $this->items()->max('position') + 1;
    }

    public function duplicate(): Playlist
    {
        return DB::transaction(function () {
            $copy = $this->replicate(['share_token', 'is_public', 'allow_public_pdf', 'cover_image']);
            $copy->name = mb_substr($this->name.' (cópia)', 0, 255);
            $copy->is_public = false;
            $copy->allow_public_pdf = false;

            if ($this->coverImagePath()) {
                $copy->cover_image = 'covers/'.Str::random(40).'.'.pathinfo($this->cover_image, PATHINFO_EXTENSION);
                Storage::disk(self::COVER_DISK)->copy($this->cover_image, $copy->cover_image);
            }

            $copy->save();

            foreach ($this->items as $item) {
                $copy->items()->create($item->only(PlaylistItem::COPYABLE));
            }

            return $copy;
        });
    }
}
