<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CategorieControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();

        $admin = new User();
        $admin->setEmail('admin-categorie-test-' . uniqid() . '@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword('test-password');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($admin);
        $entityManager->flush();

        $client->loginUser($admin);

        $client->request('GET', '/categories');

        self::assertResponseIsSuccessful();
    }
}
