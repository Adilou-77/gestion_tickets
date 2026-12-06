<?php

namespace App\Controller;

use App\Repository\StatutRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Form\TicketType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TicketController extends AbstractController
{
    #[Route('/', name: 'app_ticket')]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        StatutRepository $statutRepository
    ): Response {
        $form = $this->createForm(TicketType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ticket = $form->getData();
            $statut = $statutRepository->findOneBy(['nom' => 'Nouveau']);

            if (!$statut) {
                throw $this->createNotFoundException('Le statut Nouveau est introuvable.');
            }

            // Tout nouveau ticket reçoit automatiquement le statut Nouveau.
            $ticket->setStatut($statut);
            $entityManager->persist($ticket);
            $entityManager->flush();

            $this->addFlash('success', 'Le ticket a été créé avec succès.');

            return $this->redirectToRoute('app_ticket');
        }

        return $this->render('ticket/index.html.twig', [
            'form' => $form,
        ]);
    }
}
