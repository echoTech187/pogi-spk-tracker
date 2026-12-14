<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pogi_branches')) {
            return;
        }

        Schema::table('pogi_branches', function (Blueprint $table) {
            if (!Schema::hasColumn('pogi_branches', 'chair_name')) {
                $table->string('chair_name', 200)->nullable()->after('branch_name');
            }
            if (!Schema::hasColumn('pogi_branches', 'chair_title')) {
                $table->string('chair_title', 200)->nullable()->after('chair_name');
            }
        });

        $officialBranches = [
            [
                'branch_name' => 'POGI Cabang Kepulauan Riau',
                'chair_name' => 'dr. Dino Gagah P., Sp.OG, M.Kes, FMAS',
                'chair_title' => 'Ketua POGI Cabang Kepulauan Riau',
                'secretariat_address' => 'POGI Cabang Kepulauan Riau Graha IDI Batam - Ruko Trafalgar No.11 Taman Dutamas Batam',
                'contact_email' => 'Pogibatam@gmail.com',
                'contact_phone' => '0812-7762-261',
            ],
            [
                'branch_name' => 'POGI Cabang Aceh',
                'chair_name' => 'dr. Munizar, Sp.O.G, Subsp. Onk',
                'chair_title' => 'Ketua POGI Cabang Aceh',
                'secretariat_address' => 'Bag. Obgin, RSU dr. Zainoel Abidin Jl. T. Nyak Arief, Banda Aceh',
                'contact_email' => 'pogiaceh2017@gmail.com',
                'contact_phone' => '0812-6961-7929',
            ],
            [
                'branch_name' => 'POGI Cabang Bali',
                'chair_name' => 'dr. Made Bagus Dwi Aryana, Subsp. Obginsos',
                'chair_title' => 'Ketua POGI Cabang Bali',
                'secretariat_address' => 'POGI Cabang Bali SMF Obsgin FK UNUD RSUP Sanglah, Jl. Kesehatan No.1 Denpasar – BALI',
                'contact_email' => 'pogibali2001@yahoo.com',
                'contact_phone' => '0812-3806-252',
            ],
            [
                'branch_name' => 'POGI Cabang Bangka Belitung',
                'chair_name' => 'dr. H. Idil Fitri , Sp.OG, M.H',
                'chair_title' => 'Ketua POGI Cabang Bangka Belitung',
                'secretariat_address' => 'RSIA Muhaya, Jl. Jend. Sudirman No. 18 Kel. Taman Bunga Kec. Gerunggang Pangkal Pinang',
                'contact_email' => 'pogi.babel@gmail.com',
                'contact_phone' => '0821-8685-9087',
            ],
            [
                'branch_name' => 'POGI Cabang Banten',
                'chair_name' => 'dr. Dhika Prabu Armadhanu, Sp.O.G., Subsp.Obginsos.M.Kes.',
                'chair_title' => 'Ketua POGI Cabang Banten',
                'secretariat_address' => 'POGI Cabang Banten Perumahan Mahkota Mas, Jl. MH. Thamrin Blok P2 No.22 Cikokol Tangerang',
                'contact_email' => 'pogiserang_banten@yahoo.co.id',
                'contact_phone' => '0813-1418-2882',
            ],
            [
                'branch_name' => 'POGI Cabang Banyumas',
                'chair_name' => 'dr. Aditiyono, Sp.O.G, Subsp.Onk',
                'chair_title' => 'Ketua POGI Cabang Banyumas',
                'secretariat_address' => 'KSM/Departemen Obgin RSUD Prof Dr Margono Soekarjo Jl Dr Gumbreg No 1 Purwokerto',
                'contact_email' => 'pogibanyumas@gmail.com',
                'contact_phone' => '0857-2616-7413',
            ],
            [
                'branch_name' => 'POGI Cabang Bengkulu',
                'chair_name' => 'dr. Taufik Hidayat, Sp.OG, Subs.Onk',
                'chair_title' => 'Ketua POGI Cabang Bengkulu',
                'secretariat_address' => 'RSUD dr. M. Yunus Bengkulu Bag. Kebidanan Jl.Bhayangkara, Sidomulyo, Kec.Gading Cempaka Kota Bengkulu',
                'contact_email' => 'pogi.cabang.bengkulu@gmail.com',
                'contact_phone' => '0896-0111-1527',
            ],
            [
                'branch_name' => 'POGI Cabang Gorontalo',
                'chair_name' => 'Dr. dr. Maimun Ihsan, Sp.OG, Subsp. Obginsos, FISQua',
                'chair_title' => 'Ketua POGI Cabang Gorontalo',
                'secretariat_address' => 'Sekretariat Bersama IDI, Jl. Taman Buah Kota Gorontalo',
                'contact_email' => 'pogigorontalo@gmail.com',
                'contact_phone' => '0813-4384-7670',
            ],
            [
                'branch_name' => 'POGI Cabang Jakarta',
                'chair_name' => 'Dr. dr. J.M. Seno Adjie, Sp.O.G., Subsp. Obginsos',
                'chair_title' => 'Ketua POGI Cabang Jakarta',
                'secretariat_address' => 'POGI Cabang Jakarta Jl. Taman Kimia No. 10, Jakarta Pusat',
                'contact_email' => 'pogijaya@yahoo.co.id',
                'contact_phone' => '0811-1909-045',
            ],
            [
                'branch_name' => 'POGI Cabang Jambi',
                'chair_name' => 'dr. Meidrin Joni, Sp.O.G',
                'chair_title' => 'Ketua POGI Cabang Jambi',
                'secretariat_address' => 'Bag. Obgin RSUD Raden Mattaher Jambi Jl. Letjen Soeprapto No. 31 Telanaipura – Jambi 36122',
                'contact_email' => 'pogijambi@gmail.com',
                'contact_phone' => '085266075797',
            ],
            [
                'branch_name' => 'POGI Cabang Jawa Barat',
                'chair_name' => 'Dr.dr. Akhmad Yogi Pramatirta, Sp.OG, KFm, M.Kes, MMRS',
                'chair_title' => 'Ketua POGI Cabang Jawa Barat',
                'secretariat_address' => 'POGI Cabang Jawa Barat Jl. Cemara No.62 Rt.03 Rw.01 Kel. Pasteur Kec. Sukajadi Bandung 40161',
                'contact_email' => 'pogijabar@yahoo.co.id',
                'contact_phone' => '08122004003',
            ],
            [
                'branch_name' => 'POGI Cabang Kalimantan Barat',
                'chair_name' => 'Dr. dr. Pinda Hutajulu, Sp OG., Subsp. FER',
                'chair_title' => 'Ketua POGI Cabang Kalimantan Barat',
                'secretariat_address' => 'd/a RSIA Anugerah Bunda, Jl. A. Yani Pontianak',
                'contact_email' => 'pogi.kalbar@yahoo.com',
                'contact_phone' => '0813-4551-4819',
            ],
            [
                'branch_name' => 'POGI Cabang Kalimantan Selatan',
                'chair_name' => 'dr. Iwan Darma Putra, Sp.O.G., Subsp. F.E.R.',
                'chair_title' => 'Ketua POGI Cabang Kalimantan Selatan',
                'secretariat_address' => 'POGI Cabang Kalimantan Selatan Bag.Obgin RSUD Ulin Banjarmasin Jl. Jend A.Yani Km 2 No.43 Banjarmasin – Kalimantan Selatan',
                'contact_email' => 'pogibjm@yahoo.com',
                'contact_phone' => '081251463593',
            ],
            [
                'branch_name' => 'POGI Cabang Kalimantan Tengah',
                'chair_name' => 'dr. Mikko Uriamapas Ludjen . Sp.O.G., M.Kes',
                'chair_title' => 'Ketua POGI Cabang Kalimantan Tengah',
                'secretariat_address' => 'POGI Cabang Kalimantan Tengah Bag. Obgin RSUD dr. Doris Sylvanus Jl. Tambun Bungai No. 4,Palangkaraya, Kal -Teng',
                'contact_email' => 'pogikalteng@gmail.com',
                'contact_phone' => '0853-5001-7880',
            ],
            [
                'branch_name' => 'POGI Cabang Kalimantan Timur',
                'chair_name' => 'dr. Noviana Indarti, SpOG, Subsp. Obginsos, M.H.,C.M.C., FISQUA',
                'chair_title' => 'Ketua POGI Cabang Kalimantan Timur',
                'secretariat_address' => 'POGI Cabang Kalimantan Timur Bag. Obgin RSU. dr. Kanujoso Djatiwibowo Jl. MT Haryono No.656, Balikpapan 76126',
                'contact_email' => 'pogi_smd_bpn@yahoo.co.id',
                'contact_phone' => '0821-5379-7853',
            ],
            [
                'branch_name' => 'POGI Cabang Kalimantan Utara',
                'chair_name' => 'dr. I Gusti Ngurah Bagus Surya Udayana, SpOG Subsp.FER',
                'chair_title' => 'Ketua POGI Cabang Kalimantan Utara',
                'secretariat_address' => 'Jl. Gajah Mada RT. 2 No. 9, Kel. Karang Anyar Pantai, Kec. Tarakan Barat, Kota Tarakan, Kalimantan Utara, Kode Pos 77143',
                'contact_email' => 'pogi.kaltara@gmail.com',
                'contact_phone' => '0812-5102-5241',
            ],
            [
                'branch_name' => 'POGI Cabang Lampung',
                'chair_name' => 'dr. Dino Rinaldy, Sp.O.G., Subsp. Onk',
                'chair_title' => 'Ketua POGI Cabang Lampung',
                'secretariat_address' => 'RS dr. H. Abdul Moeloek Bagian Kebidanan Jl. Dr. Rivai No.6 bandar Lampung',
                'contact_email' => 'pogicabanglampung@gmail.com',
                'contact_phone' => '0852-7918-6665',
            ],
            [
                'branch_name' => 'POGI Cabang Makassar',
                'chair_name' => 'Prof. Dr. dr. Syahrul Rauf, Sp.OG, Subsp. Onk',
                'chair_title' => 'Ketua POGI Cabang Makassar',
                'secretariat_address' => 'Ketua POGI Cabang Makassar Bagian Obgin RSU. Dr. Wahidin Sudirohusodo Jl. P. Kemerdekaan Km 10,Tamalanrea - Makassar',
                'contact_email' => 'pogimks@yahoo.com',
                'contact_phone' => '0812 - 41070 020',
            ],
            [
                'branch_name' => 'POGI Cabang Malang',
                'chair_name' => 'dr. Yessi Rahmawati, Sp.OG-(Subsp. Obginsos), M.H.Kes.',
                'chair_title' => 'Ketua POGI Cabang Malang',
                'secretariat_address' => 'POGI Cabang Malang Bagian Obgin RSU. Dr. Saiful Anwar Jl. Jaksa Agung Suprapto No.2, MALANG',
                'contact_email' => 'pogimlg@gmail.com',
                'contact_phone' => '0811 - 3634 247',
            ],
            [
                'branch_name' => 'POGI Cabang Maluku',
                'chair_name' => 'dr. Janne Pattiasina, Sp.O.G',
                'chair_title' => 'Ketua POGI Cabang Maluku',
                'secretariat_address' => 'SMF. RSUD dr. M. Haulussy, Jl. Dr. Kayadoe Ambon 97116',
                'contact_email' => 'jayaphh1609@gmail.com',
                'contact_phone' => '0822-6818-4074',
            ],
            [
                'branch_name' => 'POGI Cabang Maluku Utara',
                'chair_name' => 'dr. Devi Gandatama, Sp.OG, Subsp. Obginsos',
                'chair_title' => 'Ketua POGI Cabang Maluku Utara',
                'secretariat_address' => 'Perumahan Dokter (Samping Gedung Paviliun Kenanga RSUD Dr. Chasan Boesorie) No. 35 Kel. Tanah Tinggi, Ternate-Maluku Utara',
                'contact_email' => '',
                'contact_phone' => '0852-56682974',
            ],
            [
                'branch_name' => 'POGI Cabang NTB',
                'chair_name' => 'dr. Gede Made Punarbawa, Sp.O.G., Subsp.Urogin Re.',
                'chair_title' => 'Ketua POGI Cabang NTB',
                'secretariat_address' => 'POGI Cabang NTB SMF Kebidanan dan Kandungan RSUP NTB, Jln. Pejanggik No.6 Mataram – NTB',
                'contact_email' => 'pogimataram@yahoo.co.id',
                'contact_phone' => '0821 46885 120',
            ],
            [
                'branch_name' => 'POGI Cabang NTT',
                'chair_name' => 'dr. Erma Rantela\'bi, Sp.O.G',
                'chair_title' => 'Ketua POGI Cabang NTT',
                'secretariat_address' => 'Bag. Obgin RSUD Prof.Dr.W.Z. Johannes Jl. Moch. Hatta 19, Kupang - NTT',
                'contact_email' => 'pogi@indo.net.id',
                'contact_phone' => '0812-8462-7001',
            ],
            [
                'branch_name' => 'POGI Cabang Papua',
                'chair_name' => 'dr. Alberthzon Kris Silo R. Sp.O.G., Subsp. Obginsos',
                'chair_title' => 'Ketua POGI Cabang Papua',
                'secretariat_address' => 'Bagian Obgin RSU UNCEW Komplek RSU Jayapura Jl. Kesehatan No. 1 Dok 2, Jayapura',
                'contact_email' => 'pogi.cabangpapua@gmail.com',
                'contact_phone' => '0822-9745-0174',
            ],
            [
                'branch_name' => 'POGI Cabang Papua Barat',
                'chair_name' => 'dr. Jan Pieter E. A, Kambu, Sp.O.G., Subsp.FER',
                'chair_title' => 'Ketua POGI Cabang Papua Barat',
                'secretariat_address' => 'POGI Cabang Papua Barat, RS Sele Be Solu jl. Sele be solu 2 Kota Sorong-Papua Barat',
                'contact_email' => 'pogipapuabarat@yahoo.com',
                'contact_phone' => '0821-9892-9698',
            ],
            [
                'branch_name' => 'POGI Cabang Riau',
                'chair_name' => 'dr. Hendry Adi Saputra, M.Ked (OG), Sp.O.G',
                'chair_title' => 'Ketua POGI Cabang Riau',
                'secretariat_address' => 'SMF. Obgin RSUD Arifin Achmad Jl. Diponegoro No.2-3,Pekanbaru – Riau',
                'contact_email' => 'pogicabriau@gmail.com',
                'contact_phone' => '0813-7439-1461',
            ],
            [
                'branch_name' => 'POGI Cabang Semarang',
                'chair_name' => 'dr. Ediwibowo Ambari, SpOG, Subsp. Onk',
                'chair_title' => 'Ketua POGI Cabang Semarang',
                'secretariat_address' => 'POGI Cabang Semarang Jl. Singosari I No.19 (Sebelah Utara), Kel. Pleburan, Kec.Semarang Selatan, Kota Semarang, 50241',
                'contact_email' => 'Pogismg2006@yahoo.com',
                'contact_phone' => '0857-2776-6355',
            ],
            [
                'branch_name' => 'POGI Cabang Sulawesi Tengah',
                'chair_name' => 'Dr. dr. Amirudin Rauf, Sp.O.G',
                'chair_title' => 'Ketua POGI Cabang Sulawesi Tengah',
                'secretariat_address' => 'Bag Obgin RS Bersalin Tinatapura Jl. Raden Saleh No.31 Palu',
                'contact_email' => 'pogi@indo.net.id',
                'contact_phone' => '0853-3334-4406',
            ],
            [
                'branch_name' => 'POGI Cabang Sulawesi Tenggara',
                'chair_name' => 'Prof. Dr. dr. Juminten, Sp.O.G, Subsp. Obginsos',
                'chair_title' => 'Ketua POGI Cabang Sulawesi Tenggara',
                'secretariat_address' => 'RSIA Permata Bunda, Jl. Syech Yusuf No. 9 Kendari 93120',
                'contact_email' => 'pogicabangkendari@gmail.com',
                'contact_phone' => '0852-41649171',
            ],
            [
                'branch_name' => 'POGI Cabang Sulawesi Utara',
                'chair_name' => 'dr. Bismarck Joel Laihad, Sp.OG, Subsp. Onk',
                'chair_title' => 'Ketua POGI Cabang Sulawesi Utara',
                'secretariat_address' => 'POGI Cabang Sulawesi Utara RSUP Prof. Dr. R.D. Kandou Jl. Raya Tanawangko no. 56 Malalayang - Manado',
                'contact_email' => 'pogimanado@yahoo.com',
                'contact_phone' => '0821-1482-7895',
            ],
            [
                'branch_name' => 'POGI Cabang Sumatera Barat',
                'chair_name' => 'Dr. dr. Bobby Indra Utama, Sp.O.G, Subsp. Urogin, Re',
                'chair_title' => 'Ketua POGI Cabang Sumatera Barat',
                'secretariat_address' => 'Balairung POGI Jl. Terandam III No. 31 Padang',
                'contact_email' => 'pogisumbar@gmail.com',
                'contact_phone' => '0812-6156-6252',
            ],
            [
                'branch_name' => 'POGI Cabang Sumatera Selatan',
                'chair_name' => 'dr. Irawan Sastradinata, Sp.O.G., Subsp. Onk, MARS, S.H',
                'chair_title' => 'Ketua POGI Cabang Sumatera Selatan',
                'secretariat_address' => 'RSUP Mohammad Hosein, Dept.Obgyn Jl. Jend.Sudriman Km 3,5 Palembang',
                'contact_email' => 'pogisumsel@gmail.com',
                'contact_phone' => '0821-2691-5454',
            ],
            [
                'branch_name' => 'POGI Cabang Sumatera Utara',
                'chair_name' => 'Dr.dr. Johny Marpaung, M.Ked(OG), Sp.OG, Subsp. KFm',
                'chair_title' => 'Ketua POGI Cabang Sumatera Utara',
                'secretariat_address' => 'Jl. Darussalam No. 110 Medan',
                'contact_email' => 'pogisu@gmail.com',
                'contact_phone' => '0823-6065-8877',
            ],
            [
                'branch_name' => 'POGI Cabang Surabaya',
                'chair_name' => 'Dr.dr. Budi Prasetyo, Sp.OG, Subsp.Obginsos',
                'chair_title' => 'Ketua POGI Cabang Surabaya',
                'secretariat_address' => 'POGI Cabang Surabaya Sekretariat POGI Cab. Surabaya Jl. Mayjen Prof.Dr.Mustopo No.117 Surabaya',
                'contact_email' => 'pogicabang_sby@yahoo.com',
                'contact_phone' => '0813-3051-0810',
            ],
            [
                'branch_name' => 'POGI Cabang Surakarta',
                'chair_name' => 'dr. Eric Edwin Yuliantara, Sp.O.G, Subsp. K.Fm',
                'chair_title' => 'Ketua POGI Cabang Surakarta',
                'secretariat_address' => 'POGI Cabang Surakarta RSU dr. Moewardi Jl. Kol Sutarto No. 132, Surakarta',
                'contact_email' => 'pogicabangsurakarta@gmail.com',
                'contact_phone' => '0813-2671-1415',
            ],
            [
                'branch_name' => 'POGI Cabang Yogyakarta',
                'chair_name' => 'Dr. dr. M. Nurhadi Rahman, Sp.OG, Subsp. Urogin Re',
                'chair_title' => 'Ketua POGI Cabang Yogyakarta',
                'secretariat_address' => 'POGI Cabang Yogyakarta Bagian Obgin FK UGM, RSU dr. Sardjito Jl. Kesehatan No.1 Sekip, Yogyakarta',
                'contact_email' => 'pogi.yogyakarta@gmail.com',
                'contact_phone' => '0812-2797-6562',
            ],
        ];

        $now = now();
        foreach ($officialBranches as $item) {
            DB::table('pogi_branches')
                ->where('branch_name', $item['branch_name'])
                ->update([
                    'chair_name' => $item['chair_name'],
                    'chair_title' => $item['chair_title'],
                    'secretariat_address' => $item['secretariat_address'] !== '' ? $item['secretariat_address'] : null,
                    'contact_email' => $item['contact_email'] !== '' ? $item['contact_email'] : null,
                    'contact_phone' => $item['contact_phone'] !== '' ? $item['contact_phone'] : null,
                    'updated_at' => $now,
                ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('pogi_branches')) {
            return;
        }

        Schema::table('pogi_branches', function (Blueprint $table) {
            $cols = [];
            foreach (['chair_name', 'chair_title'] as $c) {
                if (Schema::hasColumn('pogi_branches', $c)) {
                    $cols[] = $c;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
