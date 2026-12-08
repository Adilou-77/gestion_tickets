<?php

namespace App\Controller;

use App\Repository\TicketRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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
}
