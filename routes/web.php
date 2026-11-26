<?php

use App\Http\Controllers\AffectationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BiController;
use App\Http\Controllers\BulletinController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\CreneauController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EleveController;
use App\Http\Controllers\EnseignantController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\FraisController;
use App\Http\Controllers\MatiereController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\SalleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AbsenceController;

// --- Invités ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
});

Route::redirect('/', '/dashboard');

// --- Utilisateurs connectés ---
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Messagerie : tous les rôles (les droits sont contrôlés dans le controller)
    Route::resource('messages', MessageController::class);
    Route::patch('messages/{message}/traiter', [MessageController::class, 'traiter'])
        ->middleware('role:admin,directeur')->name('messages.traiter');

    // Emploi du temps : consultation pour tous
    Route::get('creneaux', [CreneauController::class, 'index'])->name('creneaux.index');

    // Administration seulement
    Route::middleware('role:admin')->group(function () {
        Route::resource('salles', SalleController::class)->except('show');
    });

    // Administration + Direction
    Route::middleware('role:admin,directeur')->group(function () {
        Route::resource('matieres', MatiereController::class)->except('show');
        Route::resource('classes', ClasseController::class)
            ->parameters(['classes' => 'classe'])
            ->except('show');
        Route::resource('enseignants', EnseignantController::class);
        Route::post('enseignants/{enseignant}/affectations', [AffectationController::class, 'store'])
            ->name('affectations.store');
        Route::delete('affectations/{affectation}', [AffectationController::class, 'destroy'])
            ->name('affectations.destroy');
        Route::resource('creneaux', CreneauController::class)
            ->parameters(['creneaux' => 'creneau'])
            ->except(['index', 'show']);
    });

    // Administration + Direction + Comptable (secrétariat)
    Route::middleware('role:admin,directeur,comptable')->group(function () {
        Route::resource('eleves', EleveController::class)
            ->parameters(['eleves' => 'eleve'])
            ->except('show');
    });

    // Évaluations et notes : Admin + Direction + Enseignant
    Route::middleware('role:admin,directeur,enseignant')->group(function () {
        Route::resource('evaluations', EvaluationController::class)->except('show');
        Route::get('evaluations/{evaluation}/notes', [EvaluationController::class, 'notes'])
            ->name('evaluations.notes');
        Route::post('evaluations/{evaluation}/notes', [EvaluationController::class, 'saveNotes'])
            ->name('evaluations.notes.save');
    });

    // Bulletins : Admin + Direction + Parent + Élève
    Route::middleware('role:admin,directeur,parent,eleve')->group(function () {
        Route::get('bulletins', [BulletinController::class, 'index'])->name('bulletins.index');
        Route::get('bulletins/{eleve}/{trimestre}', [BulletinController::class, 'show'])
            ->whereNumber('trimestre')->name('bulletins.show');
        Route::get('bulletins/{eleve}/{trimestre}/pdf', [BulletinController::class, 'pdf'])
            ->whereNumber('trimestre')->name('bulletins.pdf');
    });

    // Finance : Admin + Comptable
    Route::middleware('role:admin,comptable')->group(function () {
        Route::resource('frais', FraisController::class)
            ->parameters(['frais' => 'frais'])
            ->except('show');
        Route::resource('paiements', PaiementController::class)->except(['index', 'show']);
    });

    // Paiements : liste + reçu (Admin + Comptable + Parent)
    Route::middleware('role:admin,comptable,parent')->group(function () {
        Route::get('paiements', [PaiementController::class, 'index'])->name('paiements.index');
        Route::get('paiements/{paiement}/recu', [PaiementController::class, 'recu'])->name('paiements.recu');
    });
        // Absences
    Route::middleware('role:admin,directeur,enseignant,parent')->group(function () {
        Route::get('absences', [AbsenceController::class, 'index'])->name('absences.index');
    });
    Route::middleware('role:admin,directeur,enseignant')->group(function () {
        Route::get('absences/appel', [AbsenceController::class, 'appel'])->name('absences.appel');
        Route::post('absences/appel', [AbsenceController::class, 'saveAppel'])->name('absences.appel.save');
    });
    Route::middleware('role:admin,directeur,parent')->group(function () {
        Route::patch('absences/{absence}/justifier', [AbsenceController::class, 'justifier'])->name('absences.justifier');
    });
    Route::middleware('role:admin,directeur')->group(function () {
        Route::delete('absences/{absence}', [AbsenceController::class, 'destroy'])->name('absences.destroy');
    });

    // Business Intelligence & Aide à la décision : Admin + Direction
    Route::middleware('role:admin,directeur')->prefix('bi')->name('bi.')->group(function () {
        Route::redirect('/', '/bi/general')->name('index');
        Route::get('general', [BiController::class, 'general'])->name('general');
        Route::get('financier', [BiController::class, 'financier'])->name('financier');
        Route::get('pedagogique', [BiController::class, 'pedagogique'])->name('pedagogique');
        Route::get('absences', [BiController::class, 'absences'])->name('absences');
        Route::get('risques', [BiController::class, 'risques'])->name('risques');
        Route::post('risques/alertes', [BiController::class, 'alertes'])->name('risques.alertes');
        Route::get('strategique', [BiController::class, 'strategique'])->name('strategique');
    });
});
