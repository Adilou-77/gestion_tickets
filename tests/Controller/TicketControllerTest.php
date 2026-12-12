<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\Categorie;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;

final class TicketControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();

        // Vérifier la présence du formulaire
        self::assertSelectorExists('form[name="ticket"]');

        // Vérifier la présence des trois champs
        self::assertSelectorExists('input[name="ticket[auteur]"]');
        self::assertSelectorExists('textarea[name="ticket[description]"]');
        self::assertSelectorExists('select[name="ticket[categorie]"]');
    }

    public function testCreateTicket(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');
        $categorie = static::getContainer()
            ->get(EntityManagerInterface::class)
            ->getRepository(Categorie::class)
            ->findOneBy([]);

        $this->assertNotNull($categorie);

        $form = $crawler->selectButton('Envoyer le ticket')->form([
            'ticket[auteur]' => 'test@example.fr',
            'ticket[description]' => 'Je rencontre un problème avec mon compte utilisateur.',
            'ticket[categorie]' => (string) $categorie->getId(),
        ]);

        $client->submit($form);

        self::assertResponseRedirects('/');

        $client->followRedirect();
        $ticketRepository = static::getContainer()->get(
            TicketRepository::class
        );

        $ticket = $ticketRepository->findOneBy([
            'auteur' => 'test@example.fr',
        ]);

        self::assertNotNull($ticket);
        self::assertSame('Nouveau', $ticket->getStatut()->getNom());
    }

    public function testCreateTicketWithInvalidDescription(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');
        $categorie = static::getContainer()
            ->get(EntityManagerInterface::class)
            ->getRepository(Categorie::class)
            ->findOneBy([]);

        $this->assertNotNull($categorie);

        $form = $crawler->selectButton('Envoyer le ticket')->form([
            'ticket[auteur]' => 'invalide@example.fr',
            'ticket[description]' => 'Trop court',
            'ticket[categorie]' => (string) $categorie->getId(),
        ]);

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'La description doit contenir au moins 20 caractères.');
    }

    public function testCreateTicketWithTooLongDescription(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');
        $categorie = static::getContainer()
            ->get(EntityManagerInterface::class)
            ->getRepository(Categorie::class)
            ->findOneBy([]);

        $this->assertNotNull($categorie);

        $form = $crawler->selectButton('Envoyer le ticket')->form([
            'ticket[auteur]' => 'troplong@example.fr',
            'ticket[description]' => str_repeat('A', 251),
            'ticket[categorie]' => (string) $categorie->getId(),
        ]);

        $client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains(
            'form',
            'La description ne doit pas dépasser 250 caractères.'
        );
    }
}
