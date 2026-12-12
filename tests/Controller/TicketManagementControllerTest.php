<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\Ticket;
use App\Entity\Categorie;
use App\Entity\Statut;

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

                // Récupérer les tickets attribués à cet utilisateur
                $tickets = $entityManager
                    ->getRepository(Ticket::class)
                    ->findBy(['responsable' => $user]);

                // Retirer leur attribution
                foreach ($tickets as $ticket) {
                    $ticket->setResponsable(null);
                }

                // Supprimer l'utilisateur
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
        $agent->setEmail('agent-edit-test-' . uniqid() . '@example.com');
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
        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        // Création de l'administrateur
        $admin = new User();
        $admin->setEmail('admin-edit-test-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword('test-password');

        $entityManager->persist($admin);

        // Récupération d'une catégorie et d'un statut
        $categorie = $entityManager
            ->getRepository(Categorie::class)
            ->findOneBy([]);

        $statut = $entityManager
            ->getRepository(Statut::class)
            ->findOneBy([]);

        // Création d'un ticket
        $ticket = new Ticket();
        $ticket->setAuteur('client@example.com');
        $ticket->setDescription('Problème rencontré sur le service.');
        $ticket->setCategorie($categorie);
        $ticket->setStatut($statut);

        $entityManager->persist($ticket);
        $entityManager->flush();

        // Connexion de l'administrateur
        $this->client->loginUser($admin);

        // Accès à la modification du ticket créé
        $this->client->request(
            'GET',
            '/tickets/' . $ticket->getId() . '/modifier'
        );

        self::assertResponseIsSuccessful();
    }
}
