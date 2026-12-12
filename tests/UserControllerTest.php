<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Ticket;
use App\Entity\Categorie;
use App\Entity\Statut;

class UserControllerTest extends WebTestCase
{
    public function testAdminCanAccessUserList(): void
    {
        $client = static::createClient();

        $container = static::getContainer();

        // Créer un administrateur pour le test
        $admin = new User();

        $admin->setEmail('admin-test-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);

        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $admin->setPassword(
            $passwordHasher->hashPassword($admin, 'Test123!')
        );

        // Enregistrer l'administrateur
        $entityManager = $container->get(EntityManagerInterface::class);

        $entityManager->persist($admin);
        $entityManager->flush();

        // Connecter l'administrateur
        $client->loginUser($admin);

        // Accéder à la gestion des utilisateurs
        $client->request('GET', '/utilisateurs/');

        $this->assertResponseIsSuccessful();

        $this->assertSelectorTextContains(
            'h1',
            'Gestion des utilisateurs'
        );
    }

    public function testAgentCannotAccessUserList(): void
    {
        $client = static::createClient();

        $container = static::getContainer();

        $agent = new User();

        $agent->setEmail('agent-test-' . uniqid() . '@example.com');
        $agent->setRoles(['ROLE_USER']);

        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $agent->setPassword(
            $passwordHasher->hashPassword($agent, 'Test123!')
        );

        $entityManager = $container->get(EntityManagerInterface::class);

        $entityManager->persist($agent);
        $entityManager->flush();

        $client->loginUser($agent);

        $client->request('GET', '/utilisateurs/');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminCanCreateUserWithHashedPassword(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $admin = new User();
        $admin->setEmail('admin-create-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);

        $passwordHasher = $container->get(UserPasswordHasherInterface::class);
        $admin->setPassword(
            $passwordHasher->hashPassword($admin, 'Test123!')
        );

        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist($admin);
        $entityManager->flush();

        $client->loginUser($admin);

        $email = 'nouvel-agent-' . uniqid() . '@example.com';

        $crawler = $client->request('GET', '/utilisateurs/ajouter');

        $form = $crawler->selectButton('Créer le compte')->form();

        $form['user_create[email]'] = $email;
        $form['user_create[role]'] = 'ROLE_USER';
        $form['user_create[plainPassword]'] = 'MotDePasse123!';

        $client->submit($form);

        $this->assertResponseRedirects('/utilisateurs/');

        $client->followRedirect();

        $this->assertSelectorTextContains('body', $email);

        $createdUser = $entityManager->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        $this->assertNotNull($createdUser);
        $this->assertSame(['ROLE_USER'], $createdUser->getRoles());
        $this->assertTrue(
            $passwordHasher->isPasswordValid($createdUser, 'MotDePasse123!')
        );
        $this->assertNotSame('MotDePasse123!', $createdUser->getPassword());
    }

    public function testAdminCanEditUser(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        // Créer un administrateur
        $admin = new User();
        $admin->setEmail('admin-edit-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $passwordHasher->hashPassword($admin, 'Test123!')
        );

        // Créer un agent à modifier
        $agent = new User();
        $agent->setEmail('agent-edit-' . uniqid() . '@example.com');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword(
            $passwordHasher->hashPassword($agent, 'Ancien123!')
        );

        $ancienHash = $agent->getPassword();

        $entityManager->persist($admin);
        $entityManager->persist($agent);
        $entityManager->flush();

        $client->loginUser($admin);

        $nouvelEmail = 'agent-modifie-' . uniqid() . '@example.com';

        $crawler = $client->request(
            'GET',
            '/utilisateurs/' . $agent->getId() . '/modifier'
        );

        $form = $crawler->selectButton('Enregistrer les modifications')->form();

        $form['user_edit[email]'] = $nouvelEmail;
        $form['user_edit[role]'] = 'ROLE_USER';
        $form['user_edit[plainPassword]'] = '';

        $client->submit($form);

        $this->assertResponseRedirects('/utilisateurs/');

        // Récupérer le nouvel EntityManager après la requête HTTP
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Récupérer l'utilisateur depuis la base de données
        $agentModifie = $entityManager->getRepository(User::class)
            ->find($agent->getId());

        $this->assertNotNull($agentModifie);
        $this->assertSame($nouvelEmail, $agentModifie->getEmail());
        $this->assertSame(['ROLE_USER'], $agentModifie->getRoles());
        $this->assertSame($ancienHash, $agentModifie->getPassword());
    }

    public function testAdminCanDeleteUserWithoutAssignedTickets(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        // Création de l'administrateur
        $admin = new User();
        $admin->setEmail('admin-delete-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $passwordHasher->hashPassword($admin, 'Test123!')
        );

        // Création de l'utilisateur à supprimer
        $agent = new User();
        $agent->setEmail('agent-delete-' . uniqid() . '@example.com');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword(
            $passwordHasher->hashPassword($agent, 'Test123!')
        );

        $entityManager->persist($admin);
        $entityManager->persist($agent);
        $entityManager->flush();

        $agentId = $agent->getId();

        // Connexion en tant qu'administrateur
        $client->loginUser($admin);

        // Affichage de la liste des utilisateurs
        $crawler = $client->request('GET', '/utilisateurs/');

        $this->assertResponseIsSuccessful();

        // Récupération du formulaire de suppression de l'agent
        $form = $crawler
            ->filter('form[action="/utilisateurs/' . $agentId . '/supprimer"]')
            ->form();

        // Soumission du formulaire avec son jeton CSRF
        $client->submit($form);

        $this->assertResponseRedirects('/utilisateurs/');

        // Vérification en base de données
        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $agentSupprime = $entityManager
            ->getRepository(User::class)
            ->find($agentId);

        $this->assertNull($agentSupprime);
    }

    public function testAdminCannotDeleteOwnAccount(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        // Création de l'administrateur
        $admin = new User();
        $admin->setEmail('admin-self-delete-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $passwordHasher->hashPassword($admin, 'Test123!')
        );

        $entityManager->persist($admin);
        $entityManager->flush();

        $adminId = $admin->getId();

        // Connexion en tant qu'administrateur
        $client->loginUser($admin);

        // Récupération du formulaire de suppression
        $crawler = $client->request('GET', '/utilisateurs/');

        $form = $crawler
            ->filter('form[action="/utilisateurs/' . $adminId . '/supprimer"]')
            ->form();

        $client->submit($form);

        // Vérification de la redirection
        $this->assertResponseRedirects('/utilisateurs/');

        // Vérification que le compte existe toujours
        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $adminExiste = $entityManager
            ->getRepository(User::class)
            ->find($adminId);

        $this->assertNotNull($adminExiste);
    }

    public function testAdminCannotDeleteUserWithAssignedTickets(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        // Création de l'administrateur
        $admin = new User();
        $admin->setEmail('admin-block-delete-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $passwordHasher->hashPassword($admin, 'Test123!')
        );

        // Création de l'agent responsable du ticket
        $agent = new User();
        $agent->setEmail('agent-block-delete-' . uniqid() . '@example.com');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword(
            $passwordHasher->hashPassword($agent, 'Test123!')
        );

        $entityManager->persist($admin);
        $entityManager->persist($agent);
        $entityManager->flush();

        $agentId = $agent->getId();

        // Récupération d'une catégorie et d'un statut existants
        $categorie = $entityManager->getRepository(Categorie::class)->findOneBy([]);
        $statut = $entityManager->getRepository(Statut::class)->findOneBy([]);

        $this->assertNotNull($categorie);
        $this->assertNotNull($statut);

        // Création d'un ticket attribué à l'agent
        $ticket = new Ticket();
        $ticket->setAuteur('client@example.com');
        $ticket->setDescription('Problème rencontré lors de l’utilisation.');
        $ticket->setCategorie($categorie);
        $ticket->setStatut($statut);
        $ticket->setResponsable($agent);

        $entityManager->persist($ticket);
        $entityManager->flush();

        // Connexion en tant qu'administrateur
        $client->loginUser($admin);

        // Tentative de suppression de l'agent
        $crawler = $client->request('GET', '/utilisateurs/');

        $form = $crawler
            ->filter('form[action="/utilisateurs/' . $agentId . '/supprimer"]')
            ->form();

        $client->submit($form);

        $this->assertResponseRedirects('/utilisateurs/');

        // Vérification que l'agent existe toujours
        $entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $agentExiste = $entityManager
            ->getRepository(User::class)
            ->find($agentId);

        $this->assertNotNull($agentExiste);
    }

    public function testAgentCannotAccessUserManagement(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $agent = new User();
        $agent->setEmail('agent-access-' . uniqid() . '@example.com');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword(
            $passwordHasher->hashPassword($agent, 'Test123!')
        );

        $entityManager->persist($agent);
        $entityManager->flush();

        $agentId = $agent->getId();

        $client->loginUser($agent);

        // L'agent ne peut pas accéder à la liste des utilisateurs
        $client->request('GET', '/utilisateurs/');
        $this->assertResponseStatusCodeSame(403);

        // L'agent ne peut pas modifier un utilisateur
        $client->request('GET', '/utilisateurs/' . $agentId . '/modifier');
        $this->assertResponseStatusCodeSame(403);
    }
}
