<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preferências por conta (troca de senha no primeiro acesso, tema claro/escuro) e, por playlist,
 * as opções de exportação salvas (links de PDF/Word limpos, sem parâmetros) e o estilo da capa.
 * Tudo opcional ou com padrão: contas e playlists existentes continuam iguais.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->string('theme', 10)->nullable()->after('must_change_password');
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->json('cover_style')->nullable()->after('cover_quote');
            $table->json('export_options')->nullable()->after('allow_public_pdf');
        });
    }

    public function down(): void
    {
        Schema::table('playlists', function (Blueprint $table) {
            $table->dropColumn(['cover_style', 'export_options']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password', 'theme']);
        });
    }
};
