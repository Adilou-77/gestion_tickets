<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\TicketRepository;

#[IsGranted('ROLE_ADMIN')]
final class CategorieController extends AbstractController
{
    #[Route('/categories', name: 'app_categorie_index')]
    public function index(CategorieRepository $categorieRepository): Response
    {
        $categories = $categorieRepository->findAll();

        return $this->render('categorie/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/categories/ajouter', name: 'app_categorie_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $categorie = new Categorie();

        $form = $this->createForm(CategorieType::class, $categorie);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($categorie);
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été ajoutée.');

            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/categories/{id}/modifier', name: 'app_categorie_edit')]
    public function edit(
        int $id,
        Request $request,
        CategorieRepository $categorieRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $categorie = $categorieRepository->find($id);

        if (!$categorie) {
            throw $this->createNotFoundException('Catégorie introuvable.');
        }

        $form = $this->createForm(CategorieType::class, $categorie);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été modifiée.');

            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/edit.html.twig', [
            'form' => $form,
            'categorie' => $categorie,
        ]);
    }

    #[Route('/categories/{id}/supprimer', name: 'app_categorie_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        CategorieRepository $categorieRepository,
        TicketRepository $ticketRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $categorie = $categorieRepository->find($id);

        if (!$categorie) {
            throw $this->createNotFoundException('Catégorie introuvable.');
        }

        if ($this->isCsrfTokenValid('delete' . $categorie->getId(), $request->request->get('_token'))) {

            $tickets = $ticketRepository->findBy([
                'categorie' => $categorie,
            ]);

            if (count($tickets) > 0) {
                $this->addFlash('error', 'Impossible de supprimer cette catégorie : elle est utilisée par des tickets.');
            } else {
                $entityManager->remove($categorie);
                $entityManager->flush();

                $this->addFlash('success', 'La catégorie a été supprimée.');
            }
        }

        return $this->redirectToRoute('app_categorie_index');
    }
}
