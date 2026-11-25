<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin T{{ $trimestre }} — {{ $eleve->nom }} {{ $eleve->prenom }}</title>
    <style>@page { margin: 25px 30px; }</style>
</head>
<body>
    @include('bulletins._contenu')
</body>
</html>