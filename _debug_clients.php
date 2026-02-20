<?php
include 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Laravel\Passport\ClientRepository;

$clientRepo = app(ClientRepository::class);

// Create a confidential authorization code grant client
$client = $clientRepo->createAuthorizationCodeGrantClient(
    'Swagger UI Client',
    ['http://moliapi.test/api/oauth2-callback'],
    true  // confidential = true (has secret)
);

$output = "========================================\n";
$output .= "SWAGGER UI CLIENT CREDENTIALS\n";
$output .= "========================================\n";
$output .= "CLIENT_ID: " . $client->id . "\n";
$output .= "CLIENT_SECRET: " . $client->plainSecret . "\n";
$output .= "REDIRECT: http://moliapi.test/api/oauth2-callback\n";
$output .= "========================================\n";

file_put_contents('_new_client.txt', $output);
echo $output;
