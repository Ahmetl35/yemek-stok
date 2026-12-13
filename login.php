<?php

session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Kullanıcı adı ve şifre boş bırakılamaz.";
    } else {
        $file = __DIR__ . "/data/users.json";

        if (!file_exists($file)) {
            $error = "Kullanıcı verileri bulunamadı.";
        } else {
            $json = file_get_contents($file);
            $users = json_decode($json, true);

            if (!is_array($users)) {
                $users = [];
            }

            $foundUser = null;

            foreach ($users as $user) {
                if (($user["username"] ?? "") === $username) {
                    $foundUser = $user;
                    break;
                }
            }

            if ($foundUser && password_verify($password, $foundUser["password"])) {
                $_SESSION["user_id"] = $foundUser["id"];
                $_SESSION["username"] = $foundUser["username"];

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Kullanıcı adı veya şifre hatalı.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş - Yemek Üretimi ve Stok Planlama</title>
</head>
<body>

    <h1>Yemek Üretimi ve Stok Planlama</h1>

    <h2>Giriş Yap</h2>

    <?php if ($error !== ""): ?>
        <p><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="POST">
        <label for="username">Kullanıcı Adı:</label>
        <input type="text" id="username" name="username">

        <br><br>

        <label for="password">Şifre:</label>
        <input type="password" id="password" name="password">

        <br><br>

        <button type="submit">Giriş Yap</button>
    </form>

</body>
</html>