<?php

namespace Database\Seeders\KolkataDemo;

class KolkataMunicipalitiesData
{
    /**
     * 50 Urban Local Body (ULB) entries for the Kolkata Metropolitan Area (KMA).
     * 42 entries are officially verified KMA local bodies (KMDA / WBUD&MA).
     * 8 entries are explicitly labeled synthetic_demo placeholders to reach the 50-ULB demo target
     * without fabricating official municipality names.
     */
    public static function entries(): array
    {
        $ref = 'KMDA / WB Dept. of Urban Development & Municipal Affairs (KMA ULB Directory)';
        $verified = [
            // Municipal Corporations (4)
            ['KMC', 'Kolkata Municipal Corporation', 'Kolkata', 'Municipal Corporation', 144, 22.5726, 88.3639],
            ['HMC', 'Howrah Municipal Corporation', 'Howrah', 'Municipal Corporation', 50, 22.5958, 88.2636],
            ['BMC-N24', 'Bidhannagar Municipal Corporation', 'North 24 Parganas', 'Municipal Corporation', 41, 22.5867, 88.4172],
            ['CMC-HGL', 'Chandernagore Municipal Corporation', 'Hooghly', 'Municipal Corporation', 33, 22.8671, 88.3674],

            // Notified Area Authority (1)
            ['NDITA', 'Nabadiganta Industrial Township Authority', 'North 24 Parganas', 'Notified Area Authority', 1, 22.5735, 88.4331],

            // Howrah District Municipalities (2)
            ['BLY-HWH', 'Bally Municipality', 'Howrah', 'Municipality', 35, 22.6500, 88.3400],
            ['ULB-HWH', 'Uluberia Municipality', 'Howrah', 'Municipality', 32, 22.4686, 88.1069],

            // North 24 Parganas District Municipalities (18)
            ['BRN-N24', 'Baranagar Municipality', 'North 24 Parganas', 'Municipality', 34, 22.6433, 88.3654],
            ['KMH-N24', 'Kamarhati Municipality', 'North 24 Parganas', 'Municipality', 35, 22.6711, 88.3747],
            ['PNH-N24', 'Panihati Municipality', 'North 24 Parganas', 'Municipality', 35, 22.6942, 88.3744],
            ['KHD-N24', 'Khardah Municipality', 'North 24 Parganas', 'Municipality', 22, 22.7222, 88.3792],
            ['TTG-N24', 'Titagarh Municipality', 'North 24 Parganas', 'Municipality', 23, 22.7383, 88.3737],
            ['BKP-N24', 'Barrackpore Municipality', 'North 24 Parganas', 'Municipality', 24, 22.7642, 88.3776],
            ['NBKP-N24', 'North Barrackpore Municipality', 'North 24 Parganas', 'Municipality', 23, 22.7903, 88.3669],
            ['GRL-N24', 'Garulia Municipality', 'North 24 Parganas', 'Municipality', 21, 22.8186, 88.3711],
            ['BTP-N24', 'Bhatpara Municipality', 'North 24 Parganas', 'Municipality', 35, 22.8664, 88.4011],
            ['NHT-N24', 'Naihati Municipality', 'North 24 Parganas', 'Municipality', 31, 22.8895, 88.4220],
            ['HLS-N24', 'Halisahar Municipality', 'North 24 Parganas', 'Municipality', 23, 22.9436, 88.4197],
            ['KCP-N24', 'Kanchrapara Municipality', 'North 24 Parganas', 'Municipality', 24, 22.9442, 88.4439],
            ['DDM-N24', 'Dum Dum Municipality', 'North 24 Parganas', 'Municipality', 22, 22.6276, 88.4214],
            ['NDDM-N24', 'North Dum Dum Municipality', 'North 24 Parganas', 'Municipality', 34, 22.6606, 88.4184],
            ['SDDM-N24', 'South Dum Dum Municipality', 'North 24 Parganas', 'Municipality', 35, 22.6095, 88.4050],
            ['MDG-N24', 'Madhyamgram Municipality', 'North 24 Parganas', 'Municipality', 28, 22.6927, 88.4653],
            ['BRS-N24', 'Barasat Municipality', 'North 24 Parganas', 'Municipality', 35, 22.7228, 88.4806],
            ['NWBP-N24', 'New Barrackpore Municipality', 'North 24 Parganas', 'Municipality', 20, 22.6681, 88.4414],

            // South 24 Parganas District Municipalities (5)
            ['RJS-S24', 'Rajpur Sonarpur Municipality', 'South 24 Parganas', 'Municipality', 35, 22.4355, 88.4182],
            ['BRP-S24', 'Baruipur Municipality', 'South 24 Parganas', 'Municipality', 17, 22.3596, 88.4319],
            ['BGB-S24', 'Budge Budge Municipality', 'South 24 Parganas', 'Municipality', 20, 22.4828, 88.1818],
            ['PJL-S24', 'Pujali Municipality', 'South 24 Parganas', 'Municipality', 16, 22.4667, 88.1464],
            ['MHS-S24', 'Maheshtala Municipality', 'South 24 Parganas', 'Municipality', 35, 22.5086, 88.2482],

            // Hooghly District Municipalities (10)
            ['UTP-HGL', 'Uttarpara Kotrung Municipality', 'Hooghly', 'Municipality', 24, 22.6673, 88.3471],
            ['KNG-HGL', 'Konnagar Municipality', 'Hooghly', 'Municipality', 20, 22.7006, 88.3442],
            ['RSR-HGL', 'Rishra Municipality', 'Hooghly', 'Municipality', 23, 22.7241, 88.3497],
            ['SRP-HGL', 'Serampore Municipality', 'Hooghly', 'Municipality', 29, 22.7525, 88.3426],
            ['BDB-HGL', 'Baidyabati Municipality', 'Hooghly', 'Municipality', 23, 22.7897, 88.3264],
            ['CMP-HGL', 'Champdany Municipality', 'Hooghly', 'Municipality', 22, 22.8112, 88.3447],
            ['BHD-HGL', 'Bhadreswar Municipality', 'Hooghly', 'Municipality', 22, 22.8333, 88.3500],
            ['HGL-HGL', 'Hooghly-Chinsurah Municipality', 'Hooghly', 'Municipality', 30, 22.9012, 88.3967],
            ['BNS-HGL', 'Bansberia Municipality', 'Hooghly', 'Municipality', 22, 22.9562, 88.4017],
            ['DNK-HGL', 'Dankuni Municipality', 'Hooghly', 'Municipality', 21, 22.6716, 88.2943],

            // Nadia District KMA Municipalities (2)
            ['KLY-NDA', 'Kalyani Municipality', 'Nadia', 'Municipality', 21, 22.9751, 88.4345],
            ['GYS-NDA', 'Gayespur Municipality', 'Nadia', 'Municipality', 18, 22.9617, 88.4978],
        ];

        $rows = [];
        foreach ($verified as [$code, $name, $district, $type, $wards, $lat, $lng]) {
            $rows[] = [
                'code' => $code,
                'name' => $name,
                'region' => 'Kolkata Metropolitan Area',
                'district' => $district,
                'local_body_type' => $type,
                'verified_ward_count' => $wards,
                'center_latitude' => $lat,
                'center_longitude' => $lng,
                'official_reference' => $ref,
                'verification_status' => 'official_verified',
                'dataset_type' => 'kma_demo',
            ];
        }

        // 8 explicitly labeled synthetic demonstration placeholders to reach 50 total ULB entries
        $synthetic = [
            ['SYN-KMA-01', 'KMA Demo Zone 01 — New Town Action Area I (Synthetic)', 'North 24 Parganas', 22.5812, 88.4712],
            ['SYN-KMA-02', 'KMA Demo Zone 02 — New Town Action Area II (Synthetic)', 'North 24 Parganas', 22.5944, 88.4850],
            ['SYN-KMA-03', 'KMA Demo Zone 03 — Rajarhat Gopalpur Sector (Synthetic)', 'North 24 Parganas', 22.6210, 88.4480],
            ['SYN-KMA-04', 'KMA Demo Zone 04 — Bantala Leather Complex Sector (Synthetic)', 'South 24 Parganas', 22.5175, 88.5082],
            ['SYN-KMA-05', 'KMA Demo Zone 05 — Sankrail Industrial Corridor (Synthetic)', 'Howrah', 22.5670, 88.2150],
            ['SYN-KMA-06', 'KMA Demo Zone 06 — Kona Expressway Logistics Node (Synthetic)', 'Howrah', 22.6150, 88.2760],
            ['SYN-KMA-07', 'KMA Demo Zone 07 — Sonarpur-Bhangar Growth Zone (Synthetic)', 'South 24 Parganas', 22.4480, 88.4890],
            ['SYN-KMA-08', 'KMA Demo Zone 08 — Singur-Dankuni Urban Fringe (Synthetic)', 'Hooghly', 22.7120, 88.2610],
        ];

        foreach ($synthetic as [$code, $name, $district, $lat, $lng]) {
            $rows[] = [
                'code' => $code,
                'name' => $name,
                'region' => 'Kolkata Metropolitan Area',
                'district' => $district,
                'local_body_type' => 'Synthetic Demo Local Body',
                'verified_ward_count' => 10,
                'center_latitude' => $lat,
                'center_longitude' => $lng,
                'official_reference' => 'Synthetic Demonstration Placeholder (Not an official ULB)',
                'verification_status' => 'synthetic_demo',
                'dataset_type' => 'synthetic_placeholder',
            ];
        }

        return $rows;
    }
}
