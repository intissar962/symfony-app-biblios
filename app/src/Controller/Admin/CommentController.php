<?php

namespace App\Controller\Admin;

use App\Entity\Comment;
use App\Enum\CommentStatus;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Pagerfanta;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('admin/comment')]
final class CommentController extends AbstractController
{
    #[IsGranted('IS_AUTHENTICATED')]
    #[Route('', name: 'app_admin_comment_index')]
    public function index(Request $request, CommentRepository $commentRepository): Response
    {
        $comments = Pagerfanta::createForCurrentPageWithMaxPerPage(
            new QueryAdapter($commentRepository->findAllComments()),
            $request->query->get('page', 1),
            10
        );
        return $this->render('admin/comment/index.html.twig', [
            'controller_name' => 'CommentController',
            'comments' => $comments,
        ]);
    }

    #[Route('/admin/comment/{id}/approve', name: 'app_admin_comment_approve', methods: ['POST'])]
    public function approve(Comment $comment, EntityManagerInterface $em): Response
    {
        $comment->setStatus(CommentStatus::Approved);
        $comment->setPublishedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Comment approved.');
        return $this->redirectToRoute('app_admin_comment_index');
    }

    #[Route('/admin/comment/{id}/reject', name: 'app_admin_comment_reject', methods: ['POST'])]
    public function reject(Comment $comment, EntityManagerInterface $em): Response
    {
        $comment->setStatus(CommentStatus::Rejected);
        $em->flush();

        $this->addFlash('success', 'Comment rejected.');
        return $this->redirectToRoute('app_admin_comment_index');
    }

}
