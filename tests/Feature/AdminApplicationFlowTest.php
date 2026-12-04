<?php

namespace Tests\Feature;

use App\Mail\AdminApplicationApproved;
use App\Mail\AdminApplicationRejected;
use App\Mail\AdminLoginOtpMail;
use App\Models\AdminApplication;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminApplicationFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pools', function (Blueprint $table): void {
            $table->id();
            $table->string('pool_id')->unique();
            $table->string('name');
            $table->string('registration_code')->nullable();
            $table->timestamps();
        });

        Schema::create('kolam_renang', function (Blueprint $table): void {
            $table->id();
            $table->string('pool_id')->unique();
            $table->string('nama_kolam');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('username')->nullable();
            $table->string('pool_id')->nullable();
            $table->string('role')->default('admin_pool');
            $table->boolean('must_change_password')->default(false);
            $table->boolean('first_login_otp_verified')->default(true);
            $table->string('position')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('full_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->timestamps();
            $table->unique(['pool_id', 'username']);
        });

        Schema::create('pengunjung', function (Blueprint $table): void {
            $table->id();
            $table->string('no_hp', 20)->unique();
        });

        Schema::create('admin_login_otps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('last_sent_at');
            $table->timestamps();
        });

        Schema::create('admin_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name');
            $table->string('username', 20);
            $table->string('email');
            $table->string('phone', 20);
            $table->string('position');
            $table->string('pool_id');
            $table->string('access_code', 20);
            $table->string('status')->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();
        });

        $migration = require base_path('database/migrations/2026_11_11_121113_add_password_hash_to_admin_applications_table.php');
        $migration->up();
        $positionMigration = require base_path('database/migrations/2026_11_17_000001_make_admin_application_position_nullable.php');
        $positionMigration->up();

        DB::table('pools')->insert([
            ['pool_id' => 'pool_a', 'name' => 'Kolam A', 'created_at' => now(), 'updated_at' => now()],
            ['pool_id' => 'pool_b', 'name' => 'Kolam B', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('kolam_renang')->insert([
            ['pool_id' => 'pool_a', 'nama_kolam' => 'Kolam A', 'created_at' => now(), 'updated_at' => now()],
            ['pool_id' => 'pool_b', 'nama_kolam' => 'Kolam B', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_pool_admin_can_submit_an_application_with_a_hashed_password(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $input = $this->applicationInput();
        $input['pool_id'] = 'pool_b';
        $input['status'] = AdminApplication::STATUS_APPROVED;
        $input['password_hash'] = 'attacker-supplied-hash';

        $response = $this->actingAs($poolAdmin)->withSession($this->poolSession($poolAdmin))->post(
            route('admin.pool.applications.store'),
            $input
        );

        $response->assertRedirect(route('admin.pool.applications.index'));
        $this->assertDatabaseHas('admin_applications', [
            'full_name' => 'Admin Baru',
            'email' => 'admin.baru@gmail.com',
            'pool_id' => 'pool_a',
            'status' => AdminApplication::STATUS_PENDING,
            'phone' => '6281234567890',
            'position' => 'staf_admin',
        ]);

        $application = AdminApplication::query()->where('email', 'admin.baru@gmail.com')->firstOrFail();
        $this->assertTrue(Hash::check('strong-password-123', $application->password_hash));
        $this->assertNotSame('strong-password-123', $application->password_hash);
        $this->assertArrayNotHasKey('password_hash', $application->toArray());
        $this->assertArrayNotHasKey('access_code', $application->toArray());
    }

    public function test_pool_admin_only_sees_applications_for_their_own_pool(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $this->storeApplication('Applicant A', 'applicant-a@gmail.com', 'pool_a');
        $this->storeApplication('Applicant B', 'applicant-b@gmail.com', 'strong-password-123', '628123456788');

        $this->actingAs($poolAdmin)
            ->withSession(array_merge($this->poolSession($poolAdmin), [
                'admin_nama' => 'Budi Santoso',
                'admin_username' => 'budi-santoso-01',
                'admin_pool_nama' => 'Kolam A',
            ]))
            ->get(route('admin.pool.applications.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Kolam A')
            ->assertSee('aria-label="Admin Budi Santoso"', false)
            ->assertDontSee('Admin Kolam A')
            ->assertDontSee('budi-santoso-01')
            ->assertSee('Applicant A')
            ->assertDontSee('Applicant B');
    }

    public function test_application_submitted_time_is_displayed_in_wib_for_pool_and_master_admins(): void
    {
        $this->travelTo('2026-12-02 06:00:00');

        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $master = $this->createAdmin('master@example.test', null, 'admin_master');
        $application = $this->storeApplication(
            'Applicant A',
            'applicant-a@gmail.com',
            'pool_a',
        );
        $application->update(['status' => AdminApplication::STATUS_APPROVED]);

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->get(route('admin.pool.applications.index'))
            ->assertOk()
            ->assertSee('data-submitted="02 Dec 2026, 13:00 WIB"', false);

        $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->get(route('admin.master.applications.index', [
                'status' => AdminApplication::STATUS_APPROVED,
            ]))
            ->assertOk()
            ->assertSee('02 Dec 2026, 13:00 WIB')
            ->assertSee('data-submitted="02 Dec 2026, 13:00 WIB"', false);
    }

    public function test_admin_master_can_approve_once_and_the_applicant_can_log_in(): void
    {
        Mail::fake();

        $master = $this->createAdmin('master@example.test', null, 'admin_master');
        $application = $this->storeApplication('Admin Baru', 'admin.baru@gmail.com', 'pool_a', 'strong-password-123');

        $response = $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->post(route('admin.master.applications.approve', $application));

        $response->assertRedirect();
        $this->assertDatabaseHas('admin_applications', [
            'id' => $application->id,
            'status' => AdminApplication::STATUS_APPROVED,
            'password_hash' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'admin.baru@gmail.com',
            'pool_id' => 'pool_a',
            'role' => 'admin_pool',
            'must_change_password' => false,
            'first_login_otp_verified' => false,
            'position' => 'staf_admin',
        ]);

        $newAdmin = User::query()->where('email', 'admin.baru@gmail.com')->firstOrFail();
        $this->assertTrue(Hash::check('strong-password-123', $newAdmin->password));
        $this->assertArrayNotHasKey('first_login_otp_verified', $newAdmin->toArray());

        Mail::assertSent(AdminApplicationApproved::class, fn (AdminApplicationApproved $mail): bool => $mail->plainPassword === null);

        $this->get(route('logout'))->assertRedirect('/login');

        $this->post(route('login.process'), [
            'email' => 'admin.baru@gmail.com',
            'password' => 'strong-password-123',
        ])->assertRedirect(route('login.otp'))
            ->assertSessionHas('admin_otp_user_id', $newAdmin->id);

        $this->assertGuest();
        $this->get(route('login.otp'))->assertOk();

        $otpCode = '';
        Mail::assertSent(
            AdminLoginOtpMail::class,
            function (AdminLoginOtpMail $mail) use (&$otpCode, $newAdmin): bool {
                $otpCode = $mail->code;

                return $mail->hasTo($newAdmin->email);
            }
        );
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otpCode);

        $wrongCode = str_pad((string) (((int) $otpCode + 1) % 1_000_000), 6, '0', STR_PAD_LEFT);
        $this->from(route('login.otp'))
            ->post(route('login.otp.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('login.otp'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $newAdmin->id,
            'first_login_otp_verified' => false,
        ]);

        $this->post(route('login.otp.verify'), ['code' => $otpCode])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('admin_role', 'admin_pool')
            ->assertSessionHas('admin_pool_id', 'pool_a');

        $this->assertAuthenticatedAs($newAdmin->fresh());
        $this->assertDatabaseHas('users', [
            'id' => $newAdmin->id,
            'first_login_otp_verified' => true,
        ]);
        $this->assertDatabaseMissing('admin_login_otps', ['user_id' => $newAdmin->id]);

        $this->get(route('logout'))->assertRedirect('/login');
        $this->post(route('login.process'), [
            'email' => 'admin.baru@gmail.com',
            'password' => 'strong-password-123',
        ])->assertRedirect('/dashboard');
        Mail::assertSentTimes(AdminLoginOtpMail::class, 1);

        $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->post(route('admin.master.applications.approve', $application))
            ->assertSessionHas('error', 'Pengajuan ini sudah diproses sebelumnya.');
        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_master_can_reject_without_creating_an_account_or_retaining_the_password_hash(): void
    {
        Mail::fake();

        $master = $this->createAdmin('master@example.test', null, 'admin_master');
        $application = $this->storeApplication('Admin Ditolak', 'ditolak@gmail.com', 'pool_a', 'strong-password-123');

        $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->post(route('admin.master.applications.reject', $application), [
                'rejection_reason' => 'Data identitas belum dapat diverifikasi.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_applications', [
            'id' => $application->id,
            'status' => AdminApplication::STATUS_REJECTED,
            'password_hash' => null,
            'rejection_reason' => 'Data identitas belum dapat diverifikasi.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'ditolak@gmail.com']);
        Mail::assertSent(AdminApplicationRejected::class);
    }

    public function test_admin_master_detail_does_not_render_password_or_password_hash(): void
    {
        $master = $this->createAdmin('master@example.test', null, 'admin_master');
        $application = $this->storeApplication('Admin Baru', 'admin.baru@gmail.com', 'pool_a', 'strong-password-123');

        $response = $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->get(route('admin.master.applications.index'));

        $response->assertOk()
            ->assertSee('Detail')
            ->assertSee('Kolam A')
            ->assertSee('data-refresh-csrf', false)
            ->assertSee(
                'data-approve-url="'.route('admin.master.applications.approve', $application, false).'"',
                false,
            )
            ->assertSee(
                'data-reject-url="'.route('admin.master.applications.reject', $application, false).'"',
                false,
            )
            ->assertDontSee($application->password_hash)
            ->assertDontSee('strong-password-123')
            ->assertDontSee('password_hash');
    }

    public function test_admin_pool_cannot_access_master_routes_and_master_cannot_submit_for_a_pool(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $master = $this->createAdmin('master@example.test', null, 'admin_master');

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->get(route('admin.master.applications.index'))
            ->assertForbidden();

        $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->get(route('admin.pool.applications.index'))
            ->assertForbidden();
    }

    public function test_duplicate_email_and_mismatched_password_are_rejected(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $this->createAdmin('already-used@gmail.com', 'pool_b');

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->from(route('admin.pool.applications.index'))
            ->post(route('admin.pool.applications.store'), array_merge(
                $this->applicationInput(),
                ['email' => 'already-used@gmail.com', 'password_confirmation' => 'not-the-same']
            ))
            ->assertRedirect(route('admin.pool.applications.index'))
            ->assertSessionHasErrors(['email', 'password_confirmation']);

        $this->assertDatabaseCount('admin_applications', 0);
    }

    public function test_duplicate_phone_number_is_rejected(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        DB::table('pengunjung')->insert(['no_hp' => '62811111111']);

        $input = array_merge($this->applicationInput(), ['phone' => '811111111']);

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->from(route('admin.pool.applications.index'))
            ->post(route('admin.pool.applications.store'), $input)
            ->assertRedirect(route('admin.pool.applications.index'))
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('admin_applications', 0);
    }

    public function test_gmail_addresses_are_normalized_and_non_gmail_addresses_are_rejected(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $input = array_merge($this->applicationInput(), [
            'email' => ' Budi.Santoso+baru@GMAIL.COM ',
            'phone' => '+6281234567890',
        ]);

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->post(route('admin.pool.applications.store'), $input)
            ->assertRedirect(route('admin.pool.applications.index'));

        $this->assertDatabaseHas('admin_applications', [
            'email' => 'budi.santoso+baru@gmail.com',
            'phone' => '6281234567890',
        ]);

        foreach ([
            'apabebas@yahoo.com',
            'apabebas@gmail.co',
            'apabebas@gmail',
            '@gmail.com',
            'apabebas@mail.gmail.com',
        ] as $email) {
            $this->actingAs($poolAdmin)
                ->withSession($this->poolSession($poolAdmin))
                ->from(route('admin.pool.applications.index'))
                ->post(route('admin.pool.applications.store'), array_merge(
                    $this->applicationInput(),
                    ['email' => $email]
                ))
                ->assertRedirect(route('admin.pool.applications.index'))
                ->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('admin_applications', 1);
    }

    public function test_phone_prefixes_are_removed_and_canonical_numbers_are_stored(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');

        foreach ([
            ['081234567890', '6281234567890'],
            ['6281234567891', '6281234567891'],
            ['+6281234567892', '6281234567892'],
        ] as $index => [$inputPhone, $storedPhone]) {
            $input = array_merge($this->applicationInput(), [
                'email' => 'admin.baru'.$index.'@gmail.com',
                'phone' => $inputPhone,
            ]);

            $this->actingAs($poolAdmin)
                ->withSession($this->poolSession($poolAdmin))
                ->post(route('admin.pool.applications.store'), $input)
                ->assertRedirect(route('admin.pool.applications.index'));

            $this->assertDatabaseHas('admin_applications', ['phone' => $storedPhone]);
        }
    }

    public function test_invalid_phone_lengths_and_prefixes_are_rejected(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');

        foreach (['81abc', '7123456789', '8123', '812345678901'] as $index => $phone) {
            $input = array_merge($this->applicationInput(), [
                'email' => 'invalid.phone'.$index.'@gmail.com',
                'phone' => $phone,
            ]);

            $this->actingAs($poolAdmin)
                ->withSession($this->poolSession($poolAdmin))
                ->from(route('admin.pool.applications.index'))
                ->post(route('admin.pool.applications.store'), $input)
                ->assertRedirect(route('admin.pool.applications.index'))
                ->assertSessionHasErrors('phone');
        }

        $this->assertDatabaseCount('admin_applications', 0);
    }

    public function test_application_view_reopens_registration_modal_and_displays_field_errors(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->from(route('admin.pool.applications.index'))
            ->post(route('admin.pool.applications.store'), array_merge(
                $this->applicationInput(),
                ['email' => 'admin.baru@yahoo.com']
            ))
            ->assertRedirect(route('admin.pool.applications.index'));

        $this->actingAs($poolAdmin)
            ->get(route('admin.pool.applications.index'))
            ->assertOk()
            ->assertSee('openRegistrationModal();', false)
            ->assertSee('Gunakan email @gmail.com')
            ->assertDontSee('Periksa kembali data pengajuan.')
            ->assertSee('name="position" value="staf_admin"', false)
            ->assertDontSee('<select id="position"', false)
            ->assertSee('novalidate', false)
            ->assertSee('name="phone"', false)
            ->assertSee('aria-label="Tampilkan password"', false);
    }

    public function test_missing_position_is_safe_when_approving_an_application(): void
    {
        Mail::fake();

        $master = $this->createAdmin('master@example.test', null, 'admin_master');
        $application = AdminApplication::create([
            'full_name' => 'Admin Tanpa Jabatan',
            'username' => 'applicant_null',
            'email' => 'tanpa.jabatan@gmail.com',
            'phone' => '6281234567890',
            'position' => null,
            'pool_id' => 'pool_a',
            'access_code' => 'A'.str_repeat('B', 19),
            'password_hash' => Hash::make('strong-password-123'),
            'status' => AdminApplication::STATUS_PENDING,
        ]);

        $this->actingAs($master)
            ->withSession($this->masterSession($master))
            ->post(route('admin.master.applications.approve', $application))
            ->assertRedirect();

        $this->assertSame('-', $application->fresh()->position_label);
        $this->assertDatabaseHas('users', [
            'email' => 'tanpa.jabatan@gmail.com',
            'position' => null,
        ]);
        Mail::assertSent(AdminApplicationApproved::class);
    }

    public function test_passwords_longer_than_the_bcrypt_byte_limit_are_rejected(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $longPassword = str_repeat('é', 40);
        $input = array_merge($this->applicationInput(), [
            'password' => $longPassword,
            'password_confirmation' => $longPassword,
        ]);

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->from(route('admin.pool.applications.index'))
            ->post(route('admin.pool.applications.store'), $input)
            ->assertRedirect(route('admin.pool.applications.index'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('admin_applications', 0);
    }

    public function test_non_string_email_and_password_input_is_rejected_without_a_server_error(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');
        $input = array_merge($this->applicationInput(), [
            'email' => ['admin.baru@gmail.com'],
            'password' => ['strong-password-123'],
            'password_confirmation' => 'strong-password-123',
        ]);

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->from(route('admin.pool.applications.index'))
            ->post(route('admin.pool.applications.store'), $input)
            ->assertRedirect(route('admin.pool.applications.index'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('admin_applications', 0);
    }

    public function test_application_rejects_a_position_other_than_staf_admin(): void
    {
        $poolAdmin = $this->createAdmin('admin-a@example.test', 'pool_a');

        $this->actingAs($poolAdmin)
            ->withSession($this->poolSession($poolAdmin))
            ->from(route('admin.pool.applications.index'))
            ->post(route('admin.pool.applications.store'), array_merge(
                $this->applicationInput(),
                ['position' => 'kasir_tiket']
            ))
            ->assertRedirect(route('admin.pool.applications.index'))
            ->assertSessionHasErrors('position');

        $this->assertDatabaseCount('admin_applications', 0);
    }

    public function test_pool_application_page_requires_an_admin_session(): void
    {
        $this->get(route('admin.pool.applications.index'))
            ->assertRedirect(route('login'));
    }

    private function createAdmin(string $email, ?string $poolId, string $role = 'admin_pool'): User
    {
        return User::create([
            'name' => $email,
            'full_name' => $email,
            'username' => str_replace(['@', '.'], '-', $email),
            'email' => $email,
            'password' => 'master-password-123',
            'pool_id' => $poolId,
            'role' => $role,
            'must_change_password' => false,
        ]);
    }

    private function storeApplication(
        string $name,
        string $email,
        string $poolId,
        string $password = 'strong-password-123',
        string $phone = '6281234567890'
    ): AdminApplication {
        return AdminApplication::create([
            'full_name' => $name,
            'username' => 'applicant_'.strtolower(substr(md5($email), 0, 6)),
            'email' => $email,
            'phone' => $phone,
            'position' => 'staf_admin',
            'pool_id' => $poolId,
            'access_code' => 'A'.str_repeat('B', 19),
            'password_hash' => Hash::make($password),
            'status' => AdminApplication::STATUS_PENDING,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function applicationInput(): array
    {
        return [
            'full_name' => 'Admin Baru',
            'email' => 'admin.baru@gmail.com',
            'phone' => '81234567890',
            'position' => 'staf_admin',
            'password' => 'strong-password-123',
            'password_confirmation' => 'strong-password-123',
        ];
    }

    /**
     * @return array<string, int|string|bool>
     */
    private function poolSession(User $admin): array
    {
        return [
            'admin_id' => $admin->id,
            'admin_role' => 'admin_pool',
            'admin_pool_id' => $admin->pool_id,
            'admin_must_change_password' => false,
        ];
    }

    /**
     * @return array<string, int|string|bool>
     */
    private function masterSession(User $admin): array
    {
        return [
            'admin_id' => $admin->id,
            'admin_role' => 'admin_master',
            'admin_pool_id' => '',
            'admin_must_change_password' => false,
        ];
    }
}
