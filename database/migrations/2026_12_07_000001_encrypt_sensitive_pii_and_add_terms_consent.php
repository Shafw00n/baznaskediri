<?php

use App\Support\PiiCrypto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->upgradeMustahiks();
        $this->upgradeMuzakis();
        $this->upgradePermohonans();
        $this->upgradeRegistrations();
        $this->sanitizeAuditLogs();
    }

    public function down(): void
    {
        $this->rollbackRegistrations();
        $this->rollbackPermohonans();
        $this->rollbackMuzakis();
        $this->rollbackMustahiks();
    }

    private function upgradeMustahiks(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            if (! Schema::hasColumn('mustahiks', 'nik_hash')) {
                $table->char('nik_hash', 64)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('mustahiks', 'nrm_hash')) {
                $table->char('nrm_hash', 64)->nullable()->after('nrm');
            }
            if (! Schema::hasColumn('mustahiks', 'no_hp_hash')) {
                $table->char('no_hp_hash', 64)->nullable()->after('no_hp');
            }
            if (! Schema::hasColumn('mustahiks', 'email_hash')) {
                $table->char('email_hash', 64)->nullable()->after('email');
            }
        });

        $this->dropIndexIfExists('mustahiks', 'mustahiks_nik_unique');
        $this->dropIndexIfExists('mustahiks', 'mustahiks_nrm_unique');

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->text('nik')->nullable()->change();
            $table->text('nrm')->nullable()->change();
            $table->text('no_hp')->nullable()->change();
            $table->text('kontak')->nullable()->change();
            $table->text('email')->nullable()->change();
            $table->text('alamat')->nullable()->change();
        });

        DB::table('mustahiks')
            ->select(['id', 'nik', 'nrm', 'no_hp', 'kontak', 'email', 'alamat'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $nikPlain = PiiCrypto::decryptString($row->nik);
                    $nrmPlain = PiiCrypto::decryptString($row->nrm);
                    $noHpPlain = PiiCrypto::decryptString($row->no_hp);
                    $kontakPlain = PiiCrypto::decryptString($row->kontak);
                    $emailPlain = PiiCrypto::decryptString($row->email);
                    $alamatPlain = PiiCrypto::decryptString($row->alamat);

                    DB::table('mustahiks')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::encryptString($nikPlain),
                        'nik_hash' => PiiCrypto::hashId($nikPlain),
                        'nrm' => PiiCrypto::encryptString($nrmPlain),
                        'nrm_hash' => PiiCrypto::hashId($nrmPlain),
                        'no_hp' => PiiCrypto::encryptString($noHpPlain),
                        'no_hp_hash' => PiiCrypto::hashPhone($noHpPlain),
                        'kontak' => PiiCrypto::encryptString($kontakPlain),
                        'email' => PiiCrypto::encryptString($emailPlain),
                        'email_hash' => PiiCrypto::hashEmail($emailPlain),
                        'alamat' => PiiCrypto::encryptString($alamatPlain),
                    ]);
                }
            });

        Schema::table('mustahiks', function (Blueprint $table) {
            if (! $this->hasIndex('mustahiks', 'mustahiks_nik_hash_unique')) {
                $table->unique('nik_hash', 'mustahiks_nik_hash_unique');
            }
            if (! $this->hasIndex('mustahiks', 'mustahiks_nrm_hash_unique')) {
                $table->unique('nrm_hash', 'mustahiks_nrm_hash_unique');
            }
            if (! $this->hasIndex('mustahiks', 'idx_mustahiks_no_hp_hash')) {
                $table->index('no_hp_hash', 'idx_mustahiks_no_hp_hash');
            }
            if (! $this->hasIndex('mustahiks', 'idx_mustahiks_email_hash')) {
                $table->index('email_hash', 'idx_mustahiks_email_hash');
            }
        });
    }

    private function upgradeMuzakis(): void
    {
        Schema::table('muzakis', function (Blueprint $table) {
            if (! Schema::hasColumn('muzakis', 'nik_hash')) {
                $table->char('nik_hash', 64)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('muzakis', 'npwz_hash')) {
                $table->char('npwz_hash', 64)->nullable()->after('npwz');
            }
            if (! Schema::hasColumn('muzakis', 'npwp_hash')) {
                $table->char('npwp_hash', 64)->nullable()->after('npwp');
            }
            if (! Schema::hasColumn('muzakis', 'no_registrasi_hash')) {
                $table->char('no_registrasi_hash', 64)->nullable()->after('no_registrasi');
            }
            if (! Schema::hasColumn('muzakis', 'no_hp_hash')) {
                $table->char('no_hp_hash', 64)->nullable()->after('no_hp');
            }
            if (! Schema::hasColumn('muzakis', 'email_hash')) {
                $table->char('email_hash', 64)->nullable()->after('email');
            }
        });

        $this->dropIndexIfExists('muzakis', 'muzakis_nik_unique');
        $this->dropIndexIfExists('muzakis', 'muzakis_npwz_unique');
        $this->dropIndexIfExists('muzakis', 'muzakis_npwp_unique');
        $this->dropIndexIfExists('muzakis', 'muzakis_no_registrasi_unique');

        Schema::table('muzakis', function (Blueprint $table) {
            $table->text('nik')->nullable()->change();
            $table->text('npwz')->nullable()->change();
            $table->text('npwp')->nullable()->change();
            $table->text('nip')->nullable()->change();
            $table->text('no_registrasi')->nullable()->change();
            $table->text('no_hp')->nullable()->change();
            $table->text('kontak')->nullable()->change();
            $table->text('email')->nullable()->change();
            $table->text('alamat')->nullable()->change();
            $table->text('alamat_rumah')->nullable()->change();
            $table->text('alamat_kerja')->nullable()->change();
        });

        DB::table('muzakis')
            ->select([
                'id', 'nik', 'npwz', 'npwp', 'nip', 'no_registrasi',
                'no_hp', 'kontak', 'email', 'alamat', 'alamat_rumah', 'alamat_kerja',
            ])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $nikPlain = PiiCrypto::decryptString($row->nik);
                    $npwzPlain = PiiCrypto::decryptString($row->npwz);
                    $npwpPlain = PiiCrypto::decryptString($row->npwp);
                    $nipPlain = PiiCrypto::decryptString($row->nip);
                    $noRegPlain = PiiCrypto::decryptString($row->no_registrasi);
                    $noHpPlain = PiiCrypto::decryptString($row->no_hp);
                    $kontakPlain = PiiCrypto::decryptString($row->kontak);
                    $emailPlain = PiiCrypto::decryptString($row->email);
                    $alamatPlain = PiiCrypto::decryptString($row->alamat);
                    $alamatRumahPlain = PiiCrypto::decryptString($row->alamat_rumah);
                    $alamatKerjaPlain = PiiCrypto::decryptString($row->alamat_kerja);

                    DB::table('muzakis')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::encryptString($nikPlain),
                        'nik_hash' => PiiCrypto::hashId($nikPlain),
                        'npwz' => PiiCrypto::encryptString($npwzPlain),
                        'npwz_hash' => PiiCrypto::hashId($npwzPlain),
                        'npwp' => PiiCrypto::encryptString($npwpPlain),
                        'npwp_hash' => PiiCrypto::hashId($npwpPlain),
                        'nip' => PiiCrypto::encryptString($nipPlain),
                        'no_registrasi' => PiiCrypto::encryptString($noRegPlain),
                        'no_registrasi_hash' => PiiCrypto::hashId($noRegPlain),
                        'no_hp' => PiiCrypto::encryptString($noHpPlain),
                        'no_hp_hash' => PiiCrypto::hashPhone($noHpPlain),
                        'kontak' => PiiCrypto::encryptString($kontakPlain),
                        'email' => PiiCrypto::encryptString($emailPlain),
                        'email_hash' => PiiCrypto::hashEmail($emailPlain),
                        'alamat' => PiiCrypto::encryptString($alamatPlain),
                        'alamat_rumah' => PiiCrypto::encryptString($alamatRumahPlain),
                        'alamat_kerja' => PiiCrypto::encryptString($alamatKerjaPlain),
                    ]);
                }
            });

        Schema::table('muzakis', function (Blueprint $table) {
            if (! $this->hasIndex('muzakis', 'muzakis_nik_hash_unique')) {
                $table->unique('nik_hash', 'muzakis_nik_hash_unique');
            }
            if (! $this->hasIndex('muzakis', 'muzakis_npwz_hash_unique')) {
                $table->unique('npwz_hash', 'muzakis_npwz_hash_unique');
            }
            if (! $this->hasIndex('muzakis', 'muzakis_npwp_hash_unique')) {
                $table->unique('npwp_hash', 'muzakis_npwp_hash_unique');
            }
            if (! $this->hasIndex('muzakis', 'muzakis_no_registrasi_hash_unique')) {
                $table->unique('no_registrasi_hash', 'muzakis_no_registrasi_hash_unique');
            }
            if (! $this->hasIndex('muzakis', 'idx_muzakis_no_hp_hash')) {
                $table->index('no_hp_hash', 'idx_muzakis_no_hp_hash');
            }
            if (! $this->hasIndex('muzakis', 'idx_muzakis_email_hash')) {
                $table->index('email_hash', 'idx_muzakis_email_hash');
            }
        });
    }

    private function upgradePermohonans(): void
    {
        Schema::table('permohonans', function (Blueprint $table) {
            if (! Schema::hasColumn('permohonans', 'nik_hash')) {
                $table->char('nik_hash', 64)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('permohonans', 'no_hp_hash')) {
                $table->char('no_hp_hash', 64)->nullable()->after('no_hp');
            }
            if (! Schema::hasColumn('permohonans', 'email_hash')) {
                $table->char('email_hash', 64)->nullable()->after('email');
            }
            if (! Schema::hasColumn('permohonans', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('permohonans', 'terms_version')) {
                $table->string('terms_version', 20)->nullable()->after('terms_accepted_at');
            }
        });

        $this->dropIndexIfExists('permohonans', 'idx_permohonans_nik');

        Schema::table('permohonans', function (Blueprint $table) {
            $table->text('nik')->change();
            $table->text('no_hp')->change();
            $table->text('email')->nullable()->change();
            $table->text('alamat')->change();
        });

        DB::table('permohonans')
            ->select(['id', 'nik', 'no_hp', 'email', 'alamat'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $nikPlain = PiiCrypto::decryptString($row->nik);
                    $noHpPlain = PiiCrypto::decryptString($row->no_hp);
                    $emailPlain = PiiCrypto::decryptString($row->email);
                    $alamatPlain = PiiCrypto::decryptString($row->alamat);

                    DB::table('permohonans')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::encryptString($nikPlain) ?? '',
                        'nik_hash' => PiiCrypto::hashId($nikPlain),
                        'no_hp' => PiiCrypto::encryptString($noHpPlain) ?? '',
                        'no_hp_hash' => PiiCrypto::hashPhone($noHpPlain),
                        'email' => PiiCrypto::encryptString($emailPlain),
                        'email_hash' => PiiCrypto::hashEmail($emailPlain),
                        'alamat' => PiiCrypto::encryptString($alamatPlain) ?? '',
                    ]);
                }
            });

        Schema::table('permohonans', function (Blueprint $table) {
            if (! $this->hasIndex('permohonans', 'idx_permohonans_nik_hash')) {
                $table->index('nik_hash', 'idx_permohonans_nik_hash');
            }
            if (! $this->hasIndex('permohonans', 'idx_permohonans_no_hp_hash')) {
                $table->index('no_hp_hash', 'idx_permohonans_no_hp_hash');
            }
            if (! $this->hasIndex('permohonans', 'idx_permohonans_email_hash')) {
                $table->index('email_hash', 'idx_permohonans_email_hash');
            }
        });
    }

    private function upgradeRegistrations(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('registrations', 'nik_hash')) {
                $table->char('nik_hash', 64)->nullable()->after('nik');
            }
            if (! Schema::hasColumn('registrations', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('registrations', 'terms_version')) {
                $table->string('terms_version', 20)->nullable()->after('terms_accepted_at');
            }
        });

        $this->dropIndexIfExists('registrations', 'registrations_nik_unique');

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('tipe', 30)->change();
            $table->text('nik')->nullable()->change();
            $table->longText('data')->change();
        });

        DB::table('registrations')
            ->select(['id', 'nik', 'data'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $nikPlain = PiiCrypto::decryptString($row->nik);
                    $dataPlain = PiiCrypto::decryptArray($row->data) ?? [];

                    DB::table('registrations')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::encryptString($nikPlain),
                        'nik_hash' => PiiCrypto::hashId($nikPlain),
                        'data' => PiiCrypto::encryptArray($dataPlain),
                    ]);
                }
            });

        Schema::table('registrations', function (Blueprint $table) {
            if (! $this->hasIndex('registrations', 'registrations_nik_hash_unique')) {
                $table->unique('nik_hash', 'registrations_nik_hash_unique');
            }
        });
    }

    private function sanitizeAuditLogs(): void
    {
        $piiModels = [
            'App\\Models\\Mustahik',
            'App\\Models\\Muzaki',
            'App\\Models\\Permohonan',
            'App\\Models\\Registration',
        ];

        DB::table('audit_logs')
            ->whereIn('model_type', $piiModels)
            ->whereNotNull('changes')
            ->select(['id', 'changes'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $decoded = json_decode((string) $row->changes, true);
                    if (! is_array($decoded)) {
                        continue;
                    }

                    $redacted = PiiCrypto::redactSensitive($decoded);

                    DB::table('audit_logs')
                        ->where('id', $row->id)
                        ->update(['changes' => json_encode($redacted, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }

    private function rollbackMustahiks(): void
    {
        DB::table('mustahiks')
            ->select(['id', 'nik', 'nrm', 'no_hp', 'kontak', 'email', 'alamat'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('mustahiks')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::decryptString($row->nik),
                        'nrm' => PiiCrypto::decryptString($row->nrm),
                        'no_hp' => PiiCrypto::decryptString($row->no_hp),
                        'kontak' => PiiCrypto::decryptString($row->kontak),
                        'email' => PiiCrypto::decryptString($row->email),
                        'alamat' => PiiCrypto::decryptString($row->alamat),
                    ]);
                }
            });

        $this->dropIndexIfExists('mustahiks', 'mustahiks_nik_hash_unique');
        $this->dropIndexIfExists('mustahiks', 'mustahiks_nrm_hash_unique');
        $this->dropIndexIfExists('mustahiks', 'idx_mustahiks_no_hp_hash');
        $this->dropIndexIfExists('mustahiks', 'idx_mustahiks_email_hash');

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->change();
            $table->string('nrm', 50)->nullable()->change();
            $table->string('no_hp', 20)->nullable()->change();
            $table->string('kontak', 255)->nullable()->change();
            $table->string('email', 255)->nullable()->change();

            $cols = array_values(array_filter(
                ['nik_hash', 'nrm_hash', 'no_hp_hash', 'email_hash'],
                fn (string $c) => Schema::hasColumn('mustahiks', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }

            $table->unique('nik', 'mustahiks_nik_unique');
            $table->unique('nrm', 'mustahiks_nrm_unique');
        });
    }

    private function rollbackMuzakis(): void
    {
        DB::table('muzakis')
            ->select([
                'id', 'nik', 'npwz', 'npwp', 'nip', 'no_registrasi',
                'no_hp', 'kontak', 'email', 'alamat', 'alamat_rumah', 'alamat_kerja',
            ])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('muzakis')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::decryptString($row->nik),
                        'npwz' => PiiCrypto::decryptString($row->npwz),
                        'npwp' => PiiCrypto::decryptString($row->npwp),
                        'nip' => PiiCrypto::decryptString($row->nip),
                        'no_registrasi' => PiiCrypto::decryptString($row->no_registrasi),
                        'no_hp' => PiiCrypto::decryptString($row->no_hp),
                        'kontak' => PiiCrypto::decryptString($row->kontak),
                        'email' => PiiCrypto::decryptString($row->email),
                        'alamat' => PiiCrypto::decryptString($row->alamat),
                        'alamat_rumah' => PiiCrypto::decryptString($row->alamat_rumah),
                        'alamat_kerja' => PiiCrypto::decryptString($row->alamat_kerja),
                    ]);
                }
            });

        $this->dropIndexIfExists('muzakis', 'muzakis_nik_hash_unique');
        $this->dropIndexIfExists('muzakis', 'muzakis_npwz_hash_unique');
        $this->dropIndexIfExists('muzakis', 'muzakis_npwp_hash_unique');
        $this->dropIndexIfExists('muzakis', 'muzakis_no_registrasi_hash_unique');
        $this->dropIndexIfExists('muzakis', 'idx_muzakis_no_hp_hash');
        $this->dropIndexIfExists('muzakis', 'idx_muzakis_email_hash');

        Schema::table('muzakis', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->change();
            $table->string('npwz', 50)->nullable()->change();
            $table->string('npwp', 20)->nullable()->change();
            $table->string('nip', 30)->nullable()->change();
            $table->string('no_registrasi', 50)->nullable()->change();
            $table->string('no_hp', 20)->nullable()->change();
            $table->string('kontak', 255)->nullable()->change();
            $table->string('email', 255)->nullable()->change();

            $cols = array_values(array_filter(
                ['nik_hash', 'npwz_hash', 'npwp_hash', 'no_registrasi_hash', 'no_hp_hash', 'email_hash'],
                fn (string $c) => Schema::hasColumn('muzakis', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }

            $table->unique('nik', 'muzakis_nik_unique');
            $table->unique('npwz', 'muzakis_npwz_unique');
            $table->unique('npwp', 'muzakis_npwp_unique');
            $table->unique('no_registrasi', 'muzakis_no_registrasi_unique');
        });
    }

    private function rollbackPermohonans(): void
    {
        DB::table('permohonans')
            ->select(['id', 'nik', 'no_hp', 'email', 'alamat'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('permohonans')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::decryptString($row->nik) ?? '',
                        'no_hp' => PiiCrypto::decryptString($row->no_hp) ?? '',
                        'email' => PiiCrypto::decryptString($row->email),
                        'alamat' => PiiCrypto::decryptString($row->alamat) ?? '',
                    ]);
                }
            });

        $this->dropIndexIfExists('permohonans', 'idx_permohonans_nik_hash');
        $this->dropIndexIfExists('permohonans', 'idx_permohonans_no_hp_hash');
        $this->dropIndexIfExists('permohonans', 'idx_permohonans_email_hash');

        Schema::table('permohonans', function (Blueprint $table) {
            $table->string('nik', 16)->change();
            $table->string('no_hp', 20)->change();
            $table->string('email', 255)->nullable()->change();

            $cols = array_values(array_filter(
                ['nik_hash', 'no_hp_hash', 'email_hash', 'terms_accepted_at', 'terms_version'],
                fn (string $c) => Schema::hasColumn('permohonans', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }

            $table->index('nik', 'idx_permohonans_nik');
        });
    }

    private function rollbackRegistrations(): void
    {
        DB::table('registrations')
            ->select(['id', 'nik', 'data'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $decoded = PiiCrypto::decryptArray($row->data) ?? [];
                    DB::table('registrations')->where('id', $row->id)->update([
                        'nik' => PiiCrypto::decryptString($row->nik),
                        'data' => json_encode($decoded, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            });

        $this->dropIndexIfExists('registrations', 'registrations_nik_hash_unique');

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->change();
            $table->json('data')->change();

            $cols = array_values(array_filter(
                ['nik_hash', 'terms_accepted_at', 'terms_version'],
                fn (string $c) => Schema::hasColumn('registrations', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }

            $table->unique('nik', 'registrations_nik_unique');
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! $this->hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($indexName): void {
            $table->dropIndex($indexName);
        });
    }
};
