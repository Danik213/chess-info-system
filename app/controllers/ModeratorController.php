<?php
declare(strict_types=1);

class ModeratorController extends Controller
{
    
    public function index(): void
    {
        $config = require ROOT_PATH . '/config/app.php';
        $perPage = (int) $config['per_page'];

        $status = $this->query('status', 'visible');
        $status = in_array($status, ['visible', 'hidden', 'all'], true) ? $status : 'visible';

        $result = Comment::moderationList($status, $this->page(), $perPage);

        $pages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($this->page(), $pages);

        if ($page !== $this->page()) {
            $result = Comment::moderationList($status, $page, $perPage);
        }

        $this->render('moderator/index', [
            'comments' => $result['rows'],
            'total'    => $result['total'],
            'status'   => $status,
            'page'     => $page,
            'pages'    => $pages,
        ], 'Модерація');
    }

    public function hide(string $id): void
    {
        $this->setStatus((int) $id, 'hidden', 'Коментар приховано.');
    }

    public function show(string $id): void
    {
        $this->setStatus((int) $id, 'visible', 'Коментар знову видимий.');
    }

    private function setStatus(int $id, string $status, string $message): void
    {
        $comment = $this->findOr404(Comment::find($id));

        Comment::update((int) $comment['id'], ['status' => $status]);

        flash('success', $message);
        redirect_back('/moderator');
    }
}