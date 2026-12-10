<?php

namespace App\Models;

use CodeIgniter\Model;

class FacilityModel extends Model
{
    protected $table = 'fms_facilities';
    protected $primaryKey = 'code';
    protected $useAutoIncrement = false;
}
