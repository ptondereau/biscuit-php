<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Tests\Functional;

use Biscuit\BiscuitBundle\Test\BiscuitTestTrait;
use Biscuit\BiscuitBundle\Tests\TestKernel;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthenticationOptionsTest extends WebTestCase
{
    use BiscuitTestTrait;
    use ResetsTestKernel;

    #[Test]
    public function itLoadsTheUserFromTheFirewallProvider(): void
    {
        $client = $this->createSecuredClient(['load_user_from_provider' => true]);
        $client->request('GET', '/whoami', [], [], $this->bearer('user("alice")'));

        self::assertResponseIsSuccessful();
        self::assertSame(['ROLE_MEMBER'], $this->body($client)['roles']);
    }

    #[Test]
    public function itRejectsAUserTheFirewallProviderDoesNotKnow(): void
    {
        $client = $this->createSecuredClient(['load_user_from_provider' => true]);
        $client->request('GET', '/whoami', [], [], $this->bearer('user("mallory")'));

        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function itEvaluatesPoliciesForAUserLoadedFromTheProvider(): void
    {
        $client = $this->createSecuredClient(['load_user_from_provider' => true]);
        $client->request('GET', '/whoami', [], [], $this->bearer('user("alice"); role("admin");'));

        self::assertTrue($this->body($client)['admin']);
    }

    #[Test]
    public function itRejectsAnExpiredTokenWhenChecksAreValidated(): void
    {
        $client = $this->createSecuredClient(['validate_checks' => true]);
        $client->request('GET', '/whoami', [], [], $this->bearer(
            'user("alice"); check if time($t), $t < 2020-01-01T00:00:00Z;',
        ));

        self::assertResponseStatusCodeSame(401);
        self::assertSame('invalid_token', $this->body($client)['error']);
    }

    #[Test]
    public function itAcceptsAnUnexpiredTokenWhenChecksAreValidated(): void
    {
        $client = $this->createSecuredClient(['validate_checks' => true]);
        $client->request('GET', '/whoami', [], [], $this->bearer(
            'user("alice"); check if time($t), $t < 2999-01-01T00:00:00Z;',
        ));

        self::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, mixed> $security
     */
    private function createSecuredClient(array $security): KernelBrowser
    {
        TestKernel::configure(
            [
                'keys' => ['public_key' => self::getTestPublicKey()->toHex()],
                'security' => $security,
            ],
            withFirewall: true,
        );

        return self::createClient();
    }

    /**
     * @return array<string, string>
     */
    private function bearer(string $code): array
    {
        return ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->createTestTokenBase64($code)];
    }

    /**
     * @return array<string, mixed>
     */
    private function body(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($body);

        return $body;
    }
}
