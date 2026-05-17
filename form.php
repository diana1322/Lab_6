<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Лабораторная 5 - Анкета разработчика</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        
        <!-- БЛОК АВТОРИЗАЦИИ -->
        <div class="auth-block">
            <?php if (!empty($_SESSION['login'])): ?>
                <p>Вы вошли как: <b><?php print htmlspecialchars($_SESSION['login']); ?></b></p>
                <form action="index.php" method="POST">
                    <button type="submit" name="logout" style="background-color: #d9534f;">Выйти</button>
                </form>
            <?php else: ?>
                <p><b>Вход для редактирования данных:</b></p>
                <form action="index.php" method="POST" style="display: flex; gap: 10px;">
                    <input type="text" name="login" placeholder="Логин" required>
                    <input type="password" name="password" placeholder="Пароль" required>
                    <button type="submit" name="do_login" style="background-color: #0275d8;">Войти</button>
                </form>
            <?php endif; ?>
        </div>

        <h2>Анкета разработчика</h2>
        
        <?php
        if (!empty($messages)) {
            foreach ($messages as $message) {
                print $message;
            }
        }
        ?>

        <form action="index.php" method="POST">
            <div class="form-group">
                <label>ФИО:</label>
                <input type="text" name="fio" class="<?php if ($errors['fio']) print 'input-error'; ?>" value="<?php print htmlspecialchars($values['fio']); ?>" />
            </div>

            <div class="form-group">
                <label>Телефон:</label>
                <input type="tel" name="tel" class="<?php if ($errors['tel']) print 'input-error'; ?>" value="<?php print htmlspecialchars($values['tel']); ?>" />
            </div>

            <div class="form-group">
                <label>E-mail:</label>
                <input type="email" name="email" class="<?php if ($errors['email']) print 'input-error'; ?>" value="<?php print htmlspecialchars($values['email']); ?>" />
            </div>

            <div class="form-group">
                <label>Дата рождения:</label>
                <input type="date" name="date" class="<?php if ($errors['date']) print 'input-error'; ?>" value="<?php print htmlspecialchars($values['date']); ?>" />
            </div>

            <div class="form-group">
                <label>Пол:</label>
                <div class="radio-group <?php if ($errors['gender']) print 'input-error'; ?>">
                    <label><input type="radio" name="gender" value="M" <?php if ($values['gender'] == 'M') print 'checked'; ?>> Мужской</label>
                    <label><input type="radio" name="gender" value="F" <?php if ($values['gender'] == 'F') print 'checked'; ?>> Женский</label>
                </div>
            </div>

            <div class="form-group">
                <label>Любимый язык программирования:</label>
                <select name="languages[]" multiple="multiple" size="5" class="<?php if ($errors['languages']) print 'input-error'; ?>">
                    <option value="1" <?php if (in_array('1', $values['languages'])) print 'selected'; ?>>Pascal</option>
                    <option value="2" <?php if (in_array('2', $values['languages'])) print 'selected'; ?>>C</option>
                    <option value="3" <?php if (in_array('3', $values['languages'])) print 'selected'; ?>>C++</option>
                    <option value="4" <?php if (in_array('4', $values['languages'])) print 'selected'; ?>>JavaScript</option>
                    <option value="5" <?php if (in_array('5', $values['languages'])) print 'selected'; ?>>PHP</option>
                    <option value="6" <?php if (in_array('6', $values['languages'])) print 'selected'; ?>>Python</option>
                    <option value="7" <?php if (in_array('7', $values['languages'])) print 'selected'; ?>>Java</option>
                </select>
            </div>

            <div class="form-group">
                <label>Биография:</label>
                <textarea name="bio" rows="4" class="<?php if ($errors['bio']) print 'input-error'; ?>"><?php print htmlspecialchars($values['bio']); ?></textarea>
            </div>

            <div class="form-group checkbox-group <?php if ($errors['agree']) print 'input-error'; ?>">
                <label><input type="checkbox" name="agree" value="1" <?php if ($values['agree'] == '1') print 'checked'; ?>> С контрактом ознакомлен(а)</label>
            </div>

            <button type="submit">Сохранить</button>
        </form>
    </div>
</body>
</html>