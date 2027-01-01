<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AppController;
use App\Routing;
use PHPUnit\Framework\TestCase;

final class RoutingTestController extends AppController
{
    /** @var list<mixed> */
    public static array $arguments = [];

    public function show(int $id): void
    {
        self::$arguments = [$id];
    }

    public function index(): void
    {
        self::$arguments = ['index'];
    }
}

final class RoutingTest extends TestCase
{
    protected function setUp(): void
    {
        RoutingTestController::$arguments = [];
    }

    public function testPlainAndParameterizedRoutesDispatch(): void
    {
        $routing = new Routing();
        $routing->get('/', RoutingTestController::class, 'index');
        $routing->get('/projects/{id}', RoutingTestController::class, 'show');

        $this->assertTrue($routing->dispatch('GET', '/'));
        $this->assertSame(['index'], RoutingTestController::$arguments);

        $this->assertTrue($routing->dispatch('GET', '/projects/12?ref=test'));
        $this->assertSame([12], RoutingTestController::$arguments);
    }

    public function testParameterMustBeNumericAndMethodMustMatch(): void
    {
        $routing = new Routing();
        $routing->get('/projects/{id}', RoutingTestController::class, 'show');
        $routing->post('/projects/{id}', RoutingTestController::class, 'show');

        $this->assertFalse($routing->dispatch('GET', '/projects/abc'));
        $this->assertFalse($routing->dispatch('DELETE', '/projects/12'));
        $this->assertFalse($routing->dispatch('GET', '/nie-ma-takiej'));
        $this->assertSame([], RoutingTestController::$arguments);
    }
}
