<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar index komposit dan pendukung query bervolume tinggi per tabel.
     * Urutan kolom mengikuti kaidah B-Tree MySQL: kesetaraan (=) di depan, rentang/urutan di belakang.
     *
     * @var array<string, list<array{name: string, columns: list<string>}>>
     */
    private array $tableIndexes = [
        'donasis' => [
            ['name' => 'idx_donasis_del_st_tgl_jml', 'columns' => ['deleted_at', 'status', 'tanggal', 'jumlah']],
            ['name' => 'idx_donasis_del_st_jns_tgl', 'columns' => ['deleted_at', 'status', 'jenis_dana', 'tanggal']],
            ['name' => 'idx_donasis_muzaki_del_st_jml', 'columns' => ['muzaki_id', 'deleted_at', 'status', 'jumlah']],
            ['name' => 'idx_donasis_del_tgl_id', 'columns' => ['deleted_at', 'tanggal', 'id']],
            ['name' => 'idx_donasis_batch_status', 'columns' => ['batch_id', 'status']],
        ],
        'penyalurans' => [
            ['name' => 'idx_penyalurans_del_st_tgl_jml', 'columns' => ['deleted_at', 'status', 'tanggal', 'jumlah']],
            ['name' => 'idx_penyalurans_del_st_kat_tgl', 'columns' => ['deleted_at', 'status', 'kategori_program', 'tanggal']],
            ['name' => 'idx_penyalurans_del_tgl_id', 'columns' => ['deleted_at', 'tanggal', 'id']],
            ['name' => 'idx_penyalurans_mst_del_st_tgl', 'columns' => ['mustahik_id', 'deleted_at', 'status', 'tanggal']],
            ['name' => 'idx_penyalurans_del_prog_st', 'columns' => ['deleted_at', 'program_id', 'status']],
        ],
        'mustahiks' => [
            ['name' => 'idx_mustahiks_del_created_id', 'columns' => ['deleted_at', 'created_at', 'id']],
            ['name' => 'idx_mustahiks_del_kat_created', 'columns' => ['deleted_at', 'kategori', 'created_at']],
            ['name' => 'idx_mustahiks_del_kat_kec_kel', 'columns' => ['deleted_at', 'kategori', 'kecamatan', 'kelurahan']],
            ['name' => 'idx_mustahiks_del_status_nama', 'columns' => ['deleted_at', 'status', 'nama']],
        ],
        'muzakis' => [
            ['name' => 'idx_muzakis_del_created_id', 'columns' => ['deleted_at', 'created_at', 'id']],
            ['name' => 'idx_muzakis_del_jenis_created', 'columns' => ['deleted_at', 'jenis', 'created_at']],
            ['name' => 'idx_muzakis_del_active_nama', 'columns' => ['deleted_at', 'is_active', 'nama']],
            ['name' => 'idx_muzakis_del_active_tlahir', 'columns' => ['deleted_at', 'is_active', 'tanggal_lahir']],
            ['name' => 'idx_muzakis_del_lembaga', 'columns' => ['deleted_at', 'lembaga_instansi']],
        ],
        'permohonans' => [
            ['name' => 'idx_permohonans_status_created', 'columns' => ['status', 'created_at']],
            ['name' => 'idx_permohonans_created_id', 'columns' => ['created_at', 'id']],
            ['name' => 'idx_permohonans_mst_created', 'columns' => ['mustahik_id', 'created_at']],
            ['name' => 'idx_permohonans_nik_created', 'columns' => ['nik_hash', 'created_at']],
            ['name' => 'idx_permohonans_nama', 'columns' => ['nama']],
        ],
        'registrations' => [
            ['name' => 'idx_registrations_st_tipe_crt', 'columns' => ['status', 'tipe', 'created_at']],
            ['name' => 'idx_registrations_created_at', 'columns' => ['created_at']],
        ],
        'audit_logs' => [
            ['name' => 'idx_audit_logs_created_at', 'columns' => ['created_at']],
            ['name' => 'idx_audit_logs_action_created', 'columns' => ['action', 'created_at']],
            ['name' => 'idx_audit_logs_user_created', 'columns' => ['user_id', 'created_at']],
        ],
        'users' => [
            ['name' => 'idx_users_del_role_active', 'columns' => ['deleted_at', 'role', 'is_active']],
            ['name' => 'idx_users_del_amil_created', 'columns' => ['deleted_at', 'amil_tipe', 'created_at']],
        ],
        'donasi_batches' => [
            ['name' => 'idx_batches_del_upl_created', 'columns' => ['deleted_at', 'uploaded_by', 'created_at']],
            ['name' => 'idx_batches_del_st_created', 'columns' => ['deleted_at', 'status', 'created_at']],
        ],
        'programs' => [
            ['name' => 'idx_programs_status_nama', 'columns' => ['status', 'nama']],
        ],
        'notifications' => [
            ['name' => 'idx_notif_notif_read_crt', 'columns' => ['notifiable_type', 'notifiable_id', 'read_at', 'created_at']],
        ],
        'jobs' => [
            ['name' => 'idx_jobs_queue_res_avail', 'columns' => ['queue', 'reserved_at', 'available_at']],
        ],
    ];

    /**
     * Index bawaan FK implisit MySQL yang otomatis dihapus InnoDB saat index komposit
     * berawal kolom FK tersebut ditambahkan; wajib dipulihkan sebelum rollback.
     *
     * @var array<string, list<array{name: string, columns: list<string>}>>
     */
    private array $rollbackFkIndexes = [
        'permohonans' => [
            ['name' => 'permohonans_mustahik_id_foreign', 'columns' => ['mustahik_id']],
        ],
        'penyalurans' => [
            ['name' => 'penyalurans_mustahik_id_foreign', 'columns' => ['mustahik_id']],
        ],
    ];

    public function up(): void
    {
        foreach ($this->tableIndexes as $tableName => $indexes) {
            $existingNames = array_column(Schema::getIndexes($tableName), 'name');

            Schema::table($tableName, function (Blueprint $table) use ($indexes, $existingNames): void {
                foreach ($indexes as $index) {
                    if (! in_array($index['name'], $existingNames, true)) {
                        $table->index($index['columns'], $index['name']);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->tableIndexes, true) as $tableName => $indexes) {
            $existingNames = array_column(Schema::getIndexes($tableName), 'name');

            if (isset($this->rollbackFkIndexes[$tableName])) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName, $existingNames): void {
                    foreach ($this->rollbackFkIndexes[$tableName] as $fkIndex) {
                        if (! in_array($fkIndex['name'], $existingNames, true)) {
                            $table->index($fkIndex['columns'], $fkIndex['name']);
                        }
                    }
                });
                $existingNames = array_column(Schema::getIndexes($tableName), 'name');
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexes, $existingNames): void {
                foreach ($indexes as $index) {
                    if (in_array($index['name'], $existingNames, true)) {
                        $table->dropIndex($index['name']);
                    }
                }
            });
        }
    }
};
