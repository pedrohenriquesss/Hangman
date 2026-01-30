<?php
session_start();

/* log-out */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

/* reset game */
if (isset($_GET['reset'])) {
    unset(
        $_SESSION['word'],
        $_SESSION['category'],
        $_SESSION['difficulty'],
        $_SESSION['guessed'],
        $_SESSION['attempts']
    );
    header("Location: index.php");
    exit;
}

/* database */
$pdo = new PDO(
    "mysql:host=localhost;dbname=hangman;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

/* config */
$maxAttempts = 8;
$error = null;

$difficultyPoints = [
    'Easy' => 10,
    'Medium' => 20,
    'Hard' => 30
];

/* player */
if (isset($_POST['player_name'])) {
    $name = trim($_POST['player_name']);

    // check if player already exists
    $stmt = $pdo->prepare("SELECT id FROM players WHERE name = ?");
    $stmt->execute([$name]);
    $player = $stmt->fetch();

    if ($player) {
        // existing player
        $_SESSION['player_id'] = $player['id'];
        $_SESSION['player_name'] = $name;
    } else {
        // new player
        $stmt = $pdo->prepare("INSERT INTO players (name) VALUES (?)");
        $stmt->execute([$name]);

        $_SESSION['player_id'] = $pdo->lastInsertId();
        $_SESSION['player_name'] = $name;
    }
}

/* start game */
if (isset($_POST['category'], $_POST['difficulty'])) {

    $stmt = $pdo->prepare(
        "SELECT * FROM words
         WHERE category = ? AND difficulty = ?
         ORDER BY RAND() LIMIT 1"
    );
    $stmt->execute([$_POST['category'], $_POST['difficulty']]);
    $word = $stmt->fetch();

    if (!$word) {
        $error = "No words available for this category and difficulty.";
    } else {
        $_SESSION['word'] = strtoupper($word['word']);
        $_SESSION['category'] = $word['category'];
        $_SESSION['difficulty'] = $word['difficulty'];
        $_SESSION['guessed'] = [];
        $_SESSION['attempts'] = 0;
    }
}

/* guess */
if (isset($_GET['letter']) && isset($_SESSION['word'])) {
    $l = $_GET['letter'];

    if (!in_array($l, $_SESSION['guessed'])) {
        $_SESSION['guessed'][] = $l;

        if (strpos($_SESSION['word'], $l) === false) {
            $_SESSION['attempts']++;
        }
    }

    header("Location: index.php");
    exit;
}

/* build word */
$displayWord = '';
$won = $lost = false;

if (isset($_SESSION['word'])) {
    foreach (str_split($_SESSION['word']) as $c) {
        $displayWord .= in_array($c, $_SESSION['guessed']) ? "$c " : "_ ";
    }

    $won  = str_replace(' ', '', $displayWord) === $_SESSION['word'];
    $lost = $_SESSION['attempts'] >= $maxAttempts;

    if (
        $won &&
        isset($_SESSION['difficulty']) &&
        isset($difficultyPoints[$_SESSION['difficulty']])
    ) {
        $points = $difficultyPoints[$_SESSION['difficulty']];
        $pdo->prepare(
            "UPDATE players SET points = points + ? WHERE id = ?"
        )->execute([$points, $_SESSION['player_id']]);
    }
}

/* categories */
$categories = $pdo->query(
    "SELECT DISTINCT category FROM words"
)->fetchAll(PDO::FETCH_COLUMN);

include 'game.html';
