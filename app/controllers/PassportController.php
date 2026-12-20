<?php
declare(strict_types=1);

class PassportController extends Controller
{
    public function index(): void
    {
        $this->render('passport/index', $this->data(), 'Шаховий паспорт');
    }

    
    public function print(): void
    {
        $data = $this->data();

        if ($data['report'] === null) {
            redirect('/passport');
        }

        extract($data, EXTR_SKIP);
        require APP_PATH . '/views/passport/print.php';
    }

   
    private function data(): array
    {
        $players = Player::forUser((int) Auth::id());
        $requested = $this->queryInt('player');

        $selected = null;

        foreach ($players as $p) {
            if ($requested > 0 && (int) $p['id'] === $requested) {
                $selected = $p;
            }
        }

        if ($requested > 0 && $selected === null) {
            $this->abort(404);
        }

        if ($selected === null && $players !== []) {
            $selected = $players[0];
        }

        $report = $selected !== null ? PassportService::build($selected) : null;

        return ['players' => $players, 'selected' => $selected, 'report' => $report];
    }
}