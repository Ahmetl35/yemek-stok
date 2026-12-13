<?php

require_once "functions.php";

girisKontrol();

$dosya = __DIR__ . "/data/alisveris.json";
$stokDosyasi = __DIR__ . "/data/stok.json";
$malzemeDosyasi = __DIR__ . "/data/malzemeler.json";

$mesaj = "";
$hata = "";

$liste = jsonOku($dosya);
$stoklar = jsonOku($stokDosyasi);
$malzemeler = jsonOku($malzemeDosyasi);


function alisverisMiktariGoster($gram)
{
    $gram = round((float)$gram, 2);

    if ($gram < 0) {
        $gram = 0;
    }

    $kg = floor($gram / 1000);
    $g = round($gram - ($kg * 1000), 2);

    $sonuc = "";

    if ($kg > 0) {
        $sonuc .= $kg . " kg";
    }

    if ($g > 0) {

        if ($sonuc !== "") {
            $sonuc .= " ";
        }

        $sonuc .= $g . " g";
    }

    if ($sonuc === "") {
        $sonuc = "0 g";
    }

    return $sonuc;
}



function alisverisStokIndexBul($stoklar, $malzemeId)
{
    foreach ($stoklar as $index => $stok) {

        if (
            (int)($stok["malzeme_id"] ?? 0)
            === (int)$malzemeId
        ) {
            return $index;
        }
    }

    return null;
}



function alisverisMalzemeBul($malzemeler, $malzemeId)
{
    foreach ($malzemeler as $malzeme) {

        if (
            (int)($malzeme["id"] ?? 0)
            === (int)$malzemeId
        ) {
            return $malzeme;
        }
    }

    return null;
}


