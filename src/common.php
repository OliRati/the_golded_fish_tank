<?php

if (file_exists('../../.env.php')) {
    // Get local configuration file
    require '../../.env.php';
} elseif (file_exists('../../.env.example.php')) {
    // Get sample configuration file
    require '../../.env.example.php';
}

session_name(SESSION_ID_COOKIE_NAME);
session_start();

// --- CSRF token: generate if missing ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function getDBConnection(): PDO
{
    $dsn = "mysql:host=" . DB_HOSTNAME . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, $options);
    } catch (PDOException $e) {
        error_log('Fatal Error connecting to database');
        die();
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    return $pdo;
}

function checkPassword(PDO $pdo, string $name, string $password)
{
    try {
        $sql = "SELECT `password`, `id_user` FROM `user` WHERE `active` = true AND `name` = :name;";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute([
            ':name' => $name
        ]);
    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return false;
    }

    if (!$state)
        return false;

    $user = $stmt->fetch();

    if (empty($user))
        return false;

    if (!password_verify($password, $user['password']))
        return false;

    $_SESSION['user_id'] = $user['id_user'];
    return true;
}

function getForumMessages(PDO $pdo)
{
    try {
        $sql = "SELECT m.message_date as date, u.name, m.question as message, m.response FROM `message` m
            JOIN `user` u
            ON m.id_user = u.id_user
            WHERE m.validation = 'yes' AND m.type = 'forum'
            ORDER BY m.message_date DESC;";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute();
    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return false;
    }

    if ($state) {
        $forums = $stmt->fetchAll();

        if (!empty($forums)) {
            return $forums;
        }
    }

    return [];
}

function addForumMessage(PDO $pdo, int $id_user, string $message)
{
    date_default_timezone_set('GMT');

    try {
        $sql = "INSERT INTO `message` ( `type`, `id_user`, `message_date`, `question`, `validation` ) VALUES
            ( :type, :id_user, :message_date, :question, :validation );";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute([
            ':type' => 'forum',
            ':id_user' => $id_user,
            ':message_date' => date("Y-m-d G:i:s"),
            ':question' => $message,
            ':validation' => 'no'
        ]);
    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return false;
    }

    if ($state)
        return true;

    return false;
}

function getReviewMessages(PDO $pdo)
{
    try {
        $sql = "SELECT m.message_date as date, u.name, m.question as message, m.response FROM `message` m
            JOIN `user` u
            ON m.id_user = u.id_user
            WHERE m.validation = 'yes' AND m.type = 'review'
            ORDER BY m.message_date DESC;";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute();
    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return [];
    }

    if ($state) {
        $reviews = $stmt->fetchAll();

        if (!empty($reviews)) {
            return $reviews;
        }
    }

    return [];
}

function addReviewMessage(PDO $pdo, int $id_user, string $message)
{
    date_default_timezone_set('GMT');

    try {
        $sql = "INSERT INTO `message` ( `type`, `id_user`, `message_date`, `question`, `validation` )
            VALUES ( :type, :id_user, :message_date, :question, :validation );";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute([
            ':type' => 'review',
            ':id_user' => $id_user,
            ':message_date' => date("Y-m-d G:i:s"),
            ':question' => $message,
            ':validation' => 'no'
        ]);
    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return false;
    }

    return $state;
}

function addContactForm(PDO $pdo, array $contactForm)
{
    date_default_timezone_set('GMT');

    try {
        $sql = "INSERT INTO `contact` ( `contact_date`, `name`, `email`, `phone`, `message`, `puballowed` )
            VALUES ( :contact_date, :name, :email, :phone, :message, :puballowed );";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute([
            ':contact_date' => date("Y-m-d G:i:s"),
            ':name' => $contactForm['name'],
            ':email' => $contactForm['email'],
            ':phone' => $contactForm['phone'],
            ':message' => $contactForm['message'],
            ':puballowed' => ($contactForm['puballowed'] === "true") ? '1' : '0'
        ]);

    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return false;
    }

    return $state;
}

function addUser(PDO $pdo, array $newUser)
{
    date_default_timezone_set('GMT');

    $password_hash = password_hash($newUser['password'], PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO `user` ( `name`, `email`, `password`, `creation_date`, `active`)
            VALUES ( :name, :email, :password, :creation_date, :active );";
        $stmt = $pdo->prepare($sql);
        $state = $stmt->execute([
            ':name' => $newUser['name'],
            ':email' => $newUser['email'],
            ':password' => $password_hash,
            ':creation_date' => date("Y-m-d G:i:s"),
            ':active' => 0
        ]);
    } catch (PDOException $e) {
        error_log('SQL Error [' . $e->getCode() . '] : ' . $e->getMessage());
        return false;
    }

    return $state;
}
