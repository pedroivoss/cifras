<?php

namespace Tests\Feature;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Song;
use App\Models\Tag;
use App\Models\User;
use App\Services\Docx\SongbookDocx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class PreferencesAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_email_or_username_and_password(): void
    {
        $user = User::factory()->create(['username' => 'maria', 'email' => 'maria@gmail.com', 'password' => 'senha-forte-1']);

        $this->post('/login', ['login' => ' maria@gmail.com ', 'password' => 'senha-forte-1'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->app['auth']->forgetGuards();

        $this->post('/login', ['login' => 'MARIA', 'password' => 'senha-forte-1'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_set_by_admin_must_be_changed_on_first_access(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Maria', 'username' => 'maria', 'email' => 'maria@gmail.com', 'password' => 'provisoria-1',
            'can_manage_songs' => 0, 'is_admin' => 0, 'is_active' => 1,
        ]);
        $maria = User::where('username', 'maria')->firstOrFail();
        $this->assertTrue($maria->must_change_password);
        $this->post('/logout');
        $this->app['auth']->forgetGuards();

        $this->post('/login', ['login' => 'maria', 'password' => 'provisoria-1'])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertRedirect(route('settings'));
        $this->get('/playlists')->assertRedirect(route('settings'));
        $this->get(route('settings'))->assertOk()->assertSee('Primeiro acesso');

        $this->put('/settings/password', ['current_password' => 'provisoria-1', 'password' => 'provisoria-1', 'password_confirmation' => 'provisoria-1'])
            ->assertSessionHasErrors('password');
        $this->put('/settings/password', ['current_password' => 'provisoria-1', 'password' => 'minha-senha-9', 'password_confirmation' => 'minha-senha-9'])
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($maria->fresh()->must_change_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_admin_changing_own_password_is_not_provisional(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'chefe']);

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'username' => 'chefe', 'email' => $admin->email, 'password' => 'nova-senha-1',
            'can_manage_songs' => 1, 'is_admin' => 1, 'is_active' => 1,
        ]);

        $this->assertFalse($admin->fresh()->must_change_password);
    }

    public function test_theme_preference_is_saved_per_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertDontSee('class="h-full bg-slate-50 dark"', false)->assertSee('Tema escuro');
        $this->actingAs($user)->put(route('settings.theme'), ['theme' => 'dark'])->assertRedirect();
        $this->actingAs($user->fresh())->get('/dashboard')->assertSee('class="h-full bg-slate-50 dark"', false)->assertSee('Tema claro');

        $this->actingAs($user)->put(route('settings.theme'), ['theme' => 'system']);
        $this->actingAs($user->fresh())->get('/dashboard')->assertSee('prefers-color-scheme: dark', false);

        $this->actingAs($user)->put(route('settings.theme'), ['theme' => 'roxo'])->assertSessionHasErrors('theme');
        $this->assertSame('system', $user->fresh()->theme);
    }

    public function test_export_form_saves_options_and_redirects_to_clean_urls(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Missa 2º Domingo do Advento']);
        PlaylistItem::factory()->for($playlist)->create(['song_id' => Song::factory()->withVersion("C\nLetra\n", 'C')]);
        $form = ['orientation' => 'landscape', 'font_size' => 13, 'margin' => 10, 'page_break' => 0, 'cover' => 0, 'toc' => 1, 'lyrics' => 1, 'notes' => 0];

        $this->actingAs($user)->post(route('playlists.export', $playlist), [...$form, 'as' => 'view'])
            ->assertRedirect(url('/playlists/'.$playlist->id.'-missa-2o-domingo-do-advento/pdf/visualizar'));
        $this->actingAs($user)->post(route('playlists.export', $playlist), [...$form, 'as' => 'docx'])->assertRedirect(route('playlists.docx', $playlist));
        $this->actingAs($user)->post(route('playlists.export', $playlist), [...$form, 'as' => 'pdf'])->assertRedirect(route('playlists.pdf', $playlist));

        $saved = $playlist->fresh()->exportOptions();
        $this->assertSame(['landscape', 13.0, 10, false, true], [$saved['orientation'], $saved['font_size'], $saved['margin'], $saved['page_break'], $saved['toc']]);

        $this->actingAs($user)->get(route('playlists.pdf.view', $playlist))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('inline', $this->actingAs($user)->get(route('playlists.pdf.view', $playlist))->headers->get('content-disposition'));
        $this->assertStringContainsString('attachment', $this->actingAs($user)->get(route('playlists.pdf', $playlist))->headers->get('content-disposition'));
        $this->actingAs($user)->get(route('playlists.show', $playlist))->assertSee('<option value="landscape" selected', false);

        $docx = $this->actingAs($user)->get(route('playlists.docx', $playlist))->assertOk()->getContent();
        $this->assertStringContainsString('w:orient="landscape"', $this->documentXml($docx), 'Word usa as opções salvas');

        $this->actingAs($user)->get('/playlists/'.$playlist->id.'/pdf?inline=1&orientation=portrait')->assertOk();
        $this->actingAs(User::factory()->create())->post(route('playlists.export', $playlist), [...$form, 'as' => 'pdf'])->assertForbidden();
    }

    public function test_public_pdf_uses_saved_options_and_has_clean_view_url(): void
    {
        $playlist = Playlist::factory()->public(true)->create(['allow_public_pdf' => true, 'export_options' => ['orientation' => 'landscape']]);
        PlaylistItem::factory()->for($playlist)->create(['song_id' => Song::factory()->withVersion("C\nLetra\n", 'C')]);

        $this->get(route('public.playlist', $playlist->share_token))->assertOk()->assertSee(route('public.playlist.pdf.view', $playlist->share_token));
        $this->get(route('public.playlist.pdf.view', $playlist->share_token))->assertOk()->assertHeader('content-type', 'application/pdf');

        $playlist->update(['allow_public_pdf' => false]);
        $this->get(route('public.playlist.pdf.view', $playlist->share_token))->assertNotFound();
    }

    public function test_playlist_urls_carry_the_name_and_old_links_redirect(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Missa de Natal']);

        $this->assertSame(url('/playlists/'.$playlist->id.'-missa-de-natal'), route('playlists.show', $playlist));
        $this->actingAs($user)->get('/playlists/'.$playlist->id)->assertRedirect(route('playlists.show', $playlist))->assertStatus(301);
        $this->actingAs($user)->get('/playlists/'.$playlist->id.'-nome-antigo')->assertStatus(301);
        $this->actingAs($user)->get(route('playlists.show', $playlist))->assertOk();
        $this->actingAs($user)->get('/playlists/'.$playlist->id.'/edit')->assertOk();
        $this->actingAs($user)->get('/playlists/999999-nada')->assertNotFound();
    }

    public function test_cover_style_is_saved_and_applied_to_word(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Missa']);
        PlaylistItem::factory()->for($playlist)->create(['song_id' => Song::factory()->withVersion("C\nLetra\n", 'C')]);

        $this->actingAs($user)->put(route('playlists.update', $playlist), [
            'name' => 'Missa', 'cover_title' => 'Advento', 'cover_quote' => 'Preparai o caminho',
            'cover_style' => [
                'title' => ['align' => 'right', 'bold' => 0, 'italic' => 1, 'font' => 'sans', 'size' => 'lg'],
                'quote' => ['align' => 'justify', 'bold' => 0, 'italic' => 0, 'font' => 'mono'],
            ],
        ])->assertSessionHasNoErrors();

        $style = $playlist->fresh()->coverStyle();
        $this->assertSame(['right', false, true, 'sans', 'lg'], array_values($style['title']));
        $this->assertSame('justify', $style['quote']['align']);

        $xml = $this->documentXml(SongbookDocx::forPlaylist($playlist->fresh(), [...$playlist->fresh()->exportOptions(), 'cover' => true]));
        $this->assertStringContainsString('<w:jc w:val="right"/>', $xml);
        $this->assertStringContainsString('<w:jc w:val="both"/>', $xml);
        $this->assertStringContainsString('w:ascii="Arial"', $xml);
        $this->assertStringContainsString('<w:sz w:val="64"/>', $xml, 'Título grande = 32 pt');

        $this->actingAs($user)->get(route('playlists.pdf', $playlist))->assertOk();
        $this->actingAs($user)->get(route('playlists.sheets', $playlist))->assertSee('text-align: right;', false);

        $this->actingAs($user)->put(route('playlists.update', $playlist), ['name' => 'Missa', 'cover_style' => ['title' => ['align' => 'diagonal']]])
            ->assertSessionHasErrors('cover_style.title.align');
    }

    public function test_cover_without_saved_style_keeps_the_original_look(): void
    {
        $playlist = Playlist::factory()->create(['cover_title' => 'Capa']);

        $this->assertSame(['align' => 'left', 'bold' => true, 'italic' => false, 'font' => 'serif', 'size' => 'md'], $playlist->coverStyle()['title']);
        $this->assertSame(['align' => 'center', 'bold' => true, 'italic' => true, 'font' => 'serif'], $playlist->coverStyle()['quote']);
        $this->assertTrue($playlist->exportOptions()['cover'], 'Com capa e sem opções salvas, a capa vem marcada');
    }

    public function test_song_page_suggests_latest_playlist_and_hides_other_peoples_playlists(): void
    {
        $user = User::factory()->create();
        $song = Song::factory()->create();
        Playlist::factory()->for($user)->create(['name' => 'Antiga', 'created_at' => now()->subWeek()]);
        $latest = Playlist::factory()->for($user)->create(['name' => 'Zzz Missa nova', 'created_at' => now()]);
        $foreign = Playlist::factory()->create(['name' => 'Playlist secreta de outra pessoa']);
        PlaylistItem::factory()->for($foreign)->create(['song_id' => $song]);

        $this->actingAs($user)->get(route('songs.show', $song))
            ->assertOk()
            ->assertSee("id: '".$latest->id."'", false)
            ->assertDontSee('Playlist secreta de outra pessoa');
    }

    public function test_add_songs_modal_offers_tag_filter(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create();
        $tag = Tag::factory()->create(['name' => 'Comunhão']);
        Song::factory()->create()->tags()->attach($tag);
        Tag::factory()->create(['name' => 'Tag sem músicas']);

        $this->actingAs($user)->get(route('playlists.show', $playlist))
            ->assertOk()
            ->assertSee('data-testid="library-tag"', false)
            ->assertSee('<option value="'.$tag->id.'">Comunhão</option>', false)
            ->assertDontSee('Tag sem músicas')
            ->assertSee('tag_ids', false);
    }

    private function documentXml(string $docx): string
    {
        $path = tempnam(sys_get_temp_dir(), 'docx-test');
        file_put_contents($path, $docx);
        $zip = new ZipArchive;
        $zip->open($path);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);

        return $xml;
    }
}
