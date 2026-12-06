<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Statut;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }
    public function load(ObjectManager $manager): void
    {
        // Création des catégories
        $categories = [
            'Technique',
            'Facturation',
            'Compte utilisateur',
            'Autre'
        ];

        foreach ($categories as $nom) {
            $categorie = new Categorie();
            $categorie->setNom($nom);

            $manager->persist($categorie);
        }

        // Création des statuts
        $statuts = [
            'Nouveau',
            'En cours',
            'En attente',
            'Résolu',
            'Fermé'
        ];

        foreach ($statuts as $nom) {
            $statut = new Statut();
            $statut->setNom($nom);

            $manager->persist($statut);
        }
        // Création de l'administrateur
        $admin = new User();
        $admin->setEmail('admin@gestion-tickets.fr');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'Admin123!')
        );

        $manager->persist($admin);

        // Création d'un agent
        $agent = new User();
        $agent->setEmail('agent@gestion-tickets.fr');
        $agent->setRoles(['ROLE_USER']);
        $agent->setPassword(
            $this->passwordHasher->hashPassword($agent, 'Agent123!')
        );

        $manager->persist($agent);

        $manager->flush();
    }
}
