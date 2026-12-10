<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class BookingPortalSeeder extends Seeder
{
    public function run()
    {
        $this->db->transException(true)->transStart();
        try {
            $userIds = $this->seedUsers();
            $this->seedFacilities();
            $this->seedBookings($userIds);

            if (! $this->db->transComplete()) {
                throw new RuntimeException('The booking portal seed transaction failed.');
            }
        } catch (Throwable $error) {
            $this->db->transRollback();

            throw $error;
        }
    }

    private function seedUsers(): array
    {
        $users = $this->db->table('fms_users');
        $accounts = [
            [1, 'haikal', 'user123', 'Haikal', 'FSKIK • Kejuruteraan Perisian', 'User'],
            [2, 'aikman', 'user123', 'Aikman', 'FPM • Pendidikan & Pembangunan Manusia', 'User'],
            [3, 'admin', 'admin123', 'En. Ahmad Razak Bin Othman', 'Pejabat Pentadbiran Fasiliti FSKIK', 'Administrator'],
        ];

        $ids = [];
        foreach ($accounts as [$id, $username, $password, $name, $department, $role]) {
            $existing = $users->where('username', $username)->get()->getRowArray();
            if ($existing !== null) {
                if (! $existing['is_demo']) {
                    throw new RuntimeException("Demo username is already in use: {$username}.");
                }
                $ids[$username] = (int) $existing['id'];
                continue;
            }

            $data = [
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'full_name'     => $name,
                'department'    => $department,
                'role'          => $role,
                'is_demo'       => true,
            ];
            if (! $users->where('id', $id)->countAllResults()) {
                $data['id'] = $id;
            }
            $users->insert($data);
            $ids[$username] = (int) $this->db->insertID();
        }

        return $ids;
    }

    private function seedFacilities(): void
    {
        $faculties = [
            'FSKIK' => 'Fakulti Komputeran dan Meta-Teknologi',
            'FSMT'  => 'Fakulti Sains dan Matematik',
            'FPM'   => 'Fakulti Pembangunan Manusia',
            'FPE'   => 'Fakulti Pengurusan dan Ekonomi',
            'FBK'   => 'Fakulti Bahasa dan Komunikasi',
            'FSK'   => 'Fakulti Sains Kemanusiaan',
        ];
        $ksas = 'Kampus Sultan Azlan Shah (Proton City)';
        $ksajs = 'Kampus Sultan Abdul Jalil Shah';
        $facilities = [
            ['FSKIK-MKP1', 'Makmal Kejuruteraan Perisian 1 (Blok B, KSAS)', $ksas, '40 Workstations', 'Dual-Monitor PCs, Smartboard, Gigabit LAN'],
            ['FSKIK-MMVR', 'Makmal Multimedia & Realiti Maya (Aras 2, KSAJS)', $ksajs, '35 Workstations', 'iMac Studio Nodes, VR Headsets, 4K Projector'],
            ['FSKIK-BMU1', 'Bilik Mesyuarat Utama FSKIK (Bangunan Malim Sarjana)', $ksajs, '28 Seats', 'Teleconferencing System, Dual 75" Smart TV, PA System'],
            ['FSMT-MKSD', 'Makmal Komputer & Statistik Data (Blok 1, KSAS)', $ksas, '40 Workstations', 'SPSS / MATLAB / Python Workstations, Laser Projector'],
            ['FSMT-BSSM', 'Bilik Seminar Sains & Matematik (Blok Pentadbiran FSMT)', $ksas, '50 Seats', 'Interactive Rostrum, Wireless Mic Array, Projector'],
            ['FPM-BMSP1', 'Bilik Microteaching & Simulasi Pedagogi 1 (KSAS)', $ksas, '30 Seats', 'PTZ Observation Cameras, Audio Recording Console, Smartboard'],
            ['FPE-BPE1', 'Bilik Persidangan Eksekutif FPE (Blok A, KSAS)', $ksas, '32 Seats', 'Executive Conference Table, Webex Board, LED Wall'],
            ['FBK-MBDAV', 'Makmal Bahasa Digital & Audio Visual (KSAJS)', $ksajs, '36 Booths', 'Sanako Digital Language Console, Acoustic Headsets'],
            ['FSK-BKP1', 'Bilik Kolokium Pascasiswazah FSK (KSAS)', $ksas, '45 Seats', 'Viva Defense Setup, Dual Projectors, PA System'],
        ];

        $table = $this->db->table('fms_facilities');
        foreach ($facilities as [$code, $name, $campus, $capacity, $equipment]) {
            if ($table->where('code', $code)->countAllResults()) {
                continue;
            }
            $faculty = explode('-', $code, 2)[0];
            $table->insert([
                'code'         => $code,
                'faculty_code' => $faculty,
                'faculty_name' => $faculties[$faculty],
                'name'         => "[{$faculty}] {$name}",
                'campus'       => $campus,
                'capacity'     => $capacity,
                'equipment'    => $equipment,
            ]);
        }
    }

    private function seedBookings(array $userIds): void
    {
        $bookings = [
            [4101, 'haikal', 'FSKIK-MKP1', '2026-11-12', '10:00:00', '12:00:00', 'DES3083 Software Engineering Process — Sesi Penilaian Prototaip RAD Kumpulan 5', 'Pending', '2026-11-01 09:15:00', null],
            [4102, 'haikal', 'FSKIK-BMU1', '2026-11-06', '14:00:00', '16:00:00', 'Pembentangan Kemajuan Projek Tahun Akhir (SirahAble) Bersama Penyelia', 'Approved', '2026-10-28 14:30:00', null],
            [4103, 'haikal', 'FSKIK-MMVR', '2026-11-04', '08:00:00', '10:00:00', 'Sesi Ujian Kebolehgunaan Antara Muka (UI/UX Usability Testing)', 'Rejected', '2026-10-27 11:05:00', null],
            [4104, 'haikal', 'FSMT-MKSD', '2026-11-18', '14:00:00', '18:00:00', 'Bengkel Pengujian Perisian & Pengesahan Pangkalan Data SQL', 'Pending', '2026-11-02 08:40:00', null],
            [4105, 'aikman', 'FPM-BMSP1', '2026-11-15', '08:00:00', '12:00:00', 'Simulasi Pengajaran Mikro & Persediaan Latihan Mengajar (e-RPH)', 'Pending', '2026-11-01 16:20:00', null],
            [4106, 'aikman', 'FBK-MBDAV', '2026-11-08', '10:00:00', '12:00:00', 'Rakaman Bahan Bantu Mengajar Interaktif', 'Approved', '2026-10-29 10:00:00', null],

            [4201, 'aikman', 'FPM-BMSP1', '2026-12-02', '09:15:00', '11:00:00', 'Latihan Pengajaran Mikro: Strategi Pembelajaran Aktif', 'Approved', '2026-11-25 08:45:00', '2026-11-26 10:30:00'],
            [4202, 'haikal', 'FSKIK-MKP1', '2026-12-03', '10:30:00', '12:00:00', 'Latihan Integrasi API untuk Projek Tahun Akhir', 'Pending', '2026-11-28 09:10:00', null],
            [4203, 'haikal', 'FSMT-MKSD', '2026-12-04', '13:15:00', '15:45:00', 'Bengkel Visualisasi Data dengan Python', 'Approved', '2026-11-24 15:20:00', '2026-11-26 11:00:00'],
            [4204, 'aikman', 'FBK-MBDAV', '2026-12-07', '08:30:00', '10:30:00', 'Rakaman Audio untuk Modul Sebutan Bahasa Melayu', 'Pending', '2026-11-28 10:35:00', null],
            [4205, 'aikman', 'FSKIK-MKP1', '2026-12-09', '10:00:00', '11:30:00', 'Bengkel Pembangunan Bahan Pembelajaran Digital', 'Approved', '2026-11-25 13:40:00', '2026-11-27 09:15:00'],
            [4206, 'haikal', 'FSKIK-MKP1', '2026-12-09', '11:30:00', '13:00:00', 'Ujian Automasi Antara Muka untuk Projek Berkumpulan', 'Pending', '2026-11-29 14:05:00', null],
            [4207, 'haikal', 'FSKIK-MMVR', '2026-12-10', '15:00:00', '16:30:00', 'Rakaman Demonstrasi Prototaip Realiti Maya', 'Rejected', '2026-11-26 11:50:00', '2026-11-27 16:00:00'],
            [4208, 'aikman', 'FSMT-BSSM', '2026-12-11', '09:00:00', '11:45:00', 'Seminar Pembelajaran STEM Berasaskan Projek', 'Approved', '2026-11-24 11:15:00', '2026-11-27 10:45:00'],
            [4209, 'haikal', 'FPE-BPE1', '2026-12-15', '14:00:00', '16:00:00', 'Pembentangan Projek Teknologi kepada Panel Industri', 'Approved', '2026-11-27 14:25:00', '2026-11-30 09:00:00'],
            [4210, 'aikman', 'FSK-BKP1', '2026-12-17', '10:15:00', '12:15:00', 'Perbincangan Awal Cadangan Penyelidikan Pendidikan', 'Rejected', '2026-11-27 15:45:00', '2026-11-30 09:40:00'],
            [4211, 'aikman', 'FSK-BKP1', '2026-12-21', '13:30:00', '15:00:00', 'Kolokium Penyelidikan Pendidikan dan Komuniti', 'Approved', '2026-11-26 09:35:00', '2026-11-30 11:30:00'],
            [4212, 'haikal', 'FSKIK-MMVR', '2026-12-23', '16:15:00', '17:45:00', 'Sesi Ujian Interaksi Pengguna dalam Realiti Maya', 'Pending', '2026-11-30 10:20:00', null],
            [4213, 'aikman', 'FPM-BMSP1', '2026-12-29', '08:00:00', '10:15:00', 'Simulasi Pengajaran dan Semakan Rancangan Pelajaran', 'Pending', '2026-11-30 13:15:00', null],
            [4214, 'aikman', 'FSKIK-BMU1', '2026-12-31', '10:00:00', '11:30:00', 'Mesyuarat Penyelarasan Bahan Pengajaran Semester Baharu', 'Approved', '2026-11-27 10:10:00', '2026-11-30 14:05:00'],
        ];

        $table = $this->db->table('fms_facility_bookings');
        foreach ($bookings as [$id, $username, $code, $date, $start, $end, $purpose, $status, $created, $decided]) {
            if ($table->where('id', $id)->countAllResults()) {
                continue;
            }
            $table->insert([
                'id'            => $id,
                'user_id'       => $userIds[$username],
                'facility_code' => $code,
                'booking_date'  => $date,
                'starts_at'     => $start,
                'ends_at'       => $end,
                'purpose'       => $purpose,
                'status'        => $status,
                'created_at'    => $created,
                'decided_at'    => $decided,
            ]);
        }
    }
}
