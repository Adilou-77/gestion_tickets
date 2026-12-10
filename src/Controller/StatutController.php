<?php

namespace App\Controller;

use App\Entity\Statut;
use App\Form\StatutGestionType;
use App\Repository\StatutRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\TicketRepository;

#[IsGranted('ROLE_ADMIN')]
final class StatutController extends AbstractController
{
    #[Route('/statuts', name: 'app_statut_index')]
    public function index(StatutRepository $statutRepository): Response
    {
        $statuts = $statutRepository->findAll();

        return $this->render('statut/index.html.twig', [
            'statuts' => $statuts,
        ]);
    }

    #[Route('/statuts/ajouter', name: 'app_statut_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $statut = new Statut();

        $form = $this->createForm(StatutGestionType::class, $statut);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($statut);
            $entityManager->flush();

            $this->addFlash('success', 'Le statut a été ajouté.');

            return $this->redirectToRoute('app_statut_index');
        }

        return $this->render('statut/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/statuts/{id}/modifier', name: 'app_statut_edit')]
    public function edit(
        int $id,
        Request $request,
        StatutRepository $statutRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $statut = $statutRepository->find($id);

        if (!$statut) {
            throw $this->createNotFoundException('Statut introuvable.');
        }

        $form = $this->createForm(StatutGestionType::class, $statut);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Le statut a été modifié.');

            return $this->redirectToRoute('app_statut_index');
        }

        return $this->render('statut/edit.html.twig', [
            'form' => $form,
            'statut' => $statut,
        ]);
    }

    #[Route('/statuts/{id}/supprimer', name: 'app_statut_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        StatutRepository $statutRepository,
        TicketRepository $ticketRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $statut = $statutRepository->find($id);

        if (!$statut) {
            throw $this->createNotFoundException('Statut introuvable.');
        }

        if ($this->isCsrfTokenValid('delete' . $statut->getId(), $request->request->get('_token'))) {

            $tickets = $ticketRepository->findBy([
                'statut' => $statut,
            ]);

            if (count($tickets) > 0) {
                $this->addFlash('error', 'Impossible de supprimer ce statut : il est utilisé par des tickets.');
            } else {
                $entityManager->remove($statut);
                $entityManager->flush();

                $this->addFlash('success', 'Le statut a été supprimé.');
            }
        }

        return $this->redirectToRoute('app_statut_index');
    }
}
