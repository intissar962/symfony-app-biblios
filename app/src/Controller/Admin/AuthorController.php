<?php

namespace App\Controller\Admin;

use App\Entity\Author;
use App\Form\AuthorType;
use App\Repository\AuthorRepository;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/author')]
final class AuthorController extends AbstractController
{
    /**
     * @throws \Exception
     */
    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('', name: 'app_admin_author_index')]
    public function index(Request $request, AuthorRepository $authorRepository): Response
    {
        $authors = Pagerfanta::createForCurrentPageWithMaxPerPage(
            new QueryAdapter($authorRepository->findAllAuthors()),
            $request->query->get('page', 1),
            10
        );
        return $this->render('admin/author/index.html.twig', [
            'controller_name' => 'Admin/AuthorController',
            'authors' => $authors,
        ]);
    }
    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('/new', name: 'app_admin_author_new', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'app_admin_author_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(?Author $author, Request $request, EntityManagerInterface $manager): Response
    {
        if ($author === null) {
            $this->denyAccessUnlessGranted('ROLE_ADMIN');
        }
        $author ??= new Author();
        $form = $this->createForm(AuthorType::class, $author);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($author);
            $manager->flush();
            return $this->redirectToRoute('app_admin_author_show', ['id' => $author->getId()]);
        }
        return $this->render('admin/author/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('/show/{id}', name: 'app_admin_author_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(?Author $author): Response
    {
        return $this->render('admin/author/show.html.twig', [
            'author' => $author,
        ]);
    }

    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('/{id}/delete', name: 'app_admin_author_delete', requirements: ['id' => '\d+'], methods: ['GET', 'DELETE'])]
    public function delete(Author $author, Request $request, EntityManagerInterface $manager): Response
    {
        $manager->remove($author);
        $manager->flush();
        $this->addFlash('success', 'Author deleted successfully.');

        return $this->redirectToRoute('app_admin_author_index');
    }
}
