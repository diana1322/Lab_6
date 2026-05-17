<?php
/**
 * Лабораторная работа №6.
 */

// --- ПОДКЛЮЧЕНИЕ К БАЗЕ ДАННЫХ ---
$host = 'localhost';
$dbname = 'u82363';   // Мой логин
$user = 'u82363';     
$pass = '3516115';

try {
    // Подключаюсь к БД через PDO
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION 
    ]);
} catch (PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

// --- HTTP-АВТОРИЗАЦИЯ ИЗ ТАБЛИЦЫ БД (на 1 балл) ---
$is_auth = false;

// Проверяю, ввел ли пользователь данные в сплывающее окно
if (!empty($_SERVER['PHP_AUTH_USER']) && !empty($_SERVER['PHP_AUTH_PW'])) {
    $auth_user = $_SERVER['PHP_AUTH_USER'];
    $auth_pw = $_SERVER['PHP_AUTH_PW'];

    // Ищу админа в таблице admin_users, которую я создала в консоли
    $stmt = $db->prepare("SELECT pass_hash FROM admin_users WHERE login = ?");
    $stmt->execute([$auth_user]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    // Если админ найден и хэш введенного пароля совпадает с хэшем из БД
    if ($admin && md5($auth_pw) === $admin['pass_hash']) {
        $is_auth = true; // Авторизация успешна!
    }
}

// Если данные неверные или их нет — выкидываю окно авторизации
if (!$is_auth) {
    header('HTTP/1.1 401 Unauthorized');
    header('WWW-Authenticate: Basic realm="Admin Area"');
    print('<h1>401 Требуется авторизация</h1>');
    exit();
}

// --- УДАЛЕНИЕ ДАННЫХ (на 1 балл) ---
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    try {
        $db->beginTransaction(); // Запускаю транзакцию для безопасного удаления
        $db->prepare("DELETE FROM application_languages WHERE app_id = ?")->execute([$del_id]);
        $db->prepare("DELETE FROM application WHERE id = ?")->execute([$del_id]);
        $db->commit();
        header("Location: admin.php"); // Обновляю страницу
        exit();
    } catch (PDOException $e) {
        $db->rollBack();
        die("Ошибка удаления: " . $e->getMessage());
    }
}

// --- СОХРАНЕНИЕ ОТРЕДАКТИРОВАННЫХ ДАННЫХ (на 2 балла) ---
if (isset($_POST['edit_save'])) {
    $edit_id = intval($_POST['id']);
    $fio = $_POST['fio'];
    $email = $_POST['email'];
    
    // Для простоты (KISS) редактируем только самые важные поля
    $stmt = $db->prepare("UPDATE application SET fio = ?, email = ? WHERE id = ?");
    $stmt->execute([$fio, $email, $edit_id]);
    header("Location: admin.php");
    exit();
}

// --- ПОЛУЧЕНИЕ СТАТИСТИКИ (на 1 балл) ---
// Делаю сложный JOIN запрос, чтобы посчитать, сколько человек выбрали каждый язык
$stats_stmt = $db->query("
    SELECT l.name, COUNT(al.app_id) as count 
    FROM languages l 
    LEFT JOIN application_languages al ON l.id = al.lang_id 
    GROUP BY l.id
");
$stats = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

// --- ПОЛУЧЕНИЕ ВСЕХ ПОЛЬЗОВАТЕЛЕЙ (на 1 балл) ---
$users_stmt = $db->query("SELECT * FROM application");
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админка</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; padding: 20px; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px;}
        h1, h2 { color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f2f2f2; }
        .btn { padding: 5px 10px; text-decoration: none; color: white; border-radius: 3px; font-size: 14px; border: none; cursor: pointer;}
        .btn-del { background: #d9534f; }
        .btn-edit { background: #f0ad4e; }
        .btn-save { background: #5cb85c; margin-top: 10px;}
        input[type="text"] { padding: 5px; width: 100%; box-sizing: border-box; }
    </style>
</head>
<body>

<div class="container">
    <h1>Панель администратора</h1>
    
    <!-- ВЫВОД СТАТИСТИКИ -->
    <h2>Статистика по языкам программирования</h2>
    <table>
        <tr><th>Язык</th><th>Количество пользователей</th></tr>
        <?php foreach ($stats as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['count']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<!-- ФОРМА РЕДАКТИРОВАНИЯ (Показывается, если нажали кнопку "Редактировать") -->
<?php if (isset($_GET['edit_id'])): 
    $e_id = intval($_GET['edit_id']);
    $e_stmt = $db->prepare("SELECT * FROM application WHERE id = ?");
    $e_stmt->execute([$e_id]);
    $edit_user = $e_stmt->fetch(PDO::FETCH_ASSOC);
?>
<div class="container" style="border: 2px solid #f0ad4e;">
    <h2>Редактирование пользователя ID: <?= $e_id ?></h2>
    <form method="POST" action="admin.php">
        <input type="hidden" name="id" value="<?= $e_id ?>">
        <p>ФИО: <input type="text" name="fio" value="<?= htmlspecialchars($edit_user['fio']) ?>" required></p>
        <p>Email: <input type="text" name="email" value="<?= htmlspecialchars($edit_user['email']) ?>" required></p>
        <button type="submit" name="edit_save" class="btn btn-save">Сохранить изменения</button>
        <a href="admin.php" class="btn" style="background:#ccc; color:#333; margin-left:10px;">Отмена</a>
    </form>
</div>
<?php endif; ?>

<div class="container">
    <h2>Отправленные анкеты</h2>
    <table>
        <tr>
            <th>ID</th><th>ФИО</th><th>Телефон</th><th>Email</th><th>Действия</th>
        </tr>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['id']) ?></td>
                <td><?= htmlspecialchars($user['fio']) ?></td>
                <td><?= htmlspecialchars($user['phone']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td>
                    <a href="admin.php?edit_id=<?= $user['id'] ?>" class="btn btn-edit">Редакт.</a>
                    <a href="admin.php?delete_id=<?= $user['id'] ?>" class="btn btn-del" onclick="return confirm('Удалить?');">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>