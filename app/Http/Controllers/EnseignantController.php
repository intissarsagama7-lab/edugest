<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EnseignantController extends Controller
{
    public function index(Request $request)
    {
        $annee = $request->user()->ecole->annee_scolaire_courante;

        $enseignants = Enseignant::query()
            ->with('user')
            ->withCount(['affectations' => fn ($q) => $q->where('annee_scolaire', $annee)])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('specialite', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))))
            ->join('users', 'users.id', '=', 'enseignants.user_id')
            ->orderBy('users.name')
            ->select('enseignants.*')
            ->paginate(20)
            ->withQueryString();

        return view('enseignants.index', compact('enseignants', 'annee'));
    }

    /** Fiche enseignant + gestion des affectations */
    public function show(Request $request, Enseignant $enseignant)
    {
        $annee = $request->user()->ecole->annee_scolaire_courante;

        $enseignant->load(['user', 'affectations' => fn ($q) => $q
            ->where('annee_scolaire', $annee)
            ->with(['classe', 'matiere'])]);

        $classes  = Classe::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('section')->get();
        $matieres = Matiere::orderBy('niveau')->orderBy('nom')->get();
        $titulaireDe = Classe::where('titulaire_id', $enseignant->id)->where('annee_scolaire', $annee)->get();

        return view('enseignants.show', compact('enseignant', 'annee', 'classes', 'matieres', 'titulaireDe'));
    }

    public function create()
    {
        return view('enseignants.form', ['enseignant' => new Enseignant(['heures_max' => 24])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $mdp = Str::password(10, symbols: false);

        $enseignant = DB::transaction(function () use ($request, $data, $mdp) {
            $user = User::create([
                'ecole_id'  => $request->user()->ecole_id,
                'name'      => $data['name'],
                'email'     => $data['email'],
                'telephone' => $data['telephone'] ?? null,
                'role'      => User::ENSEIGNANT,
                'password'  => $mdp,
            ]);

            return Enseignant::create([
                'user_id'       => $user->id,
                'specialite'    => $data['specialite'] ?? null,
                'heures_max'    => $data['heures_max'],
                'date_embauche' => $data['date_embauche'] ?? null,
            ]);
        });

        return redirect()->route('enseignants.show', $enseignant)
            ->with('success', "Enseignant ajouté. Mot de passe temporaire : {$mdp}");
    }

    public function edit(Enseignant $enseignant)
    {
        $enseignant->load('user');

        return view('enseignants.form', compact('enseignant'));
    }

    public function update(Request $request, Enseignant $enseignant)
    {
        $data = $this->validated($request, $enseignant);

        DB::transaction(function () use ($request, $data, $enseignant) {
            $enseignant->user->update([
                'name'      => $data['name'],
                'email'     => $data['email'],
                'telephone' => $data['telephone'] ?? null,
                'actif'     => $request->boolean('actif'),
            ]);

            $enseignant->update([
                'specialite'    => $data['specialite'] ?? null,
                'heures_max'    => $data['heures_max'],
                'date_embauche' => $data['date_embauche'] ?? null,
            ]);
        });

        return redirect()->route('enseignants.show', $enseignant)->with('success', 'Enseignant modifié.');
    }

    /** Suppression contrôlée */
    public function destroy(Enseignant $enseignant)
    {
        if ($enseignant->affectations()->exists() || $enseignant->creneaux()->exists()) {
            return back()->with('error', 'Impossible de supprimer : cet enseignant a des affectations ou des cours. Retirez-les d\'abord, ou désactivez son compte.');
        }

        if (Classe::where('titulaire_id', $enseignant->id)->exists()) {
            return back()->with('error', 'Impossible de supprimer : cet enseignant est titulaire d\'une classe.');
        }

        DB::transaction(function () use ($enseignant) {
            $enseignant->user->update(['actif' => false]);
            $enseignant->delete();
        });

        return redirect()->route('enseignants.index')->with('success', 'Enseignant supprimé.');
    }

    private function validated(Request $request, ?Enseignant $enseignant = null): array
    {
        return $request->validate([
            'name'          => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', Rule::unique('users', 'email')->ignore($enseignant?->user_id)],
            'telephone'     => ['nullable', 'string', 'max:20'],
            'specialite'    => ['nullable', 'string', 'max:100'],
            'heures_max'    => ['required', 'integer', 'min:1', 'max:40'],
            'date_embauche' => ['nullable', 'date'],
        ], [
            'name.required'  => 'Le nom est obligatoire.',
            'email.required' => "L'e-mail est obligatoire.",
            'email.unique'   => 'Cet e-mail est déjà utilisé par un autre compte.',
            'heures_max.max' => 'La charge maximale ne peut pas dépasser 40 h / semaine.',
        ]);
    }
}