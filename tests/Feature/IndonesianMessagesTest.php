<?php

namespace Tests\Feature;

use App\Features\Auth\Livewire\Register;
use App\Features\Profile\Livewire\Profile;
use App\Features\Stock\Livewire\StockList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class IndonesianMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->setLocale('id');
    }

    public function test_every_framework_message_is_translated_with_its_placeholders(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $group) {
            $english = Arr::dot(Arr::except(trans($group, locale: 'en'), ['custom', 'attributes']));

            foreach ($english as $key => $message) {
                $this->assertTrue(trans()->hasForLocale("{$group}.{$key}", 'id'), "{$group}.{$key} belum diterjemahkan.");
                $this->assertEqualsCanonicalizing(
                    $this->placeholders($message),
                    $this->placeholders(trans("{$group}.{$key}")),
                    "Penanda {$group}.{$key} tidak sama.",
                );
            }
        }
    }

    public function test_the_header_shows_the_date_in_western_indonesia_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 18:30:00', 'UTC'));

        $this->actingAs(User::factory()->member()->create())
            ->get(route('stocks.index'))
            ->assertSee('26 Desember 2026');
    }

    public function test_registration_errors_are_shown_in_indonesian(): void
    {
        User::factory()->create(['username' => 'existing_user']);

        Livewire::test(Register::class)
            ->set('username', 'existing_user')
            ->set('email', 'not-an-email')
            ->call('nextStep')
            ->assertSee('Nama wajib diisi.')
            ->assertSee('Username sudah digunakan.')
            ->assertSee('Email harus berupa alamat email yang valid.')
            ->set('name', 'New Member')
            ->set('username', 'new_member')
            ->set('email', 'newmember@test.com')
            ->call('nextStep')
            ->set('password', 'password123')
            ->set('password_confirmation', 'mismatch')
            ->call('register')
            ->assertSee('Konfirmasi password tidak cocok.');
    }

    public function test_stock_and_profile_errors_use_readable_field_names(): void
    {
        $this->actingAs(User::factory()->member()->create());

        Livewire::test(StockList::class)
            ->call('openCreateModal')
            ->set('formQuantity', -1)
            ->call('saveStock')
            ->assertSee('Nama barang wajib diisi.')
            ->assertSee('Jumlah stok minimal 0.')
            ->call('openImportModal')
            ->set('importFile', UploadedFile::fake()->createWithContent('stok.csv', "name,sku,description,quantity,unit,price,min_stock\nBarang,A,,-1,pcs,1000,5\n"))
            ->call('importExcel')
            ->assertSee('Baris 2: Jumlah stok minimal 0.');

        Livewire::test(Profile::class)
            ->set('photo', UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf'))
            ->assertSee('Foto profil harus berupa gambar.');
    }

    public function test_error_pages_are_shown_in_indonesian(): void
    {
        Route::middleware('web')->get('/_expired', fn () => abort(419));

        $this->get('/halaman-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get('/_expired')->assertStatus(419)->assertSee('Halaman kedaluwarsa');
    }

    /** @return list<string> */
    private function placeholders(string $message): array
    {
        preg_match_all('/:([a-z]+)/i', $message, $matches);

        return array_values(array_unique(array_map(strtolower(...), $matches[1])));
    }
}
