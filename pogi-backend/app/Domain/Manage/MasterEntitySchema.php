<?php

namespace App\Domain\Manage;

/**
 * Canonical column aliases and import normalization for Master Data entities.
 */
class MasterEntitySchema
{
    public static function normalizeImportRow(string $entityType, array $row): array
    {
        $find = static function (array $aliases) use ($row): ?string {
            foreach ($aliases as $alias) {
                foreach ($row as $k => $v) {
                    $cleanK = strtolower(trim(str_replace(['_', '-', '.', ' ', '/'], '', (string) $k)));
                    $cleanAlias = strtolower(trim(str_replace(['_', '-', '.', ' ', '/'], '', (string) $alias)));
                    if ($cleanK === $cleanAlias && $v !== null && $v !== '') {
                        return trim((string) $v);
                    }
                }
            }
            return null;
        };

        if ($entityType === 'doctor') {
            $name = $find(['name', 'nama', 'namalengkap', 'namadokter', 'fullname']);
            $prov = $find(['province', 'provinsi', 'wilayah', 'cabang']) ?? 'DKI Jakarta';
            $rawStatus = strtoupper((string) ($find(['status', 'statusdokter', 'statuskeanggotaan', 'statuskepatuhan']) ?? 'ACTIVE'));
            $isActive = !in_array($rawStatus, ['INACTIVE', 'NON-ACTIVE', 'NONAKTIF', '0', 'FALSE'], true);

            return [
                'name' => $name,
                'specialization_title' => $find(['specialization_title', 'gelar', 'gelarspesialis', 'spesialisasi', 'title']) ?? 'Sp.OG',
                'birth_place' => $find(['birth_place', 'tempatlahir', 'kotalahir']),
                'birth_date' => $find(['birth_date', 'tanggallahir', 'tgllahir']),
                'address' => $find(['address', 'alamat', 'alamatdomisili', 'alamatpraktik']),
                'npa_pogi' => $find(['npa_pogi', 'npa', 'noanggota', 'idpogi', 'pogiid']),
                'nik' => $find(['nik', 'noktp']),
                'str_number' => $find(['str_number', 'str', 'nostr', 'nomorstr']),
                'sip_number' => $find(['sip_number', 'sip', 'nosip', 'nomorsip']),
                'sip_expiry_date' => $find(['sip_expiry_date', 'masaberlakusip', 'sipexpiry']),
                'email' => $find(['email', 'alamatemail']),
                'phone' => $find(['phone', 'nohp', 'nowhatsapp', 'whatsapp', 'telepon']),
                'province' => $prov,
                'institution' => $find(['institution', 'rumahsakit', 'faskes', 'rs', 'hospital']),
                'is_active' => $isActive,
                'status' => $isActive ? 'ACTIVE' : 'INACTIVE',
                'plataran_sehat_username' => $find(['plataran_sehat_username', 'plataransehat', 'usernameplataran']),
            ];
        }

        if ($entityType === 'institution') {
            $name = $find(['name', 'nama', 'namars', 'namarumahsakit', 'namarumahsakitfaskes', 'namafaskes', 'faskes']);
            $prov = $find(['province', 'provinsi', 'wilayah']) ?? 'DKI Jakarta';
            $st = strtoupper((string) ($find(['status', 'statusfaskes']) ?? 'ACTIVE'));
            $isActive = !in_array($st, ['NONAKTIF', 'INACTIVE', '0', 'FALSE'], true);

            return [
                'name' => $name,
                'code' => $find(['code', 'koders', 'kode', 'kodefaskes']),
                'institution_type' => $find(['institution_type', 'type', 'tipe', 'tipefaskes', 'jenisfaskes']) ?? 'RS Jejaring',
                'hospital_class' => $find(['hospital_class', 'class', 'kelas', 'kelasrs']),
                'province' => $prov,
                'city' => $find(['city', 'kota', 'kabupaten', 'kotakabupaten']),
                'address' => $find(['address', 'alamat', 'alamatlengkap']),
                'is_active' => $isActive,
                'status' => $isActive ? 'ACTIVE' : 'INACTIVE',
            ];
        }

        if ($entityType === 'event') {
            $name = $find(['name', 'title', 'nama', 'judul', 'judulkegiatan', 'judulkegiatanilmiah', 'namaevent']);
            $credits = (float) ($find(['credits', 'credit_value', 'nilaikredit', 'nilaikreditskp', 'skp', 'nilaiskp']) ?? 2.0);
            if ($credits <= 0) {
                $credits = 2.0;
            }

            $domain = strtoupper((string) ($find(['type', 'domain', 'ranah', 'ranahskp', 'bidang']) ?? 'PEMBELAJARAN'));
            if (!in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN'], true)) {
                $domain = 'PEMBELAJARAN';
            }

            return [
                'name' => $name,
                'type' => $domain,
                'credits' => $credits,
                'category' => $find(['category', 'kategori', 'kategorikegiatan']),
                'date' => $find(['date', 'event_date', 'tanggal', 'jadwal', 'tanggalpelaksanaan']),
                'event_time' => $find(['event_time', 'jampelaksanaan', 'jam', 'waktu']),
                'registration_start_date' => $find(['registration_start_date', 'tanggalmulaipendaftaran', 'tanggalmulaidaftar', 'mulaidaftar', 'start_date']),
                'registration_end_date' => $find(['registration_end_date', 'tanggalberakhirpendaftaran', 'tanggalberakhirdaftar', 'tutupdaftar', 'end_date']),
                'organizer' => $find(['organizer', 'penyelenggara']) ?? 'PP POGI',
                'kemenkes_accreditation_number' => $find(['kemenkes_accreditation_number', 'noakreditasikemenkes', 'noakreditasi', 'akreditasi']),
                'plataran_sehat_course_id' => $find(['plataran_sehat_course_id', 'courseid', 'courseidplataransehat']),
            ];
        }

        if ($entityType === 'category') {
            $name = $find(['name', 'nama', 'namakategori', 'kategori']);
            $domain = strtoupper((string) ($find(['type', 'domain', 'ranah', 'ranahskp']) ?? 'PEMBELAJARAN'));
            if (!in_array($domain, ['PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN'], true)) {
                $domain = 'PEMBELAJARAN';
            }
            $defCredits = (float) ($find(['default_credit_value', 'credits', 'nilaikredit', 'defaultnilaiskp', 'standarnilaiskp', 'nilaiskp']) ?? 2.0);
            $rawStatus = strtoupper((string) ($find(['status', 'statuskategori']) ?? 'ACTIVE'));
            $status = in_array($rawStatus, ['INACTIVE', 'NONAKTIF', 'NON-ACTIVE', '0', 'FALSE'], true) ? 'INACTIVE' : 'ACTIVE';

            return [
                'name' => $name,
                'type' => $domain,
                'default_credit_value' => $defCredits,
                'description' => $find(['description', 'deskripsi', 'keterangan']),
                'status' => $status,
            ];
        }

        return $row;
    }

