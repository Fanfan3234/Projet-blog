<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ARTICLE_ADMIN')]
final class CategoryController extends AbstractController
{
    #[Route('', name: 'bo_categories', methods: ['GET'])]
    public function index(CategoryRepository $catRepo): Response
    {
        return $this->render('category/index.html.twig', [
            'listeCategories' => $catRepo->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'bo_categorie_nouvelle', methods: ['GET', 'POST'])]
    public function creer(Request $req, EntityManagerInterface $em): Response
    {
        $nouvelleCat = new Category();
        $formCategorie = $this->createForm(CategoryType::class, $nouvelleCat);
        $formCategorie->handleRequest($req);

        if ($formCategorie->isSubmitted() && $formCategorie->isValid()) {
            $em->persist($nouvelleCat);
            $em->flush();

            $this->addFlash('success', 'Catégorie créée avec succès.');
            return $this->redirectToRoute('bo_categories');
        }

        return $this->render('category/form.html.twig', [
            'formCategorie' => $formCategorie,
            'titrePage' => 'Nouvelle catégorie',
        ]);
    }

    #[Route('/{id}/edit', name: 'bo_categorie_modifier', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Category $categorieCible, Request $req, EntityManagerInterface $em): Response
    {
        $formCategorie = $this->createForm(CategoryType::class, $categorieCible);
        $formCategorie->handleRequest($req);

        if ($formCategorie->isSubmitted() && $formCategorie->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Catégorie mise à jour.');
            return $this->redirectToRoute('bo_categories');
        }

        return $this->render('category/form.html.twig', [
            'formCategorie' => $formCategorie,
            'titrePage' => 'Modifier la catégorie',
        ]);
    }

    #[Route('/{id}/delete', name: 'bo_categorie_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Category $categorieCible, Request $req, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('suppr_cat_' . $categorieCible->getId(), $req->request->get('_token'))) {
            if ($categorieCible->getArticles()->count() > 0) {
                $this->addFlash('error', 'Impossible de supprimer une catégorie encore associée à des articles.');
                return $this->redirectToRoute('bo_categories');
            }

            $em->remove($categorieCible);
            $em->flush();
            $this->addFlash('success', 'Catégorie supprimée.');
        }

        return $this->redirectToRoute('bo_categories');
    }
}