<?php

require_once "functions.php";

girisKontrol();

?>

<!DOCTYPE html>
<html lang="tr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Yönetim Paneli
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>

<body>

<main class="container">


    <div class="page-header">

        <div>

            <h1>
                Yönetim Paneli
            </h1>

            <p>
                Yemek üretimi ve stok planlama sistemi
            </p>

        </div>


        <a
            href="logout.php"
            class="link-button"
        >
            Çıkış Yap
        </a>

    </div>


    <section class="card">

        <h2>
            İşlemler
        </h2>


        <div class="menu">

            <a
                href="yemekler.php"
                class="menu-item"
            >
                Yemekler
            </a>


            <a
                href="malzemeler.php"
                class="menu-item"
            >
                Malzemeler
            </a>


            <a
                href="tarifler.php"
                class="menu-item"
            >
                Tarifler
            </a>


            <a
                href="stok.php"
                class="menu-item"
            >
                Stok
            </a>


            <a
                href="siparisler.php"
                class="menu-item"
            >
                Siparişler
            </a>


            <a
                href="alisveris.php"
                class="menu-item"
            >
                Alışveriş Listesi
            </a>

        </div>

    </section>


    <section class="card">

        <h2>
            Favori Bölüm
        </h2>

        <p>
            Sık kullandığınız bölümü kaydedebilirsiniz.
            Tercihiniz tarayıcıda localStorage ile saklanır.
        </p>


        <div class="form-group">

            <label for="favori-bolum">
                Favori bölümünüz
            </label>


            <select
                id="favori-bolum"
            >

                <option value="">
                    Bölüm seçin
                </option>

                <option value="yemekler.php">
                    Yemekler
                </option>

                <option value="malzemeler.php">
                    Malzemeler
                </option>

                <option value="tarifler.php">
                    Tarifler
                </option>

                <option value="stok.php">
                    Stok
                </option>

                <option value="siparisler.php">
                    Siparişler
                </option>

                <option value="alisveris.php">
                    Alışveriş Listesi
                </option>

            </select>

        </div>


        <button
            type="button"
            id="favori-kaydet"
            class="button"
        >
            Tercihi Kaydet
        </button>


        <a
            id="favori-git"
            href="#"
            class="link-button"
            style="display: none; margin-left: 10px;"
        >
            Favori Bölüme Git
        </a>


        <div
            id="favori-mesaj"
            style="margin-top: 15px;"
        ></div>

    </section>


</main>


<script src="js/app.js"></script>

</body>

</html>