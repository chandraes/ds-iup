<?php

namespace Tests\Feature;

use Tests\TestCase;

class RouteNameTest extends TestCase
{
    public function test_route_names_are_unique_so_routes_can_be_cached(): void
    {
        $names = array_filter(array_map(fn ($route) => $route->getName(), app('router')->getRoutes()->getRoutes()));

        $this->assertSame([], array_keys(array_filter(array_count_values($names), fn ($count) => $count > 1)));
    }
}