    public static function computeEventStatusLabel(bool $isActive, ?string $regStart, ?string $regEnd, ?string $eventDate, ?string $eventTime): string
    {
        if (!$isActive) {
            return 'Nonaktif';
        }
        $now = \Carbon\Carbon::now();
        $today = $now->copy()->startOfDay();
        if (!empty($regStart) && \Carbon\Carbon::parse($regStart)->startOfDay()->gt($today)) {
            return 'Belum Dibuka';
        }
        $effectiveEnd = $regEnd ?: $eventDate;
        $cutoffAt = !empty($effectiveEnd)
            ? \Carbon\Carbon::parse($effectiveEnd . ' ' . (!empty($eventTime) ? $eventTime : '00:00:00'))
            : null;
        if ($cutoffAt && $now->gte($cutoffAt)) {
            return 'Berakhir';
        }
        return 'Dibuka';
    }

    public static function hydrateInstitutionRow(object $row, int $doctorsCount): object
    {
        $lastTimestamp = $row->updated_at ?? $row->created_at ?? null;
        $formattedTime = $lastTimestamp ? \Carbon\Carbon::parse($lastTimestamp)->format('d M Y, H.i') . ' WIB' : '-';
        $isActive = isset($row->is_active) && $row->is_active !== null
            ? (bool) $row->is_active
            : (($row->status ?? null) !== 'INACTIVE' && ($row->status ?? null) !== 'Nonaktif');
        $row->doctorsCount = $doctorsCount;
        $row->type = ($row->institution_type ?? null) ?: 'RS Jejaring';
        $row->is_active = $isActive;
        $row->status = $isActive ? 'Aktif' : 'Nonaktif';
        $row->lastActivity = $formattedTime;
        return $row;
    }

    public static function hydrateEventRow(object $row, int $doneCount): object
    {
        $isActive = (bool) ($row->is_active ?? true);
        $eventTimeRaw = $row->event_time ?? null;
        $row->event_time = !empty($eventTimeRaw) ? substr((string) $eventTimeRaw, 0, 5) : '';
        $row->is_active = $isActive;
        $row->doctorsCompleted = $doneCount;
        $row->doctors = "{$doneCount} selesai";
        $row->status = self::computeEventStatusLabel(
            $isActive,
            $row->registration_start_date ?? null,
            $row->registration_end_date ?? null,
            $row->date ?? ($row->event_date ?? null),
            $eventTimeRaw
        );
        return $row;
    }

    public static function hydrateCategoryRow(object $row): object
    {
        $isActive = (bool) ($row->is_active ?? true);
        $row->type = $row->domain ?? ($row->type ?? 'Pembelajaran');
        $row->standardSkp = ($row->default_credit_value ?? 2) . ' SKP';
        $row->status = $isActive ? 'ACTIVE' : 'INACTIVE';
        return $row;
    }
}
