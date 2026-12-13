<?php
/** Class Tiket: satu transaksi pemesanan. Property private = Encapsulation. */
class Tiket
{
    private string $kode;
    private string $nama;
    private string $film;
    private int $hargaFilm;
    private string $studio;
    private string $tanggal;
    private int $jumlah;

    public function __construct(string $nama, string $film, int $hargaFilm, string $studio, string $tanggal, int $jumlah, ?string $kode = null)
    {
        $this->kode      = $kode ?? 'TKT-' . strtoupper(substr(uniqid(), -5));
        $this->nama      = $nama;
        $this->film      = $film;
        $this->hargaFilm = $hargaFilm;
        $this->studio    = $studio;
        $this->tanggal   = $tanggal;
        $this->jumlah    = $jumlah;
    }

    public function getKode(): string { return $this->kode; }

    /** Sabtu & Minggu dianggap akhir pekan */
    public function isAkhirPekan(): bool
    {
        return (int) date('N', strtotime($this->tanggal)) >= 6;
    }

    /** Harga per tiket = harga film + biaya studio + biaya akhir pekan */
    public function hargaSatuan(): int
    {
        $harga = $this->hargaFilm;
        switch ($this->studio) {
            case 'Premium': $harga += 15000; break;
            case 'IMAX':    $harga += 30000; break;
        }
        if ($this->isAkhirPekan()) {
            $harga += 10000;
        }
        return $harga;
    }

    /** Diskon grup: 3-4 tiket = 10%, 5+ tiket = 15% */
    public function persenDiskon(): int
    {
        if ($this->jumlah >= 5) {
            return 15;
        } elseif ($this->jumlah >= 3) {
            return 10;
        }
        return 0;
    }

    public function total(): int
    {
        $subtotal = $this->hargaSatuan() * $this->jumlah;
        return $subtotal - (int) round($subtotal * $this->persenDiskon() / 100);
    }

    public function toArray(): array
    {
        return ['kode' => $this->kode, 'nama' => $this->nama, 'film' => $this->film, 'studio' => $this->studio,
                'tanggal' => $this->tanggal, 'jumlah' => $this->jumlah, 'satuan' => $this->hargaSatuan(),
                'diskon' => $this->persenDiskon(), 'total' => $this->total()];
    }
}

/** Class Bioskop: validasi + CRUD tiket (disimpan di session) */
class Bioskop
{
    private array $daftarFilm = ['Langit di Atas Jambi' => 40000, 'Misi Terakhir Zeta' => 45000,
                                 'Si Kancil Digital' => 35000, 'Rumah di Ujung Batanghari' => 42000];

    public function __construct() { $_SESSION['tiket'] ??= []; }

    public function getDaftarFilm(): array { return $this->daftarFilm; }

    /** Validasi input, mengembalikan array pesan error */
    public function validasi(array $in): array
    {
        $err  = [];
        $nama = trim($in['nama'] ?? '');
        if ($nama === '') {
            $err[] = 'Nama pemesan wajib diisi.';
        } elseif (!preg_match("/^[a-zA-Z\s.'-]{3,50}$/", $nama)) {
            $err[] = 'Nama hanya huruf, 3-50 karakter.';
        }
        if (!isset($this->daftarFilm[$in['film'] ?? ''])) {
            $err[] = 'Film tidak valid.';
        }
        switch ($in['studio'] ?? '') {
            case 'Regular': case 'Premium': case 'IMAX': break;
            default: $err[] = 'Tipe studio tidak valid.';
        }
        if (($in['tanggal'] ?? '') < date('Y-m-d')) {
            $err[] = 'Tanggal tayang tidak boleh sebelum hari ini.';
        }
        $jml = (int) ($in['jumlah'] ?? 0);
        if ($jml < 1 || $jml > 10) {
            $err[] = 'Jumlah tiket harus 1-10.';
        }
        return $err;
    }

    private function buat(array $in, ?string $kode = null): array
    {
        $film = $in['film'];
        return (new Tiket(trim($in['nama']), $film, $this->daftarFilm[$film], $in['studio'], $in['tanggal'], (int) $in['jumlah'], $kode))->toArray();
    }

    public function tambah(array $in): void              // CREATE
    {
        $t = $this->buat($in);
        $_SESSION['tiket'][$t['kode']] = $t;
    }

    public function semua(): array { return array_values($_SESSION['tiket']); }                // READ
    public function cari(string $kode): ?array { return $_SESSION['tiket'][$kode] ?? null; }  // READ (satu data)

    public function ubah(string $kode, array $in): void  // UPDATE
    {
        if (isset($_SESSION['tiket'][$kode])) {
            $_SESSION['tiket'][$kode] = $this->buat($in, $kode);
        }
    }

    public function hapus(string $kode): void { unset($_SESSION['tiket'][$kode]); }            // DELETE

    public function totalPendapatan(): int
    {
        $total = 0;
        foreach ($_SESSION['tiket'] as $t) {
            $total += $t['total'];
        }
        return $total;
    }
}
