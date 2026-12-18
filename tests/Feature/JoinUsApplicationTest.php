<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\JoinUsApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JoinUsApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_join_us_page_offers_three_application_types(): void
    {
        $response = $this->get(route('join-us'));

        $response->assertOk()
            ->assertSee('Ikut Volunteer')
            ->assertSee('Volunteer Event')
            ->assertSee('Ajukan Kerja Sama')
            ->assertDontSee('Waktu yang biasanya tersedia')
            ->assertDontSee('join-availability')
            ->assertSee(route('join-us.events'))
            ->assertSee(route('join-us.applications.store'));
    }

    public function test_public_can_submit_each_join_us_application_type(): void
    {
        $event = Event::create([
            'name' => 'Kelas Membaca Akhir Pekan',
            'slug' => 'kelas-membaca-akhir-pekan',
            'location' => 'Tambun Selatan',
            'registration_status' => 'Buka',
        ]);

        $this->get(route('join-us'))
            ->assertOk()
            ->assertDontSee('Pilih event yang ingin diikuti')
            ->assertSee(route('join-us.events'));

        $baseInput = [
            'name' => 'Nadia Literasi',
            'email' => 'nadia@example.test',
            'whatsapp' => '08123456789',
            'motivation' => 'Saya ingin ikut mendukung kegiatan literasi di lingkungan sekitar.',
        ];

        $this->post(route('join-us.applications.store'), ['type' => 'volunteer'] + $baseInput)
            ->assertRedirect(route('join-us'));

        $this->post(route('join-us.applications.store'), [
            'type' => 'event',
            'event_id' => $event->id,
        ] + $baseInput)->assertRedirect(route('join-us'));

        $this->post(route('join-us.applications.store'), [
            'type' => 'collaboration',
            'organization' => 'Ruang Baca Bersama',
        ] + $baseInput)->assertRedirect(route('join-us'));

        $this->assertDatabaseCount('join_us_applications', 3);
        $this->assertDatabaseHas('join_us_applications', [
            'type' => 'event',
            'event_id' => $event->id,
            'name' => 'Nadia Literasi',
        ]);
    }

    public function test_event_application_rejects_closed_event_and_admin_can_review_submissions(): void
    {
        $this->get(route('admin.join-us.applications'))
            ->assertRedirect(route('login'));

        $admin = User::factory()->create(['role' => 'super-admin']);
        $event = Event::create([
            'name' => 'Pendaftaran Ditutup',
            'slug' => 'pendaftaran-ditutup',
            'location' => 'Tambun Selatan',
            'registration_status' => 'Tutup',
        ]);

        $this->post(route('join-us.applications.store'), [
            'type' => 'event',
            'event_id' => $event->id,
            'name' => 'Nadia Literasi',
            'email' => 'nadia@example.test',
            'whatsapp' => '08123456789',
            'motivation' => 'Saya ingin ikut kegiatan.',
        ])->assertSessionHasErrors('event_id');

        JoinUsApplication::create([
            'type' => 'volunteer',
            'name' => 'Pendaftar Contoh',
            'email' => 'contoh@example.test',
            'whatsapp' => '08123456789',
            'motivation' => 'Ingin menjadi pendamping membaca.',
        ]);

       $this->actingAs($admin)
            ->get(route('admin.join-us.applications'))
            ->assertOk()
            ->assertSee('Pendaftar Contoh');

        $application = \App\Models\JoinUsApplication::where('email', 'contoh@example.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.join-us.applications.show', $application->id))
            ->assertOk()
            ->assertSee('Ingin menjadi pendamping membaca.');
    }
}
