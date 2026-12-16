<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Commentaire;
use App\Entity\User;
use App\Repository\ArticleRepository;
use App\Repository\CommentaireRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
final class AdminController extends AbstractController
{
    // Gestion des utilisateurs

    #[Route('/users', name: 'bo_utilisateurs', methods: ['GET'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function gererUtilisateurs(UserRepository $userRepo): Response
    {
        $listeMembres = $userRepo->findBy([], ['id' => 'ASC']);

        return $this->render('admin/users.html.twig', [
            'membres' => $listeMembres,
        ]);
    }

    #[Route('/users/{id}/role', name: 'bo_utilisateur_role', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function modifierRole(
        User $membreCible,
        Request $req,
        EntityManagerInterface $em
    ): Response {
        $jeton = (string) $req->request->get('_csrf_token');

        if ($this->isCsrfTokenValid('role_membre_' . $membreCible->getId(), $jeton)) {
            $roleChoisi = (string) $req->request->get('role_attribue');
            $rolesAutorises = ['ROLE_USER', 'ROLE_ARTICLE_ADMIN', 'ROLE_COMM_ADMIN', 'ROLE_ADMIN'];

            if (in_array($roleChoisi, $rolesAutorises, true)) {
                $membreCible->setRoles($roleChoisi === 'ROLE_USER' ? [] : [$roleChoisi]);
                $em->flush();
                $this->addFlash('success', 'Les droits du compte ont été mis à jour.');
            }
        }

        return $this->redirectToRoute('bo_utilisateurs');
    }

    #[Route('/users/{id}/delete', name: 'bo_utilisateur_suppr', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function supprimerUtilisateur(
        User $membreCible,
        Request $req,
        EntityManagerInterface $em
    ): Response {
        if ($membreCible === $this->getUser() || in_array('ROLE_SUPER_ADMIN', $membreCible->getRoles(), true)) {
            $this->addFlash('error', 'Impossible de supprimer un compte Super Administrateur.');
            return $this->redirectToRoute('bo_utilisateurs');
        }

        $jeton = (string) $req->request->get('_csrf_token');
        if ($this->isCsrfTokenValid('suppr_membre_' . $membreCible->getId(), $jeton)) {
            $em->remove($membreCible);
            $em->flush();
            $this->addFlash('success', 'Compte utilisateur supprimé.');
        }

        return $this->redirectToRoute('bo_utilisateurs');
    }

    // Gestion des articles

    #[Route('/articles', name: 'bo_articles', methods: ['GET'])]
    #[IsGranted('ROLE_ARTICLE_ADMIN')]
    public function gererArticles(ArticleRepository $articleRepo): Response
    {
        $catalogueArticles = $articleRepo->findBy([], ['date' => 'DESC']);

        return $this->render('admin/articles.html.twig', [
            'catalogue' => $catalogueArticles,
        ]);
    }

    #[Route('/articles/{id}/delete', name: 'bo_article_suppr', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ARTICLE_ADMIN')]
    public function supprimerArticle(
        Article $articleCible,
        Request $req,
        EntityManagerInterface $em
    ): Response {
        $jeton = (string) $req->request->get('_csrf_token');
        if ($this->isCsrfTokenValid('suppr_art_bo_' . $articleCible->getId(), $jeton)) {
            $em->remove($articleCible);
            $em->flush();
            $this->addFlash('success', 'Article supprimé depuis le panneau d’administration.');
        }

        return $this->redirectToRoute('bo_articles');
    }

    // Gestion des commentaires

    #[Route('/comments', name: 'bo_commentaires', methods: ['GET'])]
    #[IsGranted('ROLE_COMM_ADMIN')]
    public function gererCommentaires(CommentaireRepository $commRepo): Response
    {
        $filCommentaires = $commRepo->findBy([], ['date' => 'DESC']);

        return $this->render('admin/comments.html.twig', [
            'filCommentaires' => $filCommentaires,
        ]);
    }

    #[Route('/comments/{id}/toggle', name: 'bo_commentaire_basculer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_COMM_ADMIN')]
    public function basculerPublicationCommentaire(
        Commentaire $commCible,
        Request $req,
        EntityManagerInterface $em
    ): Response {
        $jeton = (string) $req->request->get('_csrf_token');
        if ($this->isCsrfTokenValid('bascule_comm_' . $commCible->getId(), $jeton)) {
            $commCible->setPublie(!$commCible->isPublie());
            $em->flush();
            $this->addFlash('success', 'Statut de publication du commentaire modifié.');
        }

        return $this->redirectToRoute('bo_commentaires');
    }

    #[Route('/comments/{id}/delete', name: 'bo_commentaire_suppr', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_COMM_ADMIN')]
    public function supprimerCommentaire(
        Commentaire $commCible,
        Request $req,
        EntityManagerInterface $em
    ): Response {
        $jeton = (string) $req->request->get('_csrf_token');
        if ($this->isCsrfTokenValid('suppr_comm_' . $commCible->getId(), $jeton)) {
            $em->remove($commCible);
            $em->flush();
            $this->addFlash('success', 'Commentaire supprimé.');
        }

        return $this->redirectToRoute('bo_commentaires');
    }
}