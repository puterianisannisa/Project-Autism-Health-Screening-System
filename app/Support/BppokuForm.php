<?php

namespace App\Support;

// BPPOKU (Pindaan 2019) Bahagian A. An array of options becomes a dropdown.
class BppokuForm
{
    // Always needed when submitting. MyKad is needed only when there is no passport.
    public const ALWAYS = [
        'negeri_daftar', 'daerah', 'jenis', 'perkahwinan', 'bil_anak', 'tel_bimbit', 'emel', 'alamat', 'bandar', 'poskod', 'negeri',
        'pendidikan', 'sektor', 'status_kerja', 'pendapatan', 'cari_kerja',
        'w_nama', 'w_warga', 'w_hubungan', 'w_pekerjaan', 'w_pendapatan', 'w_alamat', 'w_poskod', 'w_bandar', 'w_negeri', 'w_tel_bimbit', 'w_emel',
    ];

    // Needed only in some cases (the rest stay optional: KP Tentera, landlines, other income, passport, mailing address).
    public const EDUCATION = ['bidang', 'institusi'];

    public const JOB = ['pekerjaan', 'majikan', 'tel_majikan', 'alamat_majikan', 'bandar_majikan', 'poskod_majikan', 'negeri_majikan'];

    public static function labels(): array
    {
        $labels = [];
        foreach (self::sections() as $section => $fields) {
            foreach ($fields as $key => $field) {
                $labels["form.$key"] = (is_array($field) ? $field[0] : $field)." ($section)";
            }
        }

        return $labels;
    }

    public static function sections(): array
    {
        $income = ['Di bawah RM500', 'RM500 - RM999', 'RM1,000 - RM1,999', 'RM2,000 - RM2,999', 'RM3,000 - RM3,999', 'RM4,000 dan ke atas'];

        return [
            'Pendaftaran' => [
                'negeri_daftar' => 'Negeri', 'daerah' => 'Daerah',
                'jenis' => ['Jenis pendaftaran', ['Pendaftaran Baharu', 'Pendaftaran Semula', 'Perubahan Kategori & Sub Kategori OKU', 'Penggantian Kad']],
                'no_lama' => 'No. pendaftaran lama / sedia ada',
            ],
            'Maklumat Peribadi' => [
                'kp_tentera' => 'No. KP Tentera',
                'perkahwinan' => ['Status perkahwinan', ['Tidak Berkahwin', 'Berkahwin', 'Balu / Duda', 'Bercerai', 'Berpisah', 'Tiada Maklumat']],
                'bil_anak' => 'Bilangan anak', 'tel_rumah' => 'No. telefon rumah', 'tel_pejabat' => 'No. telefon pejabat',
                'tel_bimbit' => 'No. telefon bimbit', 'emel' => 'Alamat e-mel', 'alamat' => 'Alamat surat-menyurat',
                'bandar' => 'Bandar', 'poskod' => 'Poskod', 'negeri' => 'Negeri',
            ],
            'Maklumat Pendidikan' => [
                'pendidikan' => ['Tahap pendidikan', ['Tidak bersekolah', 'Pra-Sekolah', 'Sekolah Rendah', 'Sekolah Menengah', 'Kolej Vokasional/Teknik', 'Sijil', 'Diploma', 'Sarjana Muda', 'Sarjana', 'Doktor Falsafah', 'Lain-lain']],
                'bidang' => 'Bidang pengajian', 'institusi' => 'Nama institusi',
            ],
            'Maklumat Pekerjaan' => [
                'sektor' => ['Sektor pekerjaan', ['Kerajaan', 'Badan berkanun', 'Swasta', 'Pertubuhan Bukan Kerajaan', 'Bekerja sendiri', 'Tidak Berkenaan']],
                'status_kerja' => ['Status pekerjaan', ['Tidak Bekerja', 'Majikan', 'Pekerja Kerajaan', 'Pekerja Swasta', 'Bekerja Sendiri', 'Pesara']],
                'pekerjaan' => 'Pekerjaan', 'majikan' => 'Nama majikan', 'tel_majikan' => 'No. tel. majikan',
                'alamat_majikan' => 'Alamat majikan', 'bandar_majikan' => 'Bandar', 'poskod_majikan' => 'Poskod', 'negeri_majikan' => 'Negeri',
                'pendapatan' => ['Pendapatan', $income], 'pendapatan_lain' => 'Sumber pendapatan lain',
                'cari_kerja' => ['Memerlukan / sedang mencari pekerjaan?', ['Ya', 'Tidak']],
            ],
            'Maklumat Waris Terdekat' => [
                'w_mykad' => 'No. MyKad', 'w_pasport' => 'No. pasport', 'w_nama' => 'Nama penuh',
                'w_warga' => ['Warganegara', ['Malaysia', 'Lain-lain']],
                'w_hubungan' => ['Hubungan', ['Ibu', 'Bapa', 'Suami/Isteri', 'Penjaga', 'Saudara kandung', 'Lain-lain']],
                'w_pekerjaan' => 'Pekerjaan', 'w_pendapatan' => ['Pendapatan sebulan', $income],
                'w_alamat' => 'Alamat tetap', 'w_poskod' => 'Poskod', 'w_bandar' => 'Bandar', 'w_negeri' => 'Negeri',
                'w_tel_rumah' => 'No. tel. rumah', 'w_tel_pejabat' => 'No. tel. pejabat', 'w_tel_bimbit' => 'No. tel. bimbit',
                'w_emel' => 'Alamat e-mel', 'w_surat' => 'Alamat surat-menyurat', 'w_surat_poskod' => 'Poskod',
                'w_surat_bandar' => 'Bandar', 'w_surat_negeri' => 'Negeri',
            ],
        ];
    }

    public static function rules(bool $strict): array
    {
        $f = request()->input('form', []);
        $studying = in_array($f['pendidikan'] ?? '', ['Sijil', 'Diploma', 'Sarjana Muda', 'Sarjana', 'Doktor Falsafah', 'Lain-lain']);
        $working = ! in_array($f['status_kerja'] ?? '', ['Tidak Bekerja', 'Pesara']) && ($f['sektor'] ?? '') !== 'Tidak Berkenaan';
        $rules = [];

        foreach (self::sections() as $fields) {
            foreach ($fields as $key => $field) {
                $need = match (true) {
                    ! $strict => false,
                    in_array($key, self::ALWAYS) => true,
                    $key === 'no_lama' => ($f['jenis'] ?? '') !== 'Pendaftaran Baharu',
                    in_array($key, self::EDUCATION) => $studying,
                    in_array($key, self::JOB) => $working,
                    default => false,
                };
                $rules["form.$key"] = [$need ? 'required' : 'nullable', 'string', 'max:255'];
                if ($strict && $key === 'w_mykad') {
                    $rules["form.$key"] = ['required_without:form.w_pasport', 'nullable', 'string'];
                }
                if (str_ends_with($key, 'poskod')) {
                    $rules["form.$key"][] = 'digits:5';
                }
                if ($key === 'w_mykad') {
                    $rules["form.$key"][] = 'digits:12';
                }
                if (is_array($field)) {
                    $rules["form.$key"][] = \Illuminate\Validation\Rule::in($field[1]);
                }
            }
        }

        return $rules;
    }
}
