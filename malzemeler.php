<?php

require_once "functions.php";

girisKontrol();

$dosya = __DIR__ . "/data/malzemeler.json";

$mesaj = "";
$hata = "";



$hamMalzemeler = jsonOku($dosya);


$malzemeler = [];
$degisti = false;

foreach ($hamMalzemeler as $malzeme) {

    $kayit = [
        "id" => (int)($malzeme["id"] ?? 0),
        "ad" => trim($malzeme["ad"] ?? "")
    ];

    if (
        $kayit["id"] <= 0 ||
        $kayit["ad"] === ""
    ) {
        $degisti = true;
        continue;
    }

    $malzemeler[] = $kayit;

    if (
        isset($malzeme["miktar"]) ||
        isset($malzeme["birim"]) ||
        array_keys($malzeme) !== ["id", "ad"]
    ) {
        $degisti = true;
    }
}


if ($degisti) {

    jsonYaz(
        $dosya,
        $malzemeler
    );
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "ekle"
) {

    $ad = trim($_POST["ad"] ?? "");


    if ($ad === "") {

        $hata =
            "Malzeme adı boş bırakılamaz.";

    } else {

        /*
         * Aynı isimli malzeme olmasın.
         */

        $ayni = false;

        foreach ($malzemeler as $malzeme) {

            if (
                mb_strtolower(
                    $malzeme["ad"]
                ) ===
                mb_strtolower($ad)
            ) {

                $ayni = true;
                break;
            }
        }


        if ($ayni) {

            $hata =
                "Bu malzeme zaten kayıtlı.";

        } else {

            $yeniId = 1;


            foreach ($malzemeler as $malzeme) {

                if (
                    (int)$malzeme["id"]
                    >= $yeniId
                ) {

                    $yeniId =
                        (int)$malzeme["id"] + 1;
                }
            }


            $malzemeler[] = [

                "id" =>
                    $yeniId,

                "ad" =>
                    $ad
            ];


            if (
                jsonYaz(
                    $dosya,
                    $malzemeler
                )
            ) {

                $mesaj =
                    "Malzeme başarıyla eklendi.";

            } else {

                $hata =
                    "Malzeme kaydedilemedi.";
            }
        }
    }
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "sil"
) {

    $id =
        (int)($_POST["id"] ?? 0);


    $yeniListe = [];

    $bulundu = false;


    foreach ($malzemeler as $malzeme) {

        if (
            (int)$malzeme["id"]
            === $id
        ) {

            $bulundu = true;

            continue;
        }


        $yeniListe[] =
            $malzeme;
    }


    if (!$bulundu) {

        $hata =
            "Silinecek malzeme bulunamadı.";

    } elseif (
        jsonYaz(
            $dosya,
            $yeniListe
        )
    ) {

        $malzemeler =
            $yeniListe;

        $mesaj =
            "Malzeme başarıyla silindi.";

    } else {

        $hata =
            "Malzeme silinemedi.";
    }
}



if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "guncelle"
) {

    $id =
        (int)($_POST["id"] ?? 0);

    $ad =
        trim($_POST["ad"] ?? "");


    if ($ad === "") {

        $hata =
            "Malzeme adı boş bırakılamaz.";

    } else {

        /*
         * Aynı isimli başka malzeme var mı?
         */

        $ayni = false;

        foreach ($malzemeler as $malzeme) {

            if (
                (int)$malzeme["id"] !== $id &&
                mb_strtolower(
                    $malzeme["ad"]
                ) ===
                mb_strtolower($ad)
            ) {

                $ayni = true;
                break;
            }
        }


        if ($ayni) {

            $hata =
                "Bu isimde başka bir malzeme zaten kayıtlı.";

        } else {

            $bulundu = false;


            foreach (
                $malzemeler
                as &$malzeme
            ) {

                if (
                    (int)$malzeme["id"]
                    === $id
                ) {

                    $malzeme["ad"] =
                        $ad;

                    $bulundu = true;

                    break;
                }
            }


            unset($malzeme);


            if (!$bulundu) {

                $hata =
                    "Güncellenecek malzeme bulunamadı.";

            } elseif (
                jsonYaz(
                    $dosya,
                    $malzemeler
                )
            ) {

                $mesaj =
                    "Malzeme başarıyla güncellendi.";

            } else {

                $hata =
                    "Malzeme güncellenemedi.";
            }
        }
    }
}



