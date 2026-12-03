<?php

namespace App\Models;

use App\Models\Movement\CompanyAppBlueprint;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'industry_profile',
        'app_blueprint_code',
        'email',
        'phone',
        'address',
        'is_active',
        'enabled_modules',
        'departments',
        'divisions',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'enabled_modules' => 'array',
        'departments' => 'array',
        'divisions' => 'array',
    ];

    public static function availableModuleCatalog(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'Dashboard Perusahaan & SLA', 'description' => 'Control Tower, statistik pengiriman, dan pemantauan SLA.'],
            ['key' => 'deliveries', 'label' => 'Operasional Pengiriman', 'description' => 'Penugasan, pengiriman aktif, live tracking peta, SJKB & e-POD.'],
            ['key' => 'fleet_hr', 'label' => 'Armada, Driver & Readiness', 'description' => 'Manajemen kendaraan/trailer, data driver, serta kalender kesiapan.'],
            ['key' => 'master_data', 'label' => 'Master Data & Lokasi Pool', 'description' => 'Data mobil/muatan, lokasi pool, checkpoint, dan inspeksi data.'],
            ['key' => 'incident_audit', 'label' => 'Insiden, SOS & Audit Trails', 'description' => 'Laporan abnormal perjalanan driver dan jejak audit sistem.'],
            ['key' => 'settings', 'label' => 'Pengaturan & Akses Tim', 'description' => 'Konfigurasi pengguna, penempatan unit organisasi, dan profil operasi.'],
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function appBlueprint()
    {
        return $this->belongsTo(CompanyAppBlueprint::class, 'app_blueprint_code', 'code');
    }
}
