@php
    $editing = $playlist->exists;
    $coverStyle = old('cover_style') ? \App\Support\CoverStyle::resolve(old('cover_style')) : $playlist->coverStyle();
    $fonts = collect(\App\Support\CoverStyle::FONTS)->map(fn ($f) => $f['css']);
    $sizes = collect(\App\Support\CoverStyle::SIZES)->map(fn ($s) => $s['pt']);
@endphp
<x-layouts.app :title="$editing ? 'Editar playlist' : 'Nova playlist'">
    <x-page-header :title="$editing ? 'Editar playlist' : 'Nova playlist'" />
    <form method="POST" action="{{ $editing ? route('playlists.update', $playlist) : route('playlists.store') }}" enctype="multipart/form-data"
          class="grid max-w-6xl items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
          x-data="coverEditor(@js([
              'name' => old('name', $playlist->name),
              'title' => old('cover_title', $playlist->cover_title),
              'quote' => old('cover_quote', $playlist->cover_quote),
              'image' => $playlist->cover_image ? route('playlists.cover', $playlist) : null,
              'style' => $coverStyle,
              'fonts' => $fonts,
              'sizes' => $sizes,
              'quotePt' => \App\Support\CoverStyle::QUOTE_PT,
          ]))">
        <div class="card min-w-0 space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div>
            <label for="name" class="label">Nome *</label>
            <input id="name" name="name" x-model="name" value="{{ old('name', $playlist->name) }}" required maxlength="255" placeholder="Ex.: Missa de Domingo" class="input">
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="event_date" class="label">Data do evento</label>
            <input id="event_date" name="event_date" type="date" value="{{ old('event_date', $playlist->event_date?->format('Y-m-d')) }}" class="input sm:w-56">
            @error('event_date')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="description" class="label">Descrição</label>
            <textarea id="description" name="description" rows="3" class="input">{{ old('description', $playlist->description) }}</textarea>
            @error('description')<p class="error">{{ $message }}</p>@enderror
        </div>

        <fieldset class="space-y-4 border-t border-slate-100 pt-4">
            <legend class="font-semibold">Capa da missa <span class="text-sm font-normal text-slate-500">(opcional)</span></legend>
            <p class="-mt-2 text-xs text-slate-500">Aparece na primeira página do PDF e do Word e no topo do link online. Deixe em branco para não usar.</p>
            <div>
                <label for="cover_title" class="label">Título da capa</label>
                <input id="cover_title" name="cover_title" x-model="title" value="{{ old('cover_title', $playlist->cover_title) }}" maxlength="255" placeholder="Ex.: Todos os Santos – Solenidade 2026 (vazio = nome da playlist)" class="input">
                @error('cover_title')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cover_image" class="label">Imagem</label>
                @if ($playlist->cover_image)
                    <div class="mb-2 flex items-center gap-3">
                        <img src="{{ route('playlists.cover', $playlist) }}" alt="Imagem atual da capa" class="h-20 w-auto rounded border border-slate-200">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="remove_cover_image" value="1" x-model="removeImage" class="rounded border-slate-300 text-red-600"> Remover imagem
                        </label>
                    </div>
                @endif
                <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png" @change="pickImage($event)" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:font-medium file:text-indigo-700">
                <p class="mt-1 text-xs text-slate-500">JPG ou PNG, até 5 MB.{{ $playlist->cover_image ? ' Enviar outra substitui a atual.' : '' }}</p>
                @error('cover_image')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cover_quote" class="label">Passagem / frase</label>
                <textarea id="cover_quote" name="cover_quote" x-model="quote" rows="3" maxlength="1000" class="input" placeholder="Alegrai-vos e exultai, porque será grande a vossa recompensa nos céus.">{{ old('cover_quote', $playlist->cover_quote) }}</textarea>
                @error('cover_quote')<p class="error">{{ $message }}</p>@enderror
            </div>
            @foreach (['title' => 'Formatação do título', 'quote' => 'Formatação da passagem'] as $part => $legend)
                <div class="space-y-2 rounded-lg bg-slate-50 p-3" data-testid="style-{{ $part }}">
                    <p class="text-sm font-medium text-slate-700">{{ $legend }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex overflow-hidden rounded-lg ring-1 ring-slate-300 ring-inset" role="radiogroup" aria-label="Alinhamento">
                            @foreach (\App\Support\CoverStyle::ALIGNS as $align => $alignLabel)
                                <label class="cursor-pointer" title="{{ $alignLabel }}">
                                    <input type="radio" name="cover_style[{{ $part }}][align]" value="{{ $align }}" x-model="style.{{ $part }}.align" class="peer sr-only" @checked($coverStyle[$part]['align'] === $align)>
                                    <span class="block px-2.5 py-1.5 text-xs font-medium text-slate-600 peer-checked:bg-indigo-600 peer-checked:text-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500">{{ $alignLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                        @foreach (['bold' => 'Negrito', 'italic' => 'Itálico'] as $flag => $flagLabel)
                            <label class="cursor-pointer">
                                <input type="hidden" name="cover_style[{{ $part }}][{{ $flag }}]" value="0">
                                <input type="checkbox" name="cover_style[{{ $part }}][{{ $flag }}]" value="1" x-model="style.{{ $part }}.{{ $flag }}" class="peer sr-only" @checked($coverStyle[$part][$flag])>
                                <span class="block rounded-lg px-2.5 py-1.5 text-xs text-slate-600 ring-1 ring-slate-300 ring-inset peer-checked:bg-indigo-600 peer-checked:text-on-accent peer-checked:ring-indigo-600 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 {{ $flag === 'bold' ? 'font-bold' : 'italic' }}">{{ $flagLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <label class="sr-only" for="font-{{ $part }}">Fonte</label>
                        <select id="font-{{ $part }}" name="cover_style[{{ $part }}][font]" x-model="style.{{ $part }}.font" class="input w-auto py-1.5 text-xs">
                            @foreach (\App\Support\CoverStyle::FONTS as $font => $fontInfo)<option value="{{ $font }}" @selected($coverStyle[$part]['font'] === $font)>{{ $fontInfo['label'] }}</option>@endforeach
                        </select>
                        @if ($part === 'title')
                            <label class="sr-only" for="size-title">Tamanho</label>
                            <select id="size-title" name="cover_style[title][size]" x-model="style.title.size" class="input w-auto py-1.5 text-xs">
                                @foreach (\App\Support\CoverStyle::SIZES as $size => $sizeInfo)<option value="{{ $size }}" @selected($coverStyle['title']['size'] === $size)>{{ $sizeInfo['label'] }}</option>@endforeach
                            </select>
                        @endif
                    </div>
                </div>
            @endforeach
        </fieldset>
        <div class="flex gap-2">
            <button class="btn-primary">{{ $editing ? 'Salvar' : 'Criar playlist' }}</button>
            <a href="{{ $editing ? route('playlists.show', $playlist) : route('playlists.index') }}" class="btn-secondary">Cancelar</a>
        </div>
        </div>

        {{-- Prévia ao vivo da capa (folha A4 sempre branca, como no papel) --}}
        <aside class="lg:sticky lg:top-6" aria-label="Prévia da capa">
            <p class="mb-2 text-sm font-medium text-slate-700">Prévia da capa</p>
            <div class="w-full overflow-hidden rounded-md p-[7%] shadow-lg ring-1 ring-slate-300 [container-type:inline-size]"
                 style="aspect-ratio: 210 / 297; background: #ffffff; color: #111827" data-testid="cover-preview">
                <p :style="css('title')" class="break-words" style="margin: 0 0 3cqw" x-text="title || name || 'Título da capa'"></p>
                <img x-show="image && !removeImage" :src="image" alt="" class="mx-auto w-auto max-w-full" style="max-height: 87cqw">
                <p x-show="quote" :style="css('quote')" class="break-words whitespace-pre-line" style="margin-top: 3cqw" x-text="quote"></p>
            </div>
            <p class="mt-2 text-xs text-slate-500">Assim fica a primeira página do PDF e do Word (marque “Capa” ao exportar).</p>
        </aside>
    </form>
</x-layouts.app>