$duzenlenecekMalzeme = null;


if (isset($_GET["edit"])) {

    $editId =
        (int)$_GET["edit"];


    foreach ($malzemeler as $malzeme) {

        if (
            (int)$malzeme["id"]
            === $editId
        ) {

            $duzenlenecekMalzeme =
                $malzeme;

            break;
        }
    }
}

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
        Malzeme Yönetimi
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
                Malzeme Yönetimi
            </h1>

            <p>
                Sistemde kullanılacak malzemeleri tanımlayın.
            </p>

        </div>


        <a
            href="dashboard.php"
            class="link-button"
        >
            Ana Panele Dön
        </a>

    </div>


    <?php if ($mesaj !== ""): ?>

        <div class="message success">

            <?php
            echo htmlspecialchars($mesaj);
            ?>

        </div>

    <?php endif; ?>


    <?php if ($hata !== ""): ?>

        <div class="message error">

            <?php
            echo htmlspecialchars($hata);
            ?>

        </div>

    <?php endif; ?>


    <?php if (
        $duzenlenecekMalzeme === null
    ): ?>

        <section class="card">

            <h2>
                Yeni Malzeme Ekle
            </h2>


            <form method="POST">

                <input
                    type="hidden"
                    name="islem"
                    value="ekle"
                >


                <div class="form-group">

                    <label for="ad">
                        Malzeme Adı
                    </label>


                    <input
                        type="text"
                        id="ad"
                        name="ad"
                        placeholder="Örneğin: Tavuk"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="button"
                >
                    Malzeme Ekle
                </button>

            </form>

        </section>


    <?php else: ?>


        <section class="card">

            <h2>
                Malzeme Güncelle
            </h2>


            <form method="POST">

                <input
                    type="hidden"
                    name="islem"
                    value="guncelle"
                >


                <input
                    type="hidden"
                    name="id"
                    value="<?php
                    echo (int)$duzenlenecekMalzeme["id"];
                    ?>"
                >


                <div class="form-group">

                    <label for="guncelle-ad">
                        Malzeme Adı
                    </label>


                    <input
                        type="text"
                        id="guncelle-ad"
                        name="ad"
                        value="<?php
                        echo htmlspecialchars(
                            $duzenlenecekMalzeme["ad"]
                        );
                        ?>"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="button"
                >
                    Güncelle
                </button>


                <a
                    href="malzemeler.php"
                    class="cancel-link"
                >
                    İptal
                </a>

            </form>

        </section>

    <?php endif; ?>


    <section class="card">

        <h2>
            Kayıtlı Malzemeler
        </h2>


        <?php if (
            count($malzemeler) === 0
        ): ?>

            <p class="empty-message">
                Henüz malzeme eklenmedi.
            </p>


        <?php else: ?>


            <?php foreach (
                $malzemeler
                as $malzeme
            ): ?>

                <div class="list-item">

                    <div>

                        <strong>

                            <?php
                            echo htmlspecialchars(
                                $malzeme["ad"]
                            );
                            ?>

                        </strong>

                    </div>


                    <div class="actions">

                        <a
                            href="malzemeler.php?edit=<?php
                            echo (int)$malzeme["id"];
                            ?>"
                            class="edit-link"
                        >
                            Güncelle
                        </a>


                        <form method="POST">

                            <input
                                type="hidden"
                                name="islem"
                                value="sil"
                            >


                            <input
                                type="hidden"
                                name="id"
                                value="<?php
                                echo (int)$malzeme["id"];
                                ?>"
                            >


                            <button
                                type="submit"
                                class="delete-button"
                            >
                                Sil
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>


</main>

</body>

</html>