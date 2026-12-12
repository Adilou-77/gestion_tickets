<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UserControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/utilisateurs/');

        // Cette page est réservée aux administrateurs.
        // Sans authentification, l'accès doit être refusé.
        $this->assertResponseRedirects();
    }
}
