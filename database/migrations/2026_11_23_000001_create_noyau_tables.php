<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloc 1 : noyau — enseignants, classes, matières, salles, élèves,
 * parent_eleve, inscriptions, affectations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enseignants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('specialite')->nullable();
            $table->unsignedSmallInteger('heures_max')->default(24); // heures / semaine
            $table->date('date_embauche')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->string('niveau', 20);           // 1ere ... 6eme
            $table->string('section', 10);          // A, B, C...
            $table->unsignedSmallInteger('capacite')->default(30);
            $table->string('annee_scolaire', 9)->index();
            $table->foreignId('titulaire_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['ecole_id', 'niveau', 'section', 'annee_scolaire']);
        });

        Schema::create('matieres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->string('nom');
            $table->decimal('coefficient', 4, 2)->default(1);
            $table->string('niveau', 20);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('salles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->string('nom');
            $table->unsignedSmallInteger('capacite')->default(30);
            $table->boolean('disponible')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('matricule')->nullable();
            $table->string('nom');
            $table->string('prenom');
            $table->date('date_naissance')->nullable();
            $table->char('sexe', 1)->nullable();     // M / F
            $table->string('ville_origine')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('antecedents_medicaux')->nullable();
            $table->string('annee_entree', 9)->nullable();
            // actif | abandon | transfere | diplome
            $table->string('statut', 15)->default('actif')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('parent_eleve', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->string('lien', 20)->default('parent'); // pere, mere, tuteur
            $table->timestamps();
            $table->unique(['parent_id', 'eleve_id']);
        });

        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('annee_scolaire', 9)->index();
            $table->string('type', 15)->default('nouvelle');     // nouvelle | reinscription
            $table->string('statut', 15)->default('en_attente'); // en_attente | validee | abandon | transfert
            $table->date('date_inscription')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['eleve_id', 'annee_scolaire']);
        });

        Schema::create('affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->string('annee_scolaire', 9)->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['classe_id', 'matiere_id', 'annee_scolaire']);
        });
    }

    public function down(): void
    {
        foreach (['affectations', 'inscriptions', 'parent_eleve', 'eleves', 'salles', 'matieres', 'classes', 'enseignants'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
