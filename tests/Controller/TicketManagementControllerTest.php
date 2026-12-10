<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TicketManagementControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        // Création du client avant l'accès au conteneur
        $this->client = static::createClient();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $userRepository = $entityManager->getRepository(User::class);

        $testEmails = [
            'agent-test@example.com',
            'admin-test@example.com',
        ];

        foreach ($testEmails as $email) {
            $user = $userRepository->findOneBy(['email' => $email]);

            if ($user !== null) {
                $entityManager->remove($user);
            }
        }

        $entityManager->flush();
    }

    public function testAnonymousUserCannotAccessTicketList(): void
    {
        $this->client->request('GET', '/tickets');

        self::assertResponseRedirects('/login');
    }

    public function testAgentCanAccessTicketList(): void
    {
        $agent = new User();
        $agent->setEmail('agent-test@example.com');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword('test-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($agent);
        $entityManager->flush();

        $this->client->loginUser($agent);

        $this->client->request('GET', '/tickets');

        self::assertResponseIsSuccessful();
    }

    public function testAdminCanAccessTicketList(): void
    {
        $admin = new User();
        $admin->setEmail('admin-test@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword('test-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($admin);
        $entityManager->flush();

        $this->client->loginUser($admin);

        $this->client->request('GET', '/tickets');

        self::assertResponseIsSuccessful();
    }

    public function testAnonymousUserCannotAccessStatusEdit(): void
    {
        $this->client->request('GET', '/tickets/1/statut');

        self::assertResponseRedirects('/login');
    }

    public function testAgentCannotAccessTicketEdit(): void
    {
        $agent = new User();
        $agent->setEmail('agent-edit-test@example.com');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword('test-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($agent);
        $entityManager->flush();

        $this->client->loginUser($agent);

        $this->client->request('GET', '/tickets/1/modifier');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanAccessTicketEdit(): void
    {
        $admin = new User();
        $admin->setEmail('admin-edit-test@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword('test-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($admin);
        $entityManager->flush();

        $this->client->loginUser($admin);

        $this->client->request('GET', '/tickets/1/modifier');

        self::assertResponseIsSuccessful();
    }
}
