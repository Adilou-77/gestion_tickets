<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class StatutControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();

        $admin = new User();
        $admin->setEmail('admin-statut-test-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword('test-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($admin);
        $entityManager->flush();

        $client->loginUser($admin);

        $client->request('GET', '/statuts');

        self::assertResponseIsSuccessful();
    }
}
