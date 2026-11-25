<?php

/**
 * Menu latéral par rôle (RBAC côté interface).
 * 'route' = nom de route Laravel ; si la route n'existe pas encore, le lien est grisé.
 * Les modules seront ajoutés au fil des steps.
 */
return [
    ['label' => 'Tableau de bord',  'icon' => 'speedometer2',   'route' => 'dashboard',          'roles' => ['*']],

    ['label' => 'Élèves',           'icon' => 'people',         'route' => 'eleves.index',       'roles' => ['admin', 'directeur', 'comptable']],
    ['label' => 'Inscriptions',     'icon' => 'person-plus',    'route' => 'inscriptions.index', 'roles' => ['admin', 'comptable']],
    ['label' => 'Enseignants',      'icon' => 'person-badge',   'route' => 'enseignants.index',  'roles' => ['admin', 'directeur']],
    ['label' => 'Classes',          'icon' => 'grid-3x3-gap',   'route' => 'classes.index',      'roles' => ['admin', 'directeur']],
    ['label' => 'Matières',         'icon' => 'book',           'route' => 'matieres.index',     'roles' => ['admin', 'directeur']],
    ['label' => 'Salles',           'icon' => 'door-open',      'route' => 'salles.index',       'roles' => ['admin']],
    ['label' => 'Emploi du temps',  'icon' => 'calendar-week',  'route' => 'creneaux.index',     'roles' => ['*']],
    ['label' => 'Évaluations',      'icon' => 'journal-check',  'route' => 'evaluations.index',  'roles' => ['admin', 'directeur', 'enseignant']],
    ['label' => 'Bulletins',        'icon' => 'file-earmark-text', 'route' => 'bulletins.index', 'roles' => ['admin', 'directeur', 'parent', 'eleve']],    ['label' => 'Absences',         'icon' => 'calendar-x',     'route' => 'absences.index',     'roles' => ['admin', 'directeur', 'enseignant', 'parent']],
    ['label' => 'Devoirs',          'icon' => 'pencil-square',  'route' => 'devoirs.index',      'roles' => ['enseignant', 'parent', 'eleve']],
    ['label' => 'Paiements',        'icon' => 'cash-coin',      'route' => 'paiements.index',    'roles' => ['admin', 'comptable', 'parent']],
    ['label' => 'Grille tarifaire', 'icon' => 'tags',          'route' => 'frais.index',        'roles' => ['admin', 'comptable']],
    ['label' => 'Messagerie',       'icon' => 'chat-dots',      'route' => 'messages.index',     'roles' => ['*']],
    ['label' => 'Annonces',         'icon' => 'megaphone',      'route' => 'annonces.index',     'roles' => ['*']],

    ['label' => 'Business Intelligence', 'icon' => 'bar-chart-line', 'route' => 'bi.index',     'roles' => ['admin', 'directeur'], 'section' => 'Aide à la décision'],
    ['label' => 'Journal d\'audit', 'icon' => 'shield-check',   'route' => 'audit.index',        'roles' => ['admin']],
];
