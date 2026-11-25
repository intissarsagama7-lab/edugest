<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Matiere;
use App\Services\MoyenneService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BulletinController extends Controller
{
    public function __construct(private MoyenneService $moyennes) {}

    /** Liste des élèves dont l'utilisateur peut consulter les bulletins */
    public function index(Request $request)
    {
        $user  = $request->user();
        $annee = $user->ecole->annee_scolaire_courante;
        $classes = collect();

        if ($user->hasRole('parent')) {
            $eleves = $user->enfants()->with('classe')->get();
        } elseif ($user->hasRole('eleve')) {
            $eleves = collect([$user->eleve?->load('classe')])->filter();
        } else {
            $classes = Classe::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('section')->get();
            $eleves  = Eleve::with('classe')
                ->where('statut', 'actif')
                ->when($request->classe_id, fn ($q, $c) => $q->where('classe_id', $c))
                ->orderBy('nom')->orderBy('prenom')
                ->get();
        }

        return view('bulletins.index', compact('eleves', 'classes'));
    }

    /** Bulletin affiché dans le navigateur */
    public function show(Request $request, Eleve $eleve, int $trimestre)
    {
        $this->autoriser($request, $eleve);

        return view('bulletins.show', $this->donnees($eleve, $trimestre));
    }

    /** Bulletin en PDF téléchargeable */
    public function pdf(Request $request, Eleve $eleve, int $trimestre)
    {
        $this->autoriser($request, $eleve);

        $nomFichier = "bulletin_T{$trimestre}_{$eleve->nom}_{$eleve->prenom}.pdf";

        return Pdf::loadView('bulletins.pdf', $this->donnees($eleve, $trimestre))
            ->setPaper('a4')
            ->download($nomFichier);
    }

    // ------------------------------------------------------------------

    private function autoriser(Request $request, Eleve $eleve): void
    {
        $user = $request->user();

        $ok = $user->hasRole('admin', 'directeur')
            || ($user->hasRole('parent') && $user->enfants()->where('eleves.id', $eleve->id)->exists())
            || ($user->hasRole('eleve') && $user->eleve?->id === $eleve->id);

        abort_unless($ok, 403, 'Vous ne pouvez pas consulter ce bulletin.');
    }

    private function donnees(Eleve $eleve, int $trimestre): array
    {
        abort_unless(in_array($trimestre, [1, 2, 3]), 404);

        $eleve->load(['classe.titulaire.user', 'ecole']);
        $classe = $eleve->classe;
        abort_if(! $classe, 404, "Cet élève n'est affecté à aucune classe.");

        $resultats = $this->moyennes->pourClasse($classe, $trimestre);
        $stats     = $this->moyennes->statsClasse($resultats);
        $mesNotes  = $resultats[$eleve->id] ?? ['matieres' => [], 'generale' => null, 'rang' => null];

        $generales = collect($resultats)->pluck('generale')->filter(fn ($v) => $v !== null);

        return [
            'eleve'        => $eleve,
            'classe'       => $classe,
            'ecole'        => $eleve->ecole,
            'trimestre'    => $trimestre,
            'matieres'     => Matiere::where('niveau', $classe->niveau)->orderByDesc('coefficient')->orderBy('nom')->get(),
            'mesNotes'     => $mesNotes,
            'stats'        => $stats,
            'effectif'     => $classe->eleves()->where('statut', 'actif')->count(),
            'moyClasse'    => $generales->isNotEmpty() ? round($generales->avg(), 2) : null,
            'moyMax'       => $generales->max(),
            'moyMin'       => $generales->min(),
            'appreciation' => MoyenneService::appreciation($mesNotes['generale']),
        ];
    }
}