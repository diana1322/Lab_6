<?php
// Обязательно стартуем сессию первой строкой
session_start();
header('Content-Type: text/html; charset=UTF-8');

// Настройки БД (твои данные)
$db_user = 'u82363';
$db_pass = '3516115';
$db_name = 'u82363';

try {
    $db = new PDO("mysql:host=localhost;dbname=$db_name", $db_user, $db_pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    die('Ошибка БД: ' . $e->getMessage());
}

// === ОБРАБОТКА POST ЗАПРОСА ===
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 1. Обработка выхода из аккаунта
    if (isset($_POST['logout'])) {
        session_destroy();
        header('Location: index.php');
        exit();
    }

    // 2. Обработка входа (Логин)
    if (isset($_POST['do_login'])) {
        $login = trim($_POST['login']);
        $password = trim($_POST['password']);

        $stmt = $db->prepare("SELECT id, pass_hash FROM application WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Проверяем пароль
        if ($user && password_verify($password, $user['pass_hash'])) {
            $_SESSION['login'] = $login;
            $_SESSION['uid'] = $user['id'];
        } else {
            setcookie('login_error', '1', time() + 5);
        }
        header('Location: index.php');
        exit();
    }

    // 3. Сохранение/Обновление анкеты
    $errors = FALSE;

    // Валидация (как в лабе 4)
    if (empty($_POST['fio']) || !preg_match('/^[a-zA-Zа-яА-ЯёЁ\s]{1,150}$/u', $_POST['fio'])) {
        setcookie('fio_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['tel']) || !preg_match('/^\+?\d{10,15}$/', $_POST['tel'])) {
        setcookie('tel_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['email']) || !preg_match('/^[\w\.-]+@[\w\.-]+\.\w+$/', $_POST['email'])) {
        setcookie('email_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['date'])) {
        setcookie('date_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['gender']) || !in_array($_POST['gender'], ['M', 'F'])) {
        setcookie('gender_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['languages']) || !is_array($_POST['languages'])) {
        setcookie('languages_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['bio'])) {
        setcookie('bio_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }
    if (empty($_POST['agree'])) {
        setcookie('agree_error', '1', time() + 24 * 60 * 60); $errors = TRUE;
    }

    // Сохраняем значения в куки на год (для неавторизованных)
    $one_year = time() + 365 * 24 * 60 * 60;
    setcookie('fio_value', $_POST['fio'] ?? '', $one_year);
    setcookie('tel_value', $_POST['tel'] ?? '', $one_year);
    setcookie('email_value', $_POST['email'] ?? '', $one_year);
    setcookie('date_value', $_POST['date'] ?? '', $one_year);
    setcookie('gender_value', $_POST['gender'] ?? '', $one_year);
    setcookie('languages_value', json_encode($_POST['languages'] ?? []), $one_year);
    setcookie('bio_value', $_POST['bio'] ?? '', $one_year);
    setcookie('agree_value', $_POST['agree'] ?? '', $one_year);

    if ($errors) {
        header('Location: index.php');
        exit();
    }

    // Если ошибок нет, удаляем куки ошибок
    setcookie('fio_error', '', 100000); setcookie('tel_error', '', 100000);
    setcookie('email_error', '', 100000); setcookie('date_error', '', 100000);
    setcookie('gender_error', '', 100000); setcookie('languages_error', '', 100000);
    setcookie('bio_error', '', 100000); setcookie('agree_error', '', 100000);

    // Работа с Базой Данных
    if (empty($_SESSION['login'])) {
        // НОВЫЙ ПОЛЬЗОВАТЕЛЬ -> INSERT + Генерация пароля
        $login = 'user_' . rand(1000, 9999);
        $password = rand(100000, 999999);
        $pass_hash = password_hash($password, PASSWORD_DEFAULT);

        setcookie('new_login', $login, time() + 60);
        setcookie('new_pass', $password, time() + 60);

        $stmt = $db->prepare("INSERT INTO application (fio, phone, email, bdate, gender, bio, contract, login, pass_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['fio'], $_POST['tel'], $_POST['email'], $_POST['date'], $_POST['gender'], $_POST['bio'], $_POST['agree'], $login, $pass_hash]);
        $app_id = $db->lastInsertId();

        $stmt_lang = $db->prepare("INSERT INTO application_languages (app_id, lang_id) VALUES (?, ?)");
        foreach ($_POST['languages'] as $lang_id) {
            $stmt_lang->execute([$app_id, $lang_id]);
        }
    } else {
        // АВТОРИЗОВАННЫЙ ПОЛЬЗОВАТЕЛЬ -> UPDATE
        $uid = $_SESSION['uid'];
        $stmt = $db->prepare("UPDATE application SET fio=?, phone=?, email=?, bdate=?, gender=?, bio=?, contract=? WHERE id=?");
        $stmt->execute([$_POST['fio'], $_POST['tel'], $_POST['email'], $_POST['date'], $_POST['gender'], $_POST['bio'], $_POST['agree'], $uid]);

        // Обновляем языки
        $db->prepare("DELETE FROM application_languages WHERE app_id = ?")->execute([$uid]);
        $stmt_lang = $db->prepare("INSERT INTO application_languages (app_id, lang_id) VALUES (?, ?)");
        foreach ($_POST['languages'] as $lang_id) {
            $stmt_lang->execute([$uid, $lang_id]);
        }
    }

    setcookie('save', '1');
    header('Location: index.php');
    exit();
}

// === ОБРАБОТКА GET ЗАПРОСА ===
$messages = [];

if (!empty($_COOKIE['new_login'])) {
    $messages[] = '<div class="success"><b>Успешно!</b><br>Ваш логин: ' . htmlspecialchars($_COOKIE['new_login']) . '<br>Ваш пароль: ' . htmlspecialchars($_COOKIE['new_pass']) . '</div>';
    setcookie('new_login', '', 100000); setcookie('new_pass', '', 100000);
}
if (!empty($_COOKIE['save'])) {
    setcookie('save', '', 100000);
    $messages[] = '<div class="success">Данные успешно сохранены!</div>';
}
if (!empty($_COOKIE['login_error'])) {
    setcookie('login_error', '', 100000);
    $messages[] = '<div class="error">Неверный логин или пароль!</div>';
}

$errors = [
    'fio' => !empty($_COOKIE['fio_error']),
    'tel' => !empty($_COOKIE['tel_error']),
    'email' => !empty($_COOKIE['email_error']),
    'date' => !empty($_COOKIE['date_error']),
    'gender' => !empty($_COOKIE['gender_error']),
    'languages' => !empty($_COOKIE['languages_error']),
    'bio' => !empty($_COOKIE['bio_error']),
    'agree' => !empty($_COOKIE['agree_error'])
];

if ($errors['fio']) { $messages[] = '<div class="error">Ошибка: Проверьте правильность ввода ФИО.</div>'; setcookie('fio_error', '', 100000); }
if ($errors['tel']) { $messages[] = '<div class="error">Ошибка: Проверьте правильность ввода телефона.</div>'; setcookie('tel_error', '', 100000); }

// Заполнение формы значениями
$values = [];
if (!empty($_SESSION['login'])) {
    // Берем из БД
    $stmt = $db->prepare("SELECT * FROM application WHERE id = ?");
    $stmt->execute([$_SESSION['uid']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $values = [
        'fio' => $user['fio'], 'tel' => $user['phone'], 'email' => $user['email'],
        'date' => $user['bdate'], 'gender' => $user['gender'], 'bio' => $user['bio'], 'agree' => $user['contract']
    ];
    $stmt_lang = $db->prepare("SELECT lang_id FROM application_languages WHERE app_id = ?");
    $stmt_lang->execute([$_SESSION['uid']]);
    $values['languages'] = $stmt_lang->fetchAll(PDO::FETCH_COLUMN);
} else {
    // Берем из куки
    $values = [
        'fio' => $_COOKIE['fio_value'] ?? '', 'tel' => $_COOKIE['tel_value'] ?? '', 'email' => $_COOKIE['email_value'] ?? '',
        'date' => $_COOKIE['date_value'] ?? '', 'gender' => $_COOKIE['gender_value'] ?? '', 'bio' => $_COOKIE['bio_value'] ?? '',
        'agree' => $_COOKIE['agree_value'] ?? '', 'languages' => empty($_COOKIE['languages_value']) ? [] : json_decode($_COOKIE['languages_value'], true)
    ];
}

include('form.php');
?>