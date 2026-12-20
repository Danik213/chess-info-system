<?php
declare(strict_types=1);



define('ROOT_PATH', dirname(__DIR__));

require ROOT_PATH . '/app/helpers/functions.php';
require ROOT_PATH . '/app/helpers/validators.php';
require ROOT_PATH . '/app/services/RatingService.php';

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "  [OK]   {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}\n";
    }
}

function near(float $a, float $b, float $eps = 0.0001): bool
{
    return abs($a - $b) < $eps;
}

function section(string $title): void
{
    echo "\n{$title}\n";
}


section('Validators: username');
check('valid username', validate_username('good_name-1') === null);
check('too short', validate_username('ab') !== null);
check('cyrillic rejected', validate_username('Данило') !== null);
check('empty rejected', validate_username('') !== null);

section('Validators: email');
check('valid email', validate_email('user@example.com') === null);
check('invalid email', validate_email('not-an-email') !== null);
check('empty email', validate_email('') !== null);

section('Validators: password');
check('valid password', validate_password('Passw0rd1') === null);
check('too short', validate_password('short1') !== null);
check('no digit', validate_password('onlyletters') !== null);
check('no letter', validate_password('12345678') !== null);
check('too long (>72 bytes)', validate_password(str_repeat('a1', 40)) !== null);
check('confirm matches', validate_password_confirm('abc', 'abc') === null);
check('confirm differs', validate_password_confirm('abc', 'abd') !== null);

section('Validators: nickname');
check('valid nickname', validate_nickname('hikaru') === null);
check('too short nickname', validate_nickname('a') !== null);
check('space in nickname', validate_nickname('bad name') !== null);
check('empty optional', validate_nickname('', false) === null);
check('empty required', validate_nickname('', true) !== null);

section('Validators: date, list, range, length');
check('valid date', validate_date('2026-12-20', 'Дата') === null);
check('impossible date', validate_date('2026-02-30', 'Дата') !== null);
check('garbage date', validate_date('abc', 'Дата') !== null);
check('value in list', validate_in('admin', ['user', 'admin'], 'Роль') === null);
check('value not in list', validate_in('root', ['user', 'admin'], 'Роль') !== null);
check('int in range', validate_int_range('5', 'N', 1, 10) === null);
check('int above range', validate_int_range('11', 'N', 1, 10) !== null);
check('int not a number', validate_int_range('abc', 'N', 1, 10) !== null);
check('cyrillic length ok', validate_length('Клуб', 'Назва', 3, 80) === null);
check('cyrillic too short', validate_length('Кл', 'Назва', 3, 80) !== null);
check('too long', validate_length(str_repeat('я', 81), 'Назва', 3, 80) !== null);
check('collect_errors drops nulls', collect_errors(['a' => null, 'b' => 'err']) === ['b' => 'err']);


section('Helpers');
check('percent 215/420', near(percent(215, 420), 51.2));
check('percent with zero total', percent(5, 0) === 0.0);
check('result label white', result_label('1-0') === 'Перемога білих');
check('result label draw', result_label('1/2-1/2') === 'Нічия');
check('speed label', speed_label('blitz') === 'Бліц' && speed_label('x') === 'Інше');
check('role label', role_label('admin') === 'Адміністратор');
check('termination resign', termination_label('resign') === 'Здача');
check('termination chess.com', termination_label('checkmated') === 'Мат');
check('termination case-insensitive', termination_label('OutOfTime') === 'Перевищення часу');
check('termination unknown', termination_label('whatever') === '');
check('format_date', format_date('2026-11-02 18:10:00') === '02.11.2026 18:10');
check('format_date empty', format_date(null) === '');
check('XSS escaping', e('<script>alert("x")</script>') === '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;');


section('RatingService');

$candidates = [
    ['id' => 1, 'eco' => 'A00', 'name' => 'Rare one-sided', 'games' => 5, 'white_wins' => 5, 'draws' => 0, 'black_wins' => 0],
    ['id' => 2, 'eco' => 'C60', 'name' => 'Popular balanced', 'games' => 10, 'white_wins' => 5, 'draws' => 0, 'black_wins' => 5],
];
$shares = ['C' => 0.8, 'A' => 0.2];

$rec = RatingService::recommend($candidates, $shares, 5);

check('weights sum to 1', near(array_sum(RatingService::WEIGHTS), 1.0));
check('two candidates returned', count($rec) === 2);
check('best candidate first', ($rec[0]['id'] ?? 0) === 2);
check('Z of best = 1.0', near($rec[0]['z'], 1.0));
check('Z of second = 0.2875', near($rec[1]['z'], 0.2875));
check('limit respected', count(RatingService::recommend($candidates, $shares, 1)) === 1);
check('empty candidates', RatingService::recommend([], $shares, 5) === []);

$allInRange = true;
foreach ($rec as $r) {
    foreach (['f_popularity', 'f_style', 'f_balance', 'z'] as $k) {
        if ($r[$k] < 0 || $r[$k] > 1.0000001) {
            $allInRange = false;
        }
    }
}
check('all factors and Z within [0; 1]', $allInRange);


echo "\nPassed: {$passed}, failed: {$failed}\n";
exit($failed > 0 ? 1 : 0);