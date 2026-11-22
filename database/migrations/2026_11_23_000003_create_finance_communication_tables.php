<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bloc 3 : finance (frais, paiements, dépenses), communication
 * (messages, destinataires, annonces) et audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->string('annee_scolaire', 9)->index();
            $table->string('niveau', 20);
            $table->string('type', 20);           // inscription | scolarite | tranche
            $table->string('libelle')->nullable();
            $table->decimal('montant', 10, 3);    // DT (3 décimales = millimes)
            $table->date('echeance')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('frais_id')->nullable()->constrained('frais')->nullOnDelete();
            $table->decimal('montant', 10, 3);
            $table->date('date_paiement')->index();
            $table->string('mode', 20);           // especes | virement | cheque | mobile
            $table->string('reference')->nullable();
            $table->string('recu_path')->nullable();
            $table->string('annee_scolaire', 9)->index();
            $table->foreignId('enregistre_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('depenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->string('categorie', 30);      // salaires | fournitures | maintenance | ...
            $table->string('libelle')->nullable();
            $table->decimal('montant', 10, 3);
            $table->date('date_depense')->index();
            $table->string('annee_scolaire', 9)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete(); // fil par élève
            $table->string('objet');
            $table->text('corps');
            $table->json('pieces_jointes')->nullable();
            $table->string('categorie', 15)->default('normal');  // normal | reclamation | systeme
            $table->string('statut', 15)->default('brouillon');  // brouillon | envoye | traite
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamps();
            // pas de softDeletes : un message envoyé est immuable
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('hidden_at')->nullable(); // suppression côté destinataire
            $table->timestamps();
            $table->unique(['message_id', 'user_id']);
        });

        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->constrained('ecoles')->cascadeOnDelete();
            $table->foreignId('auteur_id')->constrained('users')->cascadeOnDelete();
            $table->string('cible_role', 20)->default('tous'); // tous | parent | enseignant | eleve
            $table->string('titre');
            $table->text('contenu');
            $table->timestamps();
            // immuable comme un message envoyé
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecole_id')->nullable()->constrained('ecoles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('table_name', 50);
            $table->unsignedBigInteger('record_id');
            $table->string('action', 15);         // created | updated | deleted | viewed
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'annonces', 'message_recipients', 'messages', 'depenses', 'paiements', 'frais'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
