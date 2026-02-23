<?php
/**
 * Configuration des paiements - Racine du projet (même dossier).
 */
$env = function ($key, $default = '') {
    $v = $_ENV[$key] ?? getenv($key);
    return ($v !== false && $v !== '' && $v !== null) ? (string) $v : $default;
};
return [
    'stripe' => [
        'publishable_key' => $env('STRIPE_PUBLISHABLE_KEY', 'pk_test_your_key_here'),
        'secret_key' => $env('STRIPE_SECRET_KEY', 'sk_test_your_key_here'),
        'currency' => $env('STRIPE_CURRENCY', 'eur'),
        'webhook_secret' => $env('STRIPE_WEBHOOK_SECRET', 'whsec_your_webhook_secret'),
    ],
    'paypal' => [
        'client_id' => 'your_client_id',
        'client_secret' => 'your_client_secret',
        'mode' => 'sandbox',
        'currency' => 'EUR'
    ],
    'donation_amounts' => [5, 10, 25, 50, 100, 250, 500],
    'donation_categories' => [
        'dime' => 'Dîme (10%)',
        'don' => 'Don libre',
        'cotisation' => 'Cotisation',
        'offrande' => 'Offrande spéciale',
        'projet' => 'Projet spécifique'
    ],
    'tax_deductible' => true,
    'association_name' => 'ACAD Association',
    'association_address' => '123 Rue de la Foi, Luxembourg',
    'association_siret' => '123 456 789 00010'
];
