<?php

function jsonOku($dosya)
{
    if (!file_exists($dosya)) {
        return [];
    }

    $icerik = file_get_contents($dosya);

    if ($icerik === false || trim($icerik) === "") {
        return [];
    }

    $veri = json_decode($icerik, true);

    return is_array($veri) ? $veri : [];
}

function jsonYaz($dosya, $veri)
{
    $json = json_encode(
        $veri,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    return file_put_contents($dosya, $json) !== false;
}

function girisKontrol()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }
}