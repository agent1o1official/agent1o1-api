<?php

namespace Agent1o1\Toolbox\Integrations\GoogleMaps;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Get Place', 'Gets the details of one place from its ID: address, phone, website, rating and whether it is still open for business.', ActionEffect::Read)]
class GoogleMapsGetPlaceNode extends AbstractGoogleMapsNode
{
    protected function configFields(): array
    {
        return [
            'place_id' => Field::required(Field::text('Place ID', 'From Search Places, e.g. ChIJ…', 'ChIJN1t_tDeuEmsRUsoyG83frY4')),
            'language' => Field::advanced(Field::text('Language', 'A language code for the result, e.g. en.', 'en')),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'place' => ['title' => 'Place', 'description' => 'The place: id, name, address, latitude, longitude, rating, reviews, website, phone, maps_url, status, category and types.'],
                'name' => ['title' => 'Name', 'description' => 'The place’s name.'],
                'address' => ['title' => 'Address', 'description' => 'Its address.'],
                'phone' => ['title' => 'Phone', 'description' => 'Its phone number.'],
                'website' => ['title' => 'Website', 'description' => 'Its website.'],
                'rating' => ['title' => 'Rating', 'description' => 'Its average rating.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = trim((string) ($config['place_id'] ?? ''));

        if (preg_match('/^[A-Za-z0-9_-]{10,300}$/', $id) !== 1) {
            throw new InvalidArgumentException('That is not a place ID. Use the ID from Search Places.');
        }

        $body = $this->googleMapsClient($run, $config)->request('GET', '/places/'.$id, query: ['languageCode' => filled($config['language'] ?? null) ? strtolower(trim((string) $config['language'])) : null], headers: ['X-Goog-FieldMask' => str_replace('places.', '', self::PLACE_FIELDS)]);
        $place = $this->shapePlace($body);

        return ['place' => $place, 'name' => $place['name'], 'address' => $place['address'], 'phone' => $place['phone'], 'website' => $place['website'], 'rating' => $place['rating']];
    }
}
