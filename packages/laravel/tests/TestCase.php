<?php

declare(strict_types=1);

namespace Biscuit\Laravel\Tests;

use Biscuit\Auth\Biscuit;
use Biscuit\Auth\BiscuitBuilder;
use Biscuit\Auth\PrivateKey;
use Biscuit\Laravel\BiscuitServiceProvider;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Config;
use Orchestra\Testbench\TestCase as Testbench;

/**
 * @internal
 */
abstract class TestCase extends Testbench
{
    private PrivateKey $privateKey;

    protected function getPackageProviders($app): array
    {
        return [BiscuitServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->privateKey = PrivateKey::generate();

        Config::set('biscuit.public_key', $this->privateKey->getPublicKey()->toHex());
        Config::set('biscuit.private_key', $this->privateKey->toHex());
        Config::set('biscuit.cookie', 'biscuit');
        Config::set('biscuit.policies', [
            'posts.read' => 'allow if right("posts", "read")',
            'posts.edit' => 'allow if right({resource}, "edit")',
        ]);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('/posts', static fn(): string => 'posts')->middleware('can:posts.read');
        $router->get('/posts/{post}', static fn(string $post): string => $post)->middleware('can:posts.edit,post');
    }

    public function privateKey(): PrivateKey
    {
        return $this->privateKey;
    }

    public function mint(string $code): Biscuit
    {
        return (new BiscuitBuilder($code))->build($this->privateKey);
    }

    /**
     * @return array{Authorization: string}
     */
    public function bearer(string $code): array
    {
        return ['Authorization' => 'Bearer ' . $this->mint($code)->toBase64()];
    }
}
