<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EleveController extends Controller
{
    public const STATUTS = [
        'actif'     => 'Actif',
        'abandon'   => 'Abandon',
        'transfere' => 'Transféré',
        'diplome'   => 'Diplômé',
    ];

    public function index(Request $request)
    {
        $statut = $request->get('statut', 'actif');

        $eleves = Eleve::query()
            ->with(['classe', 'parents'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('nom', 'like', "%{$s}%")
                ->orWhere('prenom', 'like', "%{$s}%")
                ->orWhere('matricule', 'like', "%{$s}%")))
            ->when($request->classe_id, fn ($q, $c) => $q->where('classe_id', $c))
            ->when($statut !== 'tous', fn ($q) => $q->where('statut', $statut))
            ->orderBy('nom')->orderBy('prenom')
            ->paginate(20)
            ->withQueryString();

        return view('eleves.index', [
            'eleves'  => $eleves,
            'classes' => $this->classesCourantes($request),
            'statuts' => self::STATUTS,
            'statut'  => $statut,
        ]);
    }

    public function create(Request $request)
    {
        return view('eleves.form', $this->formData($request, new Eleve(['sexe' => 'M'])));
    }

    public function store(Request $request)
    {
        $data  = $this->validated($request);
        $ecole = $request->user()->ecole;
        $annee = $ecole->annee_scolaire_courante;

        $res = DB::transaction(function () use ($request, $data, $ecole, $annee) {
            // 1) Compte élève (optionnel)
            $userEleve = null;
            $mdpEleve  = null;
            if ($request->boolean('creer_compte_eleve')) {
                $mdpEleve  = Str::password(10, symbols: false);
                $userEleve = User::create([
                    'ecole_id' => $ecole->id,
                    'name'     => "{$data['prenom']} {$data['nom']}",
                    'email'    => $data['eleve_email'],
                    'role'     => User::ELEVE,
                    'password' => $mdpEleve,
                ]);
            }

            // 2) Élève
            $eleve = Eleve::create([
                'user_id'              => $userEleve?->id,
                'classe_id'            => $data['classe_id'] ?? null,
                'nom'                  => $data['nom'],
                'prenom'               => $data['prenom'],
                'date_naissance'       => $data['date_naissance'],
                'sexe'                 => $data['sexe'],
                'ville_origine'        => $data['ville_origine'] ?? null,
                'antecedents_medicaux' => $data['antecedents_medicaux'] ?? null,
                'annee_entree'         => $annee,
                'statut'               => 'actif',
            ]);
            $eleve->update(['matricule' => sprintf('%s-%05d', substr($annee, 0, 4), $eleve->id)]);

            if ($request->hasFile('photo')) {
                $eleve->update(['photo_path' => $request->file('photo')->store('eleves', 'public')]);
            }

            // 3) Inscription de l'année courante
            Inscription::create([
                'eleve_id'         => $eleve->id,
                'classe_id'        => $eleve->classe_id,
                'annee_scolaire'   => $annee,
                'type'             => $data['type_inscription'],
                'statut'           => 'validee',
                'date_inscription' => now(),
            ]);

            // 4) Parent : existant ou nouveau compte
            $mdpParent = null;
            if ($data['parent_mode'] === 'existant') {
                $parentId = $data['parent_id'];
            } else {
                $mdpParent = Str::password(10, symbols: false);
                $parentId  = User::create([
                    'ecole_id'  => $ecole->id,
                    'name'      => $data['parent_nom'],
                    'email'     => $data['parent_email'],
                    'telephone' => $data['parent_telephone'] ?? null,
                    'role'      => User::PARENT,
                    'password'  => $mdpParent,
                ])->id;
            }
            $eleve->parents()->attach($parentId, ['lien' => $data['lien']]);

            return compact('eleve', 'mdpEleve', 'mdpParent');
        });

        // Mots de passe temporaires affichés UNE SEULE FOIS à l'administrateur
        $msg = "Élève {$res['eleve']->nom_complet} inscrit (matricule {$res['eleve']->matricule}).";
        if ($res['mdpParent']) {
            $msg .= " Mot de passe temporaire du parent : {$res['mdpParent']}.";
        }
        if ($res['mdpEleve']) {
            $msg .= " Mot de passe temporaire de l'élève : {$res['mdpEleve']}.";
        }

        return redirect()->route('eleves.index')->with('success', $msg);
    }

    public function edit(Request $request, Eleve $eleve)
    {
        $eleve->load('parents');

        return view('eleves.form', $this->formData($request, $eleve));
    }

    public function update(Request $request, Eleve $eleve)
    {
        $data = $this->validated($request, $eleve);

        DB::transaction(function () use ($request, $data, $eleve) {
            $ancienneClasse = $eleve->classe_id;

            $eleve->update([
                'classe_id'            => $data['classe_id'] ?? null,
                'nom'                  => $data['nom'],
                'prenom'               => $data['prenom'],
                'date_naissance'       => $data['date_naissance'],
                'sexe'                 => $data['sexe'],
                'ville_origine'        => $data['ville_origine'] ?? null,
                'antecedents_medicaux' => $data['antecedents_medicaux'] ?? null,
                'statut'               => $data['statut'],
            ]);

            if ($request->hasFile('photo')) {
                if ($eleve->photo_path) {
                    Storage::disk('public')->delete($eleve->photo_path);
                }
                $eleve->update(['photo_path' => $request->file('photo')->store('eleves', 'public')]);
            }

            // Changement de classe => mise à jour de l'inscription de l'année courante
            if ($ancienneClasse != $eleve->classe_id) {
                Inscription::where('eleve_id', $eleve->id)
                    ->where('annee_scolaire', $request->user()->ecole->annee_scolaire_courante)
                    ->update(['classe_id' => $eleve->classe_id]);
            }

            // Abandon / transfert => statut de l'inscription + compte élève désactivé
            if (in_array($eleve->statut, ['abandon', 'transfere'])) {
                Inscription::where('eleve_id', $eleve->id)
                    ->where('annee_scolaire', $request->user()->ecole->annee_scolaire_courante)
                    ->update(['statut' => $eleve->statut === 'abandon' ? 'abandon' : 'transfert']);
                $eleve->user?->update(['actif' => false]);
            }

            $eleve->user?->update(['name' => $eleve->nom_complet]);
        });

        return redirect()->route('eleves.index')->with('success', 'Dossier élève mis à jour.');
    }

    /** Suppression contrôlée : on garde l'historique (notes, paiements) pour la BI */
    public function destroy(Eleve $eleve)
    {
        if ($eleve->notes()->exists() || $eleve->paiements()->exists()) {
            return back()->with('error', "Impossible de supprimer {$eleve->nom_complet} : il/elle a des notes ou des paiements. Changez plutôt son statut (abandon / transféré).");
        }

        DB::transaction(function () use ($eleve) {
            $eleve->user?->update(['actif' => false]);
            $eleve->delete(); // soft delete
        });

        return redirect()->route('eleves.index')->with('success', 'Élève supprimé.');
    }

    // ------------------------------------------------------------------

    private function classesCourantes(Request $request)
    {
        return Classe::where('annee_scolaire', $request->user()->ecole->annee_scolaire_courante)
            ->withCount(['eleves' => fn ($q) => $q->where('statut', 'actif')])
            ->orderBy('niveau')->orderBy('section')
            ->get();
    }

    private function formData(Request $request, Eleve $eleve): array
    {
        return [
            'eleve'   => $eleve,
            'classes' => $this->classesCourantes($request),
            'parents' => User::where('ecole_id', $request->user()->ecole_id)
                ->where('role', User::PARENT)->orderBy('name')->get(),
            'statuts' => self::STATUTS,
            'niveaux' => config('ecole.niveaux'),
        ];
    }

    private function validated(Request $request, ?Eleve $eleve = null): array
    {
        $ecoleId = $request->user()->ecole_id;
        $creation = $eleve === null;

        $rules = [
            'nom'                  => ['required', 'string', 'max:100'],
            'prenom'               => ['required', 'string', 'max:100'],
            'date_naissance'       => ['required', 'date', 'before:today'],
            'sexe'                 => ['required', Rule::in(['M', 'F'])],
            'ville_origine'        => ['nullable', 'string', 'max:100'],
            'antecedents_medicaux' => ['nullable', 'string', 'max:2000'],
            'photo'                => ['nullable', 'image', 'max:2048'],
            'classe_id'            => [
                'nullable',
                Rule::exists('classes', 'id')->where('ecole_id', $ecoleId),
                // Contrôle des effectifs
                function ($attr, $value, $fail) use ($eleve) {
                    if (! $value || ($eleve && $eleve->classe_id == $value)) {
                        return;
                    }
                    $classe = Classe::find($value);
                    $effectif = $classe->eleves()->where('statut', 'actif')->count();
                    if ($effectif >= $classe->capacite) {
                        $fail("La classe {$classe->niveau} {$classe->section} est complète ({$effectif}/{$classe->capacite}).");
                    }
                },
            ],
        ];

        if ($creation) {
            $rules += [
                'type_inscription' => ['required', Rule::in(['nouvelle', 'reinscription'])],
                'parent_mode'      => ['required', Rule::in(['existant', 'nouveau'])],
                'lien'             => ['required', Rule::in(['pere', 'mere', 'tuteur'])],
                'parent_id'        => ['required_if:parent_mode,existant', 'nullable',
                    Rule::exists('users', 'id')->where('ecole_id', $ecoleId)->where('role', User::PARENT)],
                'parent_nom'       => ['required_if:parent_mode,nouveau', 'nullable', 'string', 'max:150'],
                'parent_email'     => ['required_if:parent_mode,nouveau', 'nullable', 'email', 'unique:users,email'],
                'parent_telephone' => ['nullable', 'string', 'max:20'],
                'eleve_email'      => ['required_if:creer_compte_eleve,1', 'nullable', 'email', 'unique:users,email', 'different:parent_email'],
            ];
        } else {
            $rules['statut'] = ['required', Rule::in(array_keys(self::STATUTS))];
        }

        return $request->validate($rules, [
            'date_naissance.before'        => 'La date de naissance doit être dans le passé.',
            'photo.image'                  => 'La photo doit être une image (jpg, png...).',
            'photo.max'                    => 'La photo ne doit pas dépasser 2 Mo.',
            'parent_id.required_if'        => 'Choisissez un parent existant.',
            'parent_nom.required_if'       => 'Le nom du parent est obligatoire.',
            'parent_email.required_if'     => "L'e-mail du parent est obligatoire.",
            'parent_email.unique'          => 'Cet e-mail est déjà utilisé par un autre compte.',
            'eleve_email.required_if'      => "L'e-mail de l'élève est obligatoire pour créer son compte.",
            'eleve_email.unique'           => 'Cet e-mail est déjà utilisé par un autre compte.',
            'eleve_email.different'        => "L'e-mail de l'élève doit être différent de celui du parent.",
        ]);
    }
}