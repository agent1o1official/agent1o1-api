<?php

namespace Agent1o1\Toolbox\Integrations\GoogleMaps;

use Agent1o1\Toolbox\Http\Authentication;
use Agent1o1\Toolbox\Integrations\ApiKeyServiceClient;

/**
 * Google Maps Platform (Places and Geocoding), with the API key in
 * `X-Goog-Api-Key`.
 */
class GoogleMapsClient extends ApiKeyServiceClient
{
    /**
     * Geocoding is on another host than Places.
     */
    public const string GEOCODE_URL = 'https://maps.googleapis.com/maps/api/geocode/json';

    public function name(): string
    {
        return 'Google Maps';
    }

    protected function baseUrl(): string
    {
        return 'https://places.googleapis.com/v1';
    }

    protected function authentication(): Authentication
    {
        return Authentication::header('X-Goog-Api-Key', $this->credentials->token);
    }
}
