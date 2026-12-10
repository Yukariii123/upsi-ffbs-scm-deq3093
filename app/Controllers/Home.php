<?php

namespace App\Controllers;

use App\Models\FacilityModel;

class Home extends BaseController
{
    public function index()
    {
        if (session('portal_user_id')) {
            return redirect()->to(site_url('overview'));
        }

        $facilities = model(FacilityModel::class)->findAll();
        $byCode = array_column($facilities, null, 'code');
        $featured = array_intersect_key(array_flip(['FSKIK-MKP1', 'FPM-BMSP1', 'FSKIK-BMU1']), $byCode);

        return view('public/home', [
            'page' => 'Home',
            'featured' => array_map(static fn ($code) => $byCode[$code], array_keys($featured)),
            'facilityCount' => count($facilities),
            'facultyCount' => count(array_unique(array_column($facilities, 'faculty_code'))),
            'campusCount' => count(array_unique(array_column($facilities, 'campus'))),
        ]);
    }
}
