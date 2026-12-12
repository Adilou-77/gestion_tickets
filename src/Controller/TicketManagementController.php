<?php

namespace App\Controller;

use App\Repository\TicketRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Form\StatutType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Form\TicketEditType;


final class TicketManagementController extends AbstractController
{
    #[Route('/tickets', name: 'app_ticket_list')]
    #[IsGranted('ROLE_USER')]
    public function index(TicketRepository $ticketRepository): Response
    {
        $tickets = $ticketRepository->findBy(
            [],
            ['dateOuverture' => 'DESC']
        );

        return $this->render('ticket_management/index.html.twig', [
            'tickets' => $tickets,
        ]);
    }

    #[Route('/tickets/{id}', name: 'app_ticket_show')]
    #[IsGranted('ROLE_USER')]
    public function show(int $id, TicketRepository $ticketRepository): Response
    {
        $ticket = $ticketRepository->find($id);

        if (!$ticket) {
            throw $this->createNotFoundException('Ticket introuvable.');
        }

        return $this->render('ticket_management/detail.html.twig', [
            'ticket' => $ticket,
        ]);
    }

    #[Route('/tickets/{id}/statut', name: 'app_ticket_status_edit')]
    #[IsGranted('ROLE_USER')]
    public function editStatut(
        int $id,
        Request $request,
        TicketRepository $ticketRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $ticket = $ticketRepository->find($id);

        if (!$ticket) {
            throw $this->createNotFoundException('Ticket introuvable.');
        }

        $ancienStatut = $ticket->getStatut()?->getNom();

        $form = $this->createForm(StatutType::class, $ticket);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $nouveauStatut = $ticket->getStatut()?->getNom();

            if ($nouveauStatut === 'Fermé' && $ancienStatut !== 'Fermé') {
                $ticket->setDateCloture(new \DateTimeImmutable());
            }

            if ($nouveauStatut !== 'Fermé') {
                $ticket->setDateCloture(null);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le statut du ticket a été modifié.');

            return $this->redirectToRoute('app_ticket_show', [
                'id' => $ticket->getId(),
            ]);
        }

        return $this->render('ticket_management/statut.html.twig', [
            'form' => $form,
            'ticket' => $ticket,
        ]);
    }

    #[Route('/tickets/{id}/modifier', name: 'app_ticket_edit')]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        int $id,
        Request $request,
        TicketRepository $ticketRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $ticket = $ticketRepository->find($id);

        if (!$ticket) {
            throw $this->createNotFoundException('Ticket introuvable.');
        }

        $ancienStatut = $ticket->getStatut()?->getNom();

        $form = $this->createForm(TicketEditType::class, $ticket);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $nouveauStatut = $ticket->getStatut()?->getNom();

            if ($nouveauStatut === 'Fermé' && $ancienStatut !== 'Fermé') {
                if ($ticket->getDateCloture() === null) {
                    $ticket->setDateCloture(new \DateTimeImmutable());
                }
            }

            if ($nouveauStatut !== 'Fermé') {
                $ticket->setDateCloture(null);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le ticket a été modifié.');

            return $this->redirectToRoute('app_ticket_show', [
                'id' => $ticket->getId(),
            ]);
        }

        return $this->render('ticket_management/edit.html.twig', [
            'form' => $form,
            'ticket' => $ticket,
        ]);
    }
}
