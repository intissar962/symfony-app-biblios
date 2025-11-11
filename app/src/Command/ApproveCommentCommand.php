<?php
declare(strict_types=1);

namespace App\Command;

use App\Entity\Comment;
use App\Enum\CommentStatus;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:approve-comment',
    description: 'Approve a comment by ID',
)]
class ApproveCommentCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('id', InputArgument::REQUIRED, 'ID of the comment to approve')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $id = $input->getArgument('id');
        $comment = $this->entityManager->getRepository(Comment::class)->find($id);

        if ($id) {
            $io->note(sprintf('You passed an argument: %s', $id));
        }

        if (!$comment) {
            $io->error("Comment with ID $id not found.");
            return Command::FAILURE;
        }
        $comment->setStatus(CommentStatus::Approved);
        $comment->setPublishedAt(new DateTimeImmutable());
        $this->entityManager->persist($comment);
        $this->entityManager->flush();

        $io->success("Comment with ID $id has been approved.");

        return Command::SUCCESS;
    }
}
