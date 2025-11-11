<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('admin/category')]
final class CategoryController extends AbstractController
{
    #[Route('', name: 'app_admin_category_index')]
    public function index(Request $request, CategoryRepository $categoryRepository): Response
    {
        $categories = Pagerfanta::createForCurrentPageWithMaxPerPage(
            new QueryAdapter($categoryRepository->findAllCategories()),
            $request->query->get('page', 1),
            10
        );

        return $this->render('admin/category/index.html.twig', [
            'controller_name' => 'CategoryController',
            'categories' => $categories,
        ]);
    }

    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('/new', name: 'app_admin_category_new', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'app_admin_category_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(?Category $category, Request $request, EntityManagerInterface $manager): Response
    {
        $category ??= new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($category);
            $manager->flush();
            return $this->redirectToRoute('app_admin_category_show', ['id' => $category->getId()]);
        }
        return $this->render('admin/category/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/show/{id}', name: 'app_admin_category_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(?Category $category, EntityManagerInterface $manager): Response
    {
        $books = $category->getBook();
        return $this->render('admin/category/show.html.twig', [
            'category' => $category,
            'books' => $books,
        ]);
    }
}
