<?php

use App\Enums\Connectors\ConnectorAuthType;

it('has a place to set the OAuth client of every OAuth connector in the catalog', function () {
    $withoutClient = collect(require database_path('setup/connectors.php'))
        ->where('auth_type', ConnectorAuthType::OAuth2)
        ->pluck('key')
        ->reject(fn (string $key): bool => is_array(config("connectors.{$key}"))
            && array_key_exists('client_id', config("connectors.{$key}"))
            && array_key_exists('client_secret', config("connectors.{$key}")))
        ->values()
        ->all();

    expect($withoutClient)->toBe([]);
});
