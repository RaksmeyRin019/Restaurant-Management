<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveRestaurantDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        $restaurant = null;

        /*
        |--------------------------------------------------------------------------
        | Local Development
        |--------------------------------------------------------------------------
        */

        if (
            app()->environment('local') &&
            in_array($host, ['localhost', '127.0.0.1'], true)
        ) {
            $localSlug = config('restaurant.local_slug');

            $restaurant = Restaurant::query()
                ->where('slug', $localSlug)
                ->where('status', 'active')
                ->first();
        } else {
            /*
            |--------------------------------------------------------------------------
            | Production Custom Domain
            |--------------------------------------------------------------------------
            */

            $restaurant = Restaurant::query()
                ->where('public_domain', $host)
                ->where('status', 'active')
                ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | Restaurant Not Found
        |--------------------------------------------------------------------------
        */

        if (!$restaurant) {
            abort(404, 'Restaurant website not found.');
        }

        /*
        |--------------------------------------------------------------------------
        | Store Current Restaurant in Request Context
        |--------------------------------------------------------------------------
        */

        $request->attributes->set('currentRestaurant', $restaurant);

        return $next($request);
    }
}
