<?php

namespace App\Controller\Admin;

use App\Entity\Book;
use App\Entity\Category;
use App\Entity\Comment;
use App\Enum\CommentStatus;
use App\Form\BookType;
use App\Form\CommentType;
use App\Repository\BookRepository;
use DateTimeImmutable;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/book')]
final class BookController extends AbstractController
{
    #[Route('', name: 'app_admin_book_index')]
    public function index(Request $request, BookRepository $bookRepository): Response
    {
        // 1️⃣ Get sort parameters from query
        $sort = $request->query->get('sort', 'title'); // default sort

        // 2️⃣ Validate sort field
        $allowedSortFields = ['title', 'isbn', 'editedAt', 'pageNumber'];
        if (!in_array($sort, $allowedSortFields)) {
            $sort = 'title';
        }
        $search = $request->query->get('search', null);

        // 3️⃣ Build query using repository
        $queryBuilder = $bookRepository->searchBooks($search, $sort);

        // 4️⃣ Create Pagerfanta paginator
        $pager = new Pagerfanta(new QueryAdapter($queryBuilder));
        $pager->setMaxPerPage(8);
        $pager->setCurrentPage($request->query->getInt('page', 1));

        // 5️⃣ Render template
        return $this->render('admin/book/index.html.twig', [
            'books' => $pager,
            'sort' => $sort,
            'search' => $search,
        ]);
    }

    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('/new', name: 'app_admin_book_new', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'app_admin_book_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(?Book $book, Request $request, EntityManagerInterface $manager): Response
    {
        $book ??= new Book();
        $form = $this->createForm(BookType::class, $book);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($book);
            $manager->flush();
            return $this->redirectToRoute('app_admin_book_show', ['id' => $book->getId()]);
        }
        return $this->render('admin/book/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/show/{id}', name: 'app_admin_book_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(?Book $book, Request $request, EntityManagerInterface $manager): Response
    {
        $user = $this->getUser();
        $comment = new Comment();
        $comment->setBook($book);
        $approvedComments = $book->getComments()->filter(function (Comment $comment) {
            return $comment->getStatus() === CommentStatus::Approved;
        });
        $categories = $book->getCategories();

        $form = $this->createForm(CommentType::class, $comment, ['method' => 'GET', 'user' => $user]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setCreatedAt(new DateTimeImmutable());
            $comment->setStatus(CommentStatus::Pending);
            if ($user) {
                $comment->setName($user->getUsername());
                $comment->setEmail($user->getEmail());
            }
            $manager->persist($comment);
            $manager->flush();
            $this->addFlash('success', 'Comment added');
            return $this->redirectToRoute('app_admin_book_show', ['id' => $book->getId()]);

        }

        return $this->render('admin/book/show.html.twig', [
            'book' => $book,
            'comment_form' => $form->createView(),
            'approved_comments' => $approvedComments,
            'categories' => $categories
        ]);

    }
}
