# Step 3 — Setup Laravel + PostgreSQL + Auth + RBAC

## 1. Créer le projet Laravel (une seule fois, sur ton PC)

Prérequis : PHP ≥ 8.2 (extensions `pdo_pgsql`, `gd`, `zip`), Composer, PostgreSQL (ou SQLite pour tester vite).

```bash
composer create-project laravel/laravel ecole-saas
cd ecole-saas
```

## 2. Copier les fichiers de ce zip par-dessus

Copie tout le contenu du zip dans le dossier `ecole-saas` et **accepte de remplacer** :

| Fichier | Rôle |
|---|---|
| `database/migrations/0001_01_01_000000_create_users_table.php` | **Remplace** l'original : `ecoles` + `users` (ecole_id, role) |
| `database/migrations/2026_11_23_00000{1,2,3}_*.php` | Les 3 blocs du schéma (noyau, pédagogie, finance/communication) |
| `app/Models/*.php` | 23 models (User remplacé) |
| `app/Models/Concerns/BelongsToEcole.php` | Multi-école : filtre automatique par `ecole_id` |
| `app/Models/Concerns/Auditable.php` | Journalisation CRUD dans `audit_logs` |
| `app/Http/Middleware/RoleMiddleware.php` | RBAC : `->middleware('role:admin,directeur')` |
| `bootstrap/app.php` | **Remplace** l'original : alias `role` + trustProxies (Render) |
| `app/Http/Controllers/Auth/LoginController.php`, `DashboardController.php` | Connexion / déconnexion / accueil |
| `config/menu.php` | Menu latéral filtré selon le rôle |
| `resources/views/...` | Layout Bootstrap 5 (CDN, pas besoin de npm), login, dashboard |
| `routes/web.php` | **Remplace** l'original |
| `database/seeders/DatabaseSeeder.php` | 2 écoles × 6 comptes démo |

⚠️ Supprime les 2 migrations par défaut **cache** et **jobs** seulement si tu ne veux pas les tables `cache`/`jobs` — sinon garde-les (recommandé, elles ne gênent pas).

## 3. Configurer `.env`

```env
APP_NAME="EduGest"
APP_LOCALE=fr

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ecole_saas
DB_USERNAME=postgres
DB_PASSWORD=ton_mot_de_passe

SESSION_DRIVER=database
```

Pour tester sans PostgreSQL : `DB_CONNECTION=sqlite` (et supprime les autres lignes DB_*).

## 4. Lancer

```bash
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Ouvre http://127.0.0.1:8000 → page de connexion.

## 5. Comptes de démonstration (mot de passe : `Demo@2026`)

| Rôle | École Les Oliviers (Sousse) | École El Amal (Monastir) |
|---|---|---|
| Administrateur | admin@oliviers.demo | admin@amal.demo |
| Directeur | directeur@oliviers.demo | directeur@amal.demo |
| Enseignant | enseignant@oliviers.demo | enseignant@amal.demo |
| Comptable | comptable@oliviers.demo | comptable@amal.demo |
| Parent | parent@oliviers.demo | parent@amal.demo |
| Élève | eleve@oliviers.demo | eleve@amal.demo |

## 6. Tests à faire (pour valider le Step 3)

1. Connexion avec `admin@oliviers.demo` → tu vois 1 élève, 1 enseignant, 1 classe, **seulement** de l'école Les Oliviers.
2. Connexion avec `parent@amal.demo` → menu réduit + "Mes enfants".
3. `php artisan tinker` → `App\Models\AuditLog::count()` > 0 (les créations du seeder sont journalisées).

## 7. Travail en binôme : Git

```bash
git init && git add . && git commit -m "Step 3 : setup, schéma, auth, RBAC"
git branch -M main
git remote add origin https://github.com/<votre-compte>/ecole-saas.git
git push -u origin main
```
Ajoute ton binôme comme *collaborator* sur GitHub. Render se branchera sur ce dépôt au Step 8.
