<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\MakesBusFixtures;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use DatabaseTransactions;
    use MakesBusFixtures;

    public function test_beranda_menampilkan_blok_utama(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Switcher moda transportasi', false)
            ->assertSee('Promo dengan kode voucher')
            ->assertSee('WEEKEND20')
            ->assertSee('rata-rata ulasan penumpang')
            ->assertSee('tiket lunas')
            ->assertSee('Rute cepat')
            ->assertSee('Pencarian terakhir')
            ->assertSee('faq-answer', false)
            ->assertSee('Operator bus & shuttle pilihan', false)
            ->assertSee('Kata mereka yang sudah berangkat')
            ->assertSee('Pertanyaan umum')
            ->assertSee('Pilih kota asal')
            ->assertSee('Pilih kota tujuan')
            ->assertSee('Tanggal pergi')
            ->assertSee('Tanggal pulang')
            ->assertSee('Cari Bus');
    }

    public function test_mode_shuttle_mengubah_label_pencarian(): void
    {
        $this->get('/?mode=shuttle')
            ->assertOk()
            ->assertSee('Cari Shuttle')
            ->assertSee('value="shuttle"', false);
    }

    public function test_papan_keberangkatan_menampilkan_jadwal_sesuai_moda(): void
    {
        $fixture = $this->makeTrip();
        $trip = $fixture['trip']->load('route.origin');
        $detailUrl = route('trip.detail', $trip);

        $this->get('/')
            ->assertOk()
            ->assertSee('Keberangkatan')
            ->assertSee($trip->route->origin->name)
            ->assertSee(e($detailUrl), false);

        // Trip fixture memakai armada bus, jadi tidak tampil di papan shuttle.
        $this->get('/?mode=shuttle')
            ->assertOk()
            ->assertDontSee(e($detailUrl).'?', false);
    }
}
