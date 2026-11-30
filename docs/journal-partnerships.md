# Instansi mitra jurnal

Bagian **Institutional Partners** muncul di beranda jurnal yang memiliki mitra. Direktori portal juga menampilkan instansi beserta tautan ke jurnalnya. Isi daftar dengan hubungan kerja sama yang sudah disetujui untuk dipublikasikan.

Simpan file UTF-8 `journal-partnerships.json` di direktori yang ditetapkan oleh `files_dir` pada bagian `[files]` di `config.inc.php`. Gunakan slug jurnal OJS sebagai kunci.

```json
{
  "slug-jurnal": [
    {
      "name": "Nama resmi instansi",
      "url": "https://example.org/",
      "logo": "logo-mitra.png"
    }
  ]
}
```

Nama wajib diisi. Alamat HTTPS dan logo bersifat opsional. Simpan logo di folder `partnerships` di dalam `public_files_dir`. Gunakan nama file tanpa jalur dengan format PNG, JPEG, WebP, atau AVIF. Perubahan daftar terbaca pada pemuatan berikutnya, mengikuti masa cache halaman portal.
