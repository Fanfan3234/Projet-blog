<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ArticleRepository;
use App\Form\ArticleType;
use App\Entity\Commentaire;
use App\Form\CommentaireType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

final class ArticleController extends AbstractController
{
    #[Route('/article', name: 'app_article')]
    public function index(): Response
    {
        return $this->render('article/index.html.twig', [
            'controller_name' => 'ArticleController',
        ]);
    }

    #[Route('/article/generate', name: 'article_generate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function generate(EntityManagerInterface $entityManager): Response
    {
        $article = new Article();
        $article->setTitre('Article de démonstration');
        $article->setTexte('Contenu généré pendant le TP.');
        $article->setPublie(true);
        $entityManager->persist($article);
        $entityManager->flush();
        $this->addFlash('success', 'Article créé.');
        return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
    }

    #[Route('/article/list', name: 'article_list')]
    public function list(ArticleRepository $repository): Response
    {
        return $this->render('article/list.html.twig', [
            'articles' => $repository->findBy(['publie' => true], ['date' => 'DESC']),
        ]);
    }

    #[Route('/article/search', name: 'article_recherche', methods: ['GET'])]
    public function rechercher(Request $req, ArticleRepository $articleRepo): Response
    {
        $motCle = trim((string) $req->query->get('q', ''));

        $resultatsRecherche = $motCle !== ''
            ? $articleRepo->rechercherParMotCle($motCle)
            : $articleRepo->findBy(['publie' => true], ['date' => 'DESC']);

        return $this->render('article/list.html.twig', [
            'articles' => $resultatsRecherche,
            'motCle' => $motCle,
        ]);
    }

    #[Route('/article/show/{id}', name: 'article_show', requirements: ['id' => '\d+'])]
    public function show(
        Article $article,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $commentaire = new Commentaire();
        $form = $this->createForm(CommentaireType::class, $commentaire);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // On associe directement l'objet $article déjà résolu par Symfony
            $commentaire->setArticle($article);

            $entityManager->persist($commentaire);
            $entityManager->flush();

            $this->addFlash('success', 'Votre commentaire a bien été ajouté.');

            return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
        }

        return $this->render('article/show.html.twig', [
            'article' => $article,
            'form' => $form,
        ]);
    }

    #[Route('/article/new', name: 'article_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        #[Autowire('%dossier_images_articles%')] string $dossierImages
    ): Response {
        $article = new Article();
        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $fichierImage */
            $fichierImage = $form->get('fichierImage')->getData();

            if ($fichierImage) {
                try {
                    $nomFichier = $this->sauvegarderImage($fichierImage, $slugger, $dossierImages);
                    $article->setImage($nomFichier);
                } catch (FileException) {
                    $this->addFlash('error', 'Erreur lors de l\'enregistrement de l\'image.');
                }
            }

            $entityManager->persist($article);
            $entityManager->flush();

            $this->addFlash('success', 'Article créé avec succès.');
            return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
        }

        return $this->render('article/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/article/edit/{id}', name: 'article_edit')]
    public function edit(
        Article $article,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        #[Autowire('%dossier_images_articles%')] string $dossierImages
    ): Response {
        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $fichierImage */
            $fichierImage = $form->get('fichierImage')->getData();

            if ($fichierImage) {
                try {
                    // Supprime l'ancienne image du disque si elle existe
                    if ($article->getImage()) {
                        $ancienChemin = $dossierImages . '/' . $article->getImage();
                        if (is_file($ancienChemin)) {
                            unlink($ancienChemin);
                        }
                    }

                    $nomFichier = $this->sauvegarderImage($fichierImage, $slugger, $dossierImages);
                    $article->setImage($nomFichier);
                } catch (FileException) {
                    $this->addFlash('error', 'Erreur lors de la mise à jour de l\'image.');
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Article mis à jour.');
            return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
        }

        return $this->render('article/edit.html.twig', [
            'form' => $form,
            'article' => $article,
        ]);
    }

    #[Route('/article/delete/{id}', name: 'article_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ARTICLE_ADMIN')]
    public function delete(
        Article $article,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('delete'.$article->getId(), $request->request->get('_token'))) {
            $entityManager->remove($article);
            $entityManager->flush();
            $this->addFlash('success', 'Article supprimé.');
        }
        return $this->redirectToRoute('article_list');
    }

    private function sauvegarderImage(
        UploadedFile $fichier,
        SluggerInterface $slugger,
        string $dossierCible
    ): string {
        $nomOriginal = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
        $nomSecurise = $slugger->slug($nomOriginal)->lower();
        $nouveauNom = $nomSecurise . '-' . uniqid() . '.' . $fichier->guessExtension();

        $fichier->move($dossierCible, $nouveauNom);

        return $nouveauNom;
    }
    

}
