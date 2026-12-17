<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminPetugasController;
use App\Http\Controllers\AdminPakanController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\FeedingStandardController;
use App\Http\Controllers\IzinPetugasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SatwaController;
use App\Http\Controllers\SatwaKematianController;
use App\Http\Controllers\PetugasController;
use Illuminate\Http\Request;

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.store');
Route::get('/register', [AuthController::class, 'showRegistrationForm'])
    ->middleware('guest')
    ->name('register');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('register.store');

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'admin' => redirect()->route('dashboard'),
        'petugas' => redirect()->route('petugas.dashboard'),
        default => abort(403),
    };
})->name('home');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [SatwaController::class, 'dashboard'])->name('dashboard');
    Route::get('/satwa', [SatwaController::class, 'index'])->name('satwa.index');
    Route::get('/admin/porsi-standar', [FeedingStandardController::class, 'index'])->name('admin.porsi-standar.index');
    Route::patch('/admin/porsi-standar/{satwa}', [FeedingStandardController::class, 'update'])->name('admin.porsi-standar.update');
    Route::post('/satwa', [SatwaController::class, 'store'])->name('satwa.store');
    Route::put('/satwa/{satwa}', [SatwaController::class, 'update'])->name('satwa.update');
    Route::delete('/satwa/{satwa}', [SatwaController::class, 'destroy'])->name('satwa.destroy');
    Route::post('/satwa/{satwa}/kematian', [SatwaKematianController::class, 'store'])->name('satwa.kematian.store');
    Route::get('/admin/dokumen/kematian/{kematian}', [SatwaKematianController::class, 'downloadDocumentation'])->name('admin.kematian.dokumentasi');
    Route::get('/admin/dokumen/izin/{izin}', [IzinPetugasController::class, 'downloadEvidence'])->name('admin.izin.dokumen');
    Route::get('/admin/izin', [IzinPetugasController::class, 'index'])->name('admin.izin.index');
    Route::patch('/admin/izin/{izin}/review', [IzinPetugasController::class, 'review'])->name('admin.izin.review');
    Route::get('/riwayat', [SatwaController::class, 'riwayat'])->name('riwayat');
    Route::get('/profil', [SatwaController::class, 'profil'])->name('profil');
    Route::get('/jadwal', [SatwaController::class, 'jadwalIndex'])->name('jadwal.index');
    Route::post('/jadwal/pratinjau', [SatwaController::class, 'previewJadwal'])->name('jadwal.preview');
    Route::post('/jadwal/acak', [SatwaController::class, 'acakJadwal'])->middleware('throttle:10,1')->name('jadwal.acak');
    Route::get('/admin/reports/pdf', [AdminReportController::class, 'exportPdf'])->name('admin.reports.pdf');
    Route::get('/dwh-analitik', [SatwaController::class, 'dwhIndex'])->name('dwh.index');
    Route::get('/admin/petugas', [AdminPetugasController::class, 'index'])->name('admin.petugas.index');
    Route::patch('/admin/petugas/{user}/status', [AdminPetugasController::class, 'updateStatus'])->name('admin.petugas.status');
    Route::delete('/admin/petugas/{user}', [AdminPetugasController::class, 'destroy'])->name('admin.petugas.destroy');
    Route::patch('/admin/petugas/{user}/phone', [AdminPetugasController::class, 'updatePhone'])->name('admin.petugas.phone');
    Route::get('/admin/pakan', [AdminPakanController::class, 'index'])->name('admin.pakan.index');
    Route::get('/admin/pakan/export/pdf', [AdminPakanController::class, 'exportPdf'])->name('admin.pakan.export.pdf');
    Route::get('/admin/pakan/export/excel', [AdminPakanController::class, 'exportExcel'])->name('admin.pakan.export.excel');
    Route::post('/admin/pakan', [AdminPakanController::class, 'store'])->name('admin.pakan.store');
    Route::patch('/admin/pakan/{pakan}', [AdminPakanController::class, 'update'])->name('admin.pakan.update');
    Route::post('/admin/pakan/{pakan}/restock', [AdminPakanController::class, 'restock'])->name('admin.pakan.restock');
    Route::post('/admin/pakan/{pakan}/keluar', [AdminPakanController::class, 'adjustStockOut'])->name('admin.pakan.keluar');
});

Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', [PetugasController::class, 'dashboard'])->name('dashboard');
    Route::get('/satwa', [PetugasController::class, 'satwaIndex'])->name('satwa');
    Route::get('/riwayat', [PetugasController::class, 'riwayat'])->name('riwayat');
    Route::get('/profil', [PetugasController::class, 'profil'])->name('profil');
    Route::post('/kandang/lookup', [PetugasController::class, 'lookupCage'])->middleware('throttle:30,1')->name('kandang.lookup');
    Route::post('/checkpoint', [PetugasController::class, 'checkpoint'])->middleware('throttle:30,1')->name('checkpoint');
    Route::post('/laporan/{id}', [PetugasController::class, 'updateLaporan'])->name('laporan');
    Route::post('/izin', [IzinPetugasController::class, 'store'])->name('izin.store');
});