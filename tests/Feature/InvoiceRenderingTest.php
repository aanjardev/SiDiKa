<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvoiceRenderingTest extends TestCase
{
    private function transaction(?string $nik): object
    {
        return (object) [
            'kode_transaksi' => 'TEST-001', 'created_at' => now(),
            'customer' => $nik === null ? null : (object) ['nama' => 'Customer', 'identitas' => $nik],
            'perusahaan_cabang' => null, 'user' => null,
            'detail_penjualan' => collect(), 'item_pembelian_draft' => collect(),
            'harga_total' => 0, 'harga_deal' => 0,
        ];
    }

    public function test_both_invoices_preserve_nik_as_text_escape_it_and_handle_missing_customers(): void
    {
        foreach (['0012345678901234', '<script>alert(1)</script>', null] as $nik) {
            foreach (['Penjualan' => 'penjualan', 'Pembelian' => 'pembelian'] as $view => $key) {
                $html = view('admin.nota'.$view, [
                    $key => $this->transaction($nik), 'title' => 'Nota TEST-001',
                ])->render();

                $this->assertStringContainsString('<strong>NIK:</strong> '.e($nik ?? '-'), $html);
                $this->assertStringNotContainsString('<script>', $html);
            }
        }
    }

    public function test_ownership_terms_only_appear_on_purchase_invoice(): void
    {
        $purchase = view('admin.notaPembelian', [
            'pembelian' => $this->transaction('0012345678901234'), 'title' => 'Nota TEST-001',
        ])->render();
        $sale = view('admin.notaPenjualan', ['penjualan' => $this->transaction('0012345678901234')])->render();
        $terms = [
            'Dengan ini PENJUAL dengan sadar mengaku Unit yang terlampir sebagai miliknya dan secara sadar telah menjual unit dengan sukarela tanpa paksaan.',
            'Dengan ini PEMILIK bertanggung jawab penuh bahwasanya Unit yang dijual merupakan MILIK PRIBADI bukan Unit curian atau tindakan kriminal lainnya.',
            'Dengan ini PEMILIK sadar secara hukum bahwasanya akan bertanggung jawab apabila ada masalah hukum dikemudian hari dengan unit terlampir.',
            'Kondisi unit dan serial number yang tertera pada nota ini adalah hasil pengecekan oleh petugas dan telah disetujui oleh Pembeli.',
            'Pembelian Unit yang sudah disepakati (DEAL) tidak dapat dibatalkan atau ditukar Kembali.',
            'Nota ini berlaku sebagai bukti transaksi jual beli.',
        ];

        foreach ($terms as $term) {
            $this->assertStringContainsString($term, $purchase);
            $this->assertStringNotContainsString($term, $sale);
        }
        $this->assertSame(6, substr_count($purchase, '<li '));
    }
}