if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["islem"] ?? "") === "tamamla"
) {

    $id =
        (int)($_POST["id"] ?? 0);


    $bulundu = false;
    $tamamlanacakItem = null;


    foreach ($liste as $item) {

        if (
            (int)($item["id"] ?? 0)
            === $id
        ) {

            $bulundu = true;
            $tamamlanacakItem = $item;

            break;
        }
    }


    if (!$bulundu) {

        $hata =
            "Alışveriş kaydı bulunamadı.";

    } elseif (
        ($tamamlanacakItem["durum"] ?? "Bekliyor")
        === "Tamamlandı"
    ) {

        $hata =
            "Bu alışveriş zaten tamamlandı.";

    } else {

        $malzemeId =
            (int)(
                $tamamlanacakItem["malzeme_id"] ?? 0
            );


        $eklenecekGram =
            (float)(
                $tamamlanacakItem["miktar"] ?? 0
            );


        $malzeme =
            alisverisMalzemeBul(
                $malzemeler,
                $malzemeId
            );


        if ($malzeme === null) {

            $hata =
                "Bu alışverişe ait malzeme bulunamadı.";

        } elseif (
            $eklenecekGram <= 0
        ) {

            $hata =
                "Alışveriş miktarı geçersiz.";

        } else {


            $eskiListe =
                $liste;

            $eskiStoklar =
                $stoklar;



            $stokIndex =
                alisverisStokIndexBul(
                    $stoklar,
                    $malzemeId
                );


            if ($stokIndex === null) {


                $stoklar[] = [

                    "malzeme_id" =>
                        $malzemeId,

                    "miktar" =>
                        $eklenecekGram,

                    "birim" =>
                        "g"
                ];

            } else {

                $mevcutGram =
                    (float)(
                        $stoklar[
                            $stokIndex
                        ]["miktar"] ?? 0
                    );


                $stoklar[
                    $stokIndex
                ]["miktar"] =
                    $mevcutGram +
                    $eklenecekGram;


                $stoklar[
                    $stokIndex
                ]["birim"] =
                    "g";
            }

            foreach (
                $liste
                as &$item
            ) {

                if (
                    (int)($item["id"] ?? 0)
                    === $id
                ) {

                    $item["durum"] =
                        "Tamamlandı";

                    $item["tamamlanma_tarihi"] =
                        date("Y-m-d H:i:s");

                    break;
                }
            }

            unset($item);

            $stokKaydedildi =
                jsonYaz(
                    $stokDosyasi,
                    $stoklar
                );


            if (!$stokKaydedildi) {

                $stoklar =
                    $eskiStoklar;

                $liste =
                    $eskiListe;

                $hata =
                    "Stok güncellenemedi.";

            } else {

                $listeKaydedildi =
                    jsonYaz(
                        $dosya,
                        $liste
                    );


                if (!$listeKaydedildi) {

                    jsonYaz(
                        $stokDosyasi,
                        $eskiStoklar
                    );


                    $stoklar =
                        $eskiStoklar;

                    $liste =
                        $eskiListe;


                    $hata =
                        "Alışveriş tamamlanamadı. Stok değişikliği geri alındı.";

                } else {

                    $mesaj =
                        $malzeme["ad"] .
                        " için " .
                        alisverisMiktariGoster(
                            $eklenecekGram
                        ) .
                        " stoğa eklendi ve alışveriş tamamlandı.";
                }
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


    foreach ($liste as $item) {

        if (
            (int)($item["id"] ?? 0)
            === $id
        ) {

            $bulundu = true;

            continue;
        }


        $yeniListe[] =
            $item;
    }


    if (!$bulundu) {

        $hata =
            "Silinecek alışveriş kaydı bulunamadı.";

    } elseif (
        jsonYaz(
            $dosya,
            $yeniListe
        )
    ) {

        $liste =
            $yeniListe;

        $mesaj =
            "Alışveriş kaydı silindi.";

    } else {

        $hata =
            "Alışveriş kaydı silinemedi.";
    }
}

$bekleyenler = [];
$tamamlananlar = [];


foreach ($liste as $item) {

    if (
        ($item["durum"] ?? "Bekliyor")
        === "Tamamlandı"
    ) {

        $tamamlananlar[] =
            $item;

    } else {

        $bekleyenler[] =
            $item;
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
        Alışveriş Listesi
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
                Alışveriş Listesi
            </h1>

            <p>
                Eksik malzemeleri takip edin ve tamamlananları stoğa ekleyin.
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


    <section class="card">

        <h2>
            Bekleyen Alışverişler
        </h2>


        <?php if (
            count($bekleyenler) === 0
        ): ?>

            <p class="empty-message">
                Bekleyen alışveriş bulunmuyor.
            </p>


        <?php else: ?>


            <?php foreach (
                $bekleyenler
                as $item
            ): ?>

                <div class="list-item">


                    <div>

                        <strong>

                            <?php
                            echo htmlspecialchars(
                                $item["ad"] ?? ""
                            );
                            ?>

                        </strong>


                        <span class="unit">

                            <?php
                            echo htmlspecialchars(
                                alisverisMiktariGoster(
                                    $item["miktar"] ?? 0
                                )
                            );
                            ?>

                        </span>


                        <div class="unit">

                            Eklenme:

                            <?php
                            echo htmlspecialchars(
                                $item["tarih"] ?? ""
                            );
                            ?>

                        </div>

                    </div>


                    <div class="actions">


                        <form method="POST">

                            <input
                                type="hidden"
                                name="islem"
                                value="tamamla"
                            >


                            <input
                                type="hidden"
                                name="id"
                                value="<?php
                                echo (int)$item["id"];
                                ?>"
                            >


                            <button
                                type="submit"
                                class="button"
                            >
                                Tamamlandı
                            </button>

                        </form>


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
                                echo (int)$item["id"];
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


    <section class="card">

        <h2>
            Tamamlanan Alışverişler
        </h2>


        <?php if (
            count($tamamlananlar) === 0
        ): ?>

            <p class="empty-message">
                Henüz tamamlanan alışveriş bulunmuyor.
            </p>


        <?php else: ?>


            <?php foreach (
                $tamamlananlar
                as $item
            ): ?>

                <div class="list-item">


                    <div>

                        <strong>

                            <?php
                            echo htmlspecialchars(
                                $item["ad"] ?? ""
                            );
                            ?>

                        </strong>


                        <span class="unit">

                            <?php
                            echo htmlspecialchars(
                                alisverisMiktariGoster(
                                    $item["miktar"] ?? 0
                                )
                            );
                            ?>

                            - Tamamlandı

                        </span>


                        <?php if (
                            isset(
                                $item[
                                    "tamamlanma_tarihi"
                                ]
                            )
                        ): ?>

                            <div class="unit">

                                Tamamlanma:

                                <?php
                                echo htmlspecialchars(
                                    $item[
                                        "tamamlanma_tarihi"
                                    ]
                                );
                                ?>

                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="actions">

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
                                echo (int)$item["id"];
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