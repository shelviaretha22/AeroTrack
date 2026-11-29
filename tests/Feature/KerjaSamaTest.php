
<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tamu dialihkan ke login', function () {
    $this->get('/kontrak')
        ->assertRedirect('/login');
});

test('mitra usaha wajib diisi', function () {
    $this->actingAs(User::factory()->create())
        ->post('/kerja-sama', [
            'mitra_usaha' => '',
            'pic_commercial' => 'Budi',
        ])
        ->assertSessionHasErrors('mitra_usaha');
});

test('pic commercial wajib diisi', function () {
    $this->actingAs(User::factory()->create())
        ->post('/kerja-sama', [
            'mitra_usaha' => 'PT Uji',
            'pic_commercial' => '',
        ])
        ->assertSessionHasErrors('pic_commercial');
});
