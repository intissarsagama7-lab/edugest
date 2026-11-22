<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloc 2 : pédagogie — créneaux (emploi du temps), évaluations, notes,
 * absences élèves, absences enseignants, devoirs, dépôts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creneaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->unsignedTinyInteger('jour');   // 1 = lundi ... 6 = samedi
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->string('annee_scolaire', 9)->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['enseignant_id', 'jour']);
            $table->index(['salle_id', 'jour']);
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->string('titre')->nullable();
            $table->unsignedTinyInteger('trimestre');            // 1, 2, 3
            $table->string('type', 20)->default('controle');    // controle | examen
            $table->date('date_eval')->nullable();
            $table->decimal('bareme', 5, 2)->default(20);
            $table->string('annee_scolaire', 9)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->decimal('valeur', 5, 2);
            $table->string('commentaire')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['evaluation_id', 'eleve_id']);
        });

        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('creneau_id')->nullable()->constrained('creneaux')->nullOnDelete();
            $table->date('date_abs')->index();
            $table->string('type', 10)->default('absence');  // absence | retard
            $table->boolean('justifiee')->default(false);
            $table->string('motif')->nullable();
            $table->string('annee_scolaire', 9)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('absences_enseignants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->date('date_abs');
            $table->string('motif')->nullable();
            $table->foreignId('remplacant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('devoirs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->dateTime('date_remise');
            $table->json('pieces_jointes')->nullable();
            $table->string('correction_path')->nullable();
            $table->decimal('bareme', 5, 2)->default(20);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('depots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devoir_id')->constrained('devoirs')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->json('fichiers')->nullable();
            $table->dateTime('date_depot')->nullable();
            $table->decimal('note', 5, 2)->nullable();
            $table->text('commentaire')->nullable();
            $table->dateTime('vu_parent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['devoir_id', 'eleve_id']);
        });
    }

    public function down(): void
    {
        foreach (['depots', 'devoirs', 'absences_enseignants', 'absences', 'notes', 'evaluations', 'creneaux'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
