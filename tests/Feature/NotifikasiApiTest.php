<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pengunjung;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotifikasiApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('notifikasis', function (Blueprint $table): void {
            $table->id();
            $table->string('no_hp', 20)->nullable()->index();
            $table->string('pool_id')->nullable();
            $table->string('jenis');
            $table->string('judul');
            $table->text('isi');
            $table->string('referensi')->nullable();
            $table->string('dedupe_key')->unique();
            $table->timestamps();
        });

        Schema::create('pengunjung', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('email');
            $table->string('password');
            $table->string('no_hp', 20);
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function test_public_request_returns_only_general_notifications(): void
    {
        $this->createNotification(null, 'promo_baru:1');
        $this->createNotification('628123456789', 'reservasi_dibuat:RSV-1', 'reservasi_dibuat');

        $response = $this->getJson('/api/notifikasi?no_hp=08123456789');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis', 'promo_baru')
            ->assertJsonStructure([
                'success',
                'data' => [[
                    'id',
                    'jenis',
                    'judul',
                    'isi',
                    'referensi',
                    'pool_id',
                    'created_at',
                ]],
            ]);

        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T/',
            $response->json('data.0.created_at'),
        );
    }

    public function test_authenticated_request_returns_only_its_phone_and_general_notifications(): void
    {
        $pengunjung = $this->createPengunjung('628123456789');
        $token = $pengunjung->createToken('test', ['notifications:read'])->plainTextToken;
        $this->createNotification(null, 'promo_baru:1');
        $this->createNotification('628123456789', 'reservasi_dibuat:RSV-1', 'reservasi_dibuat');
        $this->createNotification('628987654321', 'reservasi_dibuat:RSV-2', 'reservasi_dibuat');

        $this->withToken($token)
            ->getJson('/api/notifikasi?no_hp=08123456789')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_authenticated_request_cannot_read_notifications_for_another_phone(): void
    {
        $pengunjung = $this->createPengunjung('628123456789');
        $token = $pengunjung->createToken('test', ['notifications:read'])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/notifikasi?no_hp=08987654321')
            ->assertForbidden();
    }

    public function test_duplicate_dedupe_key_creates_only_one_notification(): void
    {
        $data = [
            'no_hp' => '08123456789',
            'pool_id' => 'pool_id_01',
            'jenis' => 'reservasi_dibuat',
            'judul' => 'Reservasi Dibuat',
            'isi' => 'Reservasi RSV-1 dibuat.',
            'referensi' => 'RSV-1',
            'dedupe_key' => 'reservasi_dibuat:RSV-1',
        ];

        Notifikasi::buat($data);
        Notifikasi::buat($data);

        $this->assertDatabaseCount('notifikasis', 1);
        $this->assertDatabaseHas('notifikasis', ['no_hp' => '628123456789']);
    }

    public function test_default_limit_returns_at_most_fifty_notifications(): void
    {
        foreach (range(1, 55) as $index) {
            $this->createNotification(null, "promo_baru:{$index}");
        }

        $this->getJson('/api/notifikasi')
            ->assertOk()
            ->assertJsonCount(50, 'data');
    }

    public function test_request_rejects_a_limit_greater_than_one_hundred(): void
    {
        $this->getJson('/api/notifikasi?limit=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');
    }

    private function createPengunjung(string $phone): Pengunjung
    {
        return Pengunjung::create([
            'nama' => 'Pengunjung Uji',
            'email' => $phone.'@example.test',
            'password' => 'password',
            'no_hp' => $phone,
        ]);
    }

    private function createNotification(?string $phone, string $dedupeKey, string $kind = 'promo_baru'): void
    {
        Notifikasi::buat([
            'no_hp' => $phone,
            'pool_id' => 'pool_id_01',
            'jenis' => $kind,
            'judul' => 'Notifikasi Uji',
            'isi' => 'Isi notifikasi uji.',
            'referensi' => 'uji',
            'dedupe_key' => $dedupeKey,
        ]);
    }
}
