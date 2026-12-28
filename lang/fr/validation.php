<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être un texte.',
    'array' => 'Le champ :attribute doit être une liste.',
    'email' => 'Le champ :attribute doit être une adresse email valide.',
    'url' => 'Le champ :attribute doit être une URL valide.',
    'unique' => 'Ce champ :attribute est déjà utilisé.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'alpha_dash' => 'Le champ :attribute ne peut contenir que des lettres, chiffres, tirets et tirets bas.',
    'regex' => 'Le format du champ :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'between' => ['numeric' => 'Le champ :attribute doit être compris entre :min et :max.'],
    'enum' => 'La valeur du champ :attribute est invalide.',
    'current_password' => 'Mot de passe actuel incorrect.',
    'in' => 'La valeur du champ :attribute est invalide.',
    'image' => 'Le fichier doit être une image.',
    'mimes' => 'Formats acceptés : :values.',
    'uploaded' => 'Le téléversement du fichier a échoué.',
    'min' => [
        'string' => 'Le champ :attribute doit comporter au moins :min caractères.',
        'array' => 'Le champ :attribute doit comporter au moins :min élément(s).',
    ],
    'max' => [
        'string' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
        'array' => 'Le champ :attribute ne peut pas dépasser :max éléments.',
        'file' => 'Le fichier ne peut pas dépasser :max Ko.',
    ],
    'attributes' => [
        'name' => 'nom', 'username' => "nom d'utilisateur", 'email' => 'email',
        'password' => 'mot de passe', 'current_password' => 'mot de passe actuel',
        'title' => 'titre', 'body' => 'contenu', 'tags' => 'tags', 'tags.*' => 'tag',
        'website' => 'site web', 'location' => 'localisation', 'bio' => 'bio',
        'reason' => 'raison', 'details' => 'détails', 'avatar' => 'avatar',
    ],
];
