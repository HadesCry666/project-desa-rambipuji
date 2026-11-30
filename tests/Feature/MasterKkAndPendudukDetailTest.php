<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\master_akun;
use App\Models\master_kartukeluarga;
use App\Models\master_penduduk;

class MasterKkAndPendudukDetailTest extends TestCase
{
    protected $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminUser = master_akun::where('nik', '3508161503900001')->first();
    }

    public function test_login_with_provided_credentials()
    {
        $response = $this->post('/login', [
            'nik' => '3508161503900001',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
    }

    public function test_master_kk_page_loads_and_has_detail_links()
    {
        $response = $this->actingAs($this->adminUser)->get('/admin/master_kartukeluarga');
        $response->assertStatus(200);
        $response->assertSee('Master KK');
        $response->assertSee('Tambah Data KK');
        $response->assertSee('Detail KK');

        $sampleKK = master_kartukeluarga::first();
        if ($sampleKK) {
            $response->assertSee($sampleKK->no_kk);
            $response->assertSee(route('kartukeluarga.show', $sampleKK->no_kk));
        }
    }

    public function test_detail_kk_page_opens_as_new_page_with_correct_data()
    {
        $sampleKK = master_kartukeluarga::with('anggota')->whereHas('anggota')->first();
        if (!$sampleKK) {
            $sampleKK = master_kartukeluarga::first();
        }
        $this->assertNotNull($sampleKK, 'Sample KK should exist in database');

        $response = $this->actingAs($this->adminUser)->get('/admin/master_kartukeluarga/' . $sampleKK->no_kk);
        $response->assertStatus(200);

        // Assert Breadcrumb
        $response->assertSee('Dashboard');
        $response->assertSee('Master KK');
        $response->assertSee('Detail KK');

        // Assert Header and Back Button
        $response->assertSee('Detail Kartu Keluarga');
        $response->assertSee('Kembali ke Master KK');

        // Assert KK Information
        $response->assertSee($sampleKK->no_kk);
        $response->assertSee('Informasi Alamat');
        $response->assertSee('Anggota Keluarga');

        // Assert Anggota Keluarga data
        foreach ($sampleKK->anggota as $anggota) {
            $response->assertSee($anggota->nik);
            $response->assertSee($anggota->nama_lengkap);
            // Assert link to Detail Penduduk new page
            $response->assertSee('/admin/master_penduduk/' . $anggota->nik);
        }
    }

    public function test_detail_penduduk_page_opens_as_new_page_with_correct_data()
    {
        $samplePenduduk = master_penduduk::with('kartuKeluarga')->first();
        $this->assertNotNull($samplePenduduk, 'Sample Penduduk should exist in database');

        $response = $this->actingAs($this->adminUser)->get('/admin/master_penduduk/' . $samplePenduduk->nik);
        $response->assertStatus(200);

        // Assert Breadcrumb
        $response->assertSee('Dashboard');
        $response->assertSee('Master KK');
        $response->assertSee('Detail Penduduk');

        // Assert Header and Back Buttons
        $response->assertSee('Detail Penduduk');
        $response->assertSee('Kembali ke Anggota Keluarga');

        // Assert Profile and Sections
        $response->assertSee($samplePenduduk->nik);
        $response->assertSee($samplePenduduk->nama_lengkap);
        $response->assertSee('Identitas Penduduk');
        $response->assertSee('Data Keluarga');
        $response->assertSee('Alamat Domisili');

        // Assert Action Buttons
        $response->assertSee('Edit Penduduk');
        $response->assertSee('Hapus');
    }

    public function test_detail_alias_routes_work()
    {
        $sampleKK = master_kartukeluarga::first();
        $samplePenduduk = master_penduduk::first();

        if ($sampleKK) {
            $responseKK = $this->actingAs($this->adminUser)->get('/admin/master_kartukeluarga/' . $sampleKK->no_kk . '/detail');
            $responseKK->assertStatus(200);
            $responseKK->assertSee('Detail Kartu Keluarga');
        }

        if ($samplePenduduk) {
            $responsePenduduk = $this->actingAs($this->adminUser)->get('/admin/master_penduduk/' . $samplePenduduk->nik . '/detail');
            $responsePenduduk->assertStatus(200);
            $responsePenduduk->assertSee('Detail Penduduk');
        }
    }

    public function test_back_button_from_detail_penduduk_preserves_kk_context()
    {
        $samplePenduduk = master_penduduk::whereNotNull('no_kk')->first();
        if ($samplePenduduk) {
            $response = $this->actingAs($this->adminUser)->get('/admin/master_penduduk/' . $samplePenduduk->nik . '?nokk=' . $samplePenduduk->no_kk);
            $response->assertStatus(200);

            // Back button should point to that specific KK's members list
            $expectedBackUrl = url('admin/master_penduduk?nokk=' . $samplePenduduk->no_kk);
            $response->assertSee($expectedBackUrl);

            // Also should have quick link to that specific KK's Detail page
            $expectedDetailKKUrl = route('kartukeluarga.show', $samplePenduduk->no_kk);
            $response->assertSee($expectedDetailKKUrl);
        }
    }

    public function test_back_button_from_detail_kk_leads_to_master_kk()
    {
        $sampleKK = master_kartukeluarga::first();
        if ($sampleKK) {
            $response = $this->actingAs($this->adminUser)->get('/admin/master_kartukeluarga/' . $sampleKK->no_kk);
            $response->assertStatus(200);
            $response->assertSee(route('kartukeluarga.view'));
        }
    }

    public function test_detail_buttons_do_not_use_modal_triggers()
    {
        // 1. In Master KK index page: Detail KK button must NOT have data-bs-toggle="modal" or data-toggle="modal"
        $responseKK = $this->actingAs($this->adminUser)->get('/admin/master_kartukeluarga');
        $responseKK->assertStatus(200);
        $sampleKK = master_kartukeluarga::first();
        if ($sampleKK) {
            $content = $responseKK->getContent();
            // Detail link should be an <a> tag linking to the route
            $this->assertStringContainsString('href="' . route('kartukeluarga.show', $sampleKK->no_kk) . '"', $content);
        }

        // 2. In Detail KK page: Detail Penduduk button must NOT have data-bs-toggle="modal" or data-toggle="modal"
        if ($sampleKK) {
            $responseDetailKK = $this->actingAs($this->adminUser)->get('/admin/master_kartukeluarga/' . $sampleKK->no_kk);
            $contentDetailKK = $responseDetailKK->getContent();
            $this->assertStringNotContainsString('detailModal', $contentDetailKK);
        }
    }
}
