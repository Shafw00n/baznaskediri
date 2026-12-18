<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_tables_have_expected_performance_indexes(): void
    {
        $expected = [
            'donasis' => [
                'idx_donasis_del_st_tgl_jml',
                'idx_donasis_del_st_jns_tgl',
                'idx_donasis_muzaki_del_st_jml',
                'idx_donasis_del_tgl_id',
                'idx_donasis_batch_status',
            ],
            'penyalurans' => [
                'idx_penyalurans_del_st_tgl_jml',
                'idx_penyalurans_del_st_kat_tgl',
                'idx_penyalurans_del_tgl_id',
                'idx_penyalurans_mst_del_st_tgl',
                'idx_penyalurans_del_prog_st',
            ],
            'mustahiks' => [
                'idx_mustahiks_del_created_id',
                'idx_mustahiks_del_kat_created',
                'idx_mustahiks_del_kat_kec_kel',
                'idx_mustahiks_del_status_nama',
            ],
            'muzakis' => [
                'idx_muzakis_del_created_id',
                'idx_muzakis_del_jenis_created',
                'idx_muzakis_del_active_nama',
                'idx_muzakis_del_active_tlahir',
                'idx_muzakis_del_lembaga',
            ],
            'permohonans' => [
                'idx_permohonans_status_created',
                'idx_permohonans_created_id',
                'idx_permohonans_mst_created',
                'idx_permohonans_nik_created',
                'idx_permohonans_nama',
            ],
            'registrations' => [
                'idx_registrations_st_tipe_crt',
                'idx_registrations_created_at',
            ],
            'audit_logs' => [
                'idx_audit_logs_created_at',
                'idx_audit_logs_action_created',
                'idx_audit_logs_user_created',
            ],
            'users' => [
                'idx_users_del_role_active',
                'idx_users_del_amil_created',
            ],
            'donasi_batches' => [
                'idx_batches_del_upl_created',
                'idx_batches_del_st_created',
            ],
            'programs' => [
                'idx_programs_status_nama',
            ],
            'notifications' => [
                'idx_notif_notif_read_crt',
            ],
            'jobs' => [
                'idx_jobs_queue_res_avail',
            ],
        ];

        foreach ($expected as $table => $indexNames) {
            $actual = array_column(Schema::getIndexes($table), 'name');
            foreach ($indexNames as $indexName) {
                $this->assertContains($indexName, $actual, "Missing expected index {$indexName} on table {$table}");
            }
        }
    }
}
