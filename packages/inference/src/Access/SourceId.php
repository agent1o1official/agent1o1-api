<?php

namespace Agent1o1\Inference\Access;

/**
 * The ids members' apps use for sources. A platform route's id is an HMAC of
 * the route id under the app key, so it identifies the route without
 * revealing it and can't be forged; an own-key source is `key:{provider}`
 * (the provider is the member's own); Automatic is `auto`.
 */
final class SourceId
{
    public const string AUTOMATIC = 'auto';

    private const string OWN_KEY_PREFIX = 'key:';

    public static function forRoute(string $routeId): string
    {
        return 'src_'.substr(hash_hmac('sha256', $routeId, (string) config('app.key')), 0, 24);
    }

    public static function forOwnKey(string $provider): string
    {
        return self::OWN_KEY_PREFIX.$provider;
    }

    /**
     * The choice an id stands for among one entry's routes, or null when it
     * names nothing there.
     *
     * @param  list<RouteData>  $routes
     */
    public static function resolve(string $id, array $routes, bool $strict = false): ?SourcePreference
    {
        if ($id === self::AUTOMATIC) {
            return SourcePreference::automatic();
        }

        if (str_starts_with($id, self::OWN_KEY_PREFIX)) {
            $provider = substr($id, strlen(self::OWN_KEY_PREFIX));

            foreach ($routes as $route) {
                if ($route->provider === $provider) {
                    return SourcePreference::ownKey($provider, $strict);
                }
            }

            return null;
        }

        foreach ($routes as $route) {
            if (hash_equals(self::forRoute($route->id), $id)) {
                return SourcePreference::platform($route->id, $strict);
            }
        }

        return null;
    }
}
